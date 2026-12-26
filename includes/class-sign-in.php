<?php
/**
 * Connect an AI app by signing in: OAuth 2.1 for the MCP endpoint.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Clients, codes and tokens.
 *
 * The website is its own authorization server. Each app the owner allows is a
 * row in mysitehand_tokens with source 'signin', next to the access keys, so
 * limits, History and Disconnect treat both the same. What the app holds (a
 * short access token and a refresh token that changes on every use) lives in
 * mysitehand_signin. Only SHA-256 hashes are stored.
 */
class Sign_In {

	/** Seconds a code from the consent page may be exchanged. */
	private const CODE_TTL = 5 * MINUTE_IN_SECONDS;

	/** Seconds an access token works. The app renews it by itself. */
	private const ACCESS_TTL = HOUR_IN_SECONDS;

	/** Seconds without any use after which an app has to sign in again. */
	private const REFRESH_TTL = 90 * DAY_IN_SECONDS;

	/** Seconds a replaced refresh token still works, for an answer lost on the way. */
	private const REFRESH_GRACE = 60;

	private const ACCESS_PREFIX = 'msh_at_';

	/**
	 * App addresses other than https and this computer that may get the code.
	 *
	 * @var array<int, string>
	 */
	private const APP_SCHEMES = [ 'cursor', 'vscode', 'vscode-insiders', 'windsurf' ];

	/**
	 * What well-known apps publish about themselves, for when this server
	 * cannot reach their page.
	 *
	 * @var array<string, array{client_name: string, redirect_uris: array<int, string>}>
	 */
	private const KNOWN_APPS = [
		'https://claude.ai/oauth/mcp-oauth-client-metadata' => [
			'client_name'   => 'Claude',
			'redirect_uris' => [ 'https://claude.ai/api/mcp/auth_callback' ],
		],
		'https://chatgpt.com/oauth/client.json'         => [
			'client_name'   => 'ChatGPT',
			'redirect_uris' => [ 'https://chatgpt.com/connector_platform_oauth_redirect' ],
		],
		'https://vscode.dev/oauth/client-metadata.json' => [
			'client_name'   => 'Visual Studio Code',
			'redirect_uris' => [ 'http://127.0.0.1:33418/', 'https://vscode.dev/redirect' ],
		],
	];

	// ------------------------------------------------------------------
	// Addresses
	// ------------------------------------------------------------------

	/**
	 * The MCP endpoint: what the owner pastes, and the only thing tokens open.
	 *
	 * @return string
	 */
	public static function resource(): string {
		return rest_url( 'my-site-hand/v1/mcp/streamable' );
	}

	/**
	 * This website as an authorization server.
	 *
	 * A path inside the REST API, not the bare domain: it cannot clash with
	 * another plugin's OAuth server, and it also works where WordPress lives
	 * in a folder and never sees requests for /.well-known/.
	 *
	 * @return string
	 */
	public static function issuer(): string {
		return rest_url( 'my-site-hand/v1/signin' );
	}

	/**
	 * The page where the owner says yes or no.
	 *
	 * @return string
	 */
	public static function authorize_url(): string {
		return admin_url( 'admin-post.php?action=my_site_hand_signin' );
	}

	/**
	 * Why signing in cannot work on this website, if it cannot.
	 *
	 * @return string '' when it works, else 'permalinks' or 'https'.
	 */
	public static function blocked_by(): string {
		if ( ! get_option( 'permalink_structure' ) ) {
			return 'permalinks';
		}

		$secure = 'https' === wp_parse_url( self::resource(), PHP_URL_SCHEME );

		return $secure || in_array( wp_get_environment_type(), [ 'local', 'development' ], true ) ? '' : 'https';
	}

	/**
	 * Whether apps on the internet, such as Claude and ChatGPT, can reach us.
	 *
	 * @return bool
	 */
	public static function is_public(): bool {
		$url  = wp_parse_url( self::resource() );
		$host = trim( (string) ( $url['host'] ?? '' ), '[]' );

		if ( 'https' !== ( $url['scheme'] ?? '' ) || 'local' === wp_get_environment_type() ) {
			return false;
		}

		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return (bool) filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
		}

		return str_contains( $host, '.' ) && ! preg_match( '/\.(local|test|localhost|invalid|internal)$/i', $host );
	}

	/**
	 * Description of the endpoint (RFC 9728).
	 *
	 * @return array<string, mixed>
	 */
	public static function resource_metadata(): array {
		return [
			'resource'                 => self::resource(),
			'authorization_servers'    => [ self::issuer() ],
			'bearer_methods_supported' => [ 'header' ],
			'resource_name'            => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		];
	}

	/**
	 * Description of the authorization server (RFC 8414).
	 *
	 * @param bool $openid True for the OpenID Connect address of the same
	 *                     document. Clients refuse it without these fields,
	 *                     although nobody gets an ID token from us.
	 * @return array<string, mixed>
	 */
	public static function server_metadata( bool $openid = false ): array {
		$issuer = self::issuer();
		$data   = [
			'issuer'                                => $issuer,
			'authorization_endpoint'                => self::authorize_url(),
			'token_endpoint'                        => $issuer . '/token',
			'registration_endpoint'                 => $issuer . '/register',
			'revocation_endpoint'                   => $issuer . '/revoke',
			'response_types_supported'              => [ 'code' ],
			'response_modes_supported'              => [ 'query' ],
			'grant_types_supported'                 => [ 'authorization_code', 'refresh_token' ],
			'code_challenge_methods_supported'      => [ 'S256' ],
			'token_endpoint_auth_methods_supported' => [ 'none' ],
			'revocation_endpoint_auth_methods_supported' => [ 'none' ],
			'scopes_supported'                      => [ 'offline_access' ],
			'client_id_metadata_document_supported' => true,
			'authorization_response_iss_parameter_supported' => true,
		];

		if ( $openid ) {
			$data += [
				'jwks_uri'                              => $issuer . '/jwks',
				'subject_types_supported'               => [ 'public' ],
				'id_token_signing_alg_values_supported' => [ 'RS256' ],
			];
		}

		return $data;
	}

	/**
	 * Answer the /.well-known/ addresses of our two documents.
	 *
	 * Only the ones that carry our own path. Hooked to parse_request.
	 *
	 * @return void
	 */
	public static function serve_well_known(): void {
		$path = self::request_path();

		if ( ! str_starts_with( $path, '/.well-known/' ) || '' !== self::blocked_by() ) {
			return;
		}

		$issuer = (string) wp_parse_url( self::issuer(), PHP_URL_PATH );

		$documents = [
			'/.well-known/oauth-protected-resource' . wp_parse_url( self::resource(), PHP_URL_PATH ) => 'resource',
			'/.well-known/oauth-authorization-server' . $issuer => 'server',
			'/.well-known/openid-configuration' . $issuer       => 'openid',
		];

		if ( isset( $documents[ $path ] ) ) {
			self::send_document( $documents[ $path ] );
		}
	}

	/**
	 * Answer the bare /.well-known/ addresses for older apps, unless another
	 * plugin already did. Hooked to template_redirect, on a 404 only.
	 *
	 * @return void
	 */
	public static function serve_well_known_root(): void {
		if ( ! is_404() || '' !== self::blocked_by() ) {
			return;
		}

		$documents = [
			'/.well-known/oauth-protected-resource'   => 'resource',
			'/.well-known/oauth-authorization-server' => 'server',
		];
		$path      = self::request_path();

		if ( isset( $documents[ $path ] ) ) {
			self::send_document( $documents[ $path ] );
		}
	}

	/**
	 * Path of the current request, without a closing slash.
	 *
	 * @return string
	 */
	private static function request_path(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared with fixed addresses.
		return untrailingslashit( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ) );
	}

	/**
	 * Print one document and stop.
	 *
	 * @param string $which 'resource', 'server' or 'openid'.
	 * @return never
	 */
	private static function send_document( string $which ): never {
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Cache-Control: public, max-age=300' );
		wp_send_json( 'resource' === $which ? self::resource_metadata() : self::server_metadata( 'openid' === $which ), 200, JSON_UNESCAPED_SLASHES );
		exit;
	}

	// ------------------------------------------------------------------
	// Apps
	// ------------------------------------------------------------------

	/**
	 * Register an app (RFC 7591).
	 *
	 * Anyone may call this, so nothing is stored: the client ID carries the
	 * name and return addresses, signed by this website.
	 *
	 * @param array<string, mixed> $data Client metadata.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function register_client( array $data ): array|\WP_Error {
		$uris = array_values( array_unique( array_filter( (array) ( $data['redirect_uris'] ?? [] ), 'is_string' ) ) );

		if ( ! $uris || count( $uris ) > 10 || count( $uris ) !== count( array_filter( $uris, [ self::class, 'is_safe_redirect' ] ) ) ) {
			return new \WP_Error( 'invalid_redirect_uri', 'redirect_uris must list one to ten https, loopback or known app addresses.' );
		}

		if ( strlen( implode( '', $uris ) ) > 2000 ) {
			return new \WP_Error( 'invalid_redirect_uri', 'redirect_uris are too long.' );
		}

		$name    = self::clean_name( $data['client_name'] ?? '' );
		$payload = self::base64url(
			(string) wp_json_encode(
				[
					'n' => $name,
					'r' => $uris,
					't' => time(),
				],
				JSON_UNESCAPED_SLASHES
			)
		);

		return [
			'client_id'                  => 'msh.' . $payload . '.' . self::sign( $payload ),
			'client_id_issued_at'        => time(),
			'client_name'                => $name,
			'redirect_uris'              => $uris,
			'grant_types'                => [ 'authorization_code', 'refresh_token' ],
			'response_types'             => [ 'code' ],
			'token_endpoint_auth_method' => 'none',
		];
	}

	/**
	 * Look up an app by its client ID.
	 *
	 * An https client ID is the address of a page that describes the app. It
	 * is fetched, so only call this for a signed-in administrator.
	 *
	 * @param string $client_id Client ID.
	 * @return array{id: string, name: string, redirect_uris: array<int, string>}|\WP_Error
	 */
	public static function get_client( string $client_id ): array|\WP_Error {
		$unknown = new \WP_Error( 'invalid_client', __( 'This website does not know the app that sent you here. Remove the website from the app and add it again.', 'my-site-hand' ) );

		if ( str_starts_with( $client_id, 'https://' ) ) {
			return self::fetch_client( $client_id );
		}

		$parts = explode( '.', $client_id );
		if ( 3 !== count( $parts ) || 'msh' !== $parts[0] || ! hash_equals( self::sign( $parts[1] ), $parts[2] ) ) {
			return $unknown;
		}

		$data = json_decode( (string) base64_decode( strtr( $parts[1], '-_', '+/' ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Our own signed client ID.
		if ( ! is_array( $data ) || empty( $data['r'] ) ) {
			return $unknown;
		}

		return [
			'id'            => $client_id,
			'name'          => (string) $data['n'],
			'redirect_uris' => (array) $data['r'],
		];
	}

	/**
	 * Read a Client ID Metadata Document.
	 *
	 * @param string $url Client ID.
	 * @return array{id: string, name: string, redirect_uris: array<int, string>}|\WP_Error
	 */
	private static function fetch_client( string $url ): array|\WP_Error {
		$error = new \WP_Error( 'invalid_client', __( 'This website could not check the app that sent you here. Try again in a minute.', 'my-site-hand' ) );
		$parts = wp_parse_url( $url );

		if ( ! $parts || strlen( $url ) > 500 || '' === trim( (string) ( $parts['path'] ?? '' ), '/' ) || isset( $parts['user'] ) || isset( $parts['fragment'] ) || isset( $parts['port'] ) ) {
			return $error;
		}

		$key    = 'mysitehand_client_' . md5( $url );
		$client = get_transient( $key );

		if ( ! is_array( $client ) ) {
			// Refuses addresses inside the server's own network.
			$response = wp_safe_remote_get(
				$url,
				[
					'timeout'             => 5,
					'redirection'         => 0,
					'limit_response_size' => 20 * KB_IN_BYTES,
					'headers'             => [ 'Accept' => 'application/json' ],
				]
			);

			// Only when there was no answer at all: an app that took its page
			// down, or changed it, must be believed.
			$data = is_wp_error( $response ) && isset( self::KNOWN_APPS[ $url ] )
				? [ 'client_id' => $url ] + self::KNOWN_APPS[ $url ]
				: null;

			$data ??= 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;

			if ( ! is_array( $data ) || ( $data['client_id'] ?? '' ) !== $url ) {
				return $error;
			}

			$uris = array_values( array_filter( (array) ( $data['redirect_uris'] ?? [] ), static fn( $uri ) => is_string( $uri ) && self::is_safe_redirect( $uri ) ) );
			if ( ! $uris ) {
				return $error;
			}

			$client = [
				'id'            => $url,
				'name'          => self::clean_name( $data['client_name'] ?? '' ),
				'redirect_uris' => $uris,
			];
			set_transient( $key, $client, HOUR_IN_SECONDS );
		}

		return $client;
	}

	/**
	 * Whether a code may ever be sent to this address.
	 *
	 * @param string $uri Address.
	 * @return bool
	 */
	public static function is_safe_redirect( string $uri ): bool {
		if ( strlen( $uri ) > 500 || ! preg_match( '/^[\x21-\x7E]+$/', $uri ) || str_contains( $uri, '#' ) || str_contains( $uri, '\\' ) ) {
			return false;
		}

		$parts  = wp_parse_url( $uri );
		$scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );

		if ( ! $parts || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return false;
		}

		if ( 'http' === $scheme ) {
			return self::is_loopback( $parts['host'] );
		}

		/**
		 * App schemes, besides https, that may receive a sign-in code.
		 *
		 * @param array<int, string> $schemes Schemes, lower case.
		 */
		return 'https' === $scheme || in_array( $scheme, (array) apply_filters( 'my_site_hand_signin_schemes', self::APP_SCHEMES ), true );
	}

	/**
	 * Whether an app registered this return address.
	 *
	 * Exact match, except the port of an address on the owner's own computer,
	 * which apps pick anew each time (RFC 8252, 7.3).
	 *
	 * @param array<int, string> $registered Registered addresses.
	 * @param string             $uri        Address in the request.
	 * @return bool
	 */
	public static function is_registered_redirect( array $registered, string $uri ): bool {
		if ( ! self::is_safe_redirect( $uri ) ) {
			return false;
		}

		if ( in_array( $uri, $registered, true ) ) {
			return true;
		}

		$without_port = static function ( string $address ): string {
			$parts = wp_parse_url( $address );
			if ( 'http' !== ( $parts['scheme'] ?? '' ) || ! self::is_loopback( (string) ( $parts['host'] ?? '' ) ) ) {
				return '';
			}
			return $parts['host'] . ( $parts['path'] ?? '/' ) . '?' . ( $parts['query'] ?? '' );
		};

		$wanted = $without_port( $uri );

		return '' !== $wanted && in_array( $wanted, array_map( $without_port, $registered ), true );
	}

	/**
	 * Whether a host is the owner's own computer.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	public static function is_loopback( string $host ): bool {
		return in_array( strtolower( $host ), [ 'localhost', '127.0.0.1', '[::1]' ], true );
	}

	/**
	 * App name for display.
	 *
	 * @param mixed $name Name the app gave itself.
	 * @return string
	 */
	private static function clean_name( mixed $name ): string {
		$name = is_string( $name ) ? trim( mb_substr( sanitize_text_field( $name ), 0, 60 ) ) : '';

		return '' !== $name ? $name : __( 'AI app', 'my-site-hand' );
	}

	// ------------------------------------------------------------------
	// Codes and tokens
	// ------------------------------------------------------------------

	/**
	 * Make the one-time code the app exchanges for tokens.
	 *
	 * @param array{user_id: int, client_id: string, name: string, host: string, redirect_uri: string, challenge: string, level: string} $grant What the owner agreed to.
	 * @return string
	 */
	public static function create_code( array $grant ): string {
		$grant['client_id'] = hash( 'sha256', $grant['client_id'] );

		return self::store( 'code', '', self::CODE_TTL, 0, bin2hex( random_bytes( 16 ) ), $grant );
	}

	/**
	 * Exchange a code for tokens.
	 *
	 * @param array<string, string> $params Token request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function exchange_code( array $params ): array|\WP_Error {
		$refused = new \WP_Error( 'invalid_grant', 'The code is not valid, was already used or has expired.' );
		$row     = self::find( 'code', $params['code'] ?? '' );

		if ( ! $row ) {
			return $refused;
		}

		$grant    = (array) json_decode( $row['data'], true );
		$verifier = $params['code_verifier'] ?? '';

		if (
			! hash_equals( $grant['client_id'], hash( 'sha256', $params['client_id'] ?? '' ) )
			|| ! hash_equals( $grant['redirect_uri'], $params['redirect_uri'] ?? '' )
			|| ! preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $verifier )
			|| ! hash_equals( $grant['challenge'], self::base64url( hash( 'sha256', $verifier, true ) ) )
		) {
			return $refused;
		}

		// A code that comes back a second time may have been stolen: whatever
		// the first use gave out stops working.
		if ( ! self::claim( (int) $row['id'] ) ) {
			self::delete_where( 'family', $row['family'] );
			return $refused;
		}

		if ( (int) $row['expires_at'] < time() || ! user_can( (int) $grant['user_id'], 'manage_options' ) ) {
			return $refused;
		}

		$connection_id = self::connect( $grant );

		if ( ! $connection_id ) {
			return new \WP_Error( 'server_error', 'The connection could not be saved.' );
		}

		$tokens = self::issue( $connection_id, $row['family'] );

		// The same code arrived again while we were working and cancelled this
		// sign-in: take back what was just made.
		if ( ! self::find( 'code', $params['code'] ) ) {
			self::delete_where( 'family', $row['family'] );
			return $refused;
		}

		return $tokens;
	}

	/**
	 * Exchange a refresh token for new tokens.
	 *
	 * @param array<string, string> $params Token request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function refresh( array $params ): array|\WP_Error {
		$refused    = new \WP_Error( 'invalid_grant', 'The refresh token is not valid any more. Sign in again.' );
		$row        = self::find( 'refresh', $params['refresh_token'] ?? '' );
		$connection = $row ? self::connection( (int) $row['connection_id'] ) : null;

		if ( ! $connection || (int) $row['expires_at'] < time() || ! hash_equals( $connection['client_id'], hash( 'sha256', $params['client_id'] ?? '' ) ) ) {
			return $refused;
		}

		// An old refresh token that turns up later was copied: end this sign-in.
		if ( ! self::claim( (int) $row['id'] ) && self::used_at( (int) $row['id'] ) < time() - self::REFRESH_GRACE ) {
			self::delete_where( 'family', $row['family'] );
			return $refused;
		}

		return self::issue( (int) $connection['id'], $row['family'] );
	}

	/**
	 * End a sign-in when the app asks for it (RFC 7009).
	 *
	 * @param string $token Access or refresh token.
	 * @return void
	 */
	public static function revoke( string $token ): void {
		$row = self::find( 'refresh', $token ) ?? self::find( 'access', $token );

		if ( $row ) {
			self::delete_where( 'family', $row['family'] );
			self::close_idle( (int) $row['connection_id'] );
		}
	}

	/**
	 * Find the connection behind an access token.
	 *
	 * @param string $raw_token Bearer token.
	 * @return array<string, mixed>|null Row of mysitehand_tokens.
	 */
	public static function find_connection( string $raw_token ): ?array {
		if ( ! str_starts_with( $raw_token, self::ACCESS_PREFIX ) ) {
			return null;
		}

		$row = self::find( 'access', $raw_token );

		if ( ! $row || (int) $row['expires_at'] < time() ) {
			return null;
		}

		return self::connection( (int) $row['connection_id'] );
	}

	/**
	 * Forget everything an app holds.
	 *
	 * @param int $connection_id Row ID in mysitehand_tokens.
	 * @return void
	 */
	public static function forget( int $connection_id ): void {
		self::delete_where( 'connection_id', $connection_id );
	}

	/**
	 * Forget every sign-in.
	 *
	 * @return void
	 */
	public static function forget_all(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DELETE FROM {$wpdb->prefix}mysitehand_signin" );
	}

	/**
	 * Daily clean-up: old rows go, and apps that let their sign-in lapse are
	 * no longer listed as connected.
	 *
	 * @return void
	 */
	public static function cleanup(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}mysitehand_signin WHERE expires_at < %d", time() - DAY_IN_SECONDS ) );
		self::close_idle();
	}

	// ------------------------------------------------------------------
	// Storage
	// ------------------------------------------------------------------

	/**
	 * Save the app as connected, or update it when the owner allowed it before.
	 *
	 * @param array<string, mixed> $grant Stored grant.
	 * @return int Connection ID, 0 on failure.
	 */
	private static function connect( array $grant ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'mysitehand_tokens';
		$level = Access_Levels::is_valid( $grant['level'] ) ? $grant['level'] : Access_Levels::LOOK;
		$data  = [
			'label'        => $grant['name'],
			'abilities'    => (string) wp_json_encode( Access_Levels::stored_abilities( $level ) ),
			'access_level' => $level,
			'client_host'  => $grant['host'],
		];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$known = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}mysitehand_tokens WHERE source = 'signin' AND is_active = 1 AND client_id = %s AND user_id = %d ORDER BY id DESC LIMIT 1", $grant['client_id'], $grant['user_id'] ) );

		if ( $known ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return false !== $wpdb->update( $table, $data, [ 'id' => $known ] ) ? $known : 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$saved = $wpdb->insert(
			$table,
			$data + [
				// The column must be unique and filled. Nobody ever sees this value.
				'token_hash' => hash( 'sha256', random_bytes( 32 ) ),
				'user_id'    => (int) $grant['user_id'],
				'source'     => 'signin',
				'client_id'  => $grant['client_id'],
				'is_active'  => 1,
				'created_at' => current_time( 'mysql' ),
			]
		);

		return $saved ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Give out an access token and a refresh token.
	 *
	 * @param int    $connection_id Connection.
	 * @param string $family        All tokens that come from one consent.
	 * @return array<string, mixed>
	 */
	private static function issue( int $connection_id, string $family ): array {
		return [
			'access_token'  => self::store( 'access', self::ACCESS_PREFIX, self::ACCESS_TTL, $connection_id, $family ),
			'token_type'    => 'Bearer',
			'expires_in'    => self::ACCESS_TTL,
			'refresh_token' => self::store( 'refresh', 'msh_rt_', self::REFRESH_TTL, $connection_id, $family ),
			'scope'         => 'offline_access',
		];
	}

	/**
	 * Create a secret and store its hash.
	 *
	 * @param string               $kind          'code', 'access' or 'refresh'.
	 * @param string               $prefix        Readable start of the secret.
	 * @param int                  $ttl           Seconds it works.
	 * @param int                  $connection_id Connection, 0 for a code.
	 * @param string               $family        Family.
	 * @param array<string, mixed> $data          Extra data.
	 * @return string The secret.
	 */
	private static function store( string $kind, string $prefix, int $ttl, int $connection_id, string $family, array $data = [] ): string {
		global $wpdb;

		$secret = $prefix . bin2hex( random_bytes( 32 ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'mysitehand_signin',
			[
				'kind'          => $kind,
				'token_hash'    => hash( 'sha256', $secret ),
				'connection_id' => $connection_id,
				'family'        => $family,
				'data'          => (string) wp_json_encode( $data ),
				'expires_at'    => time() + $ttl,
				'used_at'       => 0,
			],
			[ '%s', '%s', '%d', '%s', '%s', '%d', '%d' ]
		);

		return $secret;
	}

	/**
	 * Look up a stored secret.
	 *
	 * @param string $kind   Kind.
	 * @param string $secret Secret.
	 * @return array<string, mixed>|null
	 */
	private static function find( string $kind, string $secret ): ?array {
		global $wpdb;

		if ( '' === $secret ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mysitehand_signin WHERE token_hash = %s AND kind = %s", hash( 'sha256', $secret ), $kind ), ARRAY_A );
	}

	/**
	 * Mark a secret as used. One statement, so two requests cannot both win.
	 *
	 * @param int $id Row ID.
	 * @return bool True for the first use.
	 */
	private static function claim( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}mysitehand_signin SET used_at = %d WHERE id = %d AND used_at = 0", time(), $id ) );
	}

	/**
	 * When a secret was first used.
	 *
	 * @param int $id Row ID.
	 * @return int Unix time, 0 when the row is gone.
	 */
	private static function used_at( int $id ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT used_at FROM {$wpdb->prefix}mysitehand_signin WHERE id = %d", $id ) );
	}

	/**
	 * Delete rows by family or connection.
	 *
	 * @param string     $column 'family' or 'connection_id'.
	 * @param string|int $value  Value.
	 * @return void
	 */
	private static function delete_where( string $column, string|int $value ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->prefix . 'mysitehand_signin', [ $column => $value ] );
	}

	/**
	 * An active connection whose WordPress user still exists.
	 *
	 * @param int $id Connection ID.
	 * @return array<string, mixed>|null
	 */
	private static function connection( int $id ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}mysitehand_tokens WHERE id = %d AND is_active = 1 AND source = 'signin'", $id ), ARRAY_A );

		return $row && get_userdata( (int) $row['user_id'] ) ? $row : null;
	}

	/**
	 * Mark signed-in apps without a working refresh token as disconnected.
	 *
	 * @param int $only One connection, or 0 for all.
	 * @return void
	 */
	private static function close_idle( int $only = 0 ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}mysitehand_tokens t SET t.is_active = 0
				WHERE t.source = 'signin' AND t.is_active = 1 AND ( %d = 0 OR t.id = %d )
				AND NOT EXISTS ( SELECT 1 FROM {$wpdb->prefix}mysitehand_signin s WHERE s.connection_id = t.id AND s.kind = 'refresh' AND s.expires_at >= %d )",
				$only,
				$only,
				time()
			)
		);
	}

	/**
	 * Signature of a client ID.
	 *
	 * @param string $payload Payload.
	 * @return string
	 */
	private static function sign( string $payload ): string {
		$secret = get_option( 'mysitehand_signin_secret' );

		if ( ! is_string( $secret ) || strlen( $secret ) < 64 ) {
			$secret = bin2hex( random_bytes( 32 ) );
			update_option( 'mysitehand_signin_secret', $secret, false );
		}

		return self::base64url( hash_hmac( 'sha256', $payload, $secret, true ) );
	}

	/**
	 * URL-safe base64 without padding.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function base64url( string $value ): string {
		return rtrim( strtr( base64_encode( $value ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Format required by OAuth.
	}
}
