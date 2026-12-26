<?php
/**
 * Connect an AI app: choose the app, then three steps.
 *
 * Part of templates/admin/tokens.php, which sets the variables used here.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

use MySiteHand\Admin\UI;
use MySiteHand\Sign_In;

$my_site_hand_address = Sign_In::resource();
$my_site_hand_public  = Sign_In::is_public();
$my_site_hand_slug    = sanitize_title(get_bloginfo('name')) ?: 'my-website';
$my_site_hand_config  = (string) wp_json_encode(
	['mcpServers' => [$my_site_hand_slug => ['url' => $my_site_hand_address]]],
	JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
);
$my_site_hand_vscode  = 'vscode:mcp/install?' . rawurlencode((string) wp_json_encode(
	['name' => $my_site_hand_slug, 'type' => 'http', 'url' => $my_site_hand_address],
	JSON_UNESCAPED_SLASHES
));
$my_site_hand_choices = [
	'claude'  => [
		'name' => __('Claude', 'my-site-hand'),
		'text' => __('On the web or on your computer', 'my-site-hand'),
		'mark' => 'C',
	],
	'chatgpt' => [
		'name' => __('ChatGPT', 'my-site-hand'),
		'text' => __('On the web', 'my-site-hand'),
		'mark' => 'G',
	],
	'cursor'  => [
		'name' => __('Cursor', 'my-site-hand'),
		'text' => __('For people who write code', 'my-site-hand'),
		'mark' => 'Cu',
	],
	'vscode'  => [
		'name' => __('VS Code', 'my-site-hand'),
		'text' => __('For people who write code', 'my-site-hand'),
		'mark' => 'VS',
	],
	'other'   => [
		'name' => __('Another app', 'my-site-hand'),
		'text' => __('Any app that supports MCP', 'my-site-hand'),
		'mark' => '+',
	],
];

// Sign-ins that exist already, so the page can tell when a new one arrives.
$my_site_hand_before = [];
foreach ($my_site_hand_tokens as $my_site_hand_token) {
	if ('signin' === $my_site_hand_token['source']) {
		$my_site_hand_before[(int) $my_site_hand_token['id']] = (string) $my_site_hand_token['last_used'];
	}
}
?>
<div class="msh-container msh-narrow" id="msh-connect" data-known="<?php echo esc_attr((string) wp_json_encode((object) $my_site_hand_before)); ?>" data-public="<?php echo $my_site_hand_public ? '1' : '0'; ?>">
	<a class="msh-back" href="<?php echo esc_url($my_site_hand_page); ?>"><?php esc_html_e('AI apps', 'my-site-hand'); ?></a>

	<!-- Which app -->
	<div data-msh-step="1">
		<h1 class="msh-h1" tabindex="-1"><?php esc_html_e('Which AI app do you use?', 'my-site-hand'); ?></h1>
		<p class="msh-lead"><?php esc_html_e('You will copy one link and say yes. There is nothing to install.', 'my-site-hand'); ?></p>

		<?php if (!$my_site_hand_serving): ?>
			<p class="msh-ready msh-ready--warn"><?php UI::icon('pause', 22); ?><span><strong><?php esc_html_e('All AI apps are paused.', 'my-site-hand'); ?></strong> <?php esc_html_e('Turn them back on under AI apps before you connect one.', 'my-site-hand'); ?></span></p>
		<?php endif; ?>

		<?php if ('' === $my_site_hand_blocked): ?>
			<div class="msh-pick">
				<?php foreach ($my_site_hand_choices as $my_site_hand_app => $my_site_hand_choice): ?>
					<button type="button" class="msh-pick-app" data-msh-pick="<?php echo esc_attr($my_site_hand_app); ?>" data-name="<?php echo esc_attr('other' === $my_site_hand_app ? __('your app', 'my-site-hand') : $my_site_hand_choice['name']); ?>">
						<?php if ('' !== UI::brand($my_site_hand_app)): ?>
							<?php UI::avatar($my_site_hand_app, true); ?>
						<?php else: ?>
							<span class="msh-avatar msh-avatar--app msh-avatar--as-is" aria-hidden="true"><?php echo esc_html($my_site_hand_choice['mark']); ?></span>
						<?php endif; ?>
						<span class="msh-row-text"><strong><?php echo esc_html($my_site_hand_choice['name']); ?></strong><span><?php echo esc_html($my_site_hand_choice['text']); ?></span></span>
					</button>
				<?php endforeach; ?>
			</div>

			<?php if ($my_site_hand_public): ?>
				<p class="msh-ready"><?php UI::icon('check', 22); ?><span><strong><?php esc_html_e('Your website is ready to connect.', 'my-site-hand'); ?></strong> <?php esc_html_e('It has a public, secure address that AI apps can use.', 'my-site-hand'); ?></span></p>
			<?php else: ?>
				<p class="msh-ready msh-ready--warn"><?php UI::icon('link', 22); ?><span><strong><?php esc_html_e('This website is not public on the internet with https.', 'my-site-hand'); ?></strong> <?php esc_html_e('Apps that work online, such as Claude and ChatGPT, cannot reach it. Apps on this computer, such as Cursor and VS Code, can.', 'my-site-hand'); ?></span></p>
			<?php endif; ?>
		<?php else: ?>
			<p class="msh-ready msh-ready--warn"><?php UI::icon('link', 22); ?><span>
				<?php if ('permalinks' === $my_site_hand_blocked): ?>
					<strong><?php esc_html_e('Your website needs readable page addresses first.', 'my-site-hand'); ?></strong>
					<?php
					printf(
						/* translators: %s: link to the Permalinks settings */
						esc_html__('Open %s, choose any option except Plain and come back.', 'my-site-hand'),
						'<a href="' . esc_url(admin_url('options-permalink.php')) . '">' . esc_html__('Settings, Permalinks', 'my-site-hand') . '</a>'
					);
					?>
				<?php else: ?>
					<strong><?php esc_html_e('Your website needs https first.', 'my-site-hand'); ?></strong> <?php esc_html_e('Ask your host for a free certificate, then come back.', 'my-site-hand'); ?>
				<?php endif; ?>
			</span></p>
		<?php endif; ?>

		<p><button type="button" class="msh-textlink" data-msh-key><?php esc_html_e('My app cannot sign in. Use an access key.', 'my-site-hand'); ?></button></p>
		<?php require MYSITEHAND_PATH . 'templates/partials/connect-steps.php'; ?>
	</div>

	<?php if ('' === $my_site_hand_blocked): ?>
	<!-- Three steps -->
	<div data-msh-step="2" hidden>
		<h1 class="msh-h1" tabindex="-1" data-msh-title></h1>
		<p class="msh-lead"><?php esc_html_e('Three steps, about a minute. There is nothing to install.', 'my-site-hand'); ?></p>

		<?php if (!$my_site_hand_public): ?>
			<p class="msh-ready msh-ready--warn" data-msh-app="claude chatgpt"><?php UI::icon('link', 22); ?><span><strong><?php esc_html_e('This app works online and cannot reach this website.', 'my-site-hand'); ?></strong> <?php esc_html_e('It needs a public address with https. The steps below work once you have one.', 'my-site-hand'); ?></span></p>
		<?php endif; ?>

		<ol class="msh-connect-steps">
			<li data-msh-app="claude chatgpt vscode other">
				<div>
					<h2><?php esc_html_e('Copy your website’s link', 'my-site-hand'); ?></h2>
					<div class="msh-copyline">
						<input type="text" id="msh-signin-url" class="msh-input" readonly value="<?php echo esc_url($my_site_hand_address); ?>" aria-label="<?php esc_attr_e('Your website’s link', 'my-site-hand'); ?>" />
						<button type="button" class="msh-btn msh-btn--primary" onclick="msh.copyText('msh-signin-url')"><?php UI::icon('copy', 18); ?><?php esc_html_e('Copy link', 'my-site-hand'); ?></button>
					</div>
				</div>
			</li>
			<li data-msh-app="cursor">
				<div>
					<h2><?php esc_html_e('Copy these settings', 'my-site-hand'); ?></h2>
					<div class="msh-copyline">
						<textarea id="msh-signin-cursor" class="msh-input msh-signin-code" rows="7" readonly aria-label="<?php esc_attr_e('Settings for Cursor', 'my-site-hand'); ?>"><?php echo esc_textarea($my_site_hand_config); ?></textarea>
						<button type="button" class="msh-btn msh-btn--primary" onclick="msh.copyText('msh-signin-cursor')"><?php UI::icon('copy', 18); ?><?php esc_html_e('Copy', 'my-site-hand'); ?></button>
					</div>
				</div>
			</li>

			<li data-msh-app="claude">
				<div>
					<h2><?php esc_html_e('Paste it into Claude', 'my-site-hand'); ?></h2>
					<p><?php
					printf(
						/* translators: %s: link to the connectors page of Claude */
						esc_html__('Open %s and press Add. Choose Add custom connector and paste the link.', 'my-site-hand'),
						'<a href="https://claude.ai/customize/connectors" target="_blank" rel="noopener">' . esc_html__('Connectors in Claude', 'my-site-hand') . '</a>'
					);
					?></p>
				</div>
			</li>
			<li data-msh-app="chatgpt">
				<div>
					<h2><?php esc_html_e('Paste it into ChatGPT', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('In the settings of ChatGPT, open Apps, then Advanced settings, and turn on Developer mode. Create an app there, paste the link and choose OAuth. The names can differ by plan.', 'my-site-hand'); ?></p>
				</div>
			</li>
			<li data-msh-app="cursor">
				<div>
					<h2><?php esc_html_e('Paste them into Cursor', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('Put them in the file .cursor/mcp.json in your home folder. Then open the MCP settings in Cursor and connect.', 'my-site-hand'); ?></p>
				</div>
			</li>
			<li data-msh-app="vscode">
				<div>
					<h2><?php esc_html_e('Paste it into VS Code', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('Run “MCP: Add Server” from the command list, choose HTTP and paste the link. Or let this button do it:', 'my-site-hand'); ?></p>
					<a class="msh-btn" href="<?php echo esc_attr($my_site_hand_vscode); ?>"><?php esc_html_e('Add to VS Code', 'my-site-hand'); ?></a>
				</div>
			</li>
			<li data-msh-app="other">
				<div>
					<h2><?php esc_html_e('Paste it into your app', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('Look for “MCP server” or “custom connector” in its settings and paste the link. If it asks how to sign in, choose OAuth.', 'my-site-hand'); ?></p>
				</div>
			</li>

			<li>
				<div>
					<h2><?php esc_html_e('Say yes when your website asks', 'my-site-hand'); ?></h2>
					<p data-msh-say></p>
				</div>
			</li>
		</ol>

		<div class="msh-wait">
			<span class="msh-wait-dot" aria-hidden="true"></span>
			<p role="status" data-msh-status></p>
			<a class="msh-btn msh-btn--primary" data-msh-see hidden href="<?php echo esc_url($my_site_hand_page); ?>"><?php esc_html_e('See what it may do', 'my-site-hand'); ?></a>
			<button type="button" class="msh-btn" data-msh-check aria-expanded="false" aria-controls="msh-connect-check"><?php esc_html_e('It is not working', 'my-site-hand'); ?></button>
		</div>

		<section class="msh-panel msh-check" id="msh-connect-check" hidden aria-label="<?php esc_attr_e('Connection check', 'my-site-hand'); ?>">
			<h2 class="msh-h3" data-msh-check-title></h2>
			<ul class="msh-check-list" aria-live="polite"></ul>
			<button type="button" class="msh-btn" data-msh-check-again><?php esc_html_e('Check again', 'my-site-hand'); ?></button>
		</section>

		<div class="msh-between">
			<button type="button" class="msh-textlink" data-msh-again><?php esc_html_e('Choose a different app', 'my-site-hand'); ?></button>
			<button type="button" class="msh-textlink msh-textlink--quiet" data-msh-key><?php esc_html_e('My app cannot sign in. Use an access key.', 'my-site-hand'); ?></button>
		</div>
	</div>
	<?php endif; ?>
</div>
