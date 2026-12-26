<?php
/**
 * Admin page header partial: name, the five places, Settings and Help.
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
		<img src="<?php echo esc_url(add_query_arg('ver', MYSITEHAND_VERSION, MYSITEHAND_URL . 'assets/logo.png')); ?>" alt="" width="34" height="34">
		<span><?php esc_html_e('My Site Hand', 'my-site-hand'); ?></span>
	</a>

	<nav class="msh-places" aria-label="<?php esc_attr_e('My Site Hand sections', 'my-site-hand'); ?>">
		<?php foreach (\MySiteHand\Admin\UI::places() as $my_site_hand_slug => $my_site_hand_place):
			$my_site_hand_is_current = $my_site_hand_current_tab === $my_site_hand_slug;
			?>
			<a href="<?php echo esc_url(admin_url('admin.php?page=' . $my_site_hand_slug)); ?>"
				class="msh-place<?php echo $my_site_hand_is_current ? ' is-current' : ''; ?>"
				<?php echo $my_site_hand_is_current ? 'aria-current="page"' : ''; ?>>
				<?php \MySiteHand\Admin\UI::icon($my_site_hand_place['icon'], 18); ?>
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
				<?php \MySiteHand\Admin\UI::icon($my_site_hand_place['icon'], 18); ?>
				<span><?php echo esc_html($my_site_hand_place['label']); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
</header>

<!-- Layout body wrapper (closed in footer.php) -->
<div class="msh-layout-body">
