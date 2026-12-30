<?php
/**
 * Admin page header partial: name, the three places, Settings and Help.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$my_site_hand_current_page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'my-site-hand';
$my_site_hand_parents      = \MySiteHand\Admin\UI::parents();
$my_site_hand_current_tab  = $my_site_hand_parents[$my_site_hand_current_page] ?? $my_site_hand_current_page;
?>
<header class="msh-top">
	<a class="msh-top-brand" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand')); ?>">
		<svg width="24" height="26" viewBox="5 4 21 23" fill="currentColor" aria-hidden="true" focusable="false"><rect x="10" y="8" width="3" height="11" rx=".8"/><rect x="14" y="5.5" width="3" height="13" rx=".8"/><rect x="18" y="6.5" width="3" height="12" rx=".8"/><rect x="22" y="9" width="3" height="10" rx=".8"/><rect x="10" y="17" width="15" height="9" rx="1.4"/><rect x="6" y="17.5" width="7" height="4" rx="1.1"/></svg>
		<span><?php esc_html_e('My Site Hand', 'my-site-hand'); ?></span>
	</a>

	<nav class="msh-places" aria-label="<?php esc_attr_e('My Site Hand sections', 'my-site-hand'); ?>">
		<?php foreach (\MySiteHand\Admin\UI::places() as $my_site_hand_slug => $my_site_hand_place):
			$my_site_hand_is_current = $my_site_hand_current_tab === $my_site_hand_slug;
			?>
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . $my_site_hand_slug)); ?>"
				class="msh-place<?php echo $my_site_hand_is_current ? ' is-current' : ''; ?>"
				<?php echo $my_site_hand_is_current ? 'aria-current="page"' : ''; ?>>
				<span><?php echo esc_html($my_site_hand_place['label']); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>

	<nav class="msh-top-side" aria-label="<?php esc_attr_e('Settings and help', 'my-site-hand'); ?>">
		<?php foreach (\MySiteHand\Admin\UI::side_places() as $my_site_hand_slug => $my_site_hand_place):
			$my_site_hand_is_current = $my_site_hand_current_tab === $my_site_hand_slug;
			?>
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . $my_site_hand_slug)); ?>"
				class="msh-place msh-place--side<?php echo $my_site_hand_is_current ? ' is-current' : ''; ?>"
				<?php echo $my_site_hand_is_current ? 'aria-current="page"' : ''; ?>>
				<span><?php echo esc_html($my_site_hand_place['label']); ?></span>
			</a>
		<?php endforeach; ?>
		<a href="<?php echo esc_url(\MySiteHand\Admin\UI::tour_url('bar')); ?>" class="msh-place msh-place--side msh-place--tour" target="_blank" rel="noopener">
			<span><?php esc_html_e('See what it can do', 'my-site-hand'); ?></span><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'my-site-hand'); ?></span>
		</a>
	</nav>
</header>

<!-- Layout body wrapper (closed in footer.php) -->
<div class="msh-layout-body">
