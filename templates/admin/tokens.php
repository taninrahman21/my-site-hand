<?php
/**
 * AI apps: who may help on this website, and what each one may do.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

use MySiteHand\Access_Levels;
use MySiteHand\Admin\UI;
use MySiteHand\Plain_Words;
use MySiteHand\Sign_In;

$my_site_hand_plugin   = \MySiteHand\Plugin::get_instance();
$my_site_hand_auth     = $my_site_hand_plugin->get_auth_manager();
$my_site_hand_registry = $my_site_hand_plugin->get_abilities_registry();
$my_site_hand_tokens   = array_values(array_filter(
	$my_site_hand_auth->list_tokens(0),
	static fn($t) => 1 === (int) $t['is_active']
));
$my_site_hand_serving  = (bool) get_option('mysitehand_enabled', true);
$my_site_hand_levels   = Access_Levels::all();
$my_site_hand_blocked  = Sign_In::blocked_by();
$my_site_hand_page     = admin_url('admin.php?page=my-site-hand-tokens');
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which view to show.
$my_site_hand_adding   = isset($_GET['connect']);

$my_site_hand_disabled_abs = (array) get_option('mysitehand_disabled_abilities', []);
$my_site_hand_abilities    = array_filter(
	$my_site_hand_registry->get_all(),
	static fn($a) => !in_array($a['name'], $my_site_hand_disabled_abs, true)
);

$my_site_hand_working = count(array_filter(
	$my_site_hand_tokens,
	static fn($t) => empty($t['expires_at']) || strtotime($t['expires_at']) >= time()
));

$my_site_hand_copy_icon = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="9" y="9" width="13" height="13"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>';

$my_site_hand_svg_allowed = [
	'svg'  => [
		'width'          => [],
		'height'         => [],
		'viewbox'        => [],
		'fill'           => [],
		'stroke'         => [],
		'stroke-width'   => [],
		'stroke-linecap' => [],
	],
	'path' => ['d' => []],
	'rect' => [
		'x'      => [],
		'y'      => [],
		'width'  => [],
		'height' => [],
	],
];
?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-main-content">
		<?php if ($my_site_hand_adding): ?>
			<?php require MYSITEHAND_PATH . 'templates/partials/connect-app.php'; ?>
		<?php else: ?>
		<div class="msh-container">

			<div class="msh-head">
				<div>
					<h1 class="msh-h1"><?php
					if (!$my_site_hand_serving) {
						esc_html_e('All AI apps are paused.', 'my-site-hand');
					} elseif (0 === $my_site_hand_working) {
						esc_html_e('Let your AI app help here.', 'my-site-hand');
					} elseif (1 === $my_site_hand_working) {
						esc_html_e('One AI app can help on your website.', 'my-site-hand');
					} else {
						printf(
							/* translators: %d: number of AI apps, two or more */
							esc_html(_n('%d AI app can help on your website.', '%d AI apps can help on your website.', $my_site_hand_working, 'my-site-hand')),
							(int) $my_site_hand_working
						);
					}
					?></h1>
					<p class="msh-lead"><?php
					echo $my_site_hand_serving
						? esc_html__('You decide what each app may do, in plain words.', 'my-site-hand')
						: esc_html__('Nothing is lost. Turn them back on when you are ready.', 'my-site-hand');
					?></p>
				</div>
				<?php if ($my_site_hand_tokens || !$my_site_hand_serving): ?>
					<button type="button" class="msh-btn<?php echo $my_site_hand_serving ? '' : ' msh-btn--primary'; ?>" data-msh-serve="<?php echo $my_site_hand_serving ? '0' : '1'; ?>">
						<?php UI::icon($my_site_hand_serving ? 'pause' : 'play', 18); ?>
						<?php echo $my_site_hand_serving ? esc_html__('Pause all', 'my-site-hand') : esc_html__('Turn back on', 'my-site-hand'); ?>
					</button>
				<?php endif; ?>
			</div>

			<?php if (!is_ssl()): ?>
				<p class="msh-note msh-note--warn"><?php esc_html_e('This website does not use https, so others on the network can read what an AI app sends and receives. Ask your host for a free certificate before you connect an app.', 'my-site-hand'); ?></p>
			<?php endif; ?>

			<div class="msh-stack" id="msh-tok-list">
				<?php foreach ($my_site_hand_tokens as $my_site_hand_token):
					$my_site_hand_label   = (string) $my_site_hand_token['label'];
					$my_site_hand_expires = !empty($my_site_hand_token['expires_at']) ? (int) strtotime($my_site_hand_token['expires_at']) : 0;
					$my_site_hand_expired = $my_site_hand_expires && $my_site_hand_expires < time();
					$my_site_hand_used    = !empty($my_site_hand_token['last_used']) ? date_create($my_site_hand_token['last_used'], wp_timezone()) : null;
					$my_site_hand_access  = Plain_Words::access($my_site_hand_token, $my_site_hand_registry);
					?>
					<section class="msh-panel msh-app" aria-label="<?php echo esc_attr($my_site_hand_label); ?>">
						<div class="msh-row msh-row--plain">
							<?php UI::avatar($my_site_hand_label, true, (string) $my_site_hand_token['client_host']); ?>
							<div class="msh-row-text">
								<h2 class="msh-h2"><?php echo esc_html($my_site_hand_label); ?></h2>
								<span><?php
								if ($my_site_hand_used) {
									printf(
										/* translators: %s: time difference, e.g. "2 days" */
										esc_html__('Last helped %s ago.', 'my-site-hand'),
										esc_html(human_time_diff($my_site_hand_used->getTimestamp()))
									);
								} else {
									esc_html_e('Has not helped yet.', 'my-site-hand');
								}
								if ($my_site_hand_expires && !$my_site_hand_expired) {
									echo ' ';
									printf(
										/* translators: %s: date */
										esc_html__('Access stops on %s.', 'my-site-hand'),
										esc_html(wp_date((string) get_option('date_format'), $my_site_hand_expires))
									);
								}
								if ('signin' === $my_site_hand_token['source']) {
									echo ' ';
									if ('' !== $my_site_hand_token['client_host']) {
										printf(
											/* translators: %s: domain, e.g. claude.ai */
											esc_html__('Signed in through %s.', 'my-site-hand'),
											esc_html($my_site_hand_token['client_host'])
										);
									} else {
										esc_html_e('Signed in on a computer.', 'my-site-hand');
									}
								}
								?></span>
							</div>
							<?php if ($my_site_hand_expired): ?>
								<span class="msh-pill msh-pill--bad"><?php esc_html_e('Access ended', 'my-site-hand'); ?></span>
							<?php elseif (!$my_site_hand_serving): ?>
								<span class="msh-pill msh-pill--warn"><?php esc_html_e('Paused', 'my-site-hand'); ?></span>
							<?php elseif ($my_site_hand_used): ?>
								<span class="msh-pill msh-pill--ok"><?php esc_html_e('Connected', 'my-site-hand'); ?></span>
							<?php else: ?>
								<span class="msh-pill"><?php esc_html_e('Waiting for first use', 'my-site-hand'); ?></span>
							<?php endif; ?>
						</div>

						<?php if ($my_site_hand_expired): ?>
							<p class="msh-app-now"><?php esc_html_e('Connect it again if you still use it.', 'my-site-hand'); ?></p>
						<?php else: ?>
							<form class="msh-app-level" data-msh-level="<?php echo absint($my_site_hand_token['id']); ?>" data-msh-now="<?php echo esc_attr($my_site_hand_access['level']); ?>">
								<h3 class="msh-h3"><?php
								printf(
									/* translators: %s: name of an AI app */
									esc_html__('What may %s do?', 'my-site-hand'),
									esc_html($my_site_hand_label)
								);
								?></h3>
								<div class="msh-levels" role="radiogroup" aria-label="<?php esc_attr_e('What may it do?', 'my-site-hand'); ?>">
									<?php foreach ($my_site_hand_levels as $my_site_hand_level => $my_site_hand_info): ?>
										<label class="msh-choice">
											<input type="radio" name="access_level" value="<?php echo esc_attr($my_site_hand_level); ?>" required <?php checked($my_site_hand_access['level'], $my_site_hand_level); ?> />
											<span><strong><?php echo esc_html($my_site_hand_info['label']); ?></strong><?php echo esc_html($my_site_hand_info['text']); ?></span>
										</label>
									<?php endforeach; ?>
								</div>

								<?php if (!isset($my_site_hand_levels[$my_site_hand_access['level']])): ?>
									<p class="msh-app-now" data-msh-rules="<?php echo esc_attr($my_site_hand_access['level']); ?>"><b><?php echo esc_html($my_site_hand_access['label']); ?>.</b> <?php echo esc_html($my_site_hand_access['text']); ?> <?php esc_html_e('Picking one of the three replaces this.', 'my-site-hand'); ?></p>
								<?php endif; ?>
								<?php foreach ($my_site_hand_levels as $my_site_hand_level => $my_site_hand_info): ?>
									<div class="msh-rules" data-msh-rules="<?php echo esc_attr($my_site_hand_level); ?>"<?php echo $my_site_hand_access['level'] === $my_site_hand_level ? '' : ' hidden'; ?>>
										<div>
											<p><?php esc_html_e('It can', 'my-site-hand'); ?></p>
											<ul>
												<?php foreach ($my_site_hand_info['can'] as $my_site_hand_rule): ?>
													<li class="is-yes"><?php UI::icon('check', 20); ?><?php echo esc_html($my_site_hand_rule); ?></li>
												<?php endforeach; ?>
											</ul>
										</div>
										<div>
											<p><?php esc_html_e('It cannot', 'my-site-hand'); ?></p>
											<ul>
												<?php foreach ($my_site_hand_info['cannot'] as $my_site_hand_rule): ?>
													<li class="is-no"><?php UI::icon('cross', 20); ?><?php echo esc_html($my_site_hand_rule); ?></li>
												<?php endforeach; ?>
											</ul>
										</div>
									</div>
								<?php endforeach; ?>

								<div class="msh-app-save" hidden>
									<button type="submit" class="msh-btn msh-btn--primary"><?php esc_html_e('Save', 'my-site-hand'); ?></button>
									<button type="reset" class="msh-btn"><?php esc_html_e('Cancel', 'my-site-hand'); ?></button>
									<span><?php esc_html_e('Not saved yet.', 'my-site-hand'); ?></span>
								</div>
							</form>
						<?php endif; ?>

						<?php if (!empty($my_site_hand_token['allowed_ips'])): ?>
							<p class="msh-small"><?php
							printf(
								/* translators: %s: comma-separated list of allowed IPs */
								esc_html__('Only from: %s', 'my-site-hand'),
								esc_html($my_site_hand_token['allowed_ips'])
							);
							?></p>
						<?php endif; ?>

						<div class="msh-between msh-app-foot">
							<a class="msh-textlink" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-audit&who=' . (int) $my_site_hand_token['id'])); ?>"><?php
							printf(
								/* translators: %s: name of an AI app */
								esc_html__('See what %s changed', 'my-site-hand'),
								esc_html($my_site_hand_label)
							);
							?></a>
							<div class="msh-app-more">
								<a class="msh-textlink msh-textlink--quiet" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-abilities')); ?>"><?php esc_html_e('Choose exact actions', 'my-site-hand'); ?></a>
								<button type="button" class="msh-textlink msh-textlink--bad"
									onclick="mshTokens.revokeToken(<?php echo absint($my_site_hand_token['id']); ?>, <?php echo esc_attr((string) wp_json_encode($my_site_hand_label)); ?>)"><?php esc_html_e('Disconnect', 'my-site-hand'); ?></button>
							</div>
						</div>
					</section>
				<?php endforeach; ?>

				<a class="msh-add" href="<?php echo esc_url($my_site_hand_page . '&connect=1'); ?>">
					<span class="msh-avatars"><?php UI::avatar('Claude', true); ?><?php UI::avatar('ChatGPT', true); ?></span>
					<span class="msh-row-text">
						<strong><?php echo $my_site_hand_tokens ? esc_html__('Connect another AI app', 'my-site-hand') : esc_html__('Connect an AI app', 'my-site-hand'); ?></strong>
						<span><?php esc_html_e('Claude, ChatGPT, Cursor and others. Takes about a minute.', 'my-site-hand'); ?></span>
					</span>
					<?php UI::icon('arrow', 20); ?>
				</a>

				<p class="msh-small msh-app-limits"><?php
				printf(
					/* translators: 1: number of allowed actions, 2: total number of actions */
					esc_html__('%1$d of %2$d actions are turned on. An action you turn off is off for every AI app.', 'my-site-hand'),
					(int) count($my_site_hand_abilities),
					(int) count($my_site_hand_registry->get_all())
				);
				?>
				<?php if (!$my_site_hand_tokens): ?>
					<a href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-abilities')); ?>"><?php esc_html_e('Choose exact actions', 'my-site-hand'); ?></a>
				<?php endif; ?>
				</p>
			</div>
		</div>
		<?php endif; ?>
	</div>

	<?php if ($my_site_hand_adding): ?>
	<!-- Generate Token Modal -->
	<div id="msh-generate-modal" class="msh-modal-overlay" style="display:none;" role="dialog" aria-modal="true"
		data-done="<?php echo esc_url($my_site_hand_page); ?>" aria-label="<?php esc_attr_e('Connect with an access key', 'my-site-hand'); ?>">
		<div class="msh-modal">
			<!-- Access key, step 1: name and access -->
			<div id="msh-modal-create-step">
				<div class="msh-modal-header">
					<h3 id="msh-modal-title"><?php esc_html_e('Connect with an access key', 'my-site-hand'); ?></h3>
					<button type="button" class="msh-modal-close" onclick="mshTokens.closeModal()" aria-label="<?php esc_attr_e('Close', 'my-site-hand'); ?>">&times;</button>
				</div>
				<div class="msh-modal-body">
					<form id="msh-generate-token-form">
						<!-- Token name -->
						<div class="msh-form-group">
							<label class="msh-form-label-caps" for="msh-token-label"><?php esc_html_e('Which app is this for?', 'my-site-hand'); ?></label>
							<input type="text" id="msh-token-label" name="label" class="msh-input"
								placeholder="<?php esc_attr_e('For example: Claude on my laptop', 'my-site-hand'); ?>"
								required oninput="mshTokens.updateSubmitButtonState()" />
							<p class="msh-hint"><?php esc_html_e('You will see this name in History next to everything it does.', 'my-site-hand'); ?></p>
						</div>

						<!-- Scopes -->
						<div class="msh-form-group">
							<span class="msh-form-label-caps" id="msh-access-label"><?php esc_html_e('What may it do?', 'my-site-hand'); ?></span>
							<div class="msh-choices" role="radiogroup" aria-labelledby="msh-access-label">
								<?php foreach ($my_site_hand_levels as $my_site_hand_level => $my_site_hand_info): ?>
									<label class="msh-choice">
										<input type="radio" name="access_type" value="<?php echo esc_attr($my_site_hand_level); ?>" <?php checked(Access_Levels::DRAFTS, $my_site_hand_level); ?> onchange="mshTokens.onAccessTypeChange()" />
										<span><strong><?php echo esc_html($my_site_hand_info['label']); ?></strong><?php echo esc_html($my_site_hand_info['text']); ?></span>
									</label>
								<?php endforeach; ?>
								<label class="msh-choice">
									<input type="radio" name="access_type" value="limited" onchange="mshTokens.onAccessTypeChange()" />
									<span><strong><?php esc_html_e('Exact actions', 'my-site-hand'); ?></strong><?php esc_html_e('You pick them one by one.', 'my-site-hand'); ?></span>
								</label>
							</div>

							<div id="msh-scopes-selection-area" style="display: none; margin-top: 14px;">
								<div class="msh-scopes-list">
									<!-- Read -->
									<div class="msh-scope-card" onclick="mshTokens.toggleScopeCard('read')">
										<input type="checkbox" id="msh-scope-read" class="msh-scope-checkbox" onchange="mshTokens.onScopeCheckboxChange(event, 'read')" onclick="event.stopPropagation()" />
										<div class="msh-scope-card-info">
											<strong class="msh-scope-card-title"><?php esc_html_e('Look', 'my-site-hand'); ?></strong>
											<p class="msh-scope-card-desc"><?php esc_html_e('See pages, posts, files and people', 'my-site-hand'); ?></p>
										</div>
									</div>

									<!-- Write -->
									<div class="msh-scope-card" onclick="mshTokens.toggleScopeCard('write')">
										<input type="checkbox" id="msh-scope-write" class="msh-scope-checkbox" onchange="mshTokens.onScopeCheckboxChange(event, 'write')" onclick="event.stopPropagation()" />
										<div class="msh-scope-card-info">
											<strong class="msh-scope-card-title"><?php esc_html_e('Write', 'my-site-hand'); ?></strong>
											<p class="msh-scope-card-desc"><?php esc_html_e('Create and change pages and posts', 'my-site-hand'); ?></p>
										</div>
									</div>

									<!-- Admin -->
									<div class="msh-scope-card" onclick="mshTokens.toggleScopeCard('admin')">
										<input type="checkbox" id="msh-scope-admin" class="msh-scope-checkbox" onchange="mshTokens.onScopeCheckboxChange(event, 'admin')" onclick="event.stopPropagation()" />
										<div class="msh-scope-card-info">
											<strong class="msh-scope-card-title"><?php esc_html_e('Delete and replace', 'my-site-hand'); ?></strong>
											<p class="msh-scope-card-desc"><?php esc_html_e('Delete content, put a new website live', 'my-site-hand'); ?></p>
										</div>
									</div>

									<!-- Custom -->
									<div class="msh-scope-card" id="msh-scope-card-custom" onclick="mshTokens.toggleScopeCard('custom')">
										<input type="checkbox" id="msh-scope-custom" class="msh-scope-checkbox" onchange="mshTokens.onScopeCheckboxChange(event, 'custom')" onclick="event.stopPropagation()" />
										<div class="msh-scope-card-info">
											<strong class="msh-scope-card-title"><?php esc_html_e('One by one', 'my-site-hand'); ?></strong>
											<p class="msh-scope-card-desc"><?php esc_html_e('Open the full list and tick what you want', 'my-site-hand'); ?></p>
										</div>
									</div>
								</div>

								<!-- Custom abilities list -->
								<div id="msh-custom-abilities-wrapper" class="msh-custom-abilities-wrapper" style="display: none;">
									<div class="msh-abilities-check" style="margin-top: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; max-height: 220px; overflow-y: auto; padding: 12px;">
										<?php foreach ($my_site_hand_abilities as $my_site_hand_ability):
											$my_site_hand_ab_readonly = !empty($my_site_hand_ability['annotations']['readonly']);
											$my_site_hand_ab_destructive = !empty($my_site_hand_ability['annotations']['destructive']);

											$my_site_hand_scope_type = 'write';
											if ($my_site_hand_ab_readonly) {
												$my_site_hand_scope_type = 'read';
											} elseif ($my_site_hand_ab_destructive) {
												$my_site_hand_scope_type = 'admin';
											}
											?>
											<label class="msh-checkbox-label" style="padding: 3px 0; display: flex; align-items: center; gap: 8px;">
												<input type="checkbox" name="abilities[]"
													value="<?php echo esc_attr($my_site_hand_ability['name']); ?>"
													data-scope="<?php echo esc_attr($my_site_hand_scope_type); ?>"
													onchange="mshTokens.onCustomAbilityChange('<?php echo esc_js($my_site_hand_scope_type); ?>')" />
												<span style="font-size: 12.5px;"><?php echo esc_html($my_site_hand_ability['label']); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</div>

								<div id="msh-scopes-validation-msg" style="display: none; color: var(--msh-r); font-size: 12px; margin-top: 8px;">
									<?php esc_html_e('Pick at least one action.', 'my-site-hand'); ?>
								</div>
							</div>
						</div>

						<details class="msh-more">
							<summary><?php esc_html_e('More options', 'my-site-hand'); ?></summary>
						<!-- Expires -->
						<div class="msh-form-group">
							<label class="msh-form-label-caps" for="msh-token-expires"><?php esc_html_e('Stop access', 'my-site-hand'); ?></label>
							<select id="msh-token-expires" name="expires_at" class="msh-select">
								<option value="6_months" selected><?php esc_html_e('After 6 months', 'my-site-hand'); ?></option>
								<option value="30_days"><?php esc_html_e('After 30 days', 'my-site-hand'); ?></option>
								<option value="90_days"><?php esc_html_e('After 90 days', 'my-site-hand'); ?></option>
								<option value="1_year"><?php esc_html_e('After 1 year', 'my-site-hand'); ?></option>
								<option value="never"><?php esc_html_e('Never', 'my-site-hand'); ?></option>
							</select>
						</div>

						<!-- Allowed IPs -->
						<div class="msh-form-group">
							<label class="msh-form-label-caps" for="msh-token-allowed-ips"><?php esc_html_e('Only from these IP addresses (optional)', 'my-site-hand'); ?></label>
							<textarea id="msh-token-allowed-ips" name="allowed_ips" class="msh-input" rows="2"
								placeholder="<?php esc_attr_e('203.0.113.45, 198.51.100.0/24', 'my-site-hand'); ?>" oninput="mshTokens.updateSubmitButtonState()"></textarea>
							<p class="msh-hint"><?php esc_html_e('Leave this empty if you are not sure. Separate addresses with commas. Ranges such as /24 work for IPv4.', 'my-site-hand'); ?></p>
							<button type="button" class="msh-btn msh-btn--sm" style="margin-top: 8px;" onclick="mshTokens.insertCurrentIp('<?php echo esc_js(\MySiteHand\Ip_Utils::get_client_ip()); ?>')">
								<?php esc_html_e('Use my address', 'my-site-hand'); ?>
							</button>
							<div id="msh-ips-validation-msg" style="display: none; color: var(--msh-r); font-size: 14px; margin-top: 6px;"></div>
						</div>
						</details>
					</form>
				</div>
				<div class="msh-modal-footer">
					<button type="button" class="msh-btn" onclick="mshTokens.closeModal()">
						<?php esc_html_e('Cancel', 'my-site-hand'); ?>
					</button>
					<button type="button" id="msh-submit-token" class="msh-btn msh-btn--primary msh-btn--disabled" disabled onclick="mshTokens.generateToken()">
						<?php esc_html_e('Continue', 'my-site-hand'); ?>
					</button>
				</div>
			</div>

			<!-- Step 2: Token created -->
			<div id="msh-modal-created-step" style="display: none;">
				<div class="msh-modal-header">
					<h3><?php esc_html_e('Now set up your app', 'my-site-hand'); ?></h3>
					<button type="button" class="msh-modal-close" onclick="mshTokens.closeModal()" aria-label="<?php esc_attr_e('Close', 'my-site-hand'); ?>">&times;</button>
				</div>
				<div class="msh-modal-body">
					<div class="msh-token-created-warning">
						<div class="msh-token-created-warning-icon">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 11 2 2 4-4"></path></svg>
						</div>
						<div class="msh-token-created-warning-text">
							<strong><?php esc_html_e('This is the key to your website. Copy it now.', 'my-site-hand'); ?></strong>
							<?php esc_html_e('It is shown once. If you lose it, connect the app again.', 'my-site-hand'); ?>
						</div>
					</div>

					<div class="msh-form-group">
						<label class="msh-form-label-caps"><?php esc_html_e('Access key (API token)', 'my-site-hand'); ?></label>
						<div class="msh-token-reveal-input-wrap">
							<input type="password" id="msh-new-token-value-masked" class="msh-token-value-display" readonly value="" />
							<input type="text" id="msh-new-token-value" class="msh-token-value-display" style="display: none;" readonly value="" />
							<button type="button" class="msh-token-toggle-visibility-btn" onclick="mshTokens.toggleTokenVisibility()" aria-label="<?php esc_attr_e('Toggle visibility', 'my-site-hand'); ?>">
								<svg id="msh-eye-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
								<svg id="msh-eye-off-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square" style="display: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
							</button>
							<button type="button" id="msh-copy-token-btn" class="msh-btn msh-btn--primary msh-token-copy-btn">
								<?php echo wp_kses($my_site_hand_copy_icon, $my_site_hand_svg_allowed); ?>
								<span><?php esc_html_e('Copy', 'my-site-hand'); ?></span>
							</button>
						</div>
					</div>

					<!-- Connection guides -->
					<div class="msh-connection-guide-modal-wrap">
						<div class="msh-os-tabs">
							<button type="button" id="msh-client-tab-claude" class="msh-os-tab msh-os-tab--active" onclick="mshTokens.switchClientTab('claude')">
								<?php UI::logo('claude', 18); ?>
								<?php esc_html_e('Claude Desktop', 'my-site-hand'); ?>
							</button>
							<button type="button" id="msh-client-tab-cursor" class="msh-os-tab" onclick="mshTokens.switchClientTab('cursor')">
								<?php esc_html_e('Cursor and others', 'my-site-hand'); ?>
							</button>
						</div>

						<!-- Claude Desktop -->
						<div id="msh-claude-panel" class="msh-modal-panel-body">
							<label class="msh-field-label"><?php esc_html_e('Your computer', 'my-site-hand'); ?></label>
							<div class="msh-os-tabs" style="width: fit-content; margin-bottom: 16px;">
								<button type="button" id="msh-os-tab-windows" class="msh-os-tab msh-os-tab--active" onclick="mshTokens.switchOsTab('windows')">
									<?php esc_html_e('Windows', 'my-site-hand'); ?>
								</button>
								<button type="button" id="msh-os-tab-mac" class="msh-os-tab" onclick="mshTokens.switchOsTab('mac')">
									<?php esc_html_e('macOS', 'my-site-hand'); ?>
								</button>
								<button type="button" id="msh-os-tab-linux" class="msh-os-tab" onclick="mshTokens.switchOsTab('linux')">
									<?php esc_html_e('Linux', 'my-site-hand'); ?>
								</button>
							</div>

							<div class="msh-connection-steps">
								<div class="msh-step">
									<div class="msh-step-label">
										<span class="msh-step-num">1</span><?php esc_html_e('Paste this in a terminal and press Enter', 'my-site-hand'); ?>
									</div>
									<div class="msh-token-value-wrap">
										<input type="text" id="msh-claude-step-1" class="msh-token-value" readonly value="npm install -g mcp-remote" />
										<button type="button" class="msh-copy-btn" onclick="msh.copyText('msh-claude-step-1')">
											<?php esc_html_e('Copy', 'my-site-hand'); ?>
										</button>
									</div>
								</div>

								<div class="msh-step">
									<div class="msh-step-label">
										<span class="msh-step-num">2</span><?php esc_html_e('When it has finished, paste this one', 'my-site-hand'); ?>
									</div>
									<div class="msh-token-value-wrap">
										<input type="text" id="msh-claude-step-2" class="msh-token-value" readonly placeholder="…" />
										<button type="button" class="msh-copy-btn" onclick="msh.copyText('msh-claude-step-2')">
											<?php esc_html_e('Copy', 'my-site-hand'); ?>
										</button>
									</div>
								</div>
							</div>

							<div class="msh-node-note">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
								<span><?php esc_html_e('Then close Claude Desktop and open it again.', 'my-site-hand'); ?>
									<?php
									printf(
										/* translators: %s: link to nodejs.org */
										esc_html__('This needs Node.js. If the first line fails, install the LTS version from %s and try again.', 'my-site-hand'),
										'<a href="https://nodejs.org/" target="_blank" rel="noopener">nodejs.org</a>'
									); ?></span>
							</div>
						</div>

						<!-- Cursor -->
						<div id="msh-cursor-panel" class="msh-modal-panel-body" style="display:none;">
							<div class="msh-form-group">
								<label class="msh-field-label"><?php esc_html_e('Server URL', 'my-site-hand'); ?></label>
								<div class="msh-token-value-wrap">
									<input type="text" id="msh-cursor-url" class="msh-token-value" readonly />
									<button type="button" class="msh-copy-btn" onclick="msh.copyText('msh-cursor-url')">
										<?php esc_html_e('Copy', 'my-site-hand'); ?>
									</button>
								</div>
							</div>

							<div class="msh-form-group">
								<label class="msh-field-label"><?php esc_html_e('Type', 'my-site-hand'); ?></label>
								<div class="msh-token-value-wrap">
									<input type="text" id="msh-cursor-type" class="msh-token-value" readonly value="http" />
									<button type="button" class="msh-copy-btn" onclick="msh.copyText('msh-cursor-type')">
										<?php esc_html_e('Copy', 'my-site-hand'); ?>
									</button>
								</div>
							</div>

							<div class="msh-form-group">
								<label class="msh-field-label"><?php esc_html_e('Authorization header', 'my-site-hand'); ?></label>
								<div class="msh-token-value-wrap">
									<input type="text" id="msh-cursor-auth" class="msh-token-value" readonly />
									<button type="button" class="msh-copy-btn" onclick="msh.copyText('msh-cursor-auth')">
										<?php esc_html_e('Copy', 'my-site-hand'); ?>
									</button>
								</div>
							</div>

							<p class="msh-hint"><?php esc_html_e('In Cursor: Settings → Features → MCP Servers → Add new MCP server. Set Type to HTTP, then paste the URL and the Authorization header.', 'my-site-hand'); ?></p>
						</div>
					</div>
				</div>
				<div class="msh-modal-footer">
					<button type="button" id="msh-close-done-btn" class="msh-btn msh-btn--primary msh-btn--full-width" onclick="mshTokens.closeModal()">
						<?php esc_html_e('Done', 'my-site-hand'); ?>
					</button>
				</div>
			</div>
		</div>
	</div>

	<?php endif; ?>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
