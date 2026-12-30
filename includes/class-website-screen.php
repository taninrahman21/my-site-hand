<?php
/**
 * What the Website screen shows: the pages and the things found on them.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Website_Screen class. Reads only.
 */
class Website_Screen {

	/**
	 * Most pages that get a tab.
	 *
	 * @var int
	 */
	private const MAX_TABS = 12;

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private Plugin $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Published pages of the website, the front page first.
	 *
	 * @param int $max Most pages to return.
	 * @return array<int, array{id: int, slug: string, title: string, url: string, open: string, edit: string}>
	 */
	public function live_pages( int $max = self::MAX_TABS ): array {
		$ours  = $this->plugin->get_site_applier()->editable_pages();
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;

		// Asked for by id: on a large website they may not be among the first.
		$made = array_filter(
			array_map( 'get_post', array_diff( array_keys( $ours ), [ $front ] ) ),
			static fn( $page ) => $page && 'publish' === $page->post_status && '' === $page->post_password
		);

		$pages = get_posts(
			[
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => $max,
				'orderby'        => [
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				],
				'post__not_in'   => array_filter( array_merge( [ $front ], array_keys( $ours ) ) ),
				'has_password'   => false,
			]
		);

		// Pages made here come first, in the order of the design.
		$pages = array_merge( $made, $pages );

		$out = [];
		if ( $front && get_post( $front ) ) {
			array_unshift( $pages, get_post( $front ) );
		} else {
			$out[] = [
				'id'    => 0,
				'slug'  => '',
				'title' => __( 'Home', 'my-site-hand' ),
				'url'   => home_url( '/' ),
				'open'  => home_url( '/' ),
				'edit'  => current_user_can( 'edit_theme_options' ) && wp_is_block_theme() ? admin_url( 'site-editor.php' ) : '',
			];
		}

		foreach ( array_slice( $pages, 0, $max - count( $out ) ) as $page ) {
			$out[] = $this->page( $page, (string) ( $ours[ $page->ID ] ?? '' ) );
		}

		return $out;
	}

	/**
	 * Pages of the current user's draft.
	 *
	 * @return array<int, array{id: int, slug: string, title: string, url: string, open: string, edit: string}>
	 */
	public function draft_pages(): array {
		$user_id = get_current_user_id();
		$staged  = $this->plugin->get_site_builder()->staged()->get( $user_id );
		$site    = $staged ? $this->plugin->get_site_builder()->get_site( (string) ( $staged['state']['slug'] ?? '' ) ) : null;

		if ( ! $site instanceof Starter_Site || ! wp_is_block_theme() ) {
			return [];
		}

		$address = $this->plugin->get_site_preview()->get_url( $user_id );
		$out     = [];

		foreach ( Site_Build::pages( $site, $staged['state'] ) as $page ) {
			$url   = $page['is_front_page'] ? $address : add_query_arg( Site_Preview::PAGE_VAR, $page['slug'], $address );
			$out[] = [
				'id'    => 0,
				'slug'  => (string) $page['slug'],
				'title' => (string) $page['title'],
				'url'   => add_query_arg( Site_Preview::FRAME_VAR, '1', $url ),
				'open'  => $url,
				'edit'  => '',
			];
		}

		return $out;
	}

	/**
	 * Where each thing in the report lives: pages by id, pictures by id.
	 *
	 * @return array{pages: array<int, array<string, mixed>>, pictures: array<int, string>}
	 */
	public function things(): array {
		$report = $this->plugin->get_site_health_scanner()->get_latest_report();
		$out    = [
			'pages'    => [],
			'pictures' => [],
		];

		foreach ( null !== $report ? $report['checks'] : [] as $check ) {
			foreach ( (array) ( $check['issues'] ?? [] ) as $issue ) {
				$id = (int) ( $issue['object_id'] ?? 0 );
				if ( ! $id || isset( $out['pages'][ $id ] ) || isset( $out['pictures'][ $id ] ) ) {
					continue;
				}

				$post = get_post( $id );
				if ( $post && 'attachment' === $post->post_type ) {
					$out['pictures'][ $id ] = (string) wp_get_attachment_image_url( $id, 'medium' );
				} elseif ( $post && 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ) {
					$out['pages'][ $id ] = $this->page( $post, '' );
				}
			}
		}

		return $out;
	}

	/**
	 * Whether any AI app has access now.
	 *
	 * @return bool
	 */
	public function has_apps(): bool {
		foreach ( $this->plugin->get_auth_manager()->list_tokens( 0 ) as $token ) {
			if ( 1 === (int) $token['is_active'] && ( empty( $token['expires_at'] ) || strtotime( $token['expires_at'] ) >= time() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * One published page or post.
	 *
	 * @param \WP_Post $post Post.
	 * @param string   $slug Slug in the builder, '' when it was not made there.
	 * @return array{id: int, slug: string, title: string, url: string, open: string, edit: string}
	 */
	private function page( \WP_Post $post, string $slug ): array {
		return [
			'id'    => (int) $post->ID,
			'slug'  => $slug,
			'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ?: __( '(no title)', 'my-site-hand' ),
			'url'   => (string) get_permalink( $post ),
			'open'  => (string) get_permalink( $post ),
			'edit'  => (string) get_edit_post_link( $post, 'raw' ),
		];
	}
}
