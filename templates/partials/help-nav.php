<?php
/**
 * Links between the three Help pages.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_help_pages = [
	'my-site-hand-documentation'   => __('Guide', 'my-site-hand'),
	'my-site-hand-tools'           => __('Fix a connection', 'my-site-hand'),
	'my-site-hand-feature-request' => __('Suggest an idea', 'my-site-hand'),
];
?>
<nav class="msh-chips" aria-label="<?php esc_attr_e('Help pages', 'my-site-hand'); ?>">
	<?php foreach ($my_site_hand_help_pages as $my_site_hand_slug => $my_site_hand_label): ?>
		<a class="msh-chip<?php echo $my_site_hand_current_page === $my_site_hand_slug ? ' is-current' : ''; ?>"
			<?php echo $my_site_hand_current_page === $my_site_hand_slug ? 'aria-current="page"' : ''; ?>
			href="<?php echo esc_url(admin_url('admin.php?page=' . $my_site_hand_slug)); ?>"><?php echo esc_html($my_site_hand_label); ?></a>
	<?php endforeach; ?>
</nav>
