<?php
/**
 * Web addresses of the sign-in: metadata, registration, tokens and consent.
 *
 * @package MySiteHand
 */

namespace MySiteHand\Api;

defined( 'ABSPATH' ) || exit;

use MySiteHand\Access_Levels;
use MySiteHand\Sign_In;

/**
 * Sign-in controller.
 */
class Sign_In_Controller {

	private const NAMESPACE = 'my-site-hand/v1';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_action( 'admin_post_my_site_hand_signin', [ $this, 'consent' ] );
		// Not logged in: WordPress asks for the password, then comes back here.
		add_action( 'admin_post_nopriv_my_site_hand_signin', 'auth_redirect' );
		add_action( 'parse_request', [ Sign_In::class, 'serve_well_known' ], 0 );
		add_action( 'template_redirect', [ Sign_In::class, 'serve_well_known_root' ], 0 );
	}

	/**
	 * Register the REST routes.
	 *
	 * All of them are public on purpose: an app calls them before it has any
	 * access. The metadata holds nothing secret, registering stores nothing,
	 * and tokens are only given for a code or refresh token made earlier.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$routes = [
			'/signin/resource'                          => [ 'GET', static fn() => Sign_In::resource_metadata() ],
			'/signin/\.well-known/openid-configuration' => [ 'GET', static fn() => Sign_In::server_metadata( true ) ],
			'/signin/jwks'                              => [ 'GET', static fn() => [ 'keys' => [] ] ],
			'/signin/register'                          => [ 'POST', [ $this, 'register' ] ],
			'/signin/token'                             => [ 'POST', [ $this, 'token' ] ],
			'/signin/revoke'                            => [ 'POST', [ $this, 'revoke' ] ],
		];

		foreach ( $routes as $route => [ $method, $callback ] ) {
			register_rest_route(
				self::NAMESPACE,
				$route,
				[
					'methods'             => $method,
					'callback'            => fn( \WP_REST_Request $request ) => '' === Sign_In::blocked_by()
						? $callback( $request )
						: $this->failure( new \WP_Error( 'temporarily_unavailable', 'This website cannot offer sign-in. It needs https and pretty permalinks.' ), 404 ),
					'permission_callback' => '__return_true',
				]
			);
		}
	}

	/**
	 * POST /signin/register
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function register( \WP_REST_Request $request ): \WP_REST_Response {
		$result = Sign_In::register_client( (array) $request->get_json_params() );

		return is_wp_error( $result ) ? $this->failure( $result ) : $this->answer( $result, 201 );
	}

	/**
	 * POST /signin/token
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function token( \WP_REST_Request $request ): \WP_REST_Response {
		$params = array_filter( $request->get_body_params(), 'is_string' );

		if ( isset( $params['resource'] ) && ! self::is_our_resource( $params['resource'] ) ) {
			return $this->failure( new \WP_Error( 'invalid_target', 'This server only gives access to ' . Sign_In::resource() ) );
		}

		$result = match ( $params['grant_type'] ?? '' ) {
			'authorization_code' => Sign_In::exchange_code( $params ),
			'refresh_token'      => Sign_In::refresh( $params ),
			default              => new \WP_Error( 'unsupported_grant_type', 'Use authorization_code or refresh_token.' ),
		};

		return is_wp_error( $result ) ? $this->failure( $result ) : $this->answer( $result, 200 );
	}

	/**
	 * POST /signin/revoke. Always 200, also for a token we do not know.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function revoke( \WP_REST_Request $request ): \WP_REST_Response {
		$token = $request->get_body_params()['token'] ?? '';

		if ( is_string( $token ) ) {
			Sign_In::revoke( $token );
		}

		return $this->answer( null, 200 );
	}

	/**
	 * The page where the owner decides, and its answer.
	 *
	 * @return void
	 */
	public function consent(): void {
		$deciding = 'post' === sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) );

		$ask = [];
		foreach ( [ 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'resource' ] as $key ) {
			$ask[ $key ] = self::param( $key, $deciding );
		}

		nocache_headers();
		header( 'X-Frame-Options: DENY' );
		header( "Content-Security-Policy: frame-ancestors 'none'" );
		header( 'Referrer-Policy: no-referrer' );

		$blocked = Sign_In::blocked_by();
		if ( '' !== $blocked ) {
			$this->stop(
				'https' === $blocked
					? __( 'This website does not use https yet, so signing in is not safe. Ask your host for a free certificate, then try again.', 'my-site-hand' )
					: __( 'Signing in needs readable page addresses. Open Settings, Permalinks, choose any option except Plain, then try again.', 'my-site-hand' )
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			$this->stop( __( 'Only an administrator can connect an AI app to this website. Log in with an administrator account and try again.', 'my-site-hand' ) );
		}

		$client = Sign_In::get_client( $ask['client_id'] );
		if ( is_wp_error( $client ) ) {
			$this->stop( $client->get_error_message() );
		}

		// Until the return address is known to be the app's, nothing is sent there.
		if ( ! Sign_In::is_registered_redirect( $client['redirect_uris'], $ask['redirect_uri'] ) ) {
			$this->stop( __( 'The app asked to be answered at an address it did not register. Nothing was connected.', 'my-site-hand' ) );
		}

		if ( 'code' !== $ask['response_type'] ) {
			$this->send_back( $ask, [ 'error' => 'unsupported_response_type' ] );
		}
		if ( 'S256' !== $ask['code_challenge_method'] || ! preg_match( '/^[A-Za-z0-9\-_]{43}$/', $ask['code_challenge'] ) ) {
			$this->send_back(
				$ask,
				[
					'error'             => 'invalid_request',
					'error_description' => 'PKCE with S256 is required.',
				]
			);
		}
		if ( '' !== $ask['resource'] && ! self::is_our_resource( $ask['resource'] ) ) {
			$this->send_back( $ask, [ 'error' => 'invalid_target' ] );
		}

		if ( ! get_option( 'mysitehand_enabled', true ) ) {
			$this->stop( __( 'AI apps are paused on this website. Open My Site Hand, AI apps, turn them back on, then try again.', 'my-site-hand' ) );
		}

		$action = 'my_site_hand_signin_' . md5( implode( '|', $ask ) );

		if ( ! $deciding ) {
			$this->page( $client, $ask, $action );
		}

		check_admin_referer( $action );

		if ( 'yes' !== sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) ) ) {
			$this->send_back( $ask, [ 'error' => 'access_denied' ] );
		}

		$level = sanitize_key( wp_unslash( $_POST['access_level'] ?? '' ) );
		if ( ! Access_Levels::is_valid( $level ) ) {
			$this->stop( __( 'Go back and choose what the app may do.', 'my-site-hand' ) );
		}

		$code = Sign_In::create_code(
			[
				'user_id'      => get_current_user_id(),
				'client_id'    => $client['id'],
				'name'         => $client['name'],
				'host'         => self::place( $ask['redirect_uri'] ),
				'redirect_uri' => $ask['redirect_uri'],
				'challenge'    => $ask['code_challenge'],
				'level'        => $level,
			]
		);

		$this->send_back( $ask, [ 'code' => $code ] );
	}

	/**
	 * Where a return address leads, for people: a domain, or '' for an app on
	 * this computer.
	 *
	 * @param string $uri Return address.
	 * @return string
	 */
	public static function place( string $uri ): string {
		$parts = (array) wp_parse_url( $uri );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );

		return 'https' === ( $parts['scheme'] ?? '' ) && ! Sign_In::is_loopback( $host ) ? $host : '';
	}

	/**
	 * Read one OAuth parameter unchanged, or '' when it has unusual characters.
	 *
	 * @param string $key  Name.
	 * @param bool   $post Read the submitted form instead of the address.
	 * @return string
	 */
	private static function param( string $key, bool $post ): string {
		// These values are compared, signed or sent back exactly as they came,
		// so a sanitizer that rewrites them would break the sign-in. Anything
		// outside printable ASCII is dropped, and output is escaped.
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- printable() is the sanitizer. consent() checks the nonce.
		return $post
			? self::printable( wp_unslash( $_POST[ $key ] ?? '' ) )
			: self::printable( wp_unslash( $_GET[ $key ] ?? '' ) );
		// phpcs:enable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}

	/**
	 * Sanitize a value that must not be rewritten: printable ASCII up to 4,000
	 * characters stays as it is, anything else becomes ''.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function printable( mixed $value ): string {
		return is_string( $value ) && preg_match( '/^[\x20-\x7E]{1,4000}$/', $value ) ? $value : '';
	}

	/**
	 * Whether an app means our MCP endpoint.
	 *
	 * @param string $resource Resource parameter.
	 * @return bool
	 */
	private static function is_our_resource( string $resource ): bool {
		return untrailingslashit( $resource ) === untrailingslashit( Sign_In::resource() );
	}

	/**
	 * Return to the app with an answer.
	 *
	 * @param array<string, string> $ask    The request.
	 * @param array<string, string> $answer Code or error.
	 * @return never
	 */
	private function send_back( array $ask, array $answer ): never {
		$answer['iss'] = Sign_In::issuer();
		if ( '' !== $ask['state'] ) {
			$answer['state'] = $ask['state'];
		}

		$uri = $ask['redirect_uri'] . ( str_contains( $ask['redirect_uri'], '?' ) ? '&' : '?' ) . http_build_query( $answer, '', '&', PHP_QUERY_RFC3986 );

		// A desktop app opens itself and leaves the browser where it is, so
		// say that this tab is finished.
		if ( ! preg_match( '/^https?:/i', $uri ) ) {
			$my_site_hand_signin = [
				'view' => 'done',
				'uri'  => $uri,
				'ok'   => isset( $answer['code'] ),
			];
			require MYSITEHAND_PATH . 'templates/signin.php';
			exit;
		}

		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- The address was matched with the ones the app registered.
		wp_redirect( $uri, 302, 'My Site Hand' );
		exit;
	}

	/**
	 * Show the question.
	 *
	 * @param array<string, mixed>  $client Client.
	 * @param array<string, string> $ask    The request.
	 * @param string                $action Nonce action.
	 * @return never
	 */
	private function page( array $client, array $ask, string $action ): never {
		$my_site_hand_signin = [
			'view'   => 'ask',
			'client' => $client,
			'ask'    => $ask,
			'action' => $action,
			'place'  => self::place( $ask['redirect_uri'] ),
		];
		require MYSITEHAND_PATH . 'templates/signin.php';
		exit;
	}

	/**
	 * Show why it cannot go on.
	 *
	 * @param string $message Message.
	 * @return never
	 */
	private function stop( string $message ): never {
		status_header( 400 );
		$my_site_hand_signin = [
			'view'    => 'stop',
			'message' => $message,
		];
		require MYSITEHAND_PATH . 'templates/signin.php';
		exit;
	}

	/**
	 * JSON answer that nobody may cache.
	 *
	 * @param mixed $data   Data.
	 * @param int   $status Status.
	 * @return \WP_REST_Response
	 */
	private function answer( mixed $data, int $status ): \WP_REST_Response {
		return new \WP_REST_Response(
			$data,
			$status,
			[
				'Cache-Control' => 'no-store',
				'Pragma'        => 'no-cache',
			]
		);
	}

	/**
	 * Error in the form OAuth prescribes.
	 *
	 * @param \WP_Error $error  Error. Its code is the OAuth error code.
	 * @param int       $status Status.
	 * @return \WP_REST_Response
	 */
	private function failure( \WP_Error $error, int $status = 400 ): \WP_REST_Response {
		return $this->answer(
			[
				'error'             => $error->get_error_code(),
				'error_description' => $error->get_error_message(),
			],
			$status
		);
	}
}
