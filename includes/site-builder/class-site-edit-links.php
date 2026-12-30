<?php
/**
 * "Edit with My Site Hand" links on pages the website builder made.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Site_Edit_Links class.
 *
 * Adds the link to the admin bar and to the Pages list, for administrators
 * and only on pages of the website that is live now. It opens the builder on
 * that page.
 */
class Site_Edit_Links {

	/**
	 * Site applier, which knows the live pages.
	 *
	 * @var Site_Applier
	 */
	private Site_Applier $applier;

	/**
	 * Live pages, read once per request.
	 *
	 * @var array<int, string>|null
	 */
	private ?array $pages = null;

	/**
	 * Constructor.
	 *
	 * @param Site_Applier $applier Site applier.
	 */
	public function __construct( Site_Applier $applier ) {
		$this->applier = $applier;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// Core's own "Edit Page" is added at 80.
		add_action( 'admin_bar_menu', [ $this, 'admin_bar' ], 81 );
		add_filter( 'page_row_actions', [ $this, 'row_action' ], 10, 2 );
	}

	/**
	 * Address that opens the builder on a page, or '' when it is not one of
	 * the live website's pages.
	 *
	 * @param int $post_id Page id.
	 * @return string
	 */
	private function url( int $post_id ): string {
		if ( ! $post_id || ! current_user_can( 'manage_options' ) || ! wp_is_block_theme() ) {
			return '';
		}

		$this->pages ??= $this->applier->editable_pages();
		if ( ! isset( $this->pages[ $post_id ] ) ) {
			return '';
		}

		return add_query_arg(
			[
				'page'     => 'my-site-hand-builder',
				'msh-edit' => $this->pages[ $post_id ],
			],
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Add the link to the admin bar.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 * @return void
	 */
	public function admin_bar( \WP_Admin_Bar $bar ): void {
		$post_id = 0;
		if ( ! is_admin() ) {
			$post_id = is_page() ? get_queried_object_id() : 0;
		} else {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$post   = $screen && 'post' === $screen->base && 'page' === $screen->post_type ? get_post() : null;
			$post_id = $post ? (int) $post->ID : 0;
		}

		$url = $this->url( $post_id );
		if ( '' === $url ) {
			return;
		}

		$bar->add_node(
			[
				'id'    => 'my-site-hand-edit',
				'title' => esc_html__( 'Edit with My Site Hand', 'my-site-hand' ),
				'href'  => $url,
			]
		);
	}

	/**
	 * Add the link to a row of the Pages list.
	 *
	 * @param array<string, string> $actions Row actions.
	 * @param \WP_Post              $post    Page.
	 * @return array<string, string>
	 */
	public function row_action( array $actions, \WP_Post $post ): array {
		$url = 'trash' === $post->post_status ? '' : $this->url( (int) $post->ID );
		if ( '' === $url ) {
			return $actions;
		}

		$link = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			/* translators: %s: page title */
			esc_attr( sprintf( __( 'Edit "%s" with My Site Hand', 'my-site-hand' ), get_the_title( $post ) ) ),
			esc_html__( 'Edit with My Site Hand', 'my-site-hand' )
		);

		// Right after WordPress's own Edit.
		$place = array_search( 'edit', array_keys( $actions ), true );
		$place = false === $place ? 0 : $place + 1;

		return array_slice( $actions, 0, $place, true ) + [ 'my_site_hand' => $link ] + array_slice( $actions, $place, null, true );
	}
}
