<?php
/**
 * Adds, renames and removes the pages of a draft.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Site_Pages class.
 *
 * Only changes the draft's list of pages and sections. A page of the starter
 * site that is taken out keeps its text, so it can be put back; the applier
 * moves the live page to the trash and Undo brings it back.
 */
class Site_Pages {

	/**
	 * What a new page can start with: section types from the library.
	 *
	 * @return array<string, array{label: string, description: string, sections: array<int, string>}>
	 */
	public static function starts(): array {
		return [
			'blank'    => [
				'label'       => __( 'Just a title', 'my-site-hand' ),
				'description' => __( 'Add your own sections.', 'my-site-hand' ),
				'sections'    => [ 'page_title' ],
			],
			'about'    => [
				'label'       => __( 'About us', 'my-site-hand' ),
				'description' => __( 'Your story, numbers and team.', 'my-site-hand' ),
				'sections'    => [ 'page_title', 'image_text', 'stats', 'team', 'cta' ],
			],
			'services' => [
				'label'       => __( 'Services', 'my-site-hand' ),
				'description' => __( 'What you do, how it works and questions.', 'my-site-hand' ),
				'sections'    => [ 'page_title', 'features', 'steps', 'faq', 'cta' ],
			],
			'pricing'  => [
				'label'       => __( 'Prices', 'my-site-hand' ),
				'description' => __( 'Three plans and questions.', 'my-site-hand' ),
				'sections'    => [ 'page_title', 'pricing', 'faq', 'cta' ],
			],
			'gallery'  => [
				'label'       => __( 'Gallery', 'my-site-hand' ),
				'description' => __( 'A page of pictures.', 'my-site-hand' ),
				'sections'    => [ 'page_title', 'gallery', 'cta' ],
			],
			'contact'  => [
				'label'       => __( 'Contact', 'my-site-hand' ),
				'description' => __( 'A contact form and a map.', 'my-site-hand' ),
				'sections'    => [ 'page_title', 'contact_form', 'map' ],
			],
		];
	}

	/**
	 * Carry out one change.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State, normalized.
	 * @param array<string, mixed> $op    do (page-add, page-rename, page-remove, page-restore), page, title, from, menu.
	 * @return array{state: array<string, mixed>, focus: string}|\WP_Error
	 */
	public static function change( Starter_Site $site, array $state, array $op ) {
		$slug  = is_string( $op['page'] ?? null ) ? $op['page'] : '';
		$title = is_scalar( $op['title'] ?? null ) ? trim( mb_substr( sanitize_text_field( (string) $op['title'] ), 0, 80 ) ) : '';
		$page  = null;
		foreach ( Site_Build::pages( $site, $state, true ) as $one ) {
			if ( $one['slug'] === $slug ) {
				$page = $one;
			}
		}

		if ( 'page-add' === $op['do'] ) {
			return self::add( $site, $state, $title, is_string( $op['from'] ?? null ) ? $op['from'] : 'blank', ! empty( $op['menu'] ) );
		}
		if ( null === $page ) {
			return new \WP_Error( 'mysitehand_unknown_page', __( 'There is no such page in this draft.', 'my-site-hand' ), [ 'status' => 404 ] );
		}

		switch ( $op['do'] ) {
			case 'page-rename':
				if ( '' === $title ) {
					return self::needs_title();
				}
				// A menu item that says the page's old name follows it.
				$menu = Site_Build::menu( $site, $state );
				foreach ( $menu as $i => $item ) {
					if ( $item['label'] === $page['title'] && preg_replace( '/^new:/', '', $item['link'] ) === 'page:' . $slug ) {
						$menu[ $i ]['label']   = mb_substr( $title, 0, 40 );
						$state['site']['menu'] = $menu;
					}
				}
				if ( $page['added'] ) {
					foreach ( $state['pages']['added'] as $i => $added ) {
						if ( $added['slug'] === $slug ) {
							$state['pages']['added'][ $i ]['title'] = $title;
						}
					}
				} else {
					$state['pages']['titles'][ $slug ] = $title;
				}
				break;

			case 'page-remove':
				if ( $page['is_front_page'] ) {
					return new \WP_Error( 'mysitehand_front_page', __( 'Your home page cannot be deleted.', 'my-site-hand' ), [ 'status' => 400 ] );
				}
				if ( $page['added'] ) {
					$state['pages']['added'] = array_values( array_filter( $state['pages']['added'], static fn( $added ) => $added['slug'] !== $slug ) );
					unset( $state['layout'][ $slug ] );
					if ( is_array( $state['site']['menu'] ) ) {
						$state['site']['menu'] = Site_Build::menu( $site, $state );
					}
				} else {
					$state['pages']['removed'][] = $slug;
				}
				$slug = '';
				break;

			case 'page-restore':
				$state['pages']['removed'] = array_values( array_diff( $state['pages']['removed'], [ $slug ] ) );
				break;

			default:
				return new \WP_Error( 'mysitehand_bad_change', __( 'That change is not known.', 'my-site-hand' ), [ 'status' => 400 ] );
		}

		return [
			'state' => $state,
			'focus' => $slug,
		];
	}

	/**
	 * Add a page.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @param string               $title Title.
	 * @param string               $from  A key of starts(), or "copy:<page slug>".
	 * @param bool                 $menu  Whether to add it to the menu.
	 * @return array{state: array<string, mixed>, focus: string}|\WP_Error
	 */
	private static function add( Starter_Site $site, array $state, string $title, string $from, bool $menu ) {
		if ( '' === $title ) {
			return self::needs_title();
		}
		if ( count( $state['pages']['added'] ) >= Site_Build::MAX_ADDED_PAGES ) {
			/* translators: %d: number */
			return new \WP_Error( 'mysitehand_full', sprintf( __( 'You can add %d pages at most.', 'my-site-hand' ), Site_Build::MAX_ADDED_PAGES ), [ 'status' => 400 ] );
		}

		$taken = array_column( Site_Build::pages( $site, $state, true ), 'slug' );
		$base  = substr( sanitize_title( remove_accents( $title ) ), 0, 50 );
		// Titles in other alphabets give an address that cannot be read back.
		$base = preg_match( '/^[a-z][a-z0-9-]*$/', $base ) ? trim( $base, '-' ) : 'page';
		$slug = $base;
		for ( $n = 2; in_array( $slug, array_merge( $taken, [ 's', 'site', 'biz', 'header', 'footer' ] ), true ); $n++ ) {
			$slug = $base . '-' . $n;
		}

		$entries = [];
		$values  = [];
		if ( str_starts_with( $from, 'copy:' ) ) {
			$source = substr( $from, 5 );
			if ( ! in_array( $source, $taken, true ) ) {
				return new \WP_Error( 'mysitehand_unknown_page', __( 'There is no such page in this draft.', 'my-site-hand' ), [ 'status' => 404 ] );
			}
			foreach ( $state['layout'][ $source ] ?? [] as $entry ) {
				$new       = $entry;
				$new['id'] = 'x' . ( count( $entries ) + 1 );
				if ( empty( $entry['type'] ) && empty( $entry['copy'] ) ) {
					$new['copy'] = $source . '/' . $entry['id'];
				}
				$entries[] = $new;
				$values    = Section_Composer::copy_values( $state['values'], Section_Composer::used( $site, $source, $entry ), Section_Composer::used( $site, $slug, $new ) ) + $values;
			}
		} else {
			$types = Site_Build::library()->get_section_types();
			foreach ( self::starts()[ $from ]['sections'] ?? self::starts()['blank']['sections'] as $type ) {
				if ( isset( $types[ $type ] ) && ( 'map' !== $type || Section_Elements::available( 'map' ) ) ) {
					$entries[] = [
						'id'     => 'x' . ( count( $entries ) + 1 ),
						'type'   => $type,
						'hidden' => false,
					];
				}
			}
			$values[ $slug . '.x1.heading' ] = $title;
		}

		if ( $menu ) {
			$items   = Site_Build::menu( $site, $state );
			$items[] = [
				'label' => mb_substr( $title, 0, 40 ),
				'link'  => 'page:' . $slug,
			];
			if ( count( $items ) <= Site_Build::MAX_LINKS ) {
				$state['site']['menu'] = $items;
			}
		}

		$state['pages']['added'][]  = [
			'slug'  => $slug,
			'title' => $title,
		];
		$state['layout'][ $slug ] = $entries;
		$state['values']          = $values + $state['values'];

		return [
			'state' => $state,
			'focus' => $slug,
		];
	}

	/**
	 * Error for a missing title.
	 *
	 * @return \WP_Error
	 */
	private static function needs_title(): \WP_Error {
		return new \WP_Error( 'mysitehand_needs_title', __( 'Give the page a name.', 'my-site-hand' ), [ 'status' => 400 ] );
	}
}
