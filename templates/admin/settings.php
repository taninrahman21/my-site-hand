<?php
/**
 * Settings page template.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_plugin = \MySiteHand\Plugin::get_instance();
$my_site_hand_enabled_mods = $my_site_hand_plugin->get_enabled_modules();
$my_site_hand_module_objs = $my_site_hand_plugin->get_modules();
$my_site_hand_disabled_abs = (array) get_option('mysitehand_disabled_abilities', []);

$my_site_hand_all_modules = [
	'content' => ['label' => __('Content', 'my-site-hand'), 'desc' => __('Posts, pages, custom post types', 'my-site-hand'), 'count' => 9],
	'seo' => ['label' => __('SEO', 'my-site-hand'), 'desc' => __('Analysis and meta management', 'my-site-hand'), 'count' => 6],
	'diagnostics' => ['label' => __('Diagnostics', 'my-site-hand'), 'desc' => __('Site health, error logs, cron', 'my-site-hand'), 'count' => 7],
	'media' => ['label' => __('Media', 'my-site-hand'), 'desc' => __('Media library', 'my-site-hand'), 'count' => 6],
	'users' => ['label' => __('Users', 'my-site-hand'), 'desc' => __('Accounts and roles', 'my-site-hand'), 'count' => 5],
	'woocommerce' => ['label' => __('WooCommerce', 'my-site-hand'), 'desc' => __('Products, orders, coupons', 'my-site-hand'), 'count' => 12],
	'site-builder' => ['label' => __('Site Builder', 'my-site-hand'), 'desc' => __('Starter sites: stage, apply, undo', 'my-site-hand'), 'count' => 7],
];

$my_site_hand_module_icons = [
	'content' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>',
	'seo' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line></svg>',
	'woocommerce' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
	'diagnostics' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>',
	'media' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><rect x="3" y="3" width="18" height="18"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle></svg>',
	'users' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>',
	'site-builder' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><rect x="3" y="3" width="18" height="18"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>',
];

$my_site_hand_svg_allowed = [
	'svg' => [
		'width' => [],
		'height' => [],
		'viewbox' => [],
		'fill' => [],
		'stroke' => [],
		'stroke-width' => [],
		'stroke-linecap' => [],
		'stroke-linejoin' => [],
		'class' => [],
	],
	'path' => ['d' => []],
	'rect' => [
		'x' => [],
		'y' => [],
		'width' => [],
		'height' => [],
		'rx' => [],
		'ry' => [],
	],
	'polyline' => ['points' => []],
	'line' => [
		'x1' => [],
		'y1' => [],
		'x2' => [],
		'y2' => [],
		'stroke' => [],
	],
	'circle' => [
		'cx' => [],
		'cy' => [],
		'r' => [],
	],
	'polygon' => ['points' => []],
];

$my_site_hand_active_module_count = 0;
foreach ($my_site_hand_all_modules as $my_site_hand_slug => $my_site_hand_mod) {
	if (in_array($my_site_hand_slug, $my_site_hand_enabled_mods, true)) {
		$my_site_hand_active_module_count++;
	}
}
$my_site_hand_module_total = count($my_site_hand_all_modules);

$my_site_hand_ai           = $my_site_hand_plugin->get_ai_manager();
$my_site_hand_ai_providers = $my_site_hand_ai->get_providers();
$my_site_hand_ai_active    = $my_site_hand_ai->get_active_provider();
$my_site_hand_ai_model     = $my_site_hand_ai->get_model();
// The masked form is the only form of the key that ever reaches this page.
$my_site_hand_ai_masked = $my_site_hand_ai->get_masked_key();
$my_site_hand_ai_today  = $my_site_hand_ai->get_usage('today');
$my_site_hand_ai_month  = $my_site_hand_ai->get_usage('month');
$my_site_hand_ai_models = [];
foreach ($my_site_hand_ai_providers as $my_site_hand_ai_id => $my_site_hand_ai_provider) {
	$my_site_hand_ai_models[$my_site_hand_ai_id] = $my_site_hand_ai_provider->get_models();
}

/**
 * A choice inside a sentence.
 *
 * @param string                $name    Option name.
 * @param string                $label   Name for screen readers.
 * @param array<string, string> $choices Choices.
 * @param string                $now     Current choice.
 * @param string                $id      ID, when a script needs it.
 * @return string Escaped HTML.
 */
$my_site_hand_choice = static function (string $name, string $label, array $choices, string $now, string $id = ''): string {
	$html = '<select name="' . esc_attr($name) . '" aria-label="' . esc_attr($label) . '"' . ('' !== $id ? ' id="' . esc_attr($id) . '"' : ' data-msh-save') . '>';
	foreach ($choices as $key => $text) {
		$html .= '<option value="' . esc_attr((string) $key) . '"' . selected($now, (string) $key, false) . '>' . esc_html($text) . '</option>';
	}
	return $html . '</select>';
};

$my_site_hand_freq    = (string) get_option('mysitehand_report_frequency', 'never');
$my_site_hand_writes  = (bool) get_option('mysitehand_weekly_report_enabled', true);
$my_site_hand_ai_list = ['' => __('nobody', 'my-site-hand')];
foreach ($my_site_hand_ai_providers as $my_site_hand_ai_id => $my_site_hand_ai_provider) {
	$my_site_hand_ai_list[$my_site_hand_ai_id] = $my_site_hand_ai_provider->get_label();
}
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- The choices are escaped where they are built, right above.
?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-set">
		<h1><?php esc_html_e('Settings, in four sentences', 'my-site-hand'); ?></h1>

		<section id="msh-set-reports" class="<?php echo 'never' === $my_site_hand_freq ? 'is-never' : ''; ?><?php echo $my_site_hand_writes ? '' : ' is-quiet'; ?>">
			<p class="msh-say"><?php
			printf(
				/* translators: 1: how often, 2: "and write to" or "and tell nobody", 3: email address with "when something changes" */
				esc_html__('Look over my website %1$s %2$s %3$s', 'my-site-hand'),
				$my_site_hand_choice(
					'mysitehand_report_frequency',
					__('How often', 'my-site-hand'),
					[
						'weekly'  => __('once a week', 'my-site-hand'),
						'monthly' => __('once a month', 'my-site-hand'),
						'never'   => __('only when I ask', 'my-site-hand'),
					],
					$my_site_hand_freq
				),
				'<span class="msh-say-mail">' . $my_site_hand_choice(
					'mysitehand_weekly_report_enabled',
					__('Send an email', 'my-site-hand'),
					[
						'1' => __('and write to', 'my-site-hand'),
						'0' => __('and send no email', 'my-site-hand'),
					],
					$my_site_hand_writes ? '1' : '0'
				) . '</span>',
				'<span class="msh-say-mail msh-say-to"><input type="email" data-msh-save name="mysitehand_weekly_report_email" aria-label="' . esc_attr__('Email address', 'my-site-hand') . '" value="' . esc_attr((string) get_option('mysitehand_weekly_report_email', get_option('admin_email'))) . '" /> ' . esc_html__('when something changes.', 'my-site-hand') . '</span>'
			);
			?></p>
			<p><?php esc_html_e('No news, no email.', 'my-site-hand'); ?></p>
		</section>

		<section>
			<p class="msh-say"><?php
			printf(
				/* translators: %s: number of days */
				esc_html__('Remember every change for %s days.', 'my-site-hand'),
				'<input type="number" min="1" max="3650" data-msh-save name="mysitehand_log_retention_days" aria-label="' . esc_attr__('Days', 'my-site-hand') . '" value="' . esc_attr((string) get_option('mysitehand_log_retention_days', 30)) . '" />'
			);
			?></p>
			<p><?php esc_html_e('After that you cannot put it back. Your pages stay.', 'my-site-hand'); ?></p>
		</section>

		<section id="msh-set-ai" class="<?php echo null !== $my_site_hand_ai_active ? 'is-on' : ''; ?>"
			data-models="<?php echo esc_attr((string) wp_json_encode($my_site_hand_ai_models)); ?>">
			<p class="msh-say"><?php
			printf(
				/* translators: 1: "nobody" or the name of an AI company, 2: the daily limit in dollars */
				esc_html__('Let %1$s suggest words for me%2$s', 'my-site-hand'),
				$my_site_hand_choice('mysitehand_ai_provider', __('Who suggests words', 'my-site-hand'), $my_site_hand_ai_list, null !== $my_site_hand_ai_active ? $my_site_hand_ai_active->get_id() : '', 'msh-ai-provider'),
				'<span class="msh-ai-on">' . sprintf(
					/* translators: %s: amount of dollars */
					esc_html__(', and stop at $%s a day', 'my-site-hand'),
					'<input type="number" id="msh-ai-cap" data-msh-save name="mysitehand_ai_daily_cap" min="0" max="1000" step="0.01" aria-label="' . esc_attr__('Dollars a day', 'my-site-hand') . '" value="' . esc_attr(number_format($my_site_hand_ai->get_daily_cap(), 2, '.', '')) . '" />'
				) . '</span>.'
			);
			?></p>
			<p class="msh-ai-off"><?php esc_html_e('Not needed if you connected an AI app. With an API key, this plugin itself can describe pictures and write Google summaries and website text.', 'my-site-hand'); ?></p>

			<div class="msh-ai-on msh-ai-more">
				<p><?php
				printf(
					/* translators: 1: amount today, 2: amount this month, 3: number of requests this month */
					esc_html__('You pay the company directly. Today about %1$s, this month about %2$s for %3$s requests. Their own bill is the final word. At $0 a day it is paused.', 'my-site-hand'),
					esc_html(\MySiteHand\AI_Manager::format_usd($my_site_hand_ai_today['cost'])),
					esc_html(\MySiteHand\AI_Manager::format_usd($my_site_hand_ai_month['cost'])),
					esc_html(number_format_i18n($my_site_hand_ai_month['requests']))
				);
				?></p>

				<div class="msh-ai-key">
					<label for="msh-ai-key"><?php esc_html_e('Your API key', 'my-site-hand'); ?></label>
					<div class="msh-ai-key-stored" id="msh-ai-key-stored" <?php echo '' === $my_site_hand_ai_masked ? 'hidden' : ''; ?>>
						<code class="msh-ai-key-mask" id="msh-ai-key-mask"><?php echo esc_html($my_site_hand_ai_masked); ?></code>
						<button type="button" class="msh-textlink" id="msh-ai-key-replace"><?php esc_html_e('Replace', 'my-site-hand'); ?></button>
						<button type="button" class="msh-textlink" id="msh-ai-key-remove"><?php esc_html_e('Remove', 'my-site-hand'); ?></button>
						<button type="button" class="msh-textlink" id="msh-ai-test"><?php esc_html_e('Test it', 'my-site-hand'); ?></button>
					</div>
					<div class="msh-ai-key-entry" id="msh-ai-key-entry" <?php echo '' === $my_site_hand_ai_masked ? '' : 'hidden'; ?>>
						<input type="password" id="msh-ai-key" class="msh-input"
							autocomplete="off" spellcheck="false" value=""
							placeholder="<?php esc_attr_e('Paste it here', 'my-site-hand'); ?>" />
					</div>
					<span class="msh-ai-test-result" id="msh-ai-test-result" role="status" aria-live="polite"></span>
					<p><?php esc_html_e('It stays on your website, goes only to the company you chose and is never shown again.', 'my-site-hand'); ?></p>
				</div>

				<div class="msh-ai-key">
					<label for="msh-ai-model"><?php esc_html_e('Model', 'my-site-hand'); ?></label>
					<select id="msh-ai-model" name="mysitehand_ai_model" class="msh-select" <?php disabled(null === $my_site_hand_ai_active); ?>>
						<?php if (null !== $my_site_hand_ai_active): ?>
							<?php foreach ($my_site_hand_ai_active->get_models() as $my_site_hand_ai_model_id => $my_site_hand_ai_model_label): ?>
								<option value="<?php echo esc_attr($my_site_hand_ai_model_id); ?>" <?php selected($my_site_hand_ai_model, $my_site_hand_ai_model_id); ?>><?php echo esc_html($my_site_hand_ai_model_label); ?></option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
					<p><?php esc_html_e('The recommended one is the cheapest and good enough for this.', 'my-site-hand'); ?></p>
				</div>
			</div>
		</section>

		<section id="msh-set-danger">
			<p class="msh-say"><?php
			printf(
				/* translators: %s: "keep" or "delete" */
				esc_html__('If I delete this plugin, %s what it saved.', 'my-site-hand'),
				$my_site_hand_choice(
					'mysitehand_delete_data_on_uninstall',
					__('What happens to its data', 'my-site-hand'),
					[
						'0' => __('keep', 'my-site-hand'),
						'1' => __('delete', 'my-site-hand'),
					],
					get_option('mysitehand_delete_data_on_uninstall', false) ? '1' : '0'
				)
			);
			?></p>
			<p><?php esc_html_e('Your pages and posts are never deleted.', 'my-site-hand'); ?></p>
			<button type="button" class="msh-textlink" onclick="mysitehand.dangerAction('reset_all', '<?php echo esc_js(wp_create_nonce('my_site_hand_admin')); ?>')"><?php esc_html_e('Disconnect every app and start fresh', 'my-site-hand'); ?></button>
		</section>

		<div class="msh-inner">
<?php // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<!-- For developers -->
						<details class="msh-panel msh-fold" id="msh-set-dev">
							<summary><?php \MySiteHand\Admin\UI::icon('settings', 20); ?><span><?php esc_html_e('For developers', 'my-site-hand'); ?></span><?php \MySiteHand\Admin\UI::icon('chevron', 20); ?></summary>
							<div class="msh-fold-body">
							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Server address', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('For apps that ask for an MCP address.', 'my-site-hand'); ?> <code id="msh-shell-endpoint"><?php echo esc_html(rest_url('my-site-hand/v1/mcp/streamable')); ?></code><?php ?></span>
								</div>
								<div class="msh-setting-control">
									<button type="button" class="msh-btn" onclick="mysitehand.copyText('msh-shell-endpoint')"><?php esc_html_e('Copy address', 'my-site-hand'); ?></button>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Access tokens', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('The key each AI app signs in with.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>"><?php esc_html_e('Manage tokens', 'my-site-hand'); ?></a>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Exact actions', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php printf(
									/* translators: %d: number of actions */
									esc_html__('Turn single actions on or off for every AI app. There are %d.', 'my-site-hand'),
									(int) count($my_site_hand_plugin->get_abilities_registry()->get_all())
								); ?></span>
								</div>
								<div class="msh-setting-control">
									<a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-abilities')); ?>"><?php esc_html_e('Choose actions', 'my-site-hand'); ?></a>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Full activity log', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Every request, with times and errors.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-audit&view=log')); ?>"><?php esc_html_e('Open log', 'my-site-hand'); ?></a>
								</div>
							</div>

							</div>
							<div class="msh-fold-body msh-stack">
						<!-- 01 Server -->
						<div class="msh-card" id="msh-set-server">
							<div class="msh-card-header">
								<div class="msh-card-title-group">
									<div>
										<h3><?php esc_html_e('Server', 'my-site-hand'); ?></h3>
										<p><?php esc_html_e('Whether AI apps can reach this website, and what they see it called.', 'my-site-hand'); ?></p>
									</div>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Let AI apps in', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Off pauses every AI app right away. Their access, your choices and the history are kept.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<span class="msh-switch-label">
										<span class="msh-switch-text" data-on="<?php esc_attr_e('On', 'my-site-hand'); ?>" data-off="<?php esc_attr_e('Paused', 'my-site-hand'); ?>"></span>
										<label class="msh-switch">
											<input type="checkbox" name="mysitehand_enabled" value="1" <?php checked(get_option('mysitehand_enabled', true)); ?>
												onchange="mysitehand.saveOption('mysitehand_enabled', this.checked)" />
											<span class="msh-slider"></span>
										</label>
									</span>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Name AI apps see', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('What Claude, Cursor and others call this website.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control msh-setting-control--stack">
									<input type="text" id="mysitehand_display_name" name="mysitehand_display_name"
										value="<?php echo esc_attr(get_option('mysitehand_display_name', '')); ?>"
										class="msh-input"
										placeholder="<?php esc_attr_e('e.g. My Website Agent', 'my-site-hand'); ?>"
										onblur="mysitehand.saveOption('mysitehand_display_name', this.value)" />
									<span class="msh-hint msh-hint--right"><?php esc_html_e('Blank uses the site title.', 'my-site-hand'); ?></span>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Trust proxy headers', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Enable this only if your site sits behind a trusted reverse proxy such as Cloudflare. It allows reading X-Forwarded-For to determine the true client IP for the allowlist.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<span class="msh-switch-label">
										<span class="msh-switch-text" data-on="<?php esc_attr_e('Trusting', 'my-site-hand'); ?>" data-off="<?php esc_attr_e('Ignoring', 'my-site-hand'); ?>"></span>
										<label class="msh-switch">
											<input type="checkbox" name="mysitehand_trust_proxy" value="1" <?php checked(get_option('mysitehand_trust_proxy', false)); ?>
												onchange="mysitehand.saveOption('mysitehand_trust_proxy', this.checked)" />
											<span class="msh-slider"></span>
										</label>
									</span>
								</div>
							</div>
						</div>

						<!-- 02 Modules -->
						<div class="msh-card" id="msh-set-modules">
							<div class="msh-card-header">
								<div class="msh-card-title-group">
									<div>
										<h3><?php esc_html_e('Groups of actions', 'my-site-hand'); ?></h3>
										<p><?php esc_html_e('Turn a group off and every action in it goes.', 'my-site-hand'); ?></p>
									</div>
								</div>
								<span class="msh-sheet-tag msh-sheet-tag--ok"><?php
								printf(
									/* translators: 1: number of enabled modules, 2: total modules */
									esc_html__('%1$d of %2$d on', 'my-site-hand'),
									(int) $my_site_hand_active_module_count,
									(int) $my_site_hand_module_total
								); ?></span>
							</div>

							<div class="msh-settings-modules-grid">
								<?php foreach ($my_site_hand_all_modules as $my_site_hand_slug => $my_site_hand_mod):
									$my_site_hand_wc_available = $my_site_hand_slug !== 'woocommerce' || class_exists('WooCommerce');
									$my_site_hand_is_active = in_array($my_site_hand_slug, $my_site_hand_enabled_mods, true);
									$my_site_hand_icon = $my_site_hand_module_icons[$my_site_hand_slug] ?? '';

									// Real ability counts when the module is loaded, otherwise the declared total.
									$my_site_hand_mod_obj = $my_site_hand_module_objs[$my_site_hand_slug] ?? null;
									$my_site_hand_mod_names = $my_site_hand_mod_obj ? $my_site_hand_mod_obj->get_ability_names() : [];
									$my_site_hand_mod_total = count($my_site_hand_mod_names) ?: (int) $my_site_hand_mod['count'];
									$my_site_hand_mod_on = count(
										array_filter(
											$my_site_hand_mod_names,
											static function ($my_site_hand_n) use ($my_site_hand_disabled_abs) {
												return !in_array($my_site_hand_n, $my_site_hand_disabled_abs, true);
											}
										)
									);
									$my_site_hand_pct = $my_site_hand_mod_total > 0 ? round(($my_site_hand_mod_on / $my_site_hand_mod_total) * 100) : 0;
									?>
									<div class="msh-settings-module-card <?php echo $my_site_hand_is_active ? 'msh-settings-module-card--active' : ''; ?>"
										style="opacity: <?php echo esc_attr($my_site_hand_wc_available ? '1' : '0.55'); ?>;">
										<span class="msh-settings-module-icon msh-settings-module-icon--<?php echo esc_attr($my_site_hand_slug); ?>">
											<?php echo wp_kses($my_site_hand_icon, $my_site_hand_svg_allowed); ?>
										</span>
										<span class="msh-settings-module-info">
											<span class="msh-settings-module-title-row">
												<span class="msh-settings-module-title"><?php echo esc_html($my_site_hand_mod['label']); ?></span>
												<span class="msh-settings-module-tag"><?php
												printf(
													/* translators: %d: number of actions */
													esc_html__('%d actions', 'my-site-hand'),
													(int) $my_site_hand_mod_total
												); ?></span>
											</span>
											<span class="msh-settings-module-desc"><?php echo esc_html($my_site_hand_mod['desc']); ?></span>
											<?php if (!$my_site_hand_wc_available): ?>
												<small class="msh-settings-module-error"><?php esc_html_e('Needs WooCommerce', 'my-site-hand'); ?></small>
											<?php endif; ?>
										</span>
										<span class="msh-module-track"><i style="width: <?php echo esc_attr($my_site_hand_wc_available ? $my_site_hand_pct : 0); ?>%"></i></span>
										<span class="msh-module-ratio"><?php
										echo $my_site_hand_wc_available
											? esc_html($my_site_hand_mod_on . '/' . $my_site_hand_mod_total)
											: esc_html('—');
										?></span>
										<span class="msh-settings-module-right">
											<label class="msh-switch">
												<input type="checkbox" name="mysitehand_enabled_modules[]"
													value="<?php echo esc_attr($my_site_hand_slug); ?>" <?php checked($my_site_hand_is_active); ?> <?php echo !$my_site_hand_wc_available ? 'disabled' : ''; ?>
													onchange="mysitehand.toggleModule('<?php echo esc_js($my_site_hand_slug); ?>', this.checked)" />
												<span class="msh-slider"></span>
											</label>
										</span>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- 03 Limits -->
						<div class="msh-card" id="msh-set-limits">
							<div class="msh-card-header">
								<div class="msh-card-title-group">
									<div>
										<h3><?php esc_html_e('Limits', 'my-site-hand'); ?></h3>
										<p><?php esc_html_e('Counted for each AI app, so a busy one cannot slow the others.', 'my-site-hand'); ?></p>
									</div>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Calls per hour', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Above this, requests are refused (429) and written to the log. 200 suits normal use.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<input type="number" name="mysitehand_hourly_limit"
										value="<?php echo esc_attr(get_option('mysitehand_hourly_limit', 200)); ?>"
										class="msh-input msh-num" style="max-width: 130px; text-align: right;"
										onblur="mysitehand.saveOption('mysitehand_hourly_limit', this.value)" />
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Calls per day', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('A stop in case an app gets stuck overnight.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<input type="number" name="mysitehand_daily_limit"
										value="<?php echo esc_attr(get_option('mysitehand_daily_limit', 2000)); ?>"
										class="msh-input msh-num" style="max-width: 130px; text-align: right;"
										onblur="mysitehand.saveOption('mysitehand_daily_limit', this.value)" />
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Cache read results for', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Repeat reads come from cache instead of the database. Use 60 while testing.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<div class="msh-unit">
										<input type="number" name="mysitehand_cache_ttl"
											value="<?php echo esc_attr(get_option('mysitehand_cache_ttl', 3600)); ?>"
											class="msh-input msh-num" style="max-width: 110px; text-align: right;"
											onblur="mysitehand.saveOption('mysitehand_cache_ttl', this.value)" />
										<span><?php esc_html_e('sec', 'my-site-hand'); ?></span>
										<button type="button" id="msh-clear-cache-btn" class="msh-btn msh-btn--sm"
											onclick="mysitehand.clearCache()"><?php esc_html_e('Flush', 'my-site-hand'); ?></button>
									</div>
									<span class="msh-inline-result" id="msh-cache-result"></span>
								</div>
							</div>
						</div>

						<!-- 04 Audit log -->
						<div class="msh-card" id="msh-set-audit">
							<div class="msh-card-header">
								<div class="msh-card-title-group">
									<div>
										<h3><?php esc_html_e('Activity log', 'my-site-hand'); ?></h3>
										<p><?php esc_html_e('What gets written down.', 'my-site-hand'); ?></p>
									</div>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Level of detail', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Payloads are what make the log useful for debugging. Only turn this down on very high traffic.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<select name="mysitehand_log_level" class="msh-select"
										onchange="mysitehand.saveOption('mysitehand_log_level', this.value)">
										<option value="all" <?php selected(get_option('mysitehand_log_level', 'all'), 'all'); ?>><?php esc_html_e('Every call, with payloads', 'my-site-hand'); ?></option>
										<option value="errors-only" <?php selected(get_option('mysitehand_log_level'), 'errors-only'); ?>><?php esc_html_e('Failures only', 'my-site-hand'); ?></option>
										<option value="none" <?php selected(get_option('mysitehand_log_level'), 'none'); ?>><?php esc_html_e('Nothing', 'my-site-hand'); ?></option>
									</select>
								</div>
							</div>

							<div class="msh-setting-item">
								<div class="msh-setting-info">
									<span class="msh-setting-title"><?php esc_html_e('Allow token in URL query string', 'my-site-hand'); ?></span>
									<span class="msh-setting-desc"><?php esc_html_e('Not recommended. Tokens sent this way are recorded in server logs and browser history. Enable only if your MCP client cannot send an Authorization header.', 'my-site-hand'); ?></span>
								</div>
								<div class="msh-setting-control">
									<span class="msh-switch-label">
										<span class="msh-switch-text" data-on="<?php esc_attr_e('Allowed', 'my-site-hand'); ?>" data-off="<?php esc_attr_e('Blocked', 'my-site-hand'); ?>"></span>
										<label class="msh-switch">
											<input type="checkbox" name="mysitehand_allow_query_token" value="1" <?php checked(get_option('mysitehand_allow_query_token', false)); ?>
												onchange="mysitehand.saveOption('mysitehand_allow_query_token', this.checked)" />
											<span class="msh-slider"></span>
										</label>
									</span>
								</div>
							</div>
						</div>
							</div>
						</details>

		</div>

		<p class="msh-hist-end"><?php
		printf(
			/* translators: 1: version number, 2: opening link tag, 3: closing link tag */
			esc_html__('My Site Hand %1$s. %2$sReport a problem%3$s', 'my-site-hand'),
			esc_html(MYSITEHAND_VERSION),
			'<a href="https://github.com/taninrahman21/my-site-hand/issues" target="_blank" rel="noopener noreferrer">',
			'</a>'
		);
		?> <a href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-feature-request')); ?>"><?php esc_html_e('Suggest an idea', 'my-site-hand'); ?></a></p>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
