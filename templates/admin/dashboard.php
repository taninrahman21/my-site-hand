<?php
/**
 * Website: the site itself is the screen. What needs the owner stands beside
 * it, with a number on the exact spot.
 *
 * @package MySiteHand
 */

defined('ABSPATH') || exit;

use MySiteHand\Website_Screen;

$my_site_hand_plugin    = \MySiteHand\Plugin::get_instance();
$my_site_hand_builder   = admin_url('admin.php?page=my-site-hand-builder');
$my_site_hand_staged    = $my_site_hand_plugin->get_site_builder()->get_staged(get_current_user_id());
$my_site_hand_live      = $my_site_hand_plugin->get_site_applier()->live_summary();
$my_site_hand_continues = $my_site_hand_staged && $my_site_hand_live
	&& ($my_site_hand_staged['state']['based_on'] ?? '') === $my_site_hand_live['id'];

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks what to show.
$my_site_hand_news  = isset($_GET['msh-news']) ? sanitize_key(wp_unslash($_GET['msh-news'])) : '';
$my_site_hand_draft = $my_site_hand_staged && !$my_site_hand_continues
	&& !isset($_GET['msh-live']) && !isset($_GET['msh-autoscan']);
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$my_site_hand_screen = new Website_Screen($my_site_hand_plugin);
$my_site_hand_pages  = $my_site_hand_draft ? $my_site_hand_screen->draft_pages() : $my_site_hand_screen->live_pages();
$my_site_hand_name   = $my_site_hand_draft
	? (string) (($my_site_hand_staged['state']['values']['site.title'] ?? '') ?: $my_site_hand_staged['name'])
	: (string) get_bloginfo('name');

wp_localize_script(
	'mysitehand-website',
	'mysitehandWebsite',
	[
		'draft'   => (bool) $my_site_hand_draft,
		'pages'   => $my_site_hand_pages,
		// More than the tabs show: a broken link may belong to any page.
		'links'   => $my_site_hand_draft ? [] : array_map(
			static fn($page) => [$page['title'], $page['open']],
			$my_site_hand_screen->live_pages(200)
		),
		'things'  => $my_site_hand_draft ? [] : $my_site_hand_screen->things(),
		'builder' => $my_site_hand_live && $my_site_hand_live['can_edit'] ? $my_site_hand_builder : '',
		'news'    => $my_site_hand_news,
		'undoUrl' => $my_site_hand_live && in_array($my_site_hand_news, ['live', 'updated'], true)
			? add_query_arg(['view' => 'gallery', 'msh-undo' => $my_site_hand_live['id']], $my_site_hand_builder)
			: '',
	]
);
?>
<div class="msh-wrap">
	<?php require MYSITEHAND_PATH . 'templates/partials/header.php'; ?>

	<div class="msh-site<?php echo $my_site_hand_draft ? ' is-draft' : ''; ?>" id="msh-site">
		<div class="msh-site-stage">
			<nav class="msh-site-tabs" aria-label="<?php esc_attr_e('Pages', 'my-site-hand'); ?>">
				<?php foreach ($my_site_hand_pages as $my_site_hand_i => $my_site_hand_page): ?>
					<button type="button" data-page="<?php echo esc_attr((string) $my_site_hand_i); ?>" <?php echo 0 === $my_site_hand_i ? 'aria-current="page"' : ''; ?>><?php echo esc_html($my_site_hand_page['title']); ?></button>
				<?php endforeach; ?>
			</nav>
			<div class="msh-site-window">
				<div class="msh-site-address">
					<b><?php echo $my_site_hand_draft ? esc_html__('Private', 'my-site-hand') : esc_html__('Live', 'my-site-hand'); ?></b>
					<span id="msh-site-address"><?php echo $my_site_hand_draft ? esc_html__('Only you can open this', 'my-site-hand') : esc_html((string) preg_replace('#^https?://#', '', untrailingslashit(home_url('/')))); ?></span>
					<a id="msh-site-open" href="<?php echo esc_url($my_site_hand_pages ? $my_site_hand_pages[0]['open'] : home_url('/')); ?>" target="_blank" rel="noopener"><?php esc_html_e('Open', 'my-site-hand'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'my-site-hand'); ?></span></a>
				</div>
				<div class="msh-site-screen" id="msh-site-screen">
					<p class="msh-site-blocked" id="msh-site-blocked" hidden><?php esc_html_e('Your website does not allow itself to be shown inside another page. Use Open to see it.', 'my-site-hand'); ?></p>
				</div>
			</div>
		</div>

		<div class="msh-site-side">
			<?php if ($my_site_hand_draft): ?>
				<h1><?php
				printf(
					/* translators: %s: name of the website */
					esc_html__('%s is a private draft', 'my-site-hand'),
					esc_html($my_site_hand_name)
				);
				?></h1>
				<p class="msh-side-lead"><?php echo $my_site_hand_live
					? esc_html__('Only you can see it. Visitors still see your live website.', 'my-site-hand')
					: esc_html__('Only you can see it. Your website stays as it is until you say yes.', 'my-site-hand'); ?></p>
				<div class="msh-actions">
					<a class="msh-btn msh-btn--primary" href="<?php echo esc_url(add_query_arg('view', 'editor', $my_site_hand_builder)); ?>"><?php esc_html_e('Edit it', 'my-site-hand'); ?></a>
					<a class="msh-btn" href="<?php echo esc_url(add_query_arg(['view' => 'editor', 'msh-action' => 'apply'], $my_site_hand_builder)); ?>"><?php esc_html_e('Put it live', 'my-site-hand'); ?></a>
				</div>
				<p><?php esc_html_e('Take your time. You can close this and come back tomorrow.', 'my-site-hand'); ?></p>
				<div class="msh-side-end">
					<div class="msh-actions">
						<a class="msh-textlink" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand&msh-live=1')); ?>"><?php esc_html_e('See my live website', 'my-site-hand'); ?></a>
						<a class="msh-textlink" href="<?php echo esc_url(add_query_arg('view', 'gallery', $my_site_hand_builder)); ?>"><?php esc_html_e('Pick another design', 'my-site-hand'); ?></a>
						<a class="msh-textlink" href="<?php echo esc_url(add_query_arg(['view' => 'editor', 'msh-action' => 'discard'], $my_site_hand_builder)); ?>"><?php esc_html_e('Throw this draft away', 'my-site-hand'); ?></a>
					</div>
				</div>
				<div class="msh-side-hand" aria-hidden="true"><img src="<?php echo esc_url(MYSITEHAND_URL . 'assets/img/hand-open.webp'); ?>" alt=""></div>
			<?php else: ?>
				<?php if ('live' === $my_site_hand_news && !$my_site_hand_screen->has_apps()): ?>
					<div class="msh-side-next">
						<h2><?php esc_html_e('It is live. Want a helper?', 'my-site-hand'); ?></h2>
						<p><?php esc_html_e('If you use Claude, ChatGPT or another AI app, it can write posts and look after the pages for you. You choose how much it may do.', 'my-site-hand'); ?></p>
						<a class="msh-btn" href="<?php echo esc_url(admin_url('admin.php?page=my-site-hand-tokens')); ?>"><?php esc_html_e('Connect an AI app', 'my-site-hand'); ?></a>
					</div>
				<?php endif; ?>
				<?php require MYSITEHAND_PATH . 'templates/partials/checkup.php'; ?>
				<div class="msh-side-hand msh-side-hand--tour">
					<a class="msh-textlink" href="<?php echo esc_url(\MySiteHand\Admin\UI::tour_url('website')); ?>" target="_blank" rel="noopener"><?php esc_html_e('See what else this hand can do', 'my-site-hand'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'my-site-hand'); ?></span></a>
					<img src="<?php echo esc_url(MYSITEHAND_URL . 'assets/img/hand-open.webp'); ?>" alt="">
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php require MYSITEHAND_PATH . 'templates/partials/footer.php'; ?>
</div>
