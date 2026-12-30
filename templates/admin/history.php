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

	<div class="msh-pagehead">
		<h1><?php esc_html_e('What changed, and the way back', 'my-site-hand'); ?></h1>
		<nav class="msh-filt" aria-label="<?php esc_attr_e('Whose changes', 'my-site-hand'); ?>">
			<?php foreach ($my_site_hand_people as $my_site_hand_key => $my_site_hand_label):
				$my_site_hand_key = (string) $my_site_hand_key;
				?>
				<a <?php echo $my_site_hand_who === $my_site_hand_key ? 'aria-current="true"' : ''; ?>
					href="<?php echo esc_url('' === $my_site_hand_key ? $my_site_hand_base : add_query_arg('who', $my_site_hand_key, $my_site_hand_base)); ?>"><?php echo esc_html($my_site_hand_label); ?></a>
			<?php endforeach; ?>
		</nav>
	</div>

	<div class="msh-hist">
		<?php if (!$my_site_hand_days): ?>
			<p class="msh-hist-none"><?php esc_html_e('Nothing yet. Every change you or an AI app makes appears here, with a button to put it back.', 'my-site-hand'); ?></p>
		<?php endif; ?>

		<?php foreach ($my_site_hand_days as $my_site_hand_changes): ?>
			<h2><?php echo esc_html(Activity::day_label($my_site_hand_changes[0]['time'])); ?></h2>
			<?php foreach ($my_site_hand_changes as $my_site_hand_change): ?>
				<div class="msh-ev<?php echo $my_site_hand_change['undone'] ? ' is-undone' : ''; ?>">
					<time datetime="<?php echo esc_attr(gmdate('c', $my_site_hand_change['time'])); ?>"><?php echo esc_html(wp_date((string) get_option('time_format'), $my_site_hand_change['time'])); ?></time>
					<div>
						<b><?php echo esc_html($my_site_hand_change['title']); ?></b>
						<small><?php
						if ($my_site_hand_change['app']) {
							UI::avatar($my_site_hand_change['who'], true, $my_site_hand_change['host']);
						}
						echo esc_html(trim($my_site_hand_change['who'] . '. ' . $my_site_hand_change['note']));
						?> <span class="msh-ev-back"><?php esc_html_e('Put back.', 'my-site-hand'); ?></span></small>
						<?php if ('' !== $my_site_hand_change['old'] || '' !== $my_site_hand_change['now']): ?>
							<div class="msh-diff">
								<?php if ('' !== $my_site_hand_change['old']): ?>
									<del><span class="screen-reader-text"><?php esc_html_e('Before:', 'my-site-hand'); ?> </span><?php echo esc_html($my_site_hand_change['old']); ?></del>
								<?php endif; ?>
								<?php if ('' !== $my_site_hand_change['now']): ?>
									<ins><span class="screen-reader-text"><?php esc_html_e('Now:', 'my-site-hand'); ?> </span><?php echo esc_html($my_site_hand_change['now']); ?></ins>
								<?php endif; ?>
								<?php if ($my_site_hand_change['more']): ?>
									<span><?php
									printf(
										/* translators: %d: number of other changes in the same action */
										esc_html(_n('And %d more.', 'And %d more.', $my_site_hand_change['more'], 'my-site-hand')),
										(int) $my_site_hand_change['more']
									);
									?></span>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
					<?php if ($my_site_hand_change['swap']): ?>
						<button type="button" class="msh-btn" data-msh-swap="<?php echo esc_attr((string) $my_site_hand_change['id']); ?>"
							data-back="<?php esc_attr_e('Put back', 'my-site-hand'); ?>" data-again="<?php esc_attr_e('Do it again', 'my-site-hand'); ?>"
							aria-label="<?php echo esc_attr(($my_site_hand_change['undone'] ? __('Do it again', 'my-site-hand') : __('Put back', 'my-site-hand')) . ': ' . $my_site_hand_change['title']); ?>"><?php
							echo $my_site_hand_change['undone'] ? esc_html__('Do it again', 'my-site-hand') : esc_html__('Put back', 'my-site-hand');
							?></button>
					<?php elseif ($my_site_hand_change['action']): ?>
						<a class="msh-btn" href="<?php echo esc_url($my_site_hand_change['action']['url']); ?>"
							aria-label="<?php echo esc_attr($my_site_hand_change['action']['label'] . ': ' . $my_site_hand_change['title']); ?>"><?php echo esc_html($my_site_hand_change['action']['label']); ?></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endforeach; ?>

		<?php if ($my_site_hand_page > 1 || $my_site_hand_page < $my_site_hand_result['pages']): ?>
			<div class="msh-actions msh-hist-pages">
				<?php if ($my_site_hand_page > 1): ?>
					<a class="msh-btn" href="<?php echo esc_url(add_query_arg(array_filter(['who' => $my_site_hand_who, 'paged' => $my_site_hand_page - 1]), $my_site_hand_base)); ?>"><?php esc_html_e('Newer', 'my-site-hand'); ?></a>
				<?php endif; ?>
				<?php if ($my_site_hand_page < $my_site_hand_result['pages']): ?>
					<a class="msh-btn" href="<?php echo esc_url(add_query_arg(array_filter(['who' => $my_site_hand_who, 'paged' => $my_site_hand_page + 1]), $my_site_hand_base)); ?>"><?php esc_html_e('Older', 'my-site-hand'); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<p class="msh-hist-end">
			<?php
			printf(
				/* translators: 1: number of days changes are kept, 2: opening link tag to Settings, 3: closing link tag */
				esc_html__('Kept for %1$d days. You can change that in %2$sSettings%3$s.', 'my-site-hand'),
				(int) get_option('mysitehand_log_retention_days', 30),
				'<a href="' . esc_url(admin_url('admin.php?page=my-site-hand-settings')) . '">',
				'</a>'
			);
			?>
			<a href="<?php echo esc_url(add_query_arg('view', 'log', $my_site_hand_base)); ?>"><?php esc_html_e('Open the full activity log', 'my-site-hand'); ?></a>
		</p>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
