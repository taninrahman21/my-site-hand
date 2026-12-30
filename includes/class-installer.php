<?php
/**
 * Plugin installer — creates DB tables, default options, and schedules cron.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Installer class.
 *
 * Handles plugin activation: creates custom DB tables, sets default options,
 * and schedules WP-Cron events.
 */
class Installer {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::create_tables();
		self::set_default_options();
		self::schedule_cron();
		flush_rewrite_rules();
		update_option( 'mysitehand_db_version', MYSITEHAND_DB_VERSION );
		update_option( 'my_site_hand_do_activation_redirect', true );

		// Offer "Build a site" or "Check my site" once, next to the first scan.
		update_option( 'mysitehand_show_welcome', true );
	}

	/**
	 * Create custom database tables using dbDelta().
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Table: mysitehand_tokens.
		$table_tokens = $wpdb->prefix . 'mysitehand_tokens';
		$sql_tokens   = "CREATE TABLE {$table_tokens} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			token_hash VARCHAR(64) NOT NULL,
			label VARCHAR(255) NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			abilities LONGTEXT NOT NULL,
			access_level VARCHAR(20) NOT NULL DEFAULT '',
			source VARCHAR(20) NOT NULL DEFAULT 'key',
			client_id CHAR(64) NOT NULL DEFAULT '',
			client_host VARCHAR(255) NOT NULL DEFAULT '',
			allowed_ips VARCHAR(500) DEFAULT NULL,
			expires_at DATETIME DEFAULT NULL,
			last_used DATETIME DEFAULT NULL,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY token_hash (token_hash),
			KEY user_id (user_id)
		) {$charset_collate};";

		dbDelta( $sql_tokens );

		// Table: mysitehand_signin.
		// Codes and tokens of apps that signed in instead of using a key.
		// Hashes only; expired rows go with the daily clean-up.
		$table_signin = $wpdb->prefix . 'mysitehand_signin';
		$sql_signin   = "CREATE TABLE {$table_signin} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			kind VARCHAR(10) NOT NULL,
			token_hash CHAR(64) NOT NULL,
			connection_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			family CHAR(32) NOT NULL,
			data TEXT NOT NULL,
			expires_at INT(10) UNSIGNED NOT NULL,
			used_at INT(10) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			UNIQUE KEY token_hash (token_hash),
			KEY connection_id (connection_id),
			KEY family (family),
			KEY expires_at (expires_at)
		) {$charset_collate};";

		dbDelta( $sql_signin );

		// Table: mysitehand_audit_log.
		$table_audit = $wpdb->prefix . 'mysitehand_audit_log';
		$sql_audit   = "CREATE TABLE {$table_audit} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			token_id BIGINT(20) UNSIGNED DEFAULT NULL,
			user_id BIGINT(20) UNSIGNED DEFAULT NULL,
			ability_name VARCHAR(255) NOT NULL,
			input_json LONGTEXT NOT NULL,
			result_status VARCHAR(20) NOT NULL,
			result_summary TEXT DEFAULT NULL,
			ip_address VARCHAR(45) NOT NULL,
			user_agent VARCHAR(500) DEFAULT NULL,
			duration_ms INT(11) DEFAULT NULL,
			change_json LONGTEXT DEFAULT NULL,
			executed_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY ability_name (ability_name),
			KEY executed_at (executed_at),
			KEY token_id (token_id)
		) {$charset_collate};";

		dbDelta( $sql_audit );

		// Table: mysitehand_rate_limits.
		$table_rate = $wpdb->prefix . 'mysitehand_rate_limits';
		$sql_rate   = "CREATE TABLE {$table_rate} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			token_id BIGINT(20) UNSIGNED NOT NULL,
			window_key VARCHAR(50) NOT NULL,
			request_count INT(11) NOT NULL DEFAULT 0,
			window_start DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY token_window (token_id, window_key)
		) {$charset_collate};";

		dbDelta( $sql_rate );

		// Table: mysitehand_health_history.
		// Append-only trend data for the Site Health score. Stores per-check
		// counts only — never issue detail, or this table grows forever.
		$table_health = $wpdb->prefix . 'mysitehand_health_history';
		$sql_health   = "CREATE TABLE {$table_health} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			scanned_at DATETIME NOT NULL,
			score TINYINT(3) UNSIGNED NOT NULL,
			summary TEXT NOT NULL,
			PRIMARY KEY (id),
			KEY scanned_at (scanned_at)
		) {$charset_collate};";

		dbDelta( $sql_health );

		// Table: mysitehand_shared_reports.
		// Public, tokenized snapshots of a Site Health report. The raw token is
		// never stored, only its SHA-256 hash — same rule as API tokens. The
		// payload is a REDACTED copy taken when the link was created, so a
		// later rescan cannot change what an already-sent link shows.
		$table_shared = $wpdb->prefix . 'mysitehand_shared_reports';
		$sql_shared   = "CREATE TABLE {$table_shared} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			token_hash CHAR(64) NOT NULL,
			payload LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			expires_at DATETIME NOT NULL,
			view_count INT(10) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY (id),
			UNIQUE KEY token_hash (token_hash),
			KEY expires_at (expires_at)
		) {$charset_collate};";

		dbDelta( $sql_shared );
	}

	/**
	 * Set default plugin options if not already set.
	 *
	 * @return void
	 */
	private static function set_default_options(): void {
		$defaults = [
			'mysitehand_hourly_limit'           => 200,
			'mysitehand_daily_limit'            => 2000,
			'mysitehand_log_retention_days'     => 30,
			'mysitehand_enabled_modules'        => [ 'content', 'seo', 'diagnostics', 'media', 'users', 'site-builder' ],
			'mysitehand_cache_ttl'              => 3600,
			'mysitehand_enabled'                => true,
			'mysitehand_display_name'           => get_bloginfo( 'name' ) . ' Agent',
			'mysitehand_log_level'              => 'all',
			'mysitehand_delete_data_on_uninstall' => false,
			'mysitehand_allow_query_token'      => false,
			'mysitehand_trust_proxy'            => false,
			// Scheduled checkups. Off until somebody chooses how often in
			// Settings: a checkup requests the links in the content.
			'mysitehand_weekly_report_enabled'  => true,
			'mysitehand_weekly_report_email'    => get_option( 'admin_email' ),
			'mysitehand_report_frequency'       => 'never',
			// Optional AI assistance. Empty provider and key mean "off", and
			// off is the default: nothing AI-related appears until a key is
			// pasted into Settings.
			AI_Manager::OPTION_PROVIDER           => '',
			AI_Manager::OPTION_API_KEY            => '',
			AI_Manager::OPTION_MODEL              => '',
			AI_Manager::OPTION_DAILY_CAP          => AI_Manager::DEFAULT_DAILY_CAP,
		];

		foreach ( $defaults as $option => $value ) {
			if ( false === get_option( $option ) ) {
				update_option( $option, $value );
			}
		}
	}

	/**
	 * Schedule WP-Cron cleanup event.
	 *
	 * @return void
	 */
	private static function schedule_cron(): void {
		if ( ! wp_next_scheduled( 'my_site_hand_cleanup_logs' ) ) {
			wp_schedule_event( time(), 'daily', 'my_site_hand_cleanup_logs' );
		}

		if ( ! wp_next_scheduled( 'my_site_hand_cleanup_expired_tokens' ) ) {
			wp_schedule_event( time(), 'daily', 'my_site_hand_cleanup_expired_tokens' );
		}

		// Scheduled checkup, only where the owner chose one before. The first
		// run is an hour out so it never collides with activation.
		$health_frequency = (string) get_option( 'mysitehand_report_frequency', 'never' );

		if ( in_array( $health_frequency, [ 'weekly', 'monthly' ], true ) && ! wp_next_scheduled( Health_Reporter::CRON_SCAN ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $health_frequency, Health_Reporter::CRON_SCAN );
		}
	}
}




