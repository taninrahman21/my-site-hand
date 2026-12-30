<?php
/**
 * Exact actions: every ability an AI app may use, with its switch.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_plugin = \MySiteHand\Plugin::get_instance();
$my_site_hand_registry = $my_site_hand_plugin->get_abilities_registry();
$my_site_hand_abilities = $my_site_hand_registry->get_all();
$my_site_hand_enabled_mods = $my_site_hand_plugin->get_enabled_modules();

$my_site_hand_module_labels = [
	'content'     => __('Content', 'my-site-hand'),
	'seo'         => __('SEO', 'my-site-hand'),
	'diagnostics' => __('Diagnostics', 'my-site-hand'),
	'media'       => __('Media', 'my-site-hand'),
	'users'       => __('Users', 'my-site-hand'),
	'woocommerce' => __('WooCommerce', 'my-site-hand'),
	'site-builder' => __('Site Builder', 'my-site-hand'),
];

$my_site_hand_module_descs = [
	'content'     => __('Posts, pages, and custom post types', 'my-site-hand'),
	'seo'         => __('Analysis and meta management', 'my-site-hand'),
	'diagnostics' => __('Site health, error logs, cron', 'my-site-hand'),
	'media'       => __('Media library', 'my-site-hand'),
	'users'       => __('Accounts and roles', 'my-site-hand'),
	'woocommerce' => __('Products, orders, and coupons', 'my-site-hand'),
	'site-builder' => __('Starter sites: stage, apply and undo', 'my-site-hand'),
];

$my_site_hand_module_icons = [
	'content'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>',
	'seo'         => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line></svg>',
	'woocommerce' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
	'diagnostics' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>',
	'media'       => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><rect x="3" y="3" width="18" height="18"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle></svg>',
	'users'       => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="square"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>',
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

$my_site_hand_disabled_abs = (array) get_option('mysitehand_disabled_abilities', []);
$my_site_hand_total_count = count($my_site_hand_abilities);
$my_site_hand_disabled_count = count(array_intersect(array_keys($my_site_hand_abilities), $my_site_hand_disabled_abs));
$my_site_hand_enabled_count = $my_site_hand_total_count - $my_site_hand_disabled_count;

$my_site_hand_module_objs = $my_site_hand_plugin->get_modules();

// Resolve each module's abilities up front so the index and the sheets agree.
$my_site_hand_groups = [];
foreach ($my_site_hand_module_labels as $my_site_hand_slug => $my_site_hand_label) {
	$my_site_hand_module_obj = $my_site_hand_module_objs[$my_site_hand_slug] ?? null;
	$my_site_hand_names = $my_site_hand_module_obj ? $my_site_hand_module_obj->get_ability_names() : [];
	$my_site_hand_group_abilities = array_intersect_key($my_site_hand_abilities, array_flip($my_site_hand_names));

	if (empty($my_site_hand_group_abilities)) {
		continue;
	}

	$my_site_hand_group_on = count(
		array_filter(
			array_keys($my_site_hand_group_abilities),
			static function ($my_site_hand_n) use ($my_site_hand_disabled_abs) {
				return !in_array($my_site_hand_n, $my_site_hand_disabled_abs, true);
			}
		)
	);

	$my_site_hand_groups[$my_site_hand_slug] = [
		'label'     => $my_site_hand_label,
		'desc'      => $my_site_hand_module_descs[$my_site_hand_slug] ?? '',
		'icon'      => $my_site_hand_module_icons[$my_site_hand_slug] ?? '',
		'abilities' => $my_site_hand_group_abilities,
		'on'        => $my_site_hand_group_on,
		'total'     => count($my_site_hand_group_abilities),
		'active'    => in_array($my_site_hand_slug, $my_site_hand_enabled_mods, true),
	];
}

?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-main-content">
		<div class="msh-container">
			<div class="msh-body-grid">

				<!-- Groups -->
				<nav class="msh-index" aria-label="<?php esc_attr_e('Groups', 'my-site-hand'); ?>">
					<?php $my_site_hand_i = 0; ?>
					<?php foreach ($my_site_hand_groups as $my_site_hand_slug => $my_site_hand_group):
						$my_site_hand_i++;
						?>
						<a class="msh-index-link <?php echo 1 === $my_site_hand_i ? 'msh-index-link--active' : ''; ?>"
							href="#msh-ab-<?php echo esc_attr($my_site_hand_slug); ?>">
							<?php echo esc_html($my_site_hand_group['label']); ?>
							<span class="msh-index-ct"><?php echo esc_html($my_site_hand_group['on'] . '/' . $my_site_hand_group['total']); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>

				<div class="msh-body-main">

					<div class="msh-head">
						<div>
							<a class="msh-back" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>"><?php esc_html_e('AI apps', 'my-site-hand'); ?></a>
							<h1 class="msh-h1"><?php esc_html_e('Exact actions', 'my-site-hand'); ?></h1>
							<p class="msh-lead"><?php
							printf(
								/* translators: 1: number of allowed actions, 2: total number of actions */
								esc_html__('%1$d of %2$d actions are on. An action that is off cannot be used by any AI app.', 'my-site-hand'),
								(int) $my_site_hand_enabled_count,
								(int) $my_site_hand_total_count
							); ?></p>
						</div>
						<div class="msh-actions">
							<button type="button" class="msh-btn" onclick="mysitehand.toggleAllAbilities(false)"><?php esc_html_e('Turn all off', 'my-site-hand'); ?></button>
							<button type="button" class="msh-btn" onclick="mysitehand.toggleAllAbilities(true)"><?php esc_html_e('Turn all on', 'my-site-hand'); ?></button>
						</div>
					</div>

					<!-- Search and filter -->
					<div class="msh-abilities-filters">
						<div class="msh-search-input-wrap">
							<svg class="msh-search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
							<input type="text" id="msh-abilities-search" class="msh-input msh-abilities-search-input"
								placeholder="<?php
								printf(
									/* translators: %d: total number of actions */
									esc_attr__('Search %d actions', 'my-site-hand'),
									(int) $my_site_hand_total_count
								); ?>" />
						</div>
						<div class="msh-filter-select-wrap">
							<select id="msh-abilities-filter" class="msh-select msh-abilities-filter-select">
								<option value="all"><?php esc_html_e('All groups', 'my-site-hand'); ?></option>
								<?php foreach ($my_site_hand_groups as $my_site_hand_slug => $my_site_hand_group): ?>
									<option value="<?php echo esc_attr($my_site_hand_slug); ?>"><?php echo esc_html($my_site_hand_group['label']); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<!-- Module sheets -->
					<div class="msh-abilities-list-wrapper">
						<?php foreach ($my_site_hand_groups as $my_site_hand_slug => $my_site_hand_group): ?>
							<div class="msh-card msh-module-card-box" id="msh-ab-<?php echo esc_attr($my_site_hand_slug); ?>"
								data-module="<?php echo esc_attr($my_site_hand_slug); ?>">
								<div class="msh-card-header msh-module-card-header">
									<div class="msh-module-header-left">
										<span class="msh-module-header-icon"><?php echo wp_kses($my_site_hand_group['icon'], $my_site_hand_svg_allowed); ?></span>
										<div class="msh-module-header-info">
											<h3 class="msh-module-header-title"><?php echo esc_html($my_site_hand_group['label']); ?></h3>
											<span class="msh-module-header-subtext"><?php echo esc_html($my_site_hand_group['desc']); ?></span>
										</div>
									</div>
									<span class="msh-sheet-tag <?php echo $my_site_hand_group['on'] === $my_site_hand_group['total'] ? 'msh-sheet-tag--ok' : ''; ?>"><?php
									printf(
										/* translators: 1: number of enabled abilities, 2: total abilities in the module */
										esc_html__('%1$d of %2$d on', 'my-site-hand'),
										(int) $my_site_hand_group['on'],
										(int) $my_site_hand_group['total']
									); ?></span>
								</div>

								<?php if (!$my_site_hand_group['active']): ?>
									<div class="msh-setting-item" style="grid-template-columns: minmax(0, 1fr);">
										<p class="msh-hint" style="margin: 0;"><?php
										printf(
											/* translators: %s: link to the settings page */
											esc_html__('This group is off, so nothing below can be used. Turn it on in %s.', 'my-site-hand'),
											'<a href="' . esc_url(admin_url('admin.php?page=my-site-hand-settings#msh-set-modules')) . '" class="msh-link">' . esc_html__('Settings', 'my-site-hand') . '</a>'
										); ?></p>
									</div>
								<?php endif; ?>

								<div class="msh-abilities-list">
									<?php foreach ($my_site_hand_group['abilities'] as $my_site_hand_name => $my_site_hand_ability):
										$my_site_hand_is_readonly = !empty($my_site_hand_ability['annotations']['readonly']);
										$my_site_hand_is_destructive = !empty($my_site_hand_ability['annotations']['destructive']);
										$my_site_hand_is_enabled = !in_array($my_site_hand_name, $my_site_hand_disabled_abs, true);
										?>
										<div class="msh-ability-row" data-name="<?php echo esc_attr($my_site_hand_name); ?>">
											<div class="msh-ability-row-left">
												<div class="msh-ability-row-header-line">
													<span class="msh-ability-name-code"><?php echo esc_html($my_site_hand_ability['label'] ?? $my_site_hand_name); ?></span>
													<span class="msh-ability-key"><?php echo esc_html($my_site_hand_name); ?></span>
													<div class="msh-ability-tags">
														<?php if ($my_site_hand_is_readonly): ?>
															<span class="msh-tag msh-tag--readonly"><?php esc_html_e('Only looks', 'my-site-hand'); ?></span>
														<?php endif; ?>
														<?php if ($my_site_hand_is_destructive): ?>
															<span class="msh-tag msh-tag--destructive"><?php esc_html_e('Can delete or replace', 'my-site-hand'); ?></span>
														<?php endif; ?>
													</div>
												</div>
												<p class="msh-ability-description"><?php echo esc_html($my_site_hand_ability['description'] ?? ''); ?></p>
											</div>
											<div class="msh-ability-row-right">
												<span class="msh-switch-label">
													<span class="msh-switch-text" data-on="<?php esc_attr_e('On', 'my-site-hand'); ?>" data-off="<?php esc_attr_e('Off', 'my-site-hand'); ?>"></span>
													<label class="msh-switch">
														<input type="checkbox" <?php checked($my_site_hand_is_enabled); ?>
															onchange="mysitehand.toggleAbility('<?php echo esc_js($my_site_hand_name); ?>', this.checked)" />
														<span class="msh-slider"></span>
													</label>
												</span>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>

				</div>
			</div>
		</div>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
