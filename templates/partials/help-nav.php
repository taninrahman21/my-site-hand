<?php
/**
 * The way back from an inner page to Help.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;
?>
<a class="msh-back" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-documentation')); ?>"><?php esc_html_e('Help', 'my-site-hand'); ?></a>
