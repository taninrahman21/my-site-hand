<?php
/**
 * Turns a starter site plus the user's choices into a complete build.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Site_Build class.
 *
 * Pure: reads the package and the state, writes nothing. The staged build,
 * the live preview, Apply and the MCP abilities all resolve through here, so
 * what the user previews is exactly what Apply writes.
 *
 * State shape:
 *   slug          starter site slug
 *   values        slot id => value (only what the user changed)
 *   palette       preset palette id
 *   font_pair     preset font pair id
 *   custom_color  brand hex, or '' to use the preset palette
 *   design        mode, corners, spacing and an optional full custom palette
 *   layout        page slug => ordered sections: { id, hidden } for the
 *                 page's own sections, { id: "x<n>", type, hidden } for
 *                 sections added from the shared library, and
 *                 { id: "x<n>", copy: "page/section", hidden } for copies.
 *                 Each can have edit (cards and pieces) and style (its
 *                 background, spacing and alignment); see Section_Composer
 *   pages         added: [ { slug, title } ], titles: { slug: title } and
 *                 removed: [ slug ]
 *   site          menu: null for the starter site's own, or
 *                 [ { label, link } ]; social: [ address ]; logo_size
 *
 * Design and layout are choices from fixed lists, never markup. Added
 * sections come from the bundled library, and their text goes through the
 * same slots and escaping as every other field.
 */
class Site_Build {

	/**
	 * Design choices and their allowed values. The first is the default.
	 *
	 * "site" means "as the starter site was designed".
	 *
	 * @var array<string, array<int, string>>
	 */
	public const DESIGN_OPTIONS = [
		'mode'    => [ 'auto', 'light', 'dark' ],
		'corners' => [ 'site', 'square', 'soft', 'rounded', 'pill' ],
		'spacing' => [ 'site', 'compact', 'comfortable', 'airy' ],
	];

	/**
	 * Most sections a user can add to one page.
	 *
	 * @var int
	 */
	public const MAX_ADDED_SECTIONS = 24;

	/**
	 * Most pages a user can add.
	 *
	 * @var int
	 */
	public const MAX_ADDED_PAGES = 20;

	/**
	 * Most menu items and social links.
	 *
	 * @var int
	 */
	public const MAX_LINKS = 12;

	/**
	 * Slot of the logo.
	 *
	 * @var string
	 */
	public const LOGO = 'image:site.logo';

	/**
	 * Shared section library.
	 *
	 * @var Starter_Site_Library|null
	 */
	private static ?Starter_Site_Library $library = null;

	/**
	 * The section library (shared, read-only).
	 *
	 * @return Starter_Site_Library
	 */
	public static function library(): Starter_Site_Library {
		if ( null === self::$library ) {
			self::$library = new Starter_Site_Library();
		}
		return self::$library;
	}

	/**
	 * Fresh state for a starter site: nothing changed, first palette and font pair.
	 *
	 * @param Starter_Site $site Package.
	 * @return array<string, mixed>
	 */
	public static function default_state( Starter_Site $site ): array {
		return [
			'slug'         => $site->get_slug(),
			'values'       => [],
			'palette'      => (string) ( $site->get_palettes()[0]['id'] ?? '' ),
			'font_pair'    => (string) ( $site->get_font_pairs()[0]['id'] ?? '' ),
			'custom_color' => '',
			'design'       => self::default_design(),
			'layout'       => self::default_layout( $site ),
			'pages'        => self::normalize_pages( $site, [] ),
			'site'         => self::normalize_site( [] ),
			'based_on'     => '',
		];
	}

	/**
	 * Default design: everything as the starter site was made.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_design(): array {
		$design = [];
		foreach ( self::DESIGN_OPTIONS as $key => $options ) {
			$design[ $key ] = $options[0];
		}
		$design['palette'] = null;
		return $design;
	}

	/**
	 * The pages of a draft: the package's own, as renamed and without the ones
	 * taken out, then the ones the user added.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State (pages is read).
	 * @param bool                 $all   Include the ones taken out, marked "removed".
	 * @return array<int, array<string, mixed>>
	 */
	public static function pages( Starter_Site $site, array $state, bool $all = false ): array {
		$choice = self::normalize_pages( $site, $state['pages'] ?? [] );
		$own    = $site->get_pages();
		$out    = [];

		foreach ( $own as $page ) {
			$page['title']   = $choice['titles'][ $page['slug'] ] ?? $page['title'];
			$page['added']   = false;
			$page['removed'] = in_array( $page['slug'], $choice['removed'], true );
			if ( $all || ! $page['removed'] ) {
				$out[] = $page;
			}
		}
		foreach ( $choice['added'] as $page ) {
			$out[] = [
				'slug'          => $page['slug'],
				'title'         => $page['title'],
				'sections'      => [],
				'template'      => (string) ( $own[0]['template'] ?? '' ),
				'is_front_page' => false,
				'added'         => true,
				'removed'       => false,
			];
		}
		return $out;
	}

	/**
	 * Repair the page choices: known pages only, the front page always stays,
	 * and every added page has an address of its own.
	 *
	 * @param Starter_Site $site  Package.
	 * @param mixed        $pages Raw.
	 * @return array{added: array<int, array{slug: string, title: string}>, titles: array<string, string>, removed: array<int, string>}
	 */
	public static function normalize_pages( Starter_Site $site, $pages ): array {
		$pages = is_array( $pages ) ? $pages : [];
		$out   = [
			'added'   => [],
			'titles'  => [],
			'removed' => [],
		];
		$taken = [];
		$clean = static fn( $title ): string => is_scalar( $title ) ? trim( mb_substr( sanitize_text_field( (string) $title ), 0, 80 ) ) : '';

		foreach ( $site->get_pages() as $page ) {
			$slug    = $page['slug'];
			$taken[] = $slug;
			$title   = $clean( $pages['titles'][ $slug ] ?? '' );
			if ( '' !== $title && $title !== $page['title'] ) {
				$out['titles'][ $slug ] = $title;
			}
			if ( ! $page['is_front_page'] && in_array( $slug, (array) ( $pages['removed'] ?? [] ), true ) ) {
				$out['removed'][] = $slug;
			}
		}

		foreach ( array_slice( is_array( $pages['added'] ?? null ) ? $pages['added'] : [], 0, self::MAX_ADDED_PAGES ) as $page ) {
			$slug  = is_array( $page ) ? (string) ( $page['slug'] ?? '' ) : '';
			$title = is_array( $page ) ? $clean( $page['title'] ?? '' ) : '';
			if ( '' !== $title && preg_match( '/^[a-z][a-z0-9-]{0,60}$/', $slug ) && ! in_array( $slug, $taken, true ) ) {
				$out['added'][] = [
					'slug'  => $slug,
					'title' => $title,
				];
				$taken[]        = $slug;
			}
		}

		return $out;
	}

	/**
	 * Repair the site-wide choices: menu, social links and logo size.
	 *
	 * @param mixed $site Raw.
	 * @return array{menu: array<int, array{label: string, link: string}>|null, social: array<int, string>, logo_size: int}
	 */
	public static function normalize_site( $site ): array {
		$site = is_array( $site ) ? $site : [];
		$out  = [
			'menu'      => null,
			'social'    => [],
			'logo_size' => min( 320, max( 24, (int) ( $site['logo_size'] ?? 0 ) ? (int) $site['logo_size'] : 140 ) ),
		];

		foreach ( array_slice( is_array( $site['menu'] ?? null ) ? $site['menu'] : [], 0, self::MAX_LINKS ) as $item ) {
			$label = is_array( $item ) && is_scalar( $item['label'] ?? null ) ? trim( mb_substr( sanitize_text_field( (string) $item['label'] ), 0, 40 ) ) : '';
			$link  = is_array( $item ) && is_scalar( $item['link'] ?? null ) ? Slot_Renderer::sanitize_link( (string) $item['link'] ) : '';
			if ( '' !== $label && '' !== $link ) {
				$out['menu'][] = [
					'label' => $label,
					'link'  => $link,
				];
			}
		}

		foreach ( array_slice( is_array( $site['social'] ?? null ) ? $site['social'] : [], 0, self::MAX_LINKS ) as $url ) {
			$url = is_scalar( $url ) ? Slot_Renderer::sanitize_link( (string) $url ) : '';
			if ( preg_match( '#^(https?|mailto):#', $url ) && ! in_array( $url, $out['social'], true ) ) {
				$out['social'][] = $url;
			}
		}

		return $out;
	}

	/**
	 * The menu: the user's own, or the starter site's. Items that lead to a
	 * page that was taken out are left out.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<int, array{label: string, link: string}>
	 */
	public static function menu( Starter_Site $site, array $state ): array {
		$menu = $state['site']['menu'] ?? null;
		if ( ! is_array( $menu ) ) {
			$menu = array_map(
				static fn( $item ) => [
					'label' => $item['label'],
					'link'  => 'page:' . $item['page'],
				],
				$site->get_navigation()
			);
		}
		$slugs = array_column( self::pages( $site, $state ), 'slug' );
		return array_values(
			array_filter(
				$menu,
				static fn( $item ) => ! preg_match( '/^(?:new:)?page:(.+)$/', $item['link'], $m ) || in_array( $m[1], $slugs, true )
			)
		);
	}

	/**
	 * Default layout: every page's own sections, in order, all visible.
	 *
	 * @param Starter_Site $site Package.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function default_layout( Starter_Site $site ): array {
		$layout = [];
		foreach ( $site->get_pages() as $page ) {
			$layout[ $page['slug'] ] = array_map(
				static fn( $section ) => [
					'id'     => $section['id'],
					'hidden' => false,
					'edit'   => [],
					'style'  => [],
				],
				$page['sections']
			);
		}
		return $layout;
	}

	/**
	 * Id for a section that is new on a page.
	 *
	 * @param array<int, mixed> $entries The page's sections.
	 * @return string
	 */
	public static function next_section_id( array $entries ): string {
		$next = 1;
		foreach ( $entries as $entry ) {
			if ( is_array( $entry ) && preg_match( '/^x(\d{1,3})$/', (string) ( $entry['id'] ?? '' ), $m ) ) {
				$next = max( $next, (int) $m[1] + 1 );
			}
		}
		return 'x' . $next;
	}

	/**
	 * Repair a layout: known sections only, each once, added sections only
	 * of known library types, copies only of sections the package has, new
	 * ones given ids. A page section left out is put back at the end, so
	 * nothing the package ships can be lost.
	 *
	 * An entry that does not say anything about its edits or look keeps the
	 * ones it had: whoever only reorders sections cannot lose them.
	 *
	 * @param Starter_Site         $site   Package.
	 * @param array<string, mixed> $layout Layout.
	 * @param mixed                $pages  Page choices.
	 * @param array<string, mixed> $before The layout as it was.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function normalize_layout( Starter_Site $site, array $layout, $pages = [], array $before = [] ): array {
		$types   = self::library()->get_section_types();
		$default = self::default_layout( $site );
		$copies  = [];
		$out     = [];

		foreach ( $site->get_pages() as $page ) {
			foreach ( $page['sections'] as $section ) {
				$copies[ $page['slug'] . '/' . $section['id'] ] = true;
			}
		}

		foreach ( self::pages( $site, [ 'pages' => $pages ], true ) as $page ) {
			$own     = array_column( $page['sections'], 'id' );
			$entries = is_array( $layout[ $page['slug'] ] ?? null ) ? $layout[ $page['slug'] ] : null;

			if ( null === $entries ) {
				$out[ $page['slug'] ] = $default[ $page['slug'] ] ?? [];
				continue;
			}

			$list  = [];
			$seen  = [];
			$added = 0;
			$was   = [];
			foreach ( (array) ( $before[ $page['slug'] ] ?? [] ) as $entry ) {
				$was[ $entry['id'] ] = $entry;
			}

			foreach ( $entries as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$id    = sanitize_key( (string) ( $entry['id'] ?? '' ) );
				$old   = $was[ $id ] ?? [];
				$type  = sanitize_key( (string) ( $entry['type'] ?? '' ) );
				$copy  = is_string( $entry['copy'] ?? null ) ? $entry['copy'] : ( '' === $type ? (string) ( $old['copy'] ?? '' ) : '' );
				$clean = [
					'id'     => $id,
					'hidden' => ! empty( $entry['hidden'] ),
					'edit'   => Section_Composer::normalize_edit( array_key_exists( 'edit', $entry ) ? $entry['edit'] : ( $old['edit'] ?? [] ) ),
					'style'  => Section_Composer::normalize_style( array_key_exists( 'style', $entry ) ? $entry['style'] : ( $old['style'] ?? [] ) ),
				];

				if ( '' === $type && '' === $copy ) {
					if ( in_array( $id, $own, true ) && ! isset( $seen[ $id ] ) ) {
						$list[]      = $clean;
						$seen[ $id ] = true;
					}
					continue;
				}
				if ( $added >= self::MAX_ADDED_SECTIONS || ( '' !== $type ? ! isset( $types[ $type ] ) : ! isset( $copies[ $copy ] ) ) ) {
					continue;
				}
				if ( ! preg_match( '/^x\d{1,3}$/', $id ) || isset( $seen[ $id ] ) ) {
					$clean['id'] = self::next_section_id( array_merge( $entries, $list ) );
				}
				$clean[ '' !== $type ? 'type' : 'copy' ] = '' !== $type ? $type : $copy;
				$list[]                                  = $clean;
				$seen[ $clean['id'] ]                    = true;
				++$added;
			}

			foreach ( $own as $id ) {
				if ( ! isset( $seen[ $id ] ) ) {
					$list[] = [
						'id'     => $id,
						'hidden' => false,
						'edit'   => (array) ( $was[ $id ]['edit'] ?? [] ),
						'style'  => (array) ( $was[ $id ]['style'] ?? [] ),
					];
				}
			}

			$out[ $page['slug'] ] = $list;
		}

		return $out;
	}

	/**
	 * Repair a design: allowed values only, palette only if all seven
	 * colours are valid (and then fixed until it passes WCAG AA).
	 *
	 * @param array<string, mixed> $design Design.
	 * @return array<string, mixed>
	 */
	public static function normalize_design( array $design ): array {
		$out = self::default_design();

		foreach ( self::DESIGN_OPTIONS as $key => $options ) {
			if ( in_array( $design[ $key ] ?? null, $options, true ) ) {
				$out[ $key ] = $design[ $key ];
			}
		}

		if ( is_array( $design['palette'] ?? null ) ) {
			$palette = [];
			foreach ( Color_Contrast::PALETTE_SLUGS as $slug ) {
				$hex = sanitize_hex_color( (string) ( $design['palette'][ $slug ] ?? '' ) );
				if ( ! $hex ) {
					$palette = null;
					break;
				}
				$palette[ $slug ] = strtolower( $hex );
			}
			$out['palette'] = null === $palette ? null : Color_Contrast::fix_palette( $palette );
		}

		return $out;
	}

	/**
	 * Every slot: the package's own, where its links go, the logo, and those
	 * of everything the user added: sections, copies, cards and pieces.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State (layout is read).
	 * @return array<string, array<string, mixed>>
	 */
	public static function slots( Starter_Site $site, array $state ): array {
		static $known = [];

		$layout = (array) ( $state['layout'] ?? [] );
		$key    = $site->get_slug() . md5( (string) wp_json_encode( $layout ) );
		if ( isset( $known[ $key ] ) ) {
			return $known[ $key ];
		}

		$slots = [
			self::LOGO => [
				'id'      => self::LOGO,
				'group'   => 'site/basics',
				'type'    => 'image',
				'label'   => __( 'Logo', 'my-site-hand' ),
				'default' => '',
				'hint'    => __( 'Shown in place of your site name.', 'my-site-hand' ),
			],
		] + $site->get_slots() + Section_Composer::links( $site );

		foreach ( $layout as $page => $entries ) {
			foreach ( (array) $entries as $entry ) {
				if ( ! empty( $entry['type'] ) || ! empty( $entry['copy'] ) || ! empty( $entry['edit'] ) ) {
					$slots += Section_Composer::compile( $site, (string) $page, $entry )['slots'];
				}
			}
		}

		// Where a button goes belongs right after what it says.
		$links = [];
		foreach ( $slots as $id => $slot ) {
			if ( 'link' === $slot['type'] ) {
				$text             = substr( (string) $id, 5 );
				$text             = isset( $slots[ $text ] ) ? $text : (string) preg_replace( '/\.\d+$/', '', $text );
				$links[ $text ][] = $slot;
			}
		}
		$sorted = [];
		foreach ( $slots as $id => $slot ) {
			if ( 'link' === $slot['type'] ) {
				continue;
			}
			$sorted[ $id ] = $slot;
			foreach ( $links[ $id ] ?? [] as $link ) {
				$sorted[ $link['id'] ] = $link;
			}
		}

		$known[ $key ] = $sorted + $slots;
		return $known[ $key ];
	}

	/**
	 * Slots of the package that show nowhere, because the card or piece they
	 * were on was taken out.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<int, string>
	 */
	public static function unused_slots( Starter_Site $site, array $state ): array {
		$slots = self::slots( $site, $state );
		$out   = [];
		foreach ( (array) ( $state['layout'] ?? [] ) as $page => $entries ) {
			foreach ( $entries as $entry ) {
				if ( empty( $entry['edit']['gone'] ) && empty( $entry['edit']['items'] ) ) {
					continue;
				}
				$shown = Section_Composer::used( $site, (string) $page, $entry );
				$whole = Section_Composer::used( $site, (string) $page, [ 'edit' => [], 'style' => [] ] + $entry );
				foreach ( array_diff( $whole, $shown ) as $id ) {
					if ( ( $slots[ $id ]['group'] ?? '' ) === $page . '/' . $entry['id'] ) {
						$out[] = $id;
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Editor groups, including those of added sections and copies.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<int, array<string, mixed>>
	 */
	public static function groups( Starter_Site $site, array $state ): array {
		$groups = $site->get_slots_schema()['groups'];

		foreach ( (array) ( $state['layout'] ?? [] ) as $page => $entries ) {
			foreach ( (array) $entries as $entry ) {
				if ( ! empty( $entry['type'] ) || ! empty( $entry['copy'] ) ) {
					$groups[] = [
						'id'    => $page . '/' . $entry['id'],
						'page'  => (string) $page,
						'label' => self::section_label( $site, (string) $page, $entry ),
						'added' => true,
					];
				}
			}
		}

		return $groups;
	}

	/**
	 * What a section is called.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param string               $page  Page slug.
	 * @param array<string, mixed> $entry Layout entry.
	 * @return string
	 */
	public static function section_label( Starter_Site $site, string $page, array $entry ): string {
		if ( ! empty( $entry['type'] ) ) {
			return (string) ( self::library()->get_section_types()[ $entry['type'] ]['label'] ?? $entry['type'] );
		}
		$from = explode( '/', (string) ( $entry['copy'] ?? $page . '/' . $entry['id'] ), 2 );
		foreach ( $site->get_pages() as $own ) {
			foreach ( $own['slug'] === $from[0] ? $own['sections'] : [] as $section ) {
				if ( $section['id'] === ( $from[1] ?? '' ) ) {
					/* translators: %s: section name */
					return ! empty( $entry['copy'] ) && $page === $from[0] ? sprintf( __( '%s (copy)', 'my-site-hand' ), $section['label'] ) : $section['label'];
				}
			}
		}
		return (string) $entry['id'];
	}

	/**
	 * Rewrite a library slot id or token body for one added section.
	 *
	 * @param string $id   "s.x.heading" or "image:s.x".
	 * @param string $page Page slug.
	 * @param string $inst Instance id, e.g. "x3".
	 * @return string
	 */
	public static function instance_id( string $id, string $page, string $inst ): string {
		if ( str_starts_with( $id, 'image:s.x' ) ) {
			return 'image:' . $page . '.' . $inst . substr( $id, 9 );
		}
		if ( str_starts_with( $id, 's.x' ) ) {
			return $page . '.' . $inst . substr( $id, 3 );
		}
		return $id;
	}

	/**
	 * Merge a change into a state and sanitize the result.
	 *
	 * Unknown slot ids, palettes and font pairs are dropped. A value equal to
	 * the slot default is dropped too, so "edited" always means "different".
	 *
	 * @param Starter_Site         $site    Package.
	 * @param array<string, mixed> $state   Current state.
	 * @param array<string, mixed> $changes Keys: values (merged), reset (slot ids), palette, font_pair, custom_color, design, layout, pages, site.
	 * @return array<string, mixed>
	 */
	public static function apply_changes( Starter_Site $site, array $state, array $changes ): array {
		// Pages first, then their sections, which bring their own slots.
		if ( isset( $changes['pages'] ) && is_array( $changes['pages'] ) ) {
			$state['pages'] = self::normalize_pages( $site, $changes['pages'] + (array) ( $state['pages'] ?? [] ) );
		}
		if ( isset( $changes['site'] ) && is_array( $changes['site'] ) ) {
			$state['site'] = self::normalize_site( $changes['site'] + (array) ( $state['site'] ?? [] ) );
		}

		$before = is_array( $state['layout'] ?? null ) ? $state['layout'] : [];
		$layout = $before;
		foreach ( is_array( $changes['layout'] ?? null ) ? $changes['layout'] : [] as $page => $entries ) {
			$layout[ (string) $page ] = $entries;
		}
		$state['layout'] = self::normalize_layout( $site, $layout, $state['pages'] ?? [], $before );

		if ( isset( $changes['design'] ) && is_array( $changes['design'] ) ) {
			$state['design'] = self::normalize_design( array_merge( (array) ( $state['design'] ?? [] ), $changes['design'] ) );
		}

		$slots  = self::slots( $site, $state );
		$values = is_array( $state['values'] ?? null ) ? $state['values'] : [];

		if ( isset( $changes['values'] ) && is_array( $changes['values'] ) ) {
			foreach ( $changes['values'] as $id => $value ) {
				$id = (string) $id;
				if ( ! isset( $slots[ $id ] ) ) {
					continue;
				}

				$clean   = Slot_Renderer::sanitize_value( $slots[ $id ], $value );
				$default = Slot_Renderer::sanitize_value( $slots[ $id ], $slots[ $id ]['default'] ?? '' );

				if ( null === $clean || ( 'image' !== ( $slots[ $id ]['type'] ?? '' ) && $clean === $default ) ) {
					unset( $values[ $id ] );
				} else {
					$values[ $id ] = $clean;
				}
			}
		}

		foreach ( (array) ( $changes['reset'] ?? [] ) as $id ) {
			unset( $values[ (string) $id ] );
		}

		$state['values'] = Slot_Renderer::sanitize_values( $slots, $values );

		if ( isset( $changes['palette'] ) && self::find( $site->get_palettes(), (string) $changes['palette'] ) ) {
			$state['palette']      = (string) $changes['palette'];
			$state['custom_color'] = '';
			if ( ! isset( $changes['design']['palette'] ) ) {
				$state['design']['palette'] = null;
			}
		}

		if ( isset( $changes['font_pair'] ) && self::find( $site->get_font_pairs(), (string) $changes['font_pair'] ) ) {
			$state['font_pair'] = (string) $changes['font_pair'];
		}

		if ( array_key_exists( 'custom_color', $changes ) ) {
			$state['custom_color'] = (string) sanitize_hex_color( (string) $changes['custom_color'] );
			if ( '' !== $state['custom_color'] && ! isset( $changes['design']['palette'] ) ) {
				$state['design']['palette'] = null;
			}
		}

		return self::normalize( $site, $state );
	}

	/**
	 * Fill in and repair a stored state.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state Stored state.
	 * @return array<string, mixed>
	 */
	public static function normalize( Starter_Site $site, array $state ): array {
		$default = self::default_state( $site );
		$pages   = self::normalize_pages( $site, $state['pages'] ?? [] );
		$layout  = self::normalize_layout( $site, is_array( $state['layout'] ?? null ) ? $state['layout'] : [], $pages );
		$design  = self::normalize_design( is_array( $state['design'] ?? null ) ? $state['design'] : [] );
		$slots   = self::slots( $site, [ 'layout' => $layout ] );

		$state = [
			'slug'         => $site->get_slug(),
			'values'       => Slot_Renderer::sanitize_values( $slots, is_array( $state['values'] ?? null ) ? $state['values'] : [] ),
			'palette'      => self::find( $site->get_palettes(), (string) ( $state['palette'] ?? '' ) ) ? (string) $state['palette'] : $default['palette'],
			'font_pair'    => self::find( $site->get_font_pairs(), (string) ( $state['font_pair'] ?? '' ) ) ? (string) $state['font_pair'] : $default['font_pair'],
			'custom_color' => (string) sanitize_hex_color( (string) ( $state['custom_color'] ?? '' ) ),
			'design'       => $design,
			'layout'       => $layout,
			'pages'        => $pages,
			'site'         => self::normalize_site( $state['site'] ?? [] ),
			// The applied build this draft continues, set only by the server.
			'based_on'     => wp_is_uuid( (string) ( $state['based_on'] ?? '' ) ) ? (string) $state['based_on'] : '',
		];

		return $state;
	}

	/**
	 * The colours in use: the custom brand palette, or the chosen preset.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<string, string>
	 */
	public static function colors( Starter_Site $site, array $state ): array {
		$colors = null;

		if ( ! empty( $state['design']['palette'] ) && is_array( $state['design']['palette'] ) ) {
			$colors = $state['design']['palette'];
		} elseif ( ! empty( $state['custom_color'] ) ) {
			$colors = Color_Contrast::palette_from_brand( (string) $state['custom_color'] );
		}

		if ( null === $colors ) {
			$palette = self::find( $site->get_palettes(), (string) ( $state['palette'] ?? '' ) );
			$colors  = (array) ( $palette['colors'] ?? ( $site->get_palettes()[0]['colors'] ?? [] ) );
		}

		// Light or dark mode re-derives the palette from its primary colour.
		// Colours the user picked one by one are used as they are.
		$mode    = empty( $state['design']['palette'] ) ? (string) ( $state['design']['mode'] ?? 'auto' ) : 'auto';
		$is_dark = Color_Contrast::luminance( (string) ( $colors['base'] ?? '#ffffff' ) ) < 0.5;

		if ( 'dark' === $mode && ! $is_dark ) {
			$colors = Color_Contrast::palette_from_brand( (string) $colors['primary'], 'dark' ) ?? $colors;
		} elseif ( 'light' === $mode && $is_dark ) {
			$colors = Color_Contrast::palette_from_brand( (string) $colors['primary'], 'light' ) ?? $colors;
		}

		return $colors;
	}

	/**
	 * Resolve everything.
	 *
	 * @param Starter_Site         $site    Package.
	 * @param array<string, mixed> $state   State.
	 * @param array<string, mixed> $context {
	 *     How links and media resolve.
	 *
	 *     @type array<string, string> $page_urls Page slug => URL.
	 *     @type string                $nav_mode  'links' (inline links, for preview) or 'ref'.
	 *     @type int                   $nav_ref   wp_navigation post id, for 'ref'.
	 *     @type array<string, int>    $images    Image slot id => attachment id, overriding state.
	 *     @type bool                  $edit      Mark text, pictures and sections for editing on the page. Preview only.
	 *     @type bool                  $preview   Show videos without WordPress looking them up and storing the result.
	 *     @type callable              $font_url  Maps a bundled font file to its URL. Default: the file in the package.
	 * }
	 * @return array<string, mixed>
	 */
	public static function resolve( Starter_Site $site, array $state, array $context = [] ): array {
		$state  = self::normalize( $site, $state );
		$slots  = self::slots( $site, $state );
		$values = $state['values'];

		foreach ( (array) ( $context['images'] ?? [] ) as $id => $attachment_id ) {
			$values[ (string) $id ] = (int) $attachment_id;
		}

		$page_urls = (array) ( $context['page_urls'] ?? [] );
		$all_pages = self::pages( $site, $state );
		foreach ( $all_pages as $page ) {
			if ( ! isset( $page_urls[ $page['slug'] ] ) ) {
				$page_urls[ $page['slug'] ] = home_url( '/' . $page['slug'] . '/' );
			}
		}
		// "page:-last" is the library's way to say "your contact page": the
		// last page of every starter site. A page that was taken out has no
		// address, so links to it lead home.
		$own_pages          = array_column( array_filter( $all_pages, static fn( $page ) => ! $page['added'] ), 'slug' );
		$page_urls['-last'] = $page_urls[ (string) end( $own_pages ) ] ?? home_url( '/' );

		$render_context = [
			'asset_url' => [ $site, 'asset_url' ],
			'page_urls' => $page_urls,
		];

		// Attachment URL => id, so image blocks can carry their id.
		$attachments = [];
		foreach ( $values as $id => $value ) {
			if ( 'image' === ( $slots[ $id ]['type'] ?? '' ) && is_int( $value ) ) {
				$url = wp_get_attachment_image_url( $value, Slot_Renderer::image_size( $slots[ $id ] ) );
				if ( $url ) {
					$attachments[ $url ] = $value;
				}
			}
		}

		$edit          = ! empty( $context['edit'] );
		$preview       = ! empty( $context['preview'] );
		$render_markup = static function ( string $markup ) use ( $slots, $values, $render_context, $attachments, $edit, $preview ): string {
			if ( $edit ) {
				$markup = Slot_Renderer::mark_for_editing( $markup, $slots );
			}
			$markup = Slot_Renderer::render( $markup, $slots, $values, $render_context );
			$markup = Section_Elements::expand( $markup, $edit, $preview );
			return $attachments ? self::link_attachments( $markup, $attachments ) : $markup;
		};
		$render        = static fn( string $relative ): string => $render_markup( Section_Composer::file( $site, $relative )['markup'] );

		$pages = [];
		foreach ( $all_pages as $page ) {
			$parts = [];

			foreach ( $state['layout'][ $page['slug'] ] ?? [] as $entry ) {
				if ( ! empty( $entry['hidden'] ) ) {
					continue;
				}
				if ( $edit ) {
					$parts[] = '<!-- msh:section ' . $page['slug'] . '/' . $entry['id'] . ' -->';
				}
				$parts[] = $render_markup( Section_Composer::compile( $site, $page['slug'], $entry, $edit )['markup'] );
			}

			$pages[] = [
				'slug'          => $page['slug'],
				'title'         => $page['title'],
				'is_front_page' => $page['is_front_page'],
				'template'      => $page['template'],
				'content'       => implode( "\n\n", $parts ),
			];
		}

		$navigation = [];
		foreach ( self::menu( $site, $state ) as $item ) {
			$new          = str_starts_with( $item['link'], 'new:' );
			$link         = $new ? substr( $item['link'], 4 ) : $item['link'];
			$page         = str_starts_with( $link, 'page:' ) ? substr( $link, 5 ) : '';
			$navigation[] = [
				'label' => $item['label'],
				'page'  => $page,
				'url'   => '' === $page ? $link : (string) ( $page_urls[ $page ] ?? '' ),
				'new'   => $new,
			];
		}

		$parts = [];
		foreach ( $site->get_template_parts() as $area => $file ) {
			$parts[ $area ] = self::set_branding(
				self::set_navigation(
					$render( $file ),
					$navigation,
					(string) ( $context['nav_mode'] ?? 'links' ),
					(int) ( $context['nav_ref'] ?? 0 )
				),
				(string) $area,
				(int) ( $values[ self::LOGO ] ?? 0 ) ? $state['site']['logo_size'] : 0,
				$state['site']['social']
			);
		}

		$templates = [];
		foreach ( $site->get_templates() as $slug => $template ) {
			$templates[ $slug ] = [
				'title'   => $template['title'],
				'content' => $render( $template['file'] ),
			];
		}

		$font_pair = self::find( $site->get_font_pairs(), $state['font_pair'] ) ?? [];

		return [
			'slug'       => $site->get_slug(),
			'name'       => $site->get_name(),
			'version'    => (string) ( $site->get_manifest()['version'] ?? '' ),
			'settings'   => [
				'blogname'        => (string) ( $values['site.title'] ?? $slots['site.title']['default'] ?? get_bloginfo( 'name' ) ),
				'blogdescription' => (string) ( $values['site.tagline'] ?? $slots['site.tagline']['default'] ?? '' ),
				'site_logo'       => (int) ( $values[ self::LOGO ] ?? 0 ),
			],
			'pages'      => $pages,
			'parts'      => $parts,
			'templates'  => $templates,
			'styles'     => Global_Styles_Builder::build( $site, self::colors( $site, $state ), $font_pair, $state['design'], $context['font_url'] ?? null ),
			'navigation' => $navigation,
		];
	}

	/**
	 * Fill the header's navigation block.
	 *
	 * The starter markup carries one bare core/navigation. Bare is never
	 * rendered: a navigation block with neither a ref nor links falls back
	 * to whatever menu exists, and can even create one.
	 *
	 * @param string                                                      $markup     Part markup.
	 * @param array<int, array{label: string, page: string, url: string}> $navigation Items.
	 * @param string                                                      $mode       'links' or 'ref'.
	 * @param int                                                         $ref        wp_navigation post id for 'ref'.
	 * @return string
	 */
	private static function set_navigation( string $markup, array $navigation, string $mode, int $ref ): string {
		if ( ! str_contains( $markup, '<!-- wp:navigation' ) ) {
			return $markup;
		}

		$blocks = parse_blocks( $markup );

		$walk = static function ( array &$blocks ) use ( &$walk, $navigation, $mode, $ref ): void {
			foreach ( $blocks as &$block ) {
				if ( 'core/navigation' === $block['blockName'] ) {
					if ( 'ref' === $mode && $ref ) {
						$block['attrs']['ref'] = $ref;
						$block['innerBlocks']  = [];
						$block['innerContent'] = [];
					} else {
						unset( $block['attrs']['ref'] );
						$block['innerBlocks']  = array_map( [ self::class, 'navigation_link' ], $navigation );
						$block['innerHTML']    = '';
						$block['innerContent'] = array_fill( 0, count( $navigation ), null );
					}
				} elseif ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};

		$walk( $blocks );

		return serialize_blocks( $blocks );
	}

	/**
	 * Show the logo in place of the site name, and the social links in the
	 * footer, under what it says about the business.
	 *
	 * @param string             $markup    Part markup.
	 * @param string             $area      header or footer.
	 * @param int                $logo_size Logo width, 0 for no logo.
	 * @param array<int, string> $social    Addresses.
	 * @return string
	 */
	private static function set_branding( string $markup, string $area, int $logo_size, array $social ): string {
		$social = 'footer' === $area ? $social : [];
		if ( ! $logo_size && ! $social ) {
			return $markup;
		}

		$blocks = parse_blocks( $markup );
		$placed = ! $social;

		$walk = static function ( array &$blocks, bool $columns ) use ( &$walk, &$placed, $logo_size, $social ): void {
			foreach ( $blocks as &$block ) {
				if ( $logo_size && 'core/site-title' === $block['blockName'] ) {
					$block = parse_blocks( '<!-- wp:site-logo {"width":' . $logo_size . '} /-->' )[0];
					continue;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'], $columns );
				}
				if ( ! $placed && ( $columns ? 'core/column' : 'core/group' ) === $block['blockName'] ) {
					$last                    = array_pop( $block['innerContent'] );
					$block['innerContent'][] = "\n";
					$block['innerContent'][] = null;
					$block['innerContent'][] = $last;
					$block['innerBlocks'][]  = parse_blocks( Section_Elements::social( $social ) )[0];
					$placed                  = true;
				}
			}
		};
		$walk( $blocks, str_contains( $markup, '<!-- wp:column ' ) );

		return serialize_blocks( $blocks );
	}

	/**
	 * A core/navigation-link block for one item.
	 *
	 * @param array{label: string, url: string, id?: int, new?: bool} $item Item.
	 * @return array<string, mixed>
	 */
	public static function navigation_link( array $item ): array {
		$attrs = [
			'label'          => $item['label'],
			'url'            => $item['url'],
			'kind'           => 'custom',
			'isTopLevelLink' => true,
		];

		if ( ! empty( $item['id'] ) ) {
			$attrs['type'] = 'page';
			$attrs['id']   = (int) $item['id'];
			$attrs['kind'] = 'post-type';
		}
		if ( ! empty( $item['new'] ) ) {
			$attrs['opensInNewTab'] = true;
		}

		return [
			'blockName'    => 'core/navigation-link',
			'attrs'        => $attrs,
			'innerBlocks'  => [],
			'innerHTML'    => '',
			'innerContent' => [],
		];
	}

	/**
	 * Give core/image and core/cover blocks that show a library image their attachment id.
	 *
	 * With the id, the editor offers the media library tools (replace, edit,
	 * sizes) exactly as if the image had been inserted by hand.
	 *
	 * @param string             $markup      Block markup.
	 * @param array<string, int> $attachments Image URL => attachment id.
	 * @return string
	 */
	public static function link_attachments( string $markup, array $attachments ): string {
		$blocks = parse_blocks( $markup );

		$walk = static function ( array &$blocks ) use ( &$walk, $attachments ): void {
			foreach ( $blocks as &$block ) {
				if ( ( 'core/image' === $block['blockName'] && 1 === count( $block['innerContent'] ) )
					|| ( 'core/cover' === $block['blockName'] && is_string( $block['innerContent'][0] ?? null ) ) ) {
					$html      = (string) $block['innerContent'][0];
					$processor = new \WP_HTML_Tag_Processor( $html );

					if ( $processor->next_tag( 'img' ) ) {
						$src = html_entity_decode( (string) $processor->get_attribute( 'src' ) );
						if ( isset( $attachments[ $src ] ) ) {
							$id = $attachments[ $src ];
							$processor->add_class( 'wp-image-' . $id );
							$block['attrs'] = [ 'id' => $id ] + $block['attrs'];
							// serialize_blocks() writes innerContent; a cover's
							// first chunk is everything before its inner blocks.
							$block['innerContent'][0] = $processor->get_updated_html();
							$block['innerHTML']       = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
						}
					}
				}

				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};

		$walk( $blocks );

		return serialize_blocks( $blocks );
	}

	/**
	 * Find an item by id in a list of palettes or font pairs.
	 *
	 * @param array<int, array<string, mixed>> $items List.
	 * @param string                           $id    Id.
	 * @return array<string, mixed>|null
	 */
	public static function find( array $items, string $id ): ?array {
		foreach ( $items as $item ) {
			if ( ( $item['id'] ?? null ) === $id ) {
				return $item;
			}
		}
		return null;
	}
}
