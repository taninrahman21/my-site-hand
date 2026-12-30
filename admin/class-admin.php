<?php
/**
 * Admin menu registration and page routing.
 *
 * @package MySiteHand
 */

namespace MySiteHand\Admin;

defined('ABSPATH') || exit;

use MySiteHand\Abilities_Registry;
use MySiteHand\Auth_Manager;
use MySiteHand\Audit_Logger;

/**
 * Admin class.
 *
 * Registers the my-site-hand admin menu and sub-pages, enqueues assets,
 * and passes localized data to JavaScript.
 */
class Admin
{

	/**
	 * Admin page hook suffixes.
	 *
	 * @var array<string>
	 */
	private array $page_hooks = [];

	/**
	 * Abilities registry.
	 *
	 * @var Abilities_Registry
	 */
	private Abilities_Registry $registry;

	/**
	 * Auth manager.
	 *
	 * @var Auth_Manager
	 */
	private Auth_Manager $auth;

	/**
	 * Audit logger.
	 *
	 * @var Audit_Logger
	 */
	private Audit_Logger $audit;

	/**
	 * Constructor.
	 *
	 * @param Abilities_Registry $registry Abilities registry.
	 * @param Auth_Manager       $auth     Auth manager.
	 * @param Audit_Logger       $audit    Audit logger.
	 */
	public function __construct(
		Abilities_Registry $registry,
		Auth_Manager $auth,
		Audit_Logger $audit
	) {
		$this->registry = $registry;
		$this->auth = $auth;
		$this->audit = $audit;
	}

	/**
	 * Initialize admin hooks.
	 *
	 * @return void
	 */
	public function init(): void
	{
		add_action('admin_menu', [$this, 'register_menus']);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('admin_init', [$this, 'register_settings']);
		add_action('admin_init', [$this, 'handle_activation_redirect']);
		add_action('admin_enqueue_scripts', [$this, 'style_menu_icon']);
		add_action('admin_page_access_denied', [$this, 'open_opt_in_first']);
		add_filter('submenu_file', [$this, 'collapse_submenu']);
		add_filter('plugin_action_links_' . MYSITEHAND_BASENAME, [$this, 'add_plugin_action_links']);
		add_filter('plugin_row_meta', [$this, 'add_plugin_row_link'], 10, 2);
	}

	/**
	 * Register the admin menu and subpages.
	 *
	 * @return void
	 */
	public function register_menus(): void
	{
		// Versioned like the CSS/JS enqueues, so a released icon change is not
		// served from the browser cache.
		$icon = add_query_arg('ver', MYSITEHAND_VERSION, MYSITEHAND_URL . 'assets/logo.png');

		$waiting = \MySiteHand\Plain_Words::waiting();

		// Main menu page. The number says how many things need the owner.
		$this->page_hooks[] = add_menu_page(
			__('My Site Hand', 'my-site-hand'),
			__('My Site Hand', 'my-site-hand') . ($waiting ? sprintf(
				' <span class="awaiting-mod count-%1$d"><span class="pending-count" aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></span>',
				$waiting,
				esc_html(sprintf(
					/* translators: %d: number of things to do */
					_n('%d thing needs you', '%d things need you', $waiting, 'my-site-hand'),
					$waiting
				))
			) : ''),
			'manage_options',
			'my-site-hand',
			[$this, 'render_dashboard'],
			$icon,
			80
		);

		// The places in the bar at the top of every page.
		$website = $this->add_page('my-site-hand', __('Website', 'my-site-hand'), [$this, 'render_dashboard']);
		$this->add_page('my-site-hand-tokens', __('AI apps', 'my-site-hand'), [$this, 'render_tokens']);
		$this->add_page('my-site-hand-audit', __('History', 'my-site-hand'), [$this, 'render_audit_log']);
		$this->add_page('my-site-hand-settings', __('Settings', 'my-site-hand'), [$this, 'render_settings']);
		$this->add_page('my-site-hand-documentation', __('Help', 'my-site-hand'), [$this, 'render_documentation']);

		$builder = $this->add_page('my-site-hand-builder', __('Website', 'my-site-hand'), [$this, 'render_site_builder']);
		$health  = $this->add_page('my-site-hand-health', __('Checkup', 'my-site-hand'), [$this, 'render_dashboard']);

		add_action('load-' . $website, [$this, 'open_picker_first']);
		add_action('load-' . $builder, [$this, 'open_website']);
		add_action('load-' . $health, [$this, 'open_website']);

		// Reached from inside those places. The addresses never change, so
		// bookmarks and links keep working; collapse_submenu() keeps all of
		// them out of the WordPress menu, which has one entry.
		$this->add_page('my-site-hand-abilities', __('Exact actions', 'my-site-hand'), [$this, 'render_abilities']);
		$this->add_page('my-site-hand-tools', __('Fix a connection', 'my-site-hand'), [$this, 'render_tools']);
		$this->add_page('my-site-hand-feature-request', __('Suggest an idea', 'my-site-hand'), [$this, 'render_feature_request']);
	}

	/**
	 * Register one page under the My Site Hand menu.
	 *
	 * @param string   $slug     Page slug.
	 * @param string   $label    Menu label, also used for the browser title.
	 * @param callable $callback Render callback.
	 * @return string Hook of the page.
	 */
	private function add_page(string $slug, string $label, callable $callback): string
	{
		$hook = (string) add_submenu_page(
			'my-site-hand',
			/* translators: %s: page name */
			sprintf(__('%s - My Site Hand', 'my-site-hand'), $label),
			$label,
			'manage_options',
			$slug,
			$callback
		);

		$this->page_hooks[] = $hook;

		return $hook;
	}

	/**
	 * On the very first visit there is nothing to show yet, so start with the
	 * designs. Anyone with a website, a draft or a checkup skips this.
	 *
	 * @return void
	 */
	public function open_picker_first(): void
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which screen to show.
		if (isset($_GET['msh-autoscan'])
			|| UI::is_asking_to_opt_in()
			|| !current_user_can('manage_options')
			|| !get_option('mysitehand_show_welcome')
			|| get_user_meta(get_current_user_id(), 'mysitehand_welcome_dismissed', true)
		) {
			return;
		}

		$plugin = \MySiteHand\Plugin::get_instance();
		if (null !== $plugin->get_site_health_scanner()->get_latest_report()
			|| $plugin->get_site_applier()->live_summary()
			|| $plugin->get_site_builder()->get_staged(get_current_user_id())
		) {
			return;
		}

		wp_safe_redirect(admin_url('admin.php?page=my-site-hand-builder&view=gallery'));
		exit;
	}

	/**
	 * While Freemius waits for an answer it hides our other pages. A bookmark
	 * to one of them opens the question instead of "you are not allowed".
	 *
	 * @return void
	 */
	public function open_opt_in_first(): void
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which screen to show.
		$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

		if (UI::is_asking_to_opt_in()
			&& current_user_can('manage_options')
			&& in_array($page, array_keys(UI::places() + UI::side_places() + UI::parents()), true)
			&& 'my-site-hand' !== $page
		) {
			wp_safe_redirect(admin_url('admin.php?page=my-site-hand'));
			exit;
		}
	}

	/**
	 * The old Checkup and Website addresses open the Website screen. The
	 * builder keeps its own page only while a design or the editor is open.
	 *
	 * @return void
	 */
	public function open_website(): void
	{
		if (UI::is_asking_to_opt_in()) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks which screen to show.
		if (array_intersect(['view', 'msh-edit', 'msh-undo', 'msh-action'], array_keys($_GET))) {
			return;
		}

		$url = admin_url('admin.php?page=my-site-hand');
		if (isset($_GET['msh-autoscan'])) {
			$url = add_query_arg('msh-autoscan', '1', $url);
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		wp_safe_redirect($url);
		exit;
	}

	/**
	 * Leave the pages out of the WordPress menu: the bar at the top of every
	 * page already has them, and the same list twice only takes space.
	 *
	 * Runs on submenu_file, just before the menu is printed: WordPress has
	 * checked access and built the page title by then, and both need the entry.
	 *
	 * @param string|null $submenu_file Submenu entry to highlight.
	 * @return string|null
	 */
	public function collapse_submenu($submenu_file)
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, to highlight a menu entry.
		$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

		global $submenu;

		$ours = array_keys(UI::places() + UI::side_places() + UI::parents());
		$rest = array_diff(array_column((array) ($submenu['my-site-hand'] ?? []), 2), $ours);

		foreach ($ours as $slug) {
			// WordPress opens the first entry that is left. With Messages in
			// the list, the plugin itself has to stay first.
			if (!$rest || 'my-site-hand' !== $slug) {
				remove_submenu_page('my-site-hand', $slug);
			}
		}

		return in_array($page, $ours, true) ? 'my-site-hand' : $submenu_file;
	}

	/**
	 * Enqueue admin CSS and JS only on my-site-hand pages.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets(string $hook): void
	{
		// Check if we're on a my-site-hand page.
		$is_mysitehand_page = str_contains($hook, 'my-site-hand');

		// Freemius shows its own question in place of our page the first time.
		if (!$is_mysitehand_page || UI::is_asking_to_opt_in()) {
			return;
		}

		// Admin CSS.
		wp_enqueue_style(
			'mysitehand-admin',
			MYSITEHAND_URL . 'assets/css/admin.css',
			[],
			MYSITEHAND_VERSION
		);

		// The look introduced in 1.5.0, on top of the page styles above.
		wp_enqueue_style(
			'mysitehand-shell',
			MYSITEHAND_URL . 'assets/css/admin-shell.css',
			['mysitehand-admin'],
			MYSITEHAND_VERSION
		);

		// The look introduced in 1.6.0: the website itself is the screen.
		wp_enqueue_style(
			'mysitehand-hand',
			MYSITEHAND_URL . 'assets/css/hand.css',
			['mysitehand-shell'],
			MYSITEHAND_VERSION
		);

		// Admin JS.
		wp_enqueue_script(
			'mysitehand-admin',
			MYSITEHAND_URL . 'assets/js/admin.js',
			['wp-i18n'],
			MYSITEHAND_VERSION,
			true
		);

		$this->set_script_translations('mysitehand-admin');

		// AI apps, History, Settings and Help: the small things they do.
		wp_enqueue_script(
			'mysitehand-places',
			MYSITEHAND_URL . 'assets/js/places.js',
			['mysitehand-admin', 'wp-i18n'],
			MYSITEHAND_VERSION,
			true
		);

		$this->set_script_translations('mysitehand-places');

		// Token Manager JS.
		wp_enqueue_script(
			'mysitehand-token-manager',
			MYSITEHAND_URL . 'assets/js/token-manager.js',
			['mysitehand-admin', 'wp-i18n'],
			MYSITEHAND_VERSION,
			true
		);

		$this->set_script_translations('mysitehand-token-manager');

		// Setup commands, on the AI apps page.
		if (str_contains($hook, 'my-site-hand-tokens')) {
			wp_enqueue_script(
				'mysitehand-dashboard-connect',
				MYSITEHAND_URL . 'assets/js/dashboard-connect.js',
				['mysitehand-admin', 'wp-i18n'],
				MYSITEHAND_VERSION,
				true
			);

			$this->set_script_translations('mysitehand-dashboard-connect');
		}

		// The Website screen: the site itself with the checkup beside it.
		if ('toplevel_page_my-site-hand' === $hook) {
			wp_enqueue_script(
				'mysitehand-health-scan',
				MYSITEHAND_URL . 'assets/js/health-scan.js',
				['mysitehand-admin', 'wp-i18n'],
				MYSITEHAND_VERSION,
				true
			);

			$this->set_script_translations('mysitehand-health-scan');

			// Only data now. The strings this script used to receive here are
			// wp.i18n.__() calls inside health-scan.js, so make-pot can see
			// them and a translator only has to render each one once.
			wp_localize_script(
				'mysitehand-health-scan',
				'mysitehandHealth',
				[
					'restUrl' => rest_url('my-site-hand/v1/health/'),
					'nonce' => wp_create_nonce('wp_rest'),
					'weights' => \MySiteHand\Site_Health_Scanner::ISSUE_WEIGHTS,
					'caps' => \MySiteHand\Site_Health_Scanner::CHECK_CAPS,
					'names' => $this->check_names(),
				]
			);

			wp_enqueue_script(
				'mysitehand-website',
				MYSITEHAND_URL . 'assets/js/website.js',
				['mysitehand-health-scan', 'wp-i18n'],
				MYSITEHAND_VERSION,
				true
			);

			$this->set_script_translations('mysitehand-website');

			$this->enqueue_ai_bulk_fix();
		}

		// Site Builder.
		if (str_contains($hook, 'my-site-hand-builder')) {
			$this->enqueue_site_builder();
		}

		// AI Assistance settings.
		if (str_contains($hook, 'my-site-hand-settings')) {
			wp_enqueue_script(
				'mysitehand-ai-settings',
				MYSITEHAND_URL . 'assets/js/ai-settings.js',
				['mysitehand-admin', 'wp-i18n'],
				MYSITEHAND_VERSION,
				true
			);

			$this->set_script_translations('mysitehand-ai-settings');
		}

		// Localized data for JavaScript.
		wp_localize_script(
			'mysitehand-admin',
			'mysitehandAdmin',
			[
				'nonce' => wp_create_nonce('my_site_hand_admin'),
				'restNonce' => wp_create_nonce('wp_rest'),
				'ajaxUrl' => admin_url('admin-ajax.php'),
				'restUrl' => rest_url('my-site-hand/v1/'),
				'mcpEndpoint' => rest_url('my-site-hand/v1/mcp/streamable'),
				'signInUrl' => \MySiteHand\Sign_In::issuer(),
				'signInBlocked' => \MySiteHand\Sign_In::blocked_by(),
				'pluginUrl' => MYSITEHAND_URL,
				'i18n' => [
					'copied' => __('Copied!', 'my-site-hand'),
					'confirmRevoke' => __('Are you sure you want to revoke this token?', 'my-site-hand'),
					'saving' => __('Saving...', 'my-site-hand'),
					'saved' => __('Saved!', 'my-site-hand'),
					'error' => __('An error occurred. Please try again.', 'my-site-hand'),
					'cacheCleared' => __('Cache cleared!', 'my-site-hand'),
				],
			]
		);
	}

	/**
	 * Plain names of the health checks, for the Checkup script.
	 *
	 * @return array<string, string> Check id => name.
	 */
	private function check_names(): array
	{
		$names = [];

		foreach (array_keys(\MySiteHand\Plugin::get_instance()->get_site_health_scanner()->get_checks()) as $id) {
			$names[$id] = \MySiteHand\Plain_Words::name((string) $id);
		}

		return $names;
	}

	/**
	 * Enqueue the Site Builder app and its data.
	 *
	 * @return void
	 */
	private function enqueue_site_builder(): void
	{
		$plugin  = \MySiteHand\Plugin::get_instance();
		$builder = $plugin->get_site_builder();
		$user_id = get_current_user_id();

		// The image fields use the core media library modal.
		wp_enqueue_media();

		wp_enqueue_style(
			'mysitehand-site-builder',
			MYSITEHAND_URL . 'assets/css/site-builder.css',
			['mysitehand-hand'],
			MYSITEHAND_VERSION
		);

		wp_register_script('mysitehand-rich-text', MYSITEHAND_URL . 'assets/js/rich-text.js', [], MYSITEHAND_VERSION, true);
		wp_enqueue_style('mysitehand-page-editor', MYSITEHAND_URL . 'assets/css/page-editor.css', ['mysitehand-site-builder'], MYSITEHAND_VERSION);
		wp_register_script('mysitehand-page-panel', MYSITEHAND_URL . 'assets/js/page-panel.js', ['wp-i18n', 'mysitehand-rich-text'], MYSITEHAND_VERSION, true);
		$this->set_script_translations('mysitehand-page-panel');
		wp_register_script('mysitehand-page-editor', MYSITEHAND_URL . 'assets/js/page-editor.js', ['wp-i18n', 'mysitehand-rich-text', 'mysitehand-page-panel'], MYSITEHAND_VERSION, true);
		$this->set_script_translations('mysitehand-page-editor');
		wp_register_script('mysitehand-site-parts', MYSITEHAND_URL . 'assets/js/site-parts.js', ['wp-i18n'], MYSITEHAND_VERSION, true);
		$this->set_script_translations('mysitehand-site-parts');
		wp_register_script('mysitehand-pick', MYSITEHAND_URL . 'assets/js/pick.js', ['wp-i18n'], MYSITEHAND_VERSION, true);
		$this->set_script_translations('mysitehand-pick');

		wp_enqueue_script(
			'mysitehand-site-builder',
			MYSITEHAND_URL . 'assets/js/site-builder.js',
			['mysitehand-admin', 'wp-i18n', 'mysitehand-rich-text', 'mysitehand-page-editor', 'mysitehand-site-parts', 'mysitehand-pick'],
			MYSITEHAND_VERSION,
			true
		);

		$this->set_script_translations('mysitehand-site-builder');

		wp_localize_script(
			'mysitehand-site-builder',
			'mysitehandBuilder',
			apply_filters(
				'my_site_hand_builder_script_data',
				[
					'restUrl'       => rest_url('my-site-hand/v1/builder/'),
					'nonce'         => wp_create_nonce('wp_rest'),
					'sites'         => $builder->list_sites(),
					'staged'        => $builder->get_staged($user_id),
					'live'          => $plugin->get_site_applier()->live_summary(),
					'isBlockTheme'  => wp_is_block_theme(),
					'themeName'     => wp_get_theme()->get('Name'),
					'canSwitchTheme' => current_user_can('switch_themes'),
					'settingsUrl'   => admin_url('admin.php?page=my-site-hand-settings'),
					'siteName'      => get_bloginfo('name'),
					'homeUrl'       => home_url('/'),
					'lookUrl'       => $plugin->get_site_preview()->look_url(),
					'websiteUrl'    => admin_url('admin.php?page=my-site-hand'),
					'appsUrl'       => admin_url('admin.php?page=my-site-hand-tokens'),
					'isFirst'       => get_option('mysitehand_show_welcome')
						&& !get_user_meta($user_id, 'mysitehand_welcome_dismissed', true)
						&& null === $plugin->get_site_health_scanner()->get_latest_report()
						&& !$plugin->get_site_applier()->live_summary(),
					'imagesUrl'     => MYSITEHAND_URL . 'assets/img/',
					'mediaUrl'      => rest_url('wp/v2/media'),
					'pagesUrl'      => admin_url('edit.php?post_type=page'),
					'siteEditorUrl' => admin_url('site-editor.php'),
					'icons'         => \MySiteHand\Section_Elements::icons(),
					'ai'            => $this->site_builder_ai_data($plugin->get_ai_manager()),
				]
			)
		);
	}

	/**
	 * What the Site Builder editor needs to know about AI. Never the key.
	 *
	 * @param \MySiteHand\AI_Manager $ai AI manager.
	 * @return array<string, mixed>|null Null when no key is set.
	 */
	private function site_builder_ai_data(\MySiteHand\AI_Manager $ai): ?array
	{
		if (!$ai->is_configured()) {
			return null;
		}

		$provider = $ai->get_active_provider();

		return [
			'provider'   => null !== $provider ? $provider->get_label() : '',
			'model'      => $ai->get_model(),
			'todaySpend' => $ai->get_usage('today')['cost'],
			'dailyCap'   => $ai->get_daily_cap(),
		];
	}

	/**
	 * Enqueue the AI Bulk Fix review panel, only when AI is configured.
	 *
	 * With no API key this returns before doing anything, so the Site Health
	 * page loads exactly the scripts and data it did before AI existed.
	 *
	 * @return void
	 */
	private function enqueue_ai_bulk_fix(): void
	{
		$plugin = \MySiteHand\Plugin::get_instance();
		$ai = $plugin->get_ai_manager();

		if (!$ai->is_configured()) {
			return;
		}

		$scanner = $plugin->get_site_health_scanner();
		$checks = [];

		foreach (\MySiteHand\Bulk_Fix_Manager::SUPPORTED_CHECKS as $check_id) {
			$check = $scanner->get_check($check_id);

			if (null === $check || !$check->is_applicable()) {
				continue;
			}

			[$input_tokens, $output_tokens] = \MySiteHand\Bulk_Fix_Manager::ESTIMATED_TOKENS[$check_id];

			$checks[$check_id] = [
				'kind' => 'missing-alt-text' === $check_id ? 'alt' : 'meta',
				'maxLength' => 'missing-alt-text' === $check_id
					? \MySiteHand\Bulk_Fix_Manager::ALT_MAX - 1
					: \MySiteHand\Bulk_Fix_Manager::META_MAX,
				'costPerItem' => $ai->estimate_cost($input_tokens, $output_tokens, $ai->get_model()),
			];
		}

		if (empty($checks)) {
			return;
		}

		wp_enqueue_script(
			'mysitehand-health-ai-fix',
			MYSITEHAND_URL . 'assets/js/health-ai-fix.js',
			['mysitehand-health-scan', 'wp-i18n'],
			MYSITEHAND_VERSION,
			true
		);

		$this->set_script_translations('mysitehand-health-ai-fix');

		$provider = $ai->get_active_provider();
		$models = null !== $provider ? $provider->get_models() : [];
		$model = $ai->get_model();

		wp_localize_script(
			'mysitehand-health-ai-fix',
			'mysitehandAiFix',
			[
				'restUrl' => rest_url('my-site-hand/v1/health/'),
				'nonce' => wp_create_nonce('wp_rest'),
				'checks' => $checks,
				'generateBatch' => \MySiteHand\Bulk_Fix_Manager::GENERATE_BATCH,
				'applyBatch' => \MySiteHand\Bulk_Fix_Manager::APPLY_BATCH,
				'todaySpend' => $ai->get_usage('today')['cost'],
				'dailyCap' => $ai->get_daily_cap(),
				// Never the key. Only which service, and which model.
				'providerLabel' => null !== $provider
					? sprintf(
						/* translators: 1: AI provider name, 2: model name */
						__('%1$s, %2$s', 'my-site-hand'),
						$provider->get_label(),
						$model
					)
					: '',
				'modelLabel' => $models[$model] ?? $model,
			]
		);
	}

	/**
	 * Point one script at the plugin's JSON translation files.
	 *
	 * wp.i18n reads its strings from a per-script JSON file that
	 * translate.wordpress.org generates from the .pot, and WordPress only
	 * knows where to find those if the languages directory is declared here.
	 * Without this call every __() in our JavaScript silently returns English
	 * however well the plugin is translated.
	 *
	 * @param string $handle Registered script handle.
	 * @return void
	 */
	private function set_script_translations(string $handle): void
	{
		if (!function_exists('wp_set_script_translations')) {
			return;
		}

		wp_set_script_translations(
			$handle,
			'my-site-hand',
			MYSITEHAND_PATH . 'languages'
		);
	}

	/**
	 * Register plugin settings using the Settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void
	{
		register_setting(
			'mysitehand_settings',
			'mysitehand_enabled',
			['sanitize_callback' => 'rest_sanitize_boolean']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_display_name',
			['sanitize_callback' => 'sanitize_text_field']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_hourly_limit',
			['sanitize_callback' => 'absint']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_daily_limit',
			['sanitize_callback' => 'absint']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_enabled_modules',
			[
				'sanitize_callback' => static function ($value) {
					return is_array($value) ? array_map('sanitize_key', $value) : [];
				},
			]
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_cache_ttl',
			['sanitize_callback' => 'absint']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_log_retention_days',
			['sanitize_callback' => 'absint']
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_log_level',
			[
				'sanitize_callback' => static function ($value) {
					return in_array($value, ['all', 'errors-only', 'none'], true) ? $value : 'all';
				},
			]
		);

		register_setting(
			'mysitehand_settings',
			'mysitehand_delete_data_on_uninstall',
			['sanitize_callback' => 'rest_sanitize_boolean']
		);
	}

	// -------------------------------------------------------------------------
	// Page render callbacks
	// -------------------------------------------------------------------------

	/**
	 * Render the Website screen.
	 *
	 * @return void
	 */
	public function render_dashboard(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/dashboard.php';
	}

	/**
	 * Render the Site Builder page.
	 *
	 * @return void
	 */
	public function render_site_builder(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/site-builder.php';
	}

	/**
	 * Render the abilities page.
	 *
	 * @return void
	 */
	public function render_abilities(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/abilities.php';
	}

	/**
	 * Render the token management page.
	 *
	 * @return void
	 */
	public function render_tokens(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/tokens.php';
	}

	/**
	 * Render the audit log page.
	 *
	 * @return void
	 */
	public function render_audit_log(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/audit-log.php';
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_settings(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/settings.php';
	}

	/**
	 * Render the documentation page.
	 *
	 * @return void
	 */
	public function render_documentation(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/documentation.php';
	}

	/**
	 * Render the suggest feature page.
	 *
	 * @return void
	 */
	public function render_feature_request(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}

		$message = '';
		$message_type = 'success';

		// Handle Form Submission
		if (isset($_POST['msh_feature_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['msh_feature_nonce'])), 'msh_submit_feature')) {
			$title = isset($_POST['feature_title']) ? sanitize_text_field(wp_unslash($_POST['feature_title'])) : '';
			$description = isset($_POST['feature_description']) ? sanitize_textarea_field(wp_unslash($_POST['feature_description'])) : '';
			$user_email = isset($_POST['feature_email']) ? sanitize_email(wp_unslash($_POST['feature_email'])) : '';

			if (empty($title) || empty($description)) {
				$message = __('Please fill in all required fields.', 'my-site-hand');
				$message_type = 'error';
			} else {
				$to = 'builtbytanin@gmail.com';
				$subject = '[My Site Hand Feature Request] ' . $title;

				$body = "New Feature Request Submitted:\n\n";
				$body .= "Title: " . $title . "\n\n";
				$body .= "Description:\n" . $description . "\n\n";
				$body .= "Submitted by: " . $user_email . "\n";
				$body .= "Site: " . esc_url(home_url()) . "\n";
				$body .= "WordPress Version: " . get_bloginfo('version') . "\n";
				$body .= "PHP Version: " . PHP_VERSION . "\n";

				$headers = [];
				if (!empty($user_email)) {
					$headers[] = 'Reply-To: ' . $user_email;
				}

				// Generate a From header using the current site domain to prevent generic host rejection
				$host = wp_parse_url(home_url(), PHP_URL_HOST);
				if ($host) {
					if (substr($host, 0, 4) === 'www.') {
						$host = substr($host, 4);
					}
					$headers[] = 'From: My Site Hand <wordpress@' . $host . '>';
				}

				// Capture any mail errors
				$mail_error = '';
				$capture_error = function ($error) use (&$mail_error) {
					if (is_wp_error($error)) {
						$mail_error = $error->get_error_message();
					}
				};
				add_action('wp_mail_failed', $capture_error);

				$sent = wp_mail($to, $subject, $body, $headers);

				remove_action('wp_mail_failed', $capture_error);

				if ($sent) {
					$message = __('Thank you! Your feature request has been successfully submitted to the developer.', 'my-site-hand');
					$message_type = 'success';
				} else {
					if (!empty($mail_error)) {
						/* translators: %s: the mailer error message */
						$message = sprintf(__('Failed to send email. Mailer error: %s', 'my-site-hand'), $mail_error);
					} else {
						$message = __('Failed to send email. Please check your server SMTP settings or contact builtbytanin@gmail.com directly.', 'my-site-hand');
					}
					$message_type = 'error';
				}
			}
		}

		require MYSITEHAND_PATH . 'templates/admin/feature-request.php';
	}

	/**
	 * Render the tools page.
	 *
	 * @return void
	 */
	public function render_tools(): void
	{
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'my-site-hand'));
		}
		require MYSITEHAND_PATH . 'templates/admin/tools.php';
	}

	/**
	 * Get the abilities registry (for templates).
	 *
	 * @return Abilities_Registry
	 */
	public function get_registry(): Abilities_Registry
	{
		return $this->registry;
	}

	/**
	 * Get the auth manager (for templates).
	 *
	 * @return Auth_Manager
	 */
	public function get_auth(): Auth_Manager
	{
		return $this->auth;
	}

	/**
	 * Get the audit logger (for templates).
	 *
	 * @return Audit_Logger
	 */
	public function get_audit(): Audit_Logger
	{
		return $this->audit;
	}

	/**
	 * Open the plugin after activation.
	 *
	 * The first visit starts with the designs, with a way to check the website
	 * that is already here or to connect an AI app. Nothing runs by itself.
	 *
	 * @return void
	 */
	public function handle_activation_redirect(): void
	{
		// Wait for a page people look at. An app that signs in comes through
		// admin-post.php and must not end up on the welcome page.
		if (wp_doing_ajax() || 'admin-post.php' === ($GLOBALS['pagenow'] ?? '')) {
			return;
		}

		if (get_option('my_site_hand_do_activation_redirect')) {
			delete_option('my_site_hand_do_activation_redirect');

			// Freemius opens its question first and the designs after it.
			if (UI::is_asking_to_opt_in()) {
				return;
			}

			// Only redirect if this is not a bulk activation, CLI, XML-RPC, AJAX request, etc.
			if (
				!is_network_admin() &&
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 'activate-multi' is set by WP core during bulk plugin activation; no nonce is available.
				!isset($_GET['activate-multi']) &&
				current_user_can('manage_options') &&
				(!defined('WP_CLI') || !WP_CLI)
			) {
				wp_safe_redirect(admin_url('admin.php?page=my-site-hand'));
				exit;
			}
		}
	}

	/**
	 * Scale the menu icon, on every admin page.
	 *
	 * @return void
	 */
	public function style_menu_icon(): void
	{
		wp_add_inline_style(
			'admin-menu',
			'#adminmenu .toplevel_page_my-site-hand .wp-menu-image{display:flex!important;align-items:center!important;justify-content:center!important}'
			. '#adminmenu .toplevel_page_my-site-hand .wp-menu-image img{box-sizing:border-box!important;display:block!important;width:20px!important;height:20px!important;max-width:20px!important;max-height:20px!important;margin:0!important;padding:0!important;border:1px solid #fff!important}'
		);
	}

	/**
	 * Add custom action links on the plugins page.
	 *
	 * @param array $links Array of plugin action links.
	 * @return array
	 */
	public function add_plugin_action_links(array $links): array
	{
		$open_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url(admin_url('admin.php?page=my-site-hand')),
			esc_html__('Open', 'my-site-hand')
		);
		array_unshift($links, $open_link);
		return $links;
	}

	/**
	 * Add a link to the plugin's website under its description on the plugins page.
	 *
	 * @param array  $links Links in the row.
	 * @param string $file  Plugin the row is about.
	 * @return array
	 */
	public function add_plugin_row_link(array $links, string $file): array
	{
		if (MYSITEHAND_BASENAME === $file) {
			$links[] = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
				esc_url(UI::tour_url('plugins')),
				esc_html__('See what it can do', 'my-site-hand'),
				esc_html__('(opens in a new tab)', 'my-site-hand')
			);
		}
		return $links;
	}
}




