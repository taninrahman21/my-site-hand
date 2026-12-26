<?php
/**
 * Home: how the website is doing, what to do next, what changed, and AI help.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

use MySiteHand\Activity;
use MySiteHand\Admin\UI;
use MySiteHand\Plain_Words;

$my_site_hand_plugin  = \MySiteHand\Plugin::get_instance();
$my_site_hand_welcome = get_option('mysitehand_show_welcome')
	&& !get_user_meta(get_current_user_id(), 'mysitehand_welcome_dismissed', true);
?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-main-content">
		<div class="msh-container">
<?php
if ($my_site_hand_welcome):
	require MYSITEHAND_PATH . 'templates/partials/welcome.php';
else:
	// What needs the owner.
	$my_site_hand_scanner = $my_site_hand_plugin->get_site_health_scanner();
	$my_site_hand_report  = $my_site_hand_scanner->get_latest_report();
	$my_site_hand_todos   = Plain_Words::to_dos($my_site_hand_scanner, $my_site_hand_report);
	$my_site_hand_urgent  = count(array_filter($my_site_hand_todos, static fn($t) => 'notice' !== $t['severity']));
	$my_site_hand_health  = admin_url('admin.php?page=my-site-hand-health');

	// The website itself.
	$my_site_hand_builder = admin_url('admin.php?page=my-site-hand-builder');
	$my_site_hand_staged  = $my_site_hand_plugin->get_site_builder()->get_staged(get_current_user_id());
	$my_site_hand_live    = $my_site_hand_plugin->get_site_applier()->live_summary();
	$my_site_hand_pages   = (int) (wp_count_posts('page')->publish ?? 0);
	$my_site_hand_edited  = strtotime((string) get_lastpostmodified('gmt', 'any') . ' GMT');

	// Changes and AI apps.
	$my_site_hand_activity = new Activity(
		$my_site_hand_plugin->get_audit_logger(),
		$my_site_hand_plugin->get_abilities_registry(),
		$my_site_hand_plugin->get_site_applier(),
		$my_site_hand_plugin->get_auth_manager()
	);
	$my_site_hand_changes = array_slice($my_site_hand_activity->get_changes(['per_page' => 5])['changes'], 0, 3);
	$my_site_hand_apps    = array_values(array_filter(
		$my_site_hand_plugin->get_auth_manager()->list_tokens(0),
		static fn($t) => 1 === (int) $t['is_active'] && (empty($t['expires_at']) || strtotime($t['expires_at']) >= time())
	));
	$my_site_hand_ai_on   = (bool) get_option('mysitehand_enabled', true);
	$my_site_hand_ideas   = [
		__('Write a post about what is new this month and save it as a draft.', 'my-site-hand'),
		__('Read my home page and tell me what a new visitor would not understand.', 'my-site-hand'),
		__('Which of my pages have no Google summary? Write one for each and show me first.', 'my-site-hand'),
		__('List my five oldest posts and tell me which ones need an update.', 'my-site-hand'),
		__('Look for spelling mistakes on my pages and list them.', 'my-site-hand'),
	];
	?>
			<div class="msh-head">
				<div>
					<h1 class="msh-h1"><?php
					if (null === $my_site_hand_report) {
						esc_html_e('Your website is live. Let us look it over.', 'my-site-hand');
					} elseif (0 === $my_site_hand_urgent) {
						esc_html_e('Your website is live. Nothing needs you.', 'my-site-hand');
					} elseif (1 === $my_site_hand_urgent) {
						esc_html_e('Your website is live. One thing needs you.', 'my-site-hand');
					} else {
						printf(
							/* translators: %d: number of things to do, two or more */
							esc_html(_n('Your website is live. %d thing needs you.', 'Your website is live. %d things need you.', $my_site_hand_urgent, 'my-site-hand')),
							(int) $my_site_hand_urgent
						);
					}
					?></h1>
					<p class="msh-lead"><?php
					if (null === $my_site_hand_report) {
						esc_html_e('The first checkup takes about 30 seconds and changes nothing.', 'my-site-hand');
					} elseif (0 === $my_site_hand_urgent) {
						esc_html_e('A good day to write something new.', 'my-site-hand');
					} else {
						esc_html_e('Start with the first one.', 'my-site-hand');
					}
					?></p>
				</div>
			</div>

			<div class="msh-home">

				<!-- The website -->
				<section class="msh-panel msh-panel--flush" aria-labelledby="msh-home-site">
					<div class="msh-sitepic" data-msh-sitepic>
						<?php // The real front page, scaled down. Sandboxed without scripts, so it counts no visit and plays nothing. ?>
						<iframe src="<?php echo esc_url(home_url('/')); ?>" title="<?php esc_attr_e('Your home page', 'my-site-hand'); ?>"
							sandbox="allow-same-origin" loading="lazy" tabindex="-1" aria-hidden="true"></iframe>
						<span class="msh-sitepic-name" aria-hidden="true"><?php echo esc_html(get_bloginfo('name')); ?></span>
					</div>
					<div class="msh-panel-body">
						<div class="msh-between">
							<div>
								<h2 class="msh-h2" id="msh-home-site"><?php echo esc_html(get_bloginfo('name') ?: __('Your website', 'my-site-hand')); ?></h2>
								<p class="msh-small"><?php
								printf(
									/* translators: %d: number of published pages */
									esc_html(_n('%d page.', '%d pages.', $my_site_hand_pages, 'my-site-hand')),
									(int) $my_site_hand_pages
								);
								if ($my_site_hand_edited) {
									echo ' ';
									printf(
										/* translators: %s: time difference, e.g. "2 days" */
										esc_html__('Last changed %s ago.', 'my-site-hand'),
										esc_html(human_time_diff($my_site_hand_edited))
									);
								}
								?></p>
							</div>
							<span class="msh-pill msh-pill--ok"><?php UI::icon('check', 16); ?><?php esc_html_e('Live', 'my-site-hand'); ?></span>
						</div>

						<?php if ($my_site_hand_staged): ?>
							<p class="msh-note"><?php
							printf(
								/* translators: %s: starter site name */
								esc_html__('You also have a private draft: %s. Only you can see it.', 'my-site-hand'),
								esc_html($my_site_hand_staged['name'])
							);
							?></p>
						<?php endif; ?>

						<div class="msh-actions">
							<?php if ($my_site_hand_staged): ?>
								<a class="msh-btn msh-btn--primary" href="<?php echo esc_url(add_query_arg('view', 'editor', $my_site_hand_builder)); ?>"><?php UI::icon('pencil', 18); ?><?php esc_html_e('Continue your draft', 'my-site-hand'); ?></a>
							<?php elseif ($my_site_hand_live): ?>
								<a class="msh-btn msh-btn--primary" href="<?php echo esc_url($my_site_hand_builder); ?>"><?php UI::icon('pencil', 18); ?><?php esc_html_e('Edit website', 'my-site-hand'); ?></a>
							<?php else: ?>
								<a class="msh-btn msh-btn--primary" href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>"><?php UI::icon('pencil', 18); ?><?php esc_html_e('Edit pages', 'my-site-hand'); ?></a>
							<?php endif; ?>
							<a class="msh-btn" href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener"><?php UI::icon('eye', 18); ?><?php esc_html_e('View it', 'my-site-hand'); ?></a>
							<?php if (!$my_site_hand_staged && !$my_site_hand_live): ?>
								<a class="msh-textlink" href="<?php echo esc_url(add_query_arg('view', 'gallery', $my_site_hand_builder)); ?>"><?php esc_html_e('Start a new website', 'my-site-hand'); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</section>

				<!-- What to do -->
				<section class="msh-panel" aria-labelledby="msh-home-next">
					<h2 class="msh-h2" id="msh-home-next"><?php esc_html_e('Do these next', 'my-site-hand'); ?></h2>

					<?php if (null === $my_site_hand_report): ?>
						<div class="msh-blank">
							<span class="msh-tile"><?php UI::icon('checkup', 22); ?></span>
							<p><?php esc_html_e('We look for broken links, images nobody described and pages that are hard to find on Google.', 'my-site-hand'); ?></p>
							<a class="msh-btn msh-btn--primary" href="<?php echo esc_url(add_query_arg('msh-autoscan', '1', $my_site_hand_health)); ?>"><?php esc_html_e('Start the checkup', 'my-site-hand'); ?></a>
						</div>
					<?php else: ?>
						<?php if (!$my_site_hand_todos): ?>
							<div class="msh-blank">
								<span class="msh-tile msh-tile--ok"><?php UI::icon('check', 22); ?></span>
								<p><?php esc_html_e('Everything we checked is fine.', 'my-site-hand'); ?></p>
							</div>
						<?php endif; ?>
						<ul class="msh-rows">
							<?php foreach (array_slice($my_site_hand_todos, 0, 3) as $my_site_hand_todo): ?>
								<li class="msh-row">
									<span class="msh-tile msh-tile--<?php echo esc_attr($my_site_hand_todo['severity']); ?>"><?php UI::icon($my_site_hand_todo['icon'], 22); ?></span>
									<div class="msh-row-text">
										<strong><?php echo esc_html($my_site_hand_todo['title']); ?></strong>
										<span><?php echo esc_html($my_site_hand_todo['why']); ?></span>
									</div>
									<a class="msh-btn" href="<?php echo esc_url($my_site_hand_health . '#check-' . $my_site_hand_todo['id']); ?>"
										aria-label="<?php echo esc_attr(Plain_Words::button($my_site_hand_todo['id']) . ': ' . $my_site_hand_todo['title']); ?>"><?php echo esc_html(Plain_Words::button($my_site_hand_todo['id'])); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
						<div class="msh-between msh-panel-foot">
							<p class="msh-small"><?php
							printf(
								/* translators: %s: score out of 100, in bold */
								esc_html__('Website score: %s', 'my-site-hand'),
								'<b>' . esc_html(sprintf(
									/* translators: %d: score from 0 to 100 */
									__('%d out of 100', 'my-site-hand'),
									(int) $my_site_hand_report['score']
								)) . '</b>'
							);
							?></p>
							<a class="msh-textlink" href="<?php echo esc_url($my_site_hand_health); ?>"><?php esc_html_e('See full checkup', 'my-site-hand'); ?></a>
						</div>
					<?php endif; ?>
				</section>

				<!-- Latest changes -->
				<section class="msh-panel" aria-labelledby="msh-home-changes">
					<div class="msh-between">
						<h2 class="msh-h2" id="msh-home-changes"><?php esc_html_e('Latest changes', 'my-site-hand'); ?></h2>
						<a class="msh-textlink" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-audit')); ?>"><?php esc_html_e('See all', 'my-site-hand'); ?></a>
					</div>
					<?php if (!$my_site_hand_changes): ?>
						<div class="msh-blank">
							<span class="msh-tile"><?php UI::icon('history', 22); ?></span>
							<p><?php esc_html_e('Nothing yet. What you fix here and what your AI apps change will be listed, so you always know what happened.', 'my-site-hand'); ?></p>
						</div>
					<?php else: ?>
						<ul class="msh-rows">
							<?php foreach ($my_site_hand_changes as $my_site_hand_change): ?>
								<li class="msh-row">
									<div class="msh-row-text">
										<strong><?php echo esc_html($my_site_hand_change['title']); ?></strong>
										<span><?php echo esc_html(trim(
											sprintf(
												/* translators: 1: who made the change, 2: time difference, e.g. "2 hours" */
												__('%1$s, %2$s ago.', 'my-site-hand'),
												$my_site_hand_change['who'],
												human_time_diff($my_site_hand_change['time'])
											) . ' ' . $my_site_hand_change['note']
										)); ?></span>
									</div>
									<?php if ($my_site_hand_change['action']): ?>
										<a class="msh-btn" href="<?php echo esc_url($my_site_hand_change['action']['url']); ?>"
											aria-label="<?php echo esc_attr($my_site_hand_change['action']['label'] . ': ' . $my_site_hand_change['title']); ?>"><?php UI::icon($my_site_hand_change['action']['icon'], 18); ?><?php echo esc_html($my_site_hand_change['action']['label']); ?></a>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>

				<!-- AI helper -->
				<section class="msh-panel" aria-labelledby="msh-home-ai">
					<div class="msh-between">
						<h2 class="msh-h2" id="msh-home-ai"><?php esc_html_e('Your AI helper', 'my-site-hand'); ?></h2>
						<?php if ($my_site_hand_apps): ?>
							<a class="msh-textlink" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>"><?php esc_html_e('Manage', 'my-site-hand'); ?></a>
						<?php endif; ?>
					</div>

					<?php if (!$my_site_hand_apps): ?>
						<div class="msh-blank">
							<span class="msh-avatars"><?php UI::avatar('Claude', true); ?><?php UI::avatar('ChatGPT', true); ?></span>
							<p><?php esc_html_e('Do you use Claude, ChatGPT, Cursor or another AI app? Connect it and ask it to write, check and tidy up your website. You choose what it may do.', 'my-site-hand'); ?></p>
							<a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens&connect=1')); ?>"><?php esc_html_e('Connect an AI app', 'my-site-hand'); ?></a>
						</div>
					<?php else:
						$my_site_hand_app    = $my_site_hand_apps[0];
						$my_site_hand_access = Plain_Words::access($my_site_hand_app, $my_site_hand_plugin->get_abilities_registry());
						?>
						<div class="msh-row msh-row--plain">
							<?php UI::avatar((string) $my_site_hand_app['label'], true, (string) $my_site_hand_app['client_host']); ?>
							<div class="msh-row-text">
								<strong><?php
								if (count($my_site_hand_apps) > 1) {
									printf(
										/* translators: %d: number of connected AI apps, two or more */
										esc_html(_n('%d AI app is connected', '%d AI apps are connected', count($my_site_hand_apps), 'my-site-hand')),
										(int) count($my_site_hand_apps)
									);
								} else {
									printf(
										/* translators: %s: name of an AI app */
										esc_html__('%s has access', 'my-site-hand'),
										esc_html((string) $my_site_hand_app['label'])
									);
								}
								?></strong>
								<span><?php echo esc_html($my_site_hand_ai_on
									? (count($my_site_hand_apps) > 1 ? __('Each one has its own limits.', 'my-site-hand') : $my_site_hand_access['text'])
									: __('Paused. No AI app can reach your website now.', 'my-site-hand')); ?></span>
							</div>
						</div>
						<div class="msh-try" data-msh-ideas="<?php echo esc_attr((string) wp_json_encode($my_site_hand_ideas)); ?>">
							<span class="msh-small"><b><?php esc_html_e('Try asking', 'my-site-hand'); ?></b></span>
							<p id="msh-idea" aria-live="polite"><?php echo esc_html($my_site_hand_ideas[0]); ?></p>
							<div class="msh-actions">
								<button type="button" class="msh-btn" onclick="msh.copyText('msh-idea')"><?php UI::icon('copy', 18); ?><?php esc_html_e('Copy', 'my-site-hand'); ?></button>
								<button type="button" class="msh-textlink" data-msh-next-idea><?php esc_html_e('Another idea', 'my-site-hand'); ?></button>
							</div>
						</div>
					<?php endif; ?>
				</section>
			</div>
<?php endif; ?>
		</div>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
