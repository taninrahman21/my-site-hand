<?php
/**
 * The page an AI app opens when its owner signs in to connect it.
 *
 * A page of its own, without the WordPress menu: one question, two answers.
 *
 * @package MySiteHand
 *
 * @var array<string, mixed> $my_site_hand_signin Set by Sign_In_Controller.
 */

defined('ABSPATH') || exit;

use MySiteHand\Access_Levels;
use MySiteHand\Admin\UI;

$my_site_hand_view = $my_site_hand_signin['view'];
$my_site_hand_user = wp_get_current_user();
$my_site_hand_name = 'ask' === $my_site_hand_view ? $my_site_hand_signin['client']['name'] : '';
$my_site_hand_site = (string) wp_parse_url(home_url(), PHP_URL_HOST);

wp_register_style('mysitehand-admin', MYSITEHAND_URL . 'assets/css/admin.css', [], MYSITEHAND_VERSION);
wp_register_style('mysitehand-shell', MYSITEHAND_URL . 'assets/css/admin-shell.css', ['mysitehand-admin'], MYSITEHAND_VERSION);
wp_register_style('mysitehand-hand', MYSITEHAND_URL . 'assets/css/hand.css', ['mysitehand-shell'], MYSITEHAND_VERSION);

$my_site_hand_poses = [
	Access_Levels::LOOK   => 'one',
	Access_Levels::DRAFTS => 'three',
	Access_Levels::FULL   => 'open',
];
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php esc_html_e('Connect an AI app', 'my-site-hand'); ?></title>
	<?php wp_print_styles(['mysitehand-hand']); ?>
</head>
<body class="msh-signin">
<main class="msh-wrap msh-signin-page">
	<div class="msh-signin-card<?php echo 'ask' === $my_site_hand_view ? ' is-ask' : ''; ?>">
		<?php if ('ask' !== $my_site_hand_view): ?>
		<div class="msh-signin-brand">
			<img src="<?php echo esc_url(MYSITEHAND_URL . 'assets/logo.png'); ?>" width="28" height="28" alt="" />
			<span>My Site Hand</span>
		</div>
		<?php endif; ?>

		<?php if ('stop' === $my_site_hand_view): ?>
			<h1 class="msh-h1"><?php esc_html_e('This app is not connected.', 'my-site-hand'); ?></h1>
			<p class="msh-lead"><?php echo esc_html($my_site_hand_signin['message']); ?></p>
			<p><a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>"><?php esc_html_e('Open AI apps', 'my-site-hand'); ?></a></p>

		<?php elseif ('done' === $my_site_hand_view): ?>
			<h1 class="msh-h1"><?php echo $my_site_hand_signin['ok'] ? esc_html__('Done. Go back to your app.', 'my-site-hand') : esc_html__('Nothing was connected.', 'my-site-hand'); ?></h1>
			<p class="msh-lead"><?php esc_html_e('Your app should open by itself. You can close this tab.', 'my-site-hand'); ?></p>
			<?php // The address was matched with the ones the app registered; its scheme is on a fixed list. ?>
			<p><a class="msh-btn msh-btn--primary" id="msh-signin-open" href="<?php echo esc_attr($my_site_hand_signin['uri']); ?>"><?php esc_html_e('Open the app', 'my-site-hand'); ?></a></p>
			<?php wp_print_inline_script_tag('window.location.href = document.getElementById("msh-signin-open").href;'); ?>

		<?php else: ?>
			<form method="post" action="<?php echo esc_url(\MySiteHand\Sign_In::authorize_url()); ?>">
				<?php // One hand for each answer; the checked one shows, without a script. ?>
				<div class="msh-pose" aria-hidden="true">
					<?php foreach ($my_site_hand_poses as $my_site_hand_level => $my_site_hand_pose): ?>
						<img class="is-<?php echo esc_attr($my_site_hand_level); ?>" src="<?php echo esc_url(MYSITEHAND_URL . 'assets/img/hand-' . $my_site_hand_pose . '.webp'); ?>" alt="">
					<?php endforeach; ?>
				</div>
				<div class="msh-signin-text">
					<p class="msh-signin-from"><?php
					// The app picked its own name, so only the domain can earn a logo here.
					UI::avatar($my_site_hand_name, true, $my_site_hand_signin['place'] ?: 'computer');
					?><span><?php
					if ('' === $my_site_hand_signin['place']) {
						esc_html_e('The request comes from an app on this computer.', 'my-site-hand');
					} else {
						printf(
							/* translators: %s: domain, e.g. claude.ai */
							esc_html__('The request comes from %s.', 'my-site-hand'),
							'<b>' . esc_html($my_site_hand_signin['place']) . '</b>'
						);
					}
					?></span></p>
					<h1><?php
					printf(
						/* translators: 1: name of an AI app, 2: website name */
						esc_html__('How much may %1$s do on %2$s?', 'my-site-hand'),
						esc_html($my_site_hand_name),
						esc_html(get_bloginfo('name') ?: $my_site_hand_site)
					);
					?></h1>

					<?php wp_nonce_field($my_site_hand_signin['action'], '_wpnonce', false); ?>
					<?php foreach ($my_site_hand_signin['ask'] as $my_site_hand_key => $my_site_hand_value): ?>
						<input type="hidden" name="<?php echo esc_attr($my_site_hand_key); ?>" value="<?php echo esc_attr($my_site_hand_value); ?>" />
					<?php endforeach; ?>

					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e('What may it do?', 'my-site-hand'); ?></legend>
						<?php foreach (Access_Levels::all() as $my_site_hand_level => $my_site_hand_info): ?>
							<label class="msh-allow">
								<input type="radio" name="access_level" value="<?php echo esc_attr($my_site_hand_level); ?>" aria-labelledby="msh-name-<?php echo esc_attr($my_site_hand_level); ?>" aria-describedby="msh-say-<?php echo esc_attr($my_site_hand_level); ?>" <?php checked(Access_Levels::LOOK, $my_site_hand_level); ?> />
								<b id="msh-name-<?php echo esc_attr($my_site_hand_level); ?>"><?php echo esc_html($my_site_hand_info['label']); ?></b>
								<span id="msh-say-<?php echo esc_attr($my_site_hand_level); ?>"><?php echo esc_html($my_site_hand_info['text']); ?></span>
							</label>
						<?php endforeach; ?>
					</fieldset>

					<div class="msh-actions">
						<button type="submit" class="msh-btn msh-btn--primary" name="decision" value="yes"><?php esc_html_e('Allow', 'my-site-hand'); ?></button>
						<button type="submit" class="msh-btn" name="decision" value="no"><?php esc_html_e('Do not allow', 'my-site-hand'); ?></button>
					</div>

					<p class="msh-did"><?php esc_html_e('It never sees your password. Every change is listed in History, and you can disconnect it at any time.', 'my-site-hand'); ?>
					<?php
					printf(
						/* translators: %s: user name */
						esc_html__('You are logged in as %s, and the app can never do more than this account. Only allow this if you just started it yourself.', 'my-site-hand'),
						'<b>' . esc_html($my_site_hand_user->display_name) . '</b>'
					);
					?></p>
				</div>
			</form>
		<?php endif; ?>
	</div>
</main>
</body>
</html>
