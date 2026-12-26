<?php
/**
 * History: changes in plain words, grouped by day.
 *
 * Included by audit-log.php, which provides $my_site_hand_activity.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

use MySiteHand\Activity;
use MySiteHand\Admin\UI;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters.
$my_site_hand_who  = isset($_GET['who']) ? sanitize_key(wp_unslash($_GET['who'])) : '';
$my_site_hand_page = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$my_site_hand_base   = admin_url('admin.php?page=my-site-hand-audit');
$my_site_hand_result = $my_site_hand_activity->get_changes([
	'per_page' => 30,
	'page'     => $my_site_hand_page,
	'who'      => $my_site_hand_who,
]);

$my_site_hand_days = [];
foreach ($my_site_hand_result['changes'] as $my_site_hand_change) {
	$my_site_hand_days[wp_date('Y-m-d', $my_site_hand_change['time'])][] = $my_site_hand_change;
}

$my_site_hand_people = [
	''    => __('Everyone', 'my-site-hand'),
	'you' => __('People', 'my-site-hand'),
];
// Only apps that still have access: a long list of old names helps nobody.
foreach ($my_site_hand_auth->list_tokens(0) as $my_site_hand_token) {
	if (1 === (int) $my_site_hand_token['is_active']) {
		$my_site_hand_people[(string) $my_site_hand_token['id']] = (string) $my_site_hand_token['label'];
	}
}
?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-main-content">
		<div class="msh-container">
			<div class="msh-head">
				<div>
					<h1 class="msh-h1"><?php esc_html_e('Everything that changed', 'my-site-hand'); ?></h1>
					<p class="msh-lead"><?php esc_html_e('What you did here and what your AI apps did. When something can be put back, the button is next to it.', 'my-site-hand'); ?></p>
				</div>
			</div>

			<nav class="msh-chips" aria-label="<?php esc_attr_e('Who made the change', 'my-site-hand'); ?>">
				<?php foreach ($my_site_hand_people as $my_site_hand_key => $my_site_hand_label):
					$my_site_hand_key = (string) $my_site_hand_key;
					?>
					<a class="msh-chip<?php echo $my_site_hand_who === $my_site_hand_key ? ' is-current' : ''; ?>"
						<?php echo $my_site_hand_who === $my_site_hand_key ? 'aria-current="true"' : ''; ?>
						href="<?php echo esc_url('' === $my_site_hand_key ? $my_site_hand_base : add_query_arg('who', $my_site_hand_key, $my_site_hand_base)); ?>"><?php echo esc_html($my_site_hand_label); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if (!$my_site_hand_days): ?>
				<div class="msh-panel">
					<div class="msh-blank">
						<span class="msh-tile"><?php UI::icon('history', 22); ?></span>
						<p><?php esc_html_e('No changes here yet. New ones appear on their own.', 'my-site-hand'); ?></p>
					</div>
				</div>
			<?php endif; ?>

			<?php foreach ($my_site_hand_days as $my_site_hand_changes): ?>
				<h2 class="msh-day"><?php echo esc_html(Activity::day_label($my_site_hand_changes[0]['time'])); ?></h2>
				<div class="msh-panel">
					<ul class="msh-rows">
						<?php foreach ($my_site_hand_changes as $my_site_hand_change): ?>
							<li class="msh-row">
								<?php UI::avatar($my_site_hand_change['who'], $my_site_hand_change['app'], $my_site_hand_change['host']); ?>
								<div class="msh-row-text">
									<strong><?php echo esc_html($my_site_hand_change['title']); ?></strong>
									<span><?php echo esc_html(trim($my_site_hand_change['who'] . ', ' . wp_date((string) get_option('time_format'), $my_site_hand_change['time']) . '. ' . $my_site_hand_change['note'])); ?></span>
								</div>
								<?php if ($my_site_hand_change['action']): ?>
									<a class="msh-btn" href="<?php echo esc_url($my_site_hand_change['action']['url']); ?>"
										aria-label="<?php echo esc_attr($my_site_hand_change['action']['label'] . ': ' . $my_site_hand_change['title']); ?>"><?php UI::icon($my_site_hand_change['action']['icon'], 18); ?><?php echo esc_html($my_site_hand_change['action']['label']); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<div class="msh-between msh-pagefoot">
				<div class="msh-actions">
					<?php if ($my_site_hand_page > 1): ?>
						<a class="msh-btn" href="<?php echo esc_url(add_query_arg(array_filter(['who' => $my_site_hand_who, 'paged' => $my_site_hand_page - 1]), $my_site_hand_base)); ?>"><?php esc_html_e('Newer', 'my-site-hand'); ?></a>
					<?php endif; ?>
					<?php if ($my_site_hand_page < $my_site_hand_result['pages']): ?>
						<a class="msh-btn" href="<?php echo esc_url(add_query_arg(array_filter(['who' => $my_site_hand_who, 'paged' => $my_site_hand_page + 1]), $my_site_hand_base)); ?>"><?php esc_html_e('Older', 'my-site-hand'); ?></a>
					<?php endif; ?>
				</div>
				<p class="msh-small">
					<?php
					printf(
						/* translators: %d: number of days changes are kept */
						esc_html__('Kept for %d days.', 'my-site-hand'),
						(int) get_option('mysitehand_log_retention_days', 30)
					);
					?>
					<a href="<?php echo esc_url(add_query_arg('view', 'log', $my_site_hand_base)); ?>"><?php esc_html_e('Open the full activity log', 'my-site-hand'); ?></a>
				</p>
			</div>
		</div>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
