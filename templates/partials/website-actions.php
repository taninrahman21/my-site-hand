<?php
/**
 * What the owner can do with the live website: edit it, or start a new one.
 *
 * Included by checkup.php. Expects $my_site_hand_staged, $my_site_hand_live
 * and $my_site_hand_builder from templates/admin/dashboard.php.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_editable = $my_site_hand_live && $my_site_hand_live['can_edit'];
?>
<?php if ($my_site_hand_staged && $my_site_hand_continues): ?>
	<p class="msh-side-note"><?php esc_html_e('You have changes in the editor that visitors do not see yet.', 'my-site-hand'); ?></p>
<?php elseif ($my_site_hand_staged): ?>
	<p class="msh-side-note"><?php
	printf(
		/* translators: %s: name of a design, as a link */
		esc_html__('You also have a private draft: %s.', 'my-site-hand'),
		'<a href="' . esc_url(admin_url('admin.php?page=my-site-hand')) . '">' . esc_html($my_site_hand_staged['name']) . '</a>'
	);
	?></p>
<?php endif; ?>
<div class="msh-actions">
	<?php if ($my_site_hand_staged && $my_site_hand_continues): ?>
		<a class="msh-btn msh-btn--primary" href="<?php echo esc_url(add_query_arg('view', 'editor', $my_site_hand_builder)); ?>"><?php esc_html_e('Continue editing', 'my-site-hand'); ?></a>
	<?php elseif ($my_site_hand_editable): ?>
		<a class="msh-btn msh-btn--primary" id="msh-site-edit" href="<?php echo esc_url(add_query_arg('msh-edit', $my_site_hand_pages ? (string) $my_site_hand_pages[0]['slug'] : '', $my_site_hand_builder)); ?>"><?php esc_html_e('Edit website', 'my-site-hand'); ?></a>
	<?php else: ?>
		<a class="msh-btn msh-btn--primary" id="msh-site-edit" href="<?php echo esc_url($my_site_hand_pages && $my_site_hand_pages[0]['edit'] ? $my_site_hand_pages[0]['edit'] : admin_url('edit.php?post_type=page')); ?>"><?php esc_html_e('Edit this page', 'my-site-hand'); ?></a>
	<?php endif; ?>
	<a class="msh-textlink" href="<?php echo esc_url(add_query_arg('view', 'gallery', $my_site_hand_builder)); ?>"><?php esc_html_e('Start a new one', 'my-site-hand'); ?></a>
</div>
