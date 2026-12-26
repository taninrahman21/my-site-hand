<?php
/**
 * Welcome: the three things this plugin does, as one choice.
 *
 * Fills Home on the first visit (and once after the 1.4.0 upgrade) until the
 * user picks something or skips. Choosing also dismisses it: admin.js does
 * both, so without JavaScript the links still work.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_shots = MYSITEHAND_URL . 'starter-sites/';
?>
<section class="msh-hello" id="msh-welcome" aria-labelledby="msh-welcome-title">
	<img class="msh-hello-logo" src="<?php echo esc_url(add_query_arg('ver', MYSITEHAND_VERSION, MYSITEHAND_URL . 'assets/logo.png')); ?>" alt="" width="52" height="52">
	<h1 class="msh-h1" id="msh-welcome-title"><?php esc_html_e('What would you like a hand with?', 'my-site-hand'); ?></h1>
	<p class="msh-lead"><?php esc_html_e('Pick one to start. You can do the others later.', 'my-site-hand'); ?></p>

	<div class="msh-hello-options">
		<a class="msh-hello-option" data-msh-welcome href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-builder&view=gallery')); ?>">
			<span class="msh-hello-art msh-hello-art--build" aria-hidden="true">
				<img src="<?php echo esc_url($my_site_hand_shots . 'clinic/screenshots/home.jpg'); ?>" alt="">
				<img src="<?php echo esc_url($my_site_hand_shots . 'restaurant/screenshots/home.jpg'); ?>" alt="">
			</span>
			<span class="msh-hello-text">
				<strong><?php esc_html_e('Build my website', 'my-site-hand'); ?></strong>
				<span><?php esc_html_e('Start from a finished website for your kind of business. Change the words and colours.', 'my-site-hand'); ?></span>
				<em><?php esc_html_e('Choose a website', 'my-site-hand'); ?> <?php \MySiteHand\Admin\UI::icon('arrow', 18); ?></em>
			</span>
		</a>

		<a class="msh-hello-option" data-msh-welcome href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-health&msh-autoscan=1')); ?>">
			<span class="msh-hello-art msh-hello-art--check" aria-hidden="true">
				<span class="msh-hello-list">
					<span class="is-bad"><?php \MySiteHand\Admin\UI::icon('link'); ?><?php esc_html_e('Broken links', 'my-site-hand'); ?></span>
					<span class="is-warn"><?php \MySiteHand\Admin\UI::icon('image'); ?><?php esc_html_e('Images to describe', 'my-site-hand'); ?></span>
					<span class="is-ok"><?php \MySiteHand\Admin\UI::icon('check'); ?><?php esc_html_e('What is already fine', 'my-site-hand'); ?></span>
				</span>
			</span>
			<span class="msh-hello-text">
				<strong><?php esc_html_e('Improve my website', 'my-site-hand'); ?></strong>
				<span><?php esc_html_e('Get a list of what is wrong, in plain words, and fix it right there.', 'my-site-hand'); ?></span>
				<em><?php esc_html_e('Start a checkup', 'my-site-hand'); ?> <?php \MySiteHand\Admin\UI::icon('arrow', 18); ?></em>
			</span>
		</a>

		<a class="msh-hello-option" data-msh-welcome href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>">
			<span class="msh-hello-art msh-hello-art--ai" aria-hidden="true">
				<span class="msh-hello-ask"><?php esc_html_e('Write a post about our winter menu.', 'my-site-hand'); ?></span>
				<span class="msh-hello-answer"><?php esc_html_e('Done. It is a draft, ready for you to read.', 'my-site-hand'); ?></span>
			</span>
			<span class="msh-hello-text">
				<strong><?php esc_html_e('Let my AI help', 'my-site-hand'); ?></strong>
				<span><?php esc_html_e('Connect Claude, ChatGPT, Cursor or another AI app you already use, and ask it to do the work.', 'my-site-hand'); ?></span>
				<em><?php esc_html_e('Connect an AI app', 'my-site-hand'); ?> <?php \MySiteHand\Admin\UI::icon('arrow', 18); ?></em>
			</span>
		</a>
	</div>

	<p class="msh-hello-foot">
		<?php \MySiteHand\Admin\UI::icon('shield', 22); ?>
		<span><?php esc_html_e('Your live website stays as it is until you say yes.', 'my-site-hand'); ?></span>
		<a class="msh-textlink" id="msh-welcome-close" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand')); ?>"><?php esc_html_e('Skip for now', 'my-site-hand'); ?></a>
	</p>
</section>
