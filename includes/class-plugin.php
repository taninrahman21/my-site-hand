<?php
/**
 * Core plugin singleton.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

use MySiteHand\Admin\Admin;
use MySiteHand\Modules\Module_Content;
use MySiteHand\Modules\Module_Seo;
use MySiteHand\Modules\Module_Woocommerce;
use MySiteHand\Modules\Module_Diagnostics;
use MySiteHand\Modules\Module_Media;
use MySiteHand\Modules\Module_Users;
use MySiteHand\Modules\Module_Site_Builder;

/**
 * Plugin class.
 *
 * Core singleton that bootstraps the entire plugin: initializes registries,
 * modules, MCP server, auth, rate limiter, audit logger, and admin UI.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Registered module instances.
	 *
	 * @var array<string, \MySiteHand\Modules\Module_Base>
	 */
	private array $modules = [];

	/**
	 * Abilities registry instance.
	 *
	 * @var Abilities_Registry|null
	 */
	private ?Abilities_Registry $abilities_registry = null;

	/**
	 * Auth manager instance.
	 *
	 * @var Auth_Manager|null
	 */
	private ?Auth_Manager $auth_manager = null;

	/**
	 * Rate limiter instance.
	 *
	 * @var Rate_Limiter|null
	 */
	private ?Rate_Limiter $rate_limiter = null;

	/**
	 * Audit logger instance.
	 *
	 * @var Audit_Logger|null
	 */
	private ?Audit_Logger $audit_logger = null;

	/**
	 * Cache manager instance.
	 *
	 * @var Cache_Manager|null
	 */
	private ?Cache_Manager $cache_manager = null;

	/**
	 * MCP server instance.
	 *
	 * @var MCP_Server|null
	 */
	private ?MCP_Server $mcp_server = null;

	/**
	 * Site Health scanner instance.
	 *
	 * @var Site_Health_Scanner|null
	 */
	private ?Site_Health_Scanner $site_health_scanner = null;

	/**
	 * What changes replaced, and how to put it back.
	 *
	 * @var Way_Back|null
	 */
	private ?Way_Back $way_back = null;

	/**
	 * Scheduled health report instance.
	 *
	 * @var Health_Reporter|null
	 */
	private ?Health_Reporter $health_reporter = null;

	/**
	 * Optional AI provider layer. Inert until a key is stored.
	 *
	 * @var AI_Manager|null
	 */
	private ?AI_Manager $ai_manager = null;

	/**
	 * Site builder service.
	 *
	 * @var Site_Builder|null
	 */
	private ?Site_Builder $site_builder = null;

	/**
	 * Live preview of staged builds.
	 *
	 * @var Site_Preview|null
	 */
	private ?Site_Preview $site_preview = null;

	/**
	 * Apply and undo for staged builds.
	 *
	 * @var Site_Applier|null
	 */
	private ?Site_Applier $site_applier = null;

	/**
	 * Private constructor — use get_instance().
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot the plugin.
	 *
	 * Called on plugins_loaded hook.
	 *
	 * @return void
	 */
	public function boot(): void {
		$this->init_services();
		$this->init_modules();
		// On init, right after the translations: their names are translated text.
		add_action( 'init', [ $this, 'register_abilities' ], 1 );
		$this->register_health_checks();
		$this->boot_mcp_server();
		$this->register_cron_callbacks();
		$this->register_cli_commands();

		if ( is_admin() ) {
			$this->boot_admin();
		}

		$this->boot_ajax_handlers();

		// Allow third-party plugins to hook in after everything is loaded.
		do_action( 'my_site_hand_loaded' );
	}

	/**
	 * Initialize core services.
	 */
	private function init_services(): void {
		$this->abilities_registry = new Abilities_Registry();
		$this->auth_manager       = new Auth_Manager();
		$this->rate_limiter       = new Rate_Limiter();
		$this->audit_logger       = new Audit_Logger();
		$this->cache_manager      = new Cache_Manager();

		$this->site_health_scanner = new Site_Health_Scanner( $this->cache_manager );
		$this->way_back            = new Way_Back( $this->site_health_scanner );
		$this->way_back->init();
		$this->health_reporter     = new Health_Reporter( $this->site_health_scanner );
		$this->health_reporter->init();

		// Constructing this makes no request and reads no option; with no key
		// stored it never does anything at all.
		$this->ai_manager = new AI_Manager();

		// Reads bundled packages and the user's own staged build only.
		$this->site_builder = new Site_Builder();
		add_action( 'init', [ Staged_Sites::class, 'register_post_type' ] );

		// Inert unless the request carries a preview token.
		$this->site_preview = new Site_Preview( $this->site_builder );
		$this->site_preview->init();

		$this->site_applier = new Site_Applier( $this->site_builder );
		( new Site_Edit_Links( $this->site_applier ) )->init();
		( new Contact_Form() )->init();

		// Make services accessible globally via plugin instance.
		Error_Handler::init();
	}

	/**
	 * Initialize and boot all enabled modules.
	 *
	 * @return void
	 */
	private function init_modules(): void {
		$all_modules = [
			'content'     => Module_Content::class,
			'seo'         => Module_Seo::class,
			'diagnostics' => Module_Diagnostics::class,
			'media'       => Module_Media::class,
			'users'       => Module_Users::class,
			// Added in 1.4.0. Works with no AI key: MCP clients bring their own.
			'site-builder' => Module_Site_Builder::class,
		];

		// Only add WooCommerce module if WooCommerce is active.
		if ( class_exists( 'WooCommerce' ) ) {
			$all_modules['woocommerce'] = Module_Woocommerce::class;
		}

		// Allow third-party filtering of the module list.
		$all_modules = apply_filters( 'my_site_hand_modules', $all_modules );

		foreach ( $all_modules as $name => $class ) {
			if ( class_exists( $class ) ) {
				$module                  = new $class( $this->abilities_registry );
				$this->modules[ $name ]  = $module;
			}
		}
	}

	/**
	 * Boot all modules (registers their abilities).
	 *
	 * @return void
	 */
	public function register_abilities(): void {
		foreach ( $this->modules as $module ) {
			$module->boot();
		}

		do_action( 'my_site_hand_abilities_registered' );
	}

	/**
	 * Register the Site Health checks shipped with the plugin.
	 *
	 * Checks are contributed through a filter rather than hard-coded into the
	 * scanner, so add-ons can register their own without touching core code.
	 *
	 * @return void
	 */
	private function register_health_checks(): void {
		add_filter( 'my_site_hand_health_checks', [ $this, 'register_default_health_checks' ], 10 );
	}

	/**
	 * Filter callback: append the default checks, in display order.
	 *
	 * @param array<int, \MySiteHand\Health_Check_Base> $checks Registered checks.
	 * @return array<int, \MySiteHand\Health_Check_Base>
	 */
	public function register_default_health_checks( array $checks ): array {
		$checks[] = new Check_Broken_Links( $this->cache_manager );
		$checks[] = new Check_Missing_Alt_Text();
		$checks[] = new Check_Missing_Meta_Description();
		$checks[] = new Check_Large_Media();
		$checks[] = new Check_Orphan_Media( $this->cache_manager );
		$checks[] = new Check_Site_Status();

		// Added in 1.2.0. Appended rather than interleaved: check order is
		// display order, and shuffling the rows a user already knows would
		// make the report harder to read, not easier.
		$checks[] = new Check_Missing_Image_Dimensions();
		$checks[] = new Check_Missing_Lazy_Loading();
		$checks[] = new Check_Exposed_Files( $this->cache_manager );
		$checks[] = new Check_Xmlrpc( $this->cache_manager );
		$checks[] = new Check_Thin_Content();
		$checks[] = new Check_Accessibility_Basics();

		return $checks;
	}

	/**
	 * Boot the MCP server and REST API.
	 *
	 * @return void
	 */
	private function boot_mcp_server(): void {
		$this->mcp_server = new MCP_Server(
			$this->abilities_registry,
			$this->auth_manager,
			$this->rate_limiter,
			$this->audit_logger
		);

		// Register REST routes.
		add_action( 'rest_api_init', [ $this->mcp_server, 'register_routes' ] );

		// Register our custom REST controller.
		$rest_controller = new \MySiteHand\Api\Rest_Controller(
			$this->abilities_registry,
			$this->auth_manager,
			$this->rate_limiter,
			$this->audit_logger,
			$this->cache_manager
		);
		add_action( 'rest_api_init', [ $rest_controller, 'register_routes' ] );

		$builder_controller = new \MySiteHand\Api\Site_Builder_Controller( $this->audit_logger );
		add_action( 'rest_api_init', [ $builder_controller, 'register_routes' ] );

		$sign_in_controller = new \MySiteHand\Api\Sign_In_Controller();
		$sign_in_controller->init();
	}

	/**
	 * Register WP-CLI commands. Does nothing outside WP-CLI.
	 *
	 * @return void
	 */
	private function register_cli_commands(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'my-site-hand', Site_Builder_CLI::class );
		}
	}

	/**
	 * Boot the admin interface.
	 *
	 * @return void
	 */
	private function boot_admin(): void {
		$admin = new Admin(
			$this->abilities_registry,
			$this->auth_manager,
			$this->audit_logger
		);
		$admin->init();

		$review_prompt = new Review_Prompt( $this->site_health_scanner );
		$review_prompt->init();

		$core_site_health = new Core_Site_Health( $this->site_health_scanner );
		$core_site_health->init();
	}

	/**
	 * Register AJAX action handlers for admin UI operations.
	 *
	 * Handles danger zone actions and single-option saves from the settings page.
	 *
	 * @return void
	 */
	private function boot_ajax_handlers(): void {
		add_action( 'wp_ajax_my_site_hand_danger_action', [ $this, 'ajax_danger_action' ] );
		add_action( 'wp_ajax_my_site_hand_save_option', [ $this, 'ajax_save_option' ] );
		add_action( 'wp_ajax_my_site_hand_toggle_ability', [ $this, 'ajax_toggle_ability' ] );
		add_action( 'wp_ajax_my_site_hand_toggle_module', [ $this, 'ajax_toggle_module' ] );
		add_action( 'wp_ajax_my_site_hand_fix_action', [ $this, 'ajax_fix_action' ] );
		add_action( 'wp_ajax_my_site_hand_ai_test_connection', [ $this, 'ajax_ai_test_connection' ] );
	}

	/**
	 * AJAX: Toggle a module in the enabled_modules list.
	 *
	 * @return void
	 */
	public function ajax_toggle_module(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$module_slug = sanitize_key( wp_unslash( $_POST['module_slug'] ?? '' ) );
		$is_enabled  = rest_sanitize_boolean( wp_unslash( $_POST['is_enabled'] ?? '0' ) );

		if ( empty( $module_slug ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing module slug.', 'my-site-hand' ) ], 400 );
		}

		$enabled = (array) get_option( 'mysitehand_enabled_modules', [] );

		if ( $is_enabled ) {
			if ( ! in_array( $module_slug, $enabled, true ) ) {
				$enabled[] = $module_slug;
			}
		} else {
			$enabled = array_diff( $enabled, [ $module_slug ] );
		}

		update_option( 'mysitehand_enabled_modules', array_values( array_unique( $enabled ) ) );

		wp_send_json_success( [ 'saved' => true, 'is_enabled' => $is_enabled ] );
	}

	/**
	 * AJAX: Toggle an individual ability (enable/disable).
	 *
	 * @return void
	 */
	public function ajax_toggle_ability(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$ability_name = sanitize_text_field( wp_unslash( $_POST['ability_name'] ?? '' ) );
		$is_enabled   = rest_sanitize_boolean( wp_unslash( $_POST['is_enabled'] ?? '0' ) );

		if ( empty( $ability_name ) ) {
			wp_send_json_error( [ 'message' => __( 'Missing ability name.', 'my-site-hand' ) ], 400 );
		}

		$disabled = (array) get_option( 'mysitehand_disabled_abilities', [] );

		if ( $is_enabled ) {
			// Remove from disabled list.
			$disabled = array_diff( $disabled, [ $ability_name ] );
		} else {
			// Add to disabled list.
			if ( ! in_array( $ability_name, $disabled, true ) ) {
				$disabled[] = $ability_name;
			}
		}

		update_option( 'mysitehand_disabled_abilities', array_values( array_unique( $disabled ) ) );

		wp_send_json_success( [ 'saved' => true, 'is_enabled' => $is_enabled ] );
	}

	/**
	 * AJAX: Execute a danger-zone action.
	 *
	 * @return void
	 */
	public function ajax_danger_action(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['danger_action'] ?? '' ) );

		switch ( $action ) {
			case 'delete_tokens':
				$count = $this->auth_manager->delete_all_tokens();
				wp_send_json_success( [
					'message' => sprintf(
						/* translators: %d: number of tokens deleted */
						__( 'Deleted %d tokens.', 'my-site-hand' ),
						$count
					),
				] );
				break;

			case 'delete_logs':
				$count = $this->audit_logger->delete_all_logs();
				wp_send_json_success( [
					'message' => sprintf(
						/* translators: %d: number of log entries deleted */
						__( 'Deleted %d log entries.', 'my-site-hand' ),
						$count
					),
				] );
				break;

			case 'reset_all':
				// Delete all plugin options.
				global $wpdb;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'mysitehand_%'" );

				// Clear logs and tokens.
				$this->audit_logger->delete_all_logs();
				$this->auth_manager->delete_all_tokens();

				wp_send_json_success( [
					'message' => __( 'All plugin data has been reset to defaults.', 'my-site-hand' ),
				] );
				break;

			default:
				wp_send_json_error( [ 'message' => __( 'Unknown action.', 'my-site-hand' ) ], 400 );
		}
	}

	public function ajax_save_option(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$allowed = [
			'mysitehand_enabled',
			'mysitehand_delete_data_on_uninstall',
			'mysitehand_display_name',
			'mysitehand_hourly_limit',
			'mysitehand_daily_limit',
			'mysitehand_cache_ttl',
			'mysitehand_log_retention_days',
			'mysitehand_log_level',
			'mysitehand_trust_proxy',
			'mysitehand_allow_query_token',
			'mysitehand_weekly_report_enabled',
			'mysitehand_weekly_report_email',
			'mysitehand_report_frequency',
			AI_Manager::OPTION_PROVIDER,
			AI_Manager::OPTION_API_KEY,
			AI_Manager::OPTION_MODEL,
			AI_Manager::OPTION_DAILY_CAP,
		];

		$option_name = sanitize_key( wp_unslash( $_POST['option_name'] ?? '' ) );

		if ( ! in_array( $option_name, $allowed, true ) ) {
			wp_send_json_error( [ 'message' => __( 'Option not allowed via AJAX.', 'my-site-hand' ) ], 400 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below based on option type.
		$option_value = wp_unslash( $_POST['option_value'] ?? '' );

		// Sanitize based on option type.
		if ( in_array( $option_name, [ 'mysitehand_enabled', 'mysitehand_delete_data_on_uninstall', 'mysitehand_trust_proxy', 'mysitehand_allow_query_token', 'mysitehand_weekly_report_enabled' ], true ) ) {
			$option_value = rest_sanitize_boolean( $option_value );
		} elseif ( in_array( $option_name, [ 'mysitehand_hourly_limit', 'mysitehand_daily_limit', 'mysitehand_cache_ttl', 'mysitehand_log_retention_days' ], true ) ) {
			$option_value = absint( $option_value );
		} elseif ( 'mysitehand_display_name' === $option_name ) {
			$option_value = sanitize_text_field( $option_value );
		} elseif ( 'mysitehand_weekly_report_email' === $option_name ) {
			$option_value = sanitize_email( $option_value );

			if ( ! is_email( $option_value ) ) {
				wp_send_json_error( [ 'message' => __( 'That is not a valid email address.', 'my-site-hand' ) ], 400 );
			}
		} elseif ( 'mysitehand_report_frequency' === $option_name ) {
			$option_value = in_array( $option_value, [ 'weekly', 'monthly', 'never' ], true ) ? $option_value : 'weekly';
		} elseif ( AI_Manager::OPTION_PROVIDER === $option_name ) {
			$option_value = array_key_exists( $option_value, $this->ai_manager->get_providers() ) ? $option_value : '';
		} elseif ( AI_Manager::OPTION_API_KEY === $option_name ) {
			$option_value = AI_Manager::sanitize_api_key( (string) $option_value );

			// The rejected value is not echoed back, not even in part.
			if ( null === $option_value ) {
				wp_send_json_error( [ 'message' => __( 'That does not look like an API key. Paste it again, without spaces or quotes.', 'my-site-hand' ) ], 400 );
			}

			update_option( $option_name, $option_value, false );

			// The browser gets the masked form back so it can show what is
			// stored, and never the key itself.
			wp_send_json_success(
				[
					'saved'  => true,
					'masked' => AI_Manager::mask_key( $option_value ),
				]
			);
		} elseif ( AI_Manager::OPTION_MODEL === $option_name ) {
			$option_value = sanitize_text_field( $option_value );
			$provider     = $this->ai_manager->get_active_provider();

			if ( null === $provider || ! array_key_exists( $option_value, $provider->get_models() ) ) {
				wp_send_json_error( [ 'message' => __( 'That model is not offered by the selected provider.', 'my-site-hand' ) ], 400 );
			}
		} elseif ( AI_Manager::OPTION_DAILY_CAP === $option_name ) {
			$option_value = round( max( 0, min( 1000, (float) $option_value ) ), 2 );
		} elseif ( 'mysitehand_log_level' === $option_name ) {
			$option_value = in_array( $option_value, [ 'all', 'errors-only', 'none' ], true ) ? $option_value : 'all';
		} else {
			$option_value = sanitize_text_field( $option_value );
		}

		// WordPress does not store "off" for an option that was never stored,
		// and reports are on until somebody says otherwise.
		if ( 'mysitehand_weekly_report_enabled' === $option_name ) {
			add_option( $option_name, true );
		}

		update_option( $option_name, $option_value );

		wp_send_json_success( [ 'saved' => true ] );
	}

	/**
	 * AJAX: Run a system fix action.
	 *
	 * @return void
	 */
	public function ajax_fix_action(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$action = sanitize_key( wp_unslash( $_POST['fix_action'] ?? '' ) );

		switch ( $action ) {
			case 'repair_tables':
				Installer::activate(); // Re-run activation logic to fix tables.
				wp_send_json_success( [ 'message' => __( 'Database tables verified and repaired.', 'my-site-hand' ) ] );
				break;
			default:
				wp_send_json_error( [ 'message' => __( 'Unknown fix action.', 'my-site-hand' ) ], 400 );
		}
	}

	/**
	 * AJAX: test the stored AI key against the selected provider.
	 *
	 * Tests the key already saved rather than one sent from the browser, so
	 * the key never has to travel back to the page to be tested.
	 *
	 * @return void
	 */
	public function ajax_ai_test_connection(): void {
		check_ajax_referer( 'my_site_hand_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'my-site-hand' ) ], 403 );
		}

		$result = $this->ai_manager->test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ], 400 );
		}

		wp_send_json_success( [ 'message' => __( 'Connected. Your key works.', 'my-site-hand' ) ] );
	}

	/**
	 * Register WP-Cron callbacks.
	 *
	 * @return void
	 */
	private function register_cron_callbacks(): void {
		add_action( 'my_site_hand_cleanup_logs', [ $this->audit_logger, 'cleanup_old_logs' ] );
		add_action( 'my_site_hand_cleanup_expired_tokens', [ $this->auth_manager, 'delete_expired_tokens' ] );
		add_action( 'my_site_hand_cleanup_expired_tokens', [ Sign_In::class, 'cleanup' ] );
		add_action( 'my_site_hand_cleanup_logs', [ $this->site_health_scanner, 'prune_history' ] );

		// Expired share links ride the existing daily cleanup rather than
		// getting a cron event of their own.
		add_action( 'my_site_hand_cleanup_logs', [ new Shared_Reports(), 'purge_expired' ] );

		// Staged builds older than a week ride the same daily event.
		add_action( 'my_site_hand_cleanup_logs', [ $this->site_builder->staged(), 'cleanup' ] );
	}

	/**
	 * Get a registered module instance by name.
	 *
	 * @param string $name Module name (e.g. 'content', 'seo').
	 * @return \MySiteHand\Modules\Module_Base|null
	 */
	public function get_module( string $name ): ?\MySiteHand\Modules\Module_Base {
		return $this->modules[ $name ] ?? null;
	}

	/**
	 * Get list of enabled module names from options.
	 *
	 * @return array<string>
	 */
	public function get_enabled_modules(): array {
		return (array) get_option( 'mysitehand_enabled_modules', [ 'content', 'seo', 'diagnostics', 'media', 'users' ] );
	}

	/**
	 * Get the abilities registry.
	 *
	 * @return Abilities_Registry
	 */
	public function get_abilities_registry(): Abilities_Registry {
		return $this->abilities_registry;
	}

	/**
	 * Get the auth manager.
	 *
	 * @return Auth_Manager
	 */
	public function get_auth_manager(): Auth_Manager {
		return $this->auth_manager;
	}

	/**
	 * Get the keeper of what changes replaced.
	 *
	 * @return Way_Back
	 */
	public function get_way_back(): Way_Back {
		return $this->way_back;
	}

	/**
	 * Get the audit logger.
	 *
	 * @return Audit_Logger
	 */
	public function get_audit_logger(): Audit_Logger {
		return $this->audit_logger;
	}

	/**
	 * Get the cache manager.
	 *
	 * @return Cache_Manager
	 */
	public function get_cache_manager(): Cache_Manager {
		return $this->cache_manager;
	}

	/**
	 * Get the rate limiter.
	 *
	 * @return Rate_Limiter
	 */
	public function get_rate_limiter(): Rate_Limiter {
		return $this->rate_limiter;
	}

	/**
	 * Get the Site Health scanner.
	 *
	 * @return Site_Health_Scanner
	 */
	public function get_site_health_scanner(): Site_Health_Scanner {
		return $this->site_health_scanner;
	}

	/**
	 * Get the scheduled health reporter.
	 *
	 * @return Health_Reporter
	 */
	public function get_health_reporter(): Health_Reporter {
		return $this->health_reporter;
	}

	/**
	 * Get the AI manager.
	 *
	 * @return AI_Manager
	 */
	public function get_ai_manager(): AI_Manager {
		return $this->ai_manager;
	}

	/**
	 * Get the site builder service.
	 *
	 * @return Site_Builder
	 */
	public function get_site_builder(): Site_Builder {
		return $this->site_builder;
	}

	/**
	 * Get the site preview service.
	 *
	 * @return Site_Preview
	 */
	public function get_site_preview(): Site_Preview {
		return $this->site_preview;
	}

	/**
	 * Get the apply and undo service.
	 *
	 * @return Site_Applier
	 */
	public function get_site_applier(): Site_Applier {
		return $this->site_applier;
	}

	/**
	 * Get all registered module instances.
	 *
	 * @return array<string, \MySiteHand\Modules\Module_Base>
	 */
	public function get_modules(): array {
		return $this->modules;
	}
}




