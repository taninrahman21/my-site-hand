<?php
/**
 * Help: questions people really have, answered in a few lines.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

$my_site_hand_endpoint  = rest_url('my-site-hand/v1/mcp/streamable');
$my_site_hand_apps_url  = admin_url('admin.php?page=my-site-hand-tokens');
$my_site_hand_log_url   = admin_url('admin.php?page=my-site-hand-audit&view=log');
$my_site_hand_tools_url = admin_url('admin.php?page=my-site-hand-tools');
$my_site_hand_idea_url  = admin_url('admin.php?page=my-site-hand-feature-request');

$my_site_hand_prompt_groups = [
	[
		'title' => __('Pages and posts', 'my-site-hand'),
		'items' => [
			__('Show me my last five posts in one line each.', 'my-site-hand'),
			__('Write a draft post about the importance of web accessibility and save it.', 'my-site-hand'),
			__('Write a page about our cookie policy and keep it as a draft.', 'my-site-hand'),
		],
	],
	[
		'title' => __('Being found on Google', 'my-site-hand'),
		'items' => [
			__('Read our main service page and tell me how to make it easier to find on Google.', 'my-site-hand'),
			__('Write a Google summary for my last blog post.', 'my-site-hand'),
			__('Check my latest article for broken links.', 'my-site-hand'),
		],
	],
	[
		'title' => __('Your shop', 'my-site-hand'),
		'items' => [
			__("How many orders came in today, and what did they add up to?", 'my-site-hand'),
			__('Who placed order 450, and has it been sent?', 'my-site-hand'),
			__('Which products are out of stock or almost gone?', 'my-site-hand'),
		],
	],
	[
		'title' => __('Looking after the website', 'my-site-hand'),
		'items' => [
			__('Is anything on my website out of date?', 'my-site-hand'),
			__('What are the latest errors on my website, in plain words?', 'my-site-hand'),
			__('Find the pictures that have no description and suggest one for each.', 'my-site-hand'),
		],
	],
];

?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-help">
		<div class="msh-help-left">
			<h1><?php esc_html_e('What are you stuck on?', 'my-site-hand'); ?></h1>
			<p><?php esc_html_e('New here? Our website shows every feature in a few minutes.', 'my-site-hand'); ?></p>
			<a class="msh-btn" href="<?php echo esc_url(\MySiteHand\Admin\UI::tour_url('help')); ?>" target="_blank" rel="noopener"><?php esc_html_e('See what it can do', 'my-site-hand'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'my-site-hand'); ?></span></a>
			<img src="<?php echo esc_url(MYSITEHAND_URL . 'assets/img/hand-open.webp'); ?>" alt="">
		</div>
		<div class="msh-help-right">
			<details open>
				<summary><?php esc_html_e('How do I change the words on my website?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Open Website and choose Edit website. Click the words you want to change and type. Visitors see nothing until you press Update website.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('What happens when I put something back?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('It goes back to exactly how it was before that change. You can also do it again if you change your mind. If somebody edited it in between, we leave it alone and tell you.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('Can I go back to my old website?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Yes. A copy is kept every time you put a website live. Open History and choose Put back.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('My AI app cannot connect', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Your website address must start with https and be open to the internet. If it is, open AI apps, choose your app and copy the link again. A security plugin or your host may also be blocking it. We can test that for you.', 'my-site-hand'); ?></p>
				<div class="msh-actions">
					<button type="button" class="msh-btn" data-msh-test><?php esc_html_e('Test the connection', 'my-site-hand'); ?></button>
					<a class="msh-textlink" href="<?php echo esc_url($my_site_hand_tools_url); ?>"><?php esc_html_e('More tests and repairs', 'my-site-hand'); ?></a>
				</div>
				<ul class="msh-wait-check" aria-live="polite" hidden></ul>
			</details>
			<details>
				<summary><?php esc_html_e('Is it safe to let an AI app in?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('You choose how much it may do, and you can pause or disconnect it at any time. Start with Look only. Nothing it writes goes public unless you gave it Full help.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('What can I ask my AI app?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Say it the way you would say it to a person. Press one of these to copy it.', 'my-site-hand'); ?></p>
				<?php foreach ($my_site_hand_prompt_groups as $my_site_hand_group): ?>
					<h3><?php echo esc_html($my_site_hand_group['title']); ?></h3>
					<ul class="msh-help-ask">
						<?php foreach ($my_site_hand_group['items'] as $my_site_hand_prompt): ?>
							<li><button type="button" data-msh-copy><?php echo esc_html($my_site_hand_prompt); ?></button></li>
						<?php endforeach; ?>
					</ul>
				<?php endforeach; ?>
			</details>
			<details>
				<summary><?php esc_html_e('Does it send my data anywhere?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Not your content. It goes only to the AI apps you connect, when they ask for it, and to the AI company whose key you add in Settings, if you add one. After installing, we ask once if you want to share usage data through a service called Freemius. If you chose Skip, it gets nothing, unless you send the feedback form when you deactivate the plugin.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('Something is missing', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('Tell the developer what you were trying to do. What several people ask for gets built first.', 'my-site-hand'); ?></p>
				<div class="msh-actions"><a class="msh-btn" href="<?php echo esc_url($my_site_hand_idea_url); ?>"><?php esc_html_e('Send an idea', 'my-site-hand'); ?></a></div>
			</details>

			<h2><?php esc_html_e('For developers', 'my-site-hand'); ?></h2>
			<details>
				<summary><?php esc_html_e('How does the connection work?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('The plugin is an MCP server on the WordPress REST API. An app that can sign in uses OAuth and gets a token that renews itself every hour. Other apps send an access key in the Authorization header. Every call is checked against the access level, runs one action and is written to the log.', 'my-site-hand'); ?></p>
				<p><?php esc_html_e('The address:', 'my-site-hand'); ?></p>
				<pre id="msh-help-address"><?php echo esc_html($my_site_hand_endpoint); ?></pre>
				<button type="button" class="msh-textlink" onclick="mysitehand.copyText('msh-help-address')"><?php esc_html_e('Copy the address', 'my-site-hand'); ?></button>
			</details>
			<details>
				<summary><?php esc_html_e('Can I use an access key instead of signing in?', 'my-site-hand'); ?></summary>
				<p><?php
				printf(
					/* translators: 1: opening link tag to the AI apps page, 2: closing link tag */
					esc_html__('Yes, for example on a website that is not public. Make a key at the bottom of %1$sAI apps%2$s; the exact setup lines for Claude Desktop and Cursor come with it. Any client that speaks the Model Context Protocol works, including VS Code extensions such as Roo Code or Cline. For Claude Desktop you can also add this to claude_desktop_config.json yourself:', 'my-site-hand'),
					'<a href="' . esc_url($my_site_hand_apps_url . '&connect=1#msh-dash-connect') . '">',
					'</a>'
				);
				?></p>
				<pre id="msh-help-config"><?php
				echo esc_html(
					(string) wp_json_encode(
						['mcpServers' => ['my-site-hand' => ['command' => 'npx', 'args' => ['-y', 'mcp-remote', $my_site_hand_endpoint, '--header', 'Authorization: Bearer YOUR_KEY']]]],
						JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
					)
				);
				?></pre>
				<button type="button" class="msh-textlink" onclick="mysitehand.copyText('msh-help-config')"><?php esc_html_e('Copy these settings', 'my-site-hand'); ?></button>
				<p><?php esc_html_e('In Cursor: open the MCP settings, add a new server, set Type to HTTP, paste the address and add the header Authorization: Bearer YOUR_KEY. A key in the address itself is refused unless you allow it in Settings, For developers.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('Do I need Node.js?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('No, when your app signs in. You need it only for Claude Desktop with an access key.', 'my-site-hand'); ?></p>
			</details>
			<details>
				<summary><?php esc_html_e('How is access protected?', 'my-site-hand'); ?></summary>
				<p><?php
				printf(
					/* translators: 1: opening link tag to the full activity log, 2: closing link tag */
					esc_html__('Keys are stored as SHA-256 hashes, never in plain text. An app can never do more than the WordPress account that let it in. A key can be tied to IP addresses or ranges, single actions can be turned off for everyone, and hourly and daily limits count for each app. The %1$sfull activity log%2$s has every call with what was sent, the address, the result and the time.', 'my-site-hand'),
					'<a href="' . esc_url($my_site_hand_log_url) . '">',
					'</a>'
				);
				?></p>
			</details>
			<details>
				<summary><?php esc_html_e('A call came back as 429. What now?', 'my-site-hand'); ?></summary>
				<p><?php esc_html_e('The app reached its hourly or daily limit. Raise it in Settings, For developers, or wait an hour. Refused calls are in the activity log too.', 'my-site-hand'); ?></p>
			</details>
		</div>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
