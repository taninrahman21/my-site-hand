<?php
/**
 * Connect an AI app: one door for each app, then one screen that waits.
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
$my_site_hand_name    = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES) ?: (string) wp_parse_url(home_url(), PHP_URL_HOST);
$my_site_hand_slug    = sanitize_title($my_site_hand_name) ?: 'my-website';
$my_site_hand_config  = (string) wp_json_encode(
	['mcpServers' => [$my_site_hand_slug => ['url' => $my_site_hand_address]]],
	JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
);

// Where each app opens. The first, third and fourth fill everything in.
$my_site_hand_doors = [
	'claude'  => [
		'name' => 'Claude',
		'text' => __('Nothing to copy. Claude opens with everything filled in.', 'my-site-hand'),
		'open' => 'https://claude.ai/customize/connectors?modal=add-custom-connector&connectorName=' . rawurlencode($my_site_hand_name) . '&connectorUrl=' . rawurlencode($my_site_hand_address),
		'wait' => __('Claude opened in a new tab. Press Add there. Your website then asks how much it may do. This page changes by itself.', 'my-site-hand'),
	],
	'chatgpt' => [
		'name' => 'ChatGPT',
		'text' => __('We copy your link. You paste it once.', 'my-site-hand'),
		'open' => 'https://chatgpt.com/plugins',
		'wait' => __('ChatGPT opened in a new tab and your link is copied. This page changes by itself.', 'my-site-hand'),
	],
	'cursor'  => [
		'name' => 'Cursor',
		'text' => __('Nothing to copy', 'my-site-hand'),
		'open' => 'cursor://anysphere.cursor-deeplink/mcp/install?name=' . rawurlencode($my_site_hand_slug) . '&config=' . rawurlencode(base64_encode((string) wp_json_encode(['url' => $my_site_hand_address], JSON_UNESCAPED_SLASHES))), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- The format Cursor asks for in its install links.
		'wait' => __('Cursor should ask to install it. Say yes, then press Connect in its MCP settings. This page changes by itself.', 'my-site-hand'),
	],
	'vscode'  => [
		'name' => 'VS Code',
		'text' => __('Nothing to copy', 'my-site-hand'),
		'open' => 'vscode:mcp/install?' . rawurlencode((string) wp_json_encode(
			['name' => $my_site_hand_slug, 'type' => 'http', 'url' => $my_site_hand_address],
			JSON_UNESCAPED_SLASHES
		)),
		'wait' => __('VS Code should ask to install it. Say yes and start it there. This page changes by itself.', 'my-site-hand'),
	],
	'other'   => [
		'name' => __('Another app', 'my-site-hand'),
		'text' => __('Copy your link', 'my-site-hand'),
		'open' => '',
		'wait' => __('Your link is copied. Look for “MCP server” or “custom connector” in the settings of your app and paste it. If it asks how to sign in, choose OAuth.', 'my-site-hand'),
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
<div id="msh-connect" data-known="<?php echo esc_attr((string) wp_json_encode((object) $my_site_hand_before)); ?>" data-public="<?php echo $my_site_hand_public ? '1' : '0'; ?>" data-done="<?php echo esc_url($my_site_hand_page); ?>">
	<?php if ('' !== $my_site_hand_blocked): ?>
		<div class="msh-wait-app" data-app="other">
			<div>
				<?php if ('permalinks' === $my_site_hand_blocked): ?>
					<h2><?php esc_html_e('One thing first: readable page addresses', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('Open the Permalinks settings, choose any option except Plain, and come back.', 'my-site-hand'); ?></p>
					<div class="msh-actions"><a class="msh-btn" href="<?php echo esc_url(admin_url('options-permalink.php')); ?>"><?php esc_html_e('Open Permalinks', 'my-site-hand'); ?></a></div>
				<?php else: ?>
					<h2><?php esc_html_e('One thing first: https', 'my-site-hand'); ?></h2>
					<p><?php esc_html_e('AI apps only sign in to a website whose address starts with https. Ask your host for a free certificate, then come back.', 'my-site-hand'); ?></p>
				<?php endif; ?>
			</div>
		</div>
	<?php else: ?>
		<div class="msh-doors<?php echo $my_site_hand_shown ? ' is-more' : ''; ?>" role="group" aria-label="<?php esc_attr_e('Connect an AI app', 'my-site-hand'); ?>">
			<?php foreach ($my_site_hand_doors as $my_site_hand_app => $my_site_hand_door): ?>
				<button type="button" data-msh-pick="<?php echo esc_attr($my_site_hand_app); ?>" data-app="<?php echo esc_attr($my_site_hand_app); ?>">
					<?php
					if ('other' === $my_site_hand_app) {
						UI::icon('plus', 44);
					} else {
						UI::logo($my_site_hand_app, 104);
					}
					?>
					<span><b><?php
					if ($my_site_hand_shown || 'other' === $my_site_hand_app) {
						echo esc_html($my_site_hand_door['name']);
					} else {
						/* translators: %s: name of an AI app */
						printf(esc_html__('Connect %s', 'my-site-hand'), esc_html($my_site_hand_door['name']));
					}
					?></b><span><?php echo esc_html($my_site_hand_door['text']); ?></span></span>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ($my_site_hand_doors as $my_site_hand_app => $my_site_hand_door):
			$my_site_hand_far  = !$my_site_hand_public && in_array($my_site_hand_app, ['claude', 'chatgpt'], true);
			$my_site_hand_link = 'msh-link-' . $my_site_hand_app;
			?>
			<section class="msh-wait-app" hidden data-app="<?php echo esc_attr($my_site_hand_app); ?>" data-msh-wait="<?php echo esc_attr($my_site_hand_app); ?>"
				data-name="<?php echo esc_attr($my_site_hand_door['name']); ?>"
				data-open="<?php echo $my_site_hand_far ? '' : esc_attr($my_site_hand_door['open']); ?>"
				<?php echo !$my_site_hand_far && in_array($my_site_hand_app, ['chatgpt', 'other'], true) ? 'data-copy' : ''; ?>>
				<?php
				if ('other' === $my_site_hand_app) {
					UI::icon('plus', 104);
				} else {
					UI::logo($my_site_hand_app, 104);
				}
				?>
				<div>
					<?php if ($my_site_hand_far): ?>
						<h2 tabindex="-1"><?php
						/* translators: %s: name of an AI app */
						printf(esc_html__('%s cannot reach this website yet', 'my-site-hand'), esc_html($my_site_hand_door['name']));
						?></h2>
						<p><?php esc_html_e('It works online, and this website is not on the public internet with https. Connect it once your website is online. Apps on this computer, such as Cursor and VS Code, work now.', 'my-site-hand'); ?></p>
						<div class="msh-actions"><button type="button" class="msh-btn" data-msh-again><?php esc_html_e('Pick another app', 'my-site-hand'); ?></button></div>
					<?php else: ?>
						<h2 tabindex="-1"><?php
						if ('other' === $my_site_hand_app) {
							esc_html_e('Paste your link in your app', 'my-site-hand');
						} else {
							/* translators: %s: name of an AI app */
							printf(esc_html__('Waiting for %s', 'my-site-hand'), esc_html($my_site_hand_door['name']));
						}
						?></h2>
						<p role="status" data-msh-status><?php echo esc_html($my_site_hand_door['wait']); ?></p>
						<?php if ('chatgpt' === $my_site_hand_app): ?>
							<ol>
								<li><?php esc_html_e('Press the plus button in Plugins.', 'my-site-hand'); ?></li>
								<li><?php esc_html_e('Choose Add custom MCP server.', 'my-site-hand'); ?></li>
								<li><?php esc_html_e('Paste the link, give it a name and press Create.', 'my-site-hand'); ?></li>
							</ol>
							<p class="msh-wait-small"><?php esc_html_e('No such choice? Turn on Developer mode in the settings of ChatGPT first. Some plans do not have it.', 'my-site-hand'); ?></p>
						<?php endif; ?>
						<code id="<?php echo esc_attr($my_site_hand_link); ?>"><?php echo esc_html($my_site_hand_address); ?></code>
						<div class="msh-actions">
							<?php if ('' !== $my_site_hand_door['open']): ?>
								<button type="button" class="msh-btn" data-msh-reopen><?php
								/* translators: %s: name of an AI app */
								printf(esc_html__('Open %s again', 'my-site-hand'), esc_html($my_site_hand_door['name']));
								?></button>
							<?php endif; ?>
							<button type="button" class="<?php echo '' === $my_site_hand_door['open'] ? 'msh-btn' : 'msh-textlink'; ?>" onclick="mysitehand.copyText('<?php echo esc_js($my_site_hand_link); ?>')"><?php esc_html_e('Copy the link', 'my-site-hand'); ?></button>
							<button type="button" class="msh-textlink" data-msh-check aria-expanded="false"><?php esc_html_e('It is not working', 'my-site-hand'); ?></button>
							<button type="button" class="msh-textlink" data-msh-again><?php esc_html_e('Pick another app', 'my-site-hand'); ?></button>
						</div>
						<?php if ('cursor' === $my_site_hand_app): ?>
							<details>
								<summary><?php esc_html_e('Nothing opened? Paste it yourself', 'my-site-hand'); ?></summary>
								<p><?php esc_html_e('Put this in the file .cursor/mcp.json in your home folder. Then open the MCP settings in Cursor and connect.', 'my-site-hand'); ?></p>
								<pre id="msh-signin-cursor"><?php echo esc_html($my_site_hand_config); ?></pre>
								<button type="button" class="msh-textlink" onclick="mysitehand.copyText('msh-signin-cursor')"><?php esc_html_e('Copy these settings', 'my-site-hand'); ?></button>
							</details>
						<?php elseif ('vscode' === $my_site_hand_app): ?>
							<details>
								<summary><?php esc_html_e('Nothing opened? Add it yourself', 'my-site-hand'); ?></summary>
								<p><?php esc_html_e('Run “MCP: Add Server” from the command list, choose HTTP and paste the link.', 'my-site-hand'); ?></p>
							</details>
						<?php endif; ?>
						<ul class="msh-wait-check" aria-live="polite" hidden></ul>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
