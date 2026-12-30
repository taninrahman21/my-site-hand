<?php
/**
 * Applies the user's changes to a section's structure.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Section_Composer class.
 *
 * A section starts as a template with {{slot}} tokens. The user can copy it,
 * repeat or remove its cards, add pieces such as a video, take pieces out and
 * change its background, spacing and alignment. Those choices are stored as
 * small instructions on the page layout, never as markup, and are applied
 * here to the template before any value is filled in. A section without
 * instructions comes out exactly as it was packaged.
 *
 * A block's address is its place in the template: "0.1.2" is the third child
 * of the second child of the first block. "0.1c3" is copy 3 of block "0.1",
 * and "0.1+e2" is piece 2, added after block "0.1".
 */
class Section_Composer {

	/**
	 * Most copies of one card, question or button.
	 *
	 * @var int
	 */
	public const MAX_ITEMS = 24;

	/**
	 * Most pieces added to one section.
	 *
	 * @var int
	 */
	public const MAX_ADDED = 20;

	/**
	 * Section looks a user can choose. '' keeps the section's own.
	 *
	 * @var array<string, array<int, string>>
	 */
	public const STYLES = [
		'bg'    => [ '', 'base', 'surface', 'accent', 'primary', 'contrast' ],
		'space' => [ '', 'none', 'small', 'medium', 'large' ],
		'align' => [ '', 'left', 'center', 'right' ],
	];

	/**
	 * Blocks a user can take out one by one.
	 *
	 * @var array<int, string>
	 */
	private const PIECES = [ 'core/paragraph', 'core/heading', 'core/image', 'core/button', 'core/quote', 'core/list', 'core/separator', 'core/embed', 'core/video', 'core/gallery', 'core/html', 'core/icon', Section_Elements::BLOCK ];

	/**
	 * Compiled sections, kept for this request.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $compiled = [];

	/**
	 * Package templates with their links turned into slots.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $linked = [];

	/* ------------------------------------------------------------------ */
	/* Stored instructions                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Clean a section's stored look.
	 *
	 * @param mixed $style Raw.
	 * @return array<string, string> Only what differs from the section's own.
	 */
	public static function normalize_style( $style ): array {
		$out = [];
		foreach ( self::STYLES as $key => $options ) {
			$value = is_array( $style ) ? ( $style[ $key ] ?? '' ) : '';
			if ( '' !== $value && in_array( $value, $options, true ) ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Clean a section's stored structure changes.
	 *
	 * @param mixed $edit Raw.
	 * @return array<string, mixed> Keys items, gone and add; empty ones left out.
	 */
	public static function normalize_edit( $edit ): array {
		$out     = [];
		$edit    = is_array( $edit ) ? $edit : [];
		$address = static fn( $a ): bool => is_string( $a ) && strlen( $a ) < 60 && 1 === preg_match( '/^\d+(c\d+)?(\.\d+(c\d+)?)*(\+e\d+)?$/', $a );

		foreach ( is_array( $edit['items'] ?? null ) ? $edit['items'] : [] as $at => $list ) {
			$at = (string) $at;
			if ( ! $address( $at ) || ! is_array( $list ) ) {
				continue;
			}
			$clean = [];
			foreach ( array_slice( $list, 0, self::MAX_ITEMS ) as $item ) {
				$item = is_string( $item ) ? $item : '';
				if ( preg_match( '/^\d{1,2}(c\d{1,4})?$/', $item ) && ! in_array( $item, $clean, true ) ) {
					$clean[] = $item;
				}
			}
			if ( $clean ) {
				$out['items'][ $at ] = $clean;
			}
		}

		foreach ( is_array( $edit['gone'] ?? null ) ? array_slice( $edit['gone'], 0, 100 ) : [] as $at ) {
			if ( $address( $at ) ) {
				$out['gone'][] = $at;
			}
		}

		$count = 0;
		$seen  = [];
		foreach ( is_array( $edit['add'] ?? null ) ? $edit['add'] : [] as $at => $list ) {
			$at = (string) $at;
			if ( ! $address( $at ) || str_contains( $at, '+' ) || ! is_array( $list ) ) {
				continue;
			}
			foreach ( $list as $piece ) {
				$id   = is_array( $piece ) ? (string) ( $piece['id'] ?? '' ) : '';
				$type = is_array( $piece ) ? (string) ( $piece['type'] ?? '' ) : '';
				if ( $count < self::MAX_ADDED && preg_match( '/^e\d{1,4}$/', $id ) && ! isset( $seen[ $id ] ) && Section_Elements::exists( $type ) ) {
					$out['add'][ $at ][] = [
						'id'   => $id,
						'type' => $type,
					];
					$seen[ $id ]         = true;
					++$count;
				}
			}
		}

		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Compiling                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * One section's template with the user's changes applied, and the slots
	 * it uses beyond the package's own.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param string               $page  Page slug.
	 * @param array<string, mixed> $entry Layout entry.
	 * @param bool                 $marks Mark blocks for the editor's private preview.
	 * @return array{markup: string, slots: array<string, array<string, mixed>>, tokens: array<string, array<int, string>>}
	 */
	public static function compile( Starter_Site $site, string $page, array $entry, bool $marks = false ): array {
		unset( $entry['hidden'], $entry['label'], $entry['photo'] );
		$key = $site->get_slug() . '|' . $page . '|' . (int) $marks . '|' . wp_json_encode( $entry );
		if ( isset( self::$compiled[ $key ] ) ) {
			return self::$compiled[ $key ];
		}

		$prefix = $page . '.' . $entry['id'];
		$group  = $page . '/' . $entry['id'];
		$source = self::source( $site, $page, $entry );
		$markup = $source['markup'];
		$known  = $source['slots'] + $site->get_slots();
		$slots  = $source['slots'];

		// A copy gets its own words and pictures. Business details and other
		// shared text stay shared.
		if ( ! empty( $entry['copy'] ) ) {
			$rename = [];
			foreach ( Slot_Renderer::token_contexts( $markup ) as $token ) {
				$name = $token['name'];
				$slot = $known[ $name ] ?? null;
				if ( $slot && (string) $slot['group'] === (string) $entry['copy'] ) {
					$rename[ $name ] = self::prefix( $name, $prefix );
				}
			}
			$slots  = self::renamed_slots( $rename, $known, $group );
			$known  = $slots + $known;
			$markup = self::rename_tokens( $markup, $rename );
		}

		$work = [
			'prefix' => $prefix,
			'group'  => $group,
			'edit'   => (array) ( $entry['edit'] ?? [] ),
			'known'  => $known,
			'slots'  => $slots,
			'marks'  => $marks,
			'last'   => (string) ( array_slice( $site->get_pages(), -1 )[0]['slug'] ?? '' ),
			'tokens' => [],
		];

		if ( $marks || ! empty( $entry['edit'] ) || ! empty( $entry['style'] ) ) {
			$root   = [
				'blockName'    => null,
				'attrs'        => [],
				'innerBlocks'  => array_values( array_filter( parse_blocks( $markup ), static fn( $b ) => null !== $b['blockName'] ) ),
				'innerHTML'    => '',
				'innerContent' => [],
			];
			$blocks = self::children( $root, '', $work );
			if ( ! empty( $entry['style'] ) ) {
				$blocks = Section_Styler::apply( $blocks, $entry['style'] );
			}
			$markup = implode( "\n", array_map( 'serialize_block', $blocks ) );
		}

		self::$compiled[ $key ] = [
			'markup' => $markup,
			'slots'  => $work['slots'],
			'tokens' => $work['tokens'],
		];
		return self::$compiled[ $key ];
	}

	/**
	 * The template a layout entry starts from.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param string               $page  Page slug.
	 * @param array<string, mixed> $entry Entry.
	 * @return array{markup: string, slots: array<string, array<string, mixed>>}
	 */
	private static function source( Starter_Site $site, string $page, array $entry ): array {
		if ( ! empty( $entry['type'] ) ) {
			$library = Site_Build::library();
			$type    = $library->get_section_types()[ $entry['type'] ] ?? null;
			$markup  = (string) $library->get_section_markup( (string) $entry['type'] );
			$markup  = (string) preg_replace_callback(
				'/\{\{\s*((?:image:)?s\.x[a-z0-9_.:-]*)\s*\}\}/i',
				static fn( $m ) => '{{' . Site_Build::instance_id( strtolower( $m[1] ), $page, (string) $entry['id'] ) . '}}',
				$markup
			);
			$slots   = [];
			foreach ( $type['slots'] ?? [] as $slot ) {
				$slot['id']           = Site_Build::instance_id( (string) $slot['id'], $page, (string) $entry['id'] );
				$slot['group']        = $page . '/' . $entry['id'];
				$slots[ $slot['id'] ] = $slot;
			}
			$links  = [];
			$markup = self::link_slots( $markup, $slots, $links, $site );
			return [
				'markup' => $markup,
				'slots'  => $slots + $links,
			];
		}

		$parts = explode( '/', (string) ( $entry['copy'] ?? $page . '/' . $entry['id'] ), 2 );
		foreach ( $site->get_pages() as $own ) {
			if ( $own['slug'] === $parts[0] ) {
				foreach ( $own['sections'] as $section ) {
					if ( $section['id'] === ( $parts[1] ?? '' ) ) {
						return self::file( $site, $section['file'] );
					}
				}
			}
		}
		return [
			'markup' => '',
			'slots'  => [],
		];
	}

	/**
	 * A package file with its links turned into slots.
	 *
	 * @param Starter_Site $site     Package.
	 * @param string       $relative File.
	 * @return array{markup: string, slots: array<string, array<string, mixed>>}
	 */
	public static function file( Starter_Site $site, string $relative ): array {
		$slug = $site->get_slug();
		if ( ! isset( self::$linked[ $slug ] ) ) {
			// All of them at once and always in the same order: a link's slot
			// id must not depend on which file was asked for first.
			self::$linked[ $slug ] = [];
			$files                 = [];
			foreach ( $site->get_pages() as $page ) {
				$files = array_merge( $files, array_column( $page['sections'], 'file' ) );
			}
			$known = $site->get_slots();
			$links = [];
			foreach ( array_unique( array_merge( $files, array_values( $site->get_template_parts() ) ) ) as $file ) {
				$markup                         = self::link_slots( (string) $site->read_file( $file ), $known, $links, $site );
				self::$linked[ $slug ][ $file ] = [
					'markup' => $markup,
					'slots'  => array_filter( $links, static fn( $id ) => str_contains( $markup, '{{' . $id . '}}' ), ARRAY_FILTER_USE_KEY ),
				];
			}
		}
		return self::$linked[ $slug ][ $relative ] ?? [
			'markup' => (string) $site->read_file( $relative ),
			'slots'  => [],
		];
	}

	/**
	 * Every link slot of the package's own files.
	 *
	 * @param Starter_Site $site Package.
	 * @return array<string, array<string, mixed>>
	 */
	public static function links( Starter_Site $site ): array {
		self::file( $site, '' );
		return array_merge( [], ...array_values( array_column( self::$linked[ $site->get_slug() ], 'slots' ) ) );
	}

	/**
	 * Slot ids a section shows.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param string               $page  Page slug.
	 * @param array<string, mixed> $entry Layout entry.
	 * @return array<int, string>
	 */
	public static function used( Starter_Site $site, string $page, array $entry ): array {
		return self::tokens( self::compile( $site, $page, $entry )['markup'] );
	}

	/**
	 * Turn the address of every link into a slot, named after the words or
	 * picture it is on.
	 *
	 * @param string                              $markup Template.
	 * @param array<string, array<string, mixed>> $known  Slots.
	 * @param array<string, array<string, mixed>> $links  Link slots so far, by reference.
	 * @param Starter_Site                        $site   Package.
	 * @return string
	 */
	private static function link_slots( string $markup, array $known, array &$links, Starter_Site $site ): string {
		return (string) preg_replace_callback(
			'/(<a\b[^>]*\shref=")([^"]*)("[^>]*>)(.*?)(<\/a>)/s',
			static function ( array $m ) use ( $known, &$links, $site ): string {
				$slot = null;
				foreach ( Slot_Renderer::token_contexts( $m[4] ) as $token ) {
					if ( isset( $known[ $token['name'] ] ) ) {
						$slot = $known[ $token['name'] ];
						break;
					}
				}
				if ( null === $slot ) {
					return $m[0];
				}

				$default = $m[2];
				if ( preg_match( '/^\{\{\s*page:([a-z0-9_-]+)\s*\}\}$/', $default, $page ) ) {
					$slugs   = array_column( $site->get_pages(), 'slug' );
					$default = 'page:' . ( '-last' === $page[1] ? (string) end( $slugs ) : $page[1] );
				}

				// The same words can link to two places.
				$id = 'link:' . $slot['id'];
				$n  = 2;
				while ( isset( $links[ $id ] ) && $links[ $id ]['default'] !== $default ) {
					$id = 'link:' . $slot['id'] . '.' . $n++;
				}
				$links[ $id ] = [
					'id'      => $id,
					'group'   => $slot['group'] ?? '',
					'type'    => 'link',
					/* translators: %s: name of the button or text that links */
					'label'   => sprintf( __( '%s: link', 'my-site-hand' ), (string) ( $slot['label'] ?? '' ) ),
					'default' => $default,
				];
				return $m[1] . '{{' . $id . '}}' . $m[3] . $m[4] . $m[5];
			},
			$markup
		);
	}

	/**
	 * Slot id of a copy: "home.faq.q1" becomes "home.x2.home.faq.q1".
	 *
	 * @param string $id     Slot id.
	 * @param string $prefix Prefix.
	 * @return string
	 */
	private static function prefix( string $id, string $prefix ): string {
		if ( preg_match( '/^((?:link:)?(?:image:)?)(.+)$/', $id, $m ) ) {
			return $m[1] . $prefix . '.' . $m[2];
		}
		return $prefix . '.' . $id;
	}

	/**
	 * Slot definitions for renamed ids.
	 *
	 * @param array<string, string>               $rename Old id => new id.
	 * @param array<string, array<string, mixed>> $known  Slots.
	 * @param string                              $group  Group of the new slots.
	 * @return array<string, array<string, mixed>>
	 */
	private static function renamed_slots( array $rename, array $known, string $group ): array {
		$slots = [];
		foreach ( $rename as $old => $new ) {
			$slots[ $new ] = array_merge(
				$known[ $old ],
				[
					'id'    => $new,
					'group' => $group,
				]
			);
		}
		return $slots;
	}

	/**
	 * Rename tokens in a piece of markup.
	 *
	 * @param string                $markup Markup.
	 * @param array<string, string> $rename Old id => new id.
	 * @return string
	 */
	private static function rename_tokens( string $markup, array $rename ): string {
		return (string) preg_replace_callback(
			Slot_Renderer::TOKEN_PATTERN,
			static fn( $m ) => isset( $rename[ strtolower( $m[1] ) ] ) ? '{{' . $rename[ strtolower( $m[1] ) ] . '}}' : $m[0],
			$markup
		);
	}

	/* ------------------------------------------------------------------ */
	/* The block tree                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * The children of a block, with the user's changes.
	 *
	 * @param array<string, mixed> $parent  Block.
	 * @param string               $address Its address, '' for the section itself.
	 * @param array<string, mixed> $work    Working state, by reference.
	 * @return array<int, array<string, mixed>>
	 */
	private static function children( array $parent, string $address, array &$work ): array {
		$blocks = $parent['innerBlocks'];
		$run    = self::run( $parent );
		$order  = array_map( 'strval', array_keys( $blocks ) );
		$glue   = null;

		if ( $run ) {
			$stored = array_values( array_filter( (array) ( $work['edit']['items'][ $address ] ?? [] ), static fn( $item ) => in_array( (int) $item, $run, true ) ) );
			if ( $stored ) {
				foreach ( range( $run[0], end( $run ) ) as $i ) {
					$glue = ! in_array( $i, $run, true ) ? $blocks[ $i ] : $glue;
				}
				$list = [];
				foreach ( $stored as $i => $item ) {
					if ( $i && $glue ) {
						$list[] = 'glue';
					}
					$list[] = $item;
				}
				$order = array_merge( array_slice( $order, 0, $run[0] ), $list, array_slice( $order, end( $run ) + 1 ) );
			}
		}

		$count = count( array_filter( $order, static fn( $n ) => 'glue' !== $n && in_array( (int) $n, $run, true ) ) );
		$flow  = self::is_flow( $parent );
		$place = 0;
		$out   = [];

		foreach ( $order as $n ) {
			if ( 'glue' === $n ) {
				$out[] = $glue;
				continue;
			}
			$block = $blocks[ (int) $n ];
			$at    = '' === $address ? $n : $address . '.' . $n;
			$item  = in_array( (int) $n, $run, true );

			if ( $item && preg_match( '/c(\d+)$/', $n, $m ) ) {
				$block = self::copy_of( $block, 'c' . $m[1], $work );
			}

			if ( ! in_array( $at, (array) ( $work['edit']['gone'] ?? [] ), true ) ) {
				$made = self::block( $block, $at, $work );
				if ( $work['marks'] ) {
					$marks = [];
					if ( '' !== $address && in_array( $block['blockName'], self::PIECES, true ) ) {
						$marks['data-msh-b'] = $at;
					}
					if ( $item ) {
						$marks['data-msh-i'] = $at . '|' . $place . '|' . $count;
					}
					if ( $flow && '' !== $address ) {
						$marks['data-msh-a'] = $at;
					}
					$made = self::mark( $made, $marks );
				}
				$work['tokens'][ $at ] = self::tokens( serialize_block( $made ) );
				if ( 'core/columns' === $made['blockName'] && isset( $work['edit']['items'][ $at ] ) ) {
					$out = array_merge( $out, self::rows( $made, count( $block['innerBlocks'] ) ) );
				} else {
					$out[] = $made;
				}
			}
			$place += $item ? 1 : 0;

			foreach ( (array) ( $work['edit']['add'][ $at ] ?? [] ) as $piece ) {
				$there           = $at . '+' . $piece['id'];
				$made            = Section_Elements::block( $piece['type'], $work['prefix'] . '.' . $piece['id'], $work['group'] );
				foreach ( $made['slots'] as $id => $slot ) {
					if ( 'page:-last' === $slot['default'] ) {
						$made['slots'][ $id ]['default'] = 'page:' . $work['last'];
					}
				}
				$work['slots'] += $made['slots'];
				$work['known'] += $made['slots'];
				$block           = $made['block'];
				if ( $work['marks'] ) {
					$block = self::mark(
						$block,
						[
							'data-msh-b' => $there,
							'data-msh-a' => $there,
						]
					);
				}
				$work['tokens'][ $there ] = self::tokens( serialize_block( $block ) );
				$out[]                    = $block;
			}
		}

		return $out;
	}

	/**
	 * One block with its children changed.
	 *
	 * @param array<string, mixed> $block   Block.
	 * @param string               $address Address.
	 * @param array<string, mixed> $work    Working state, by reference.
	 * @return array<string, mixed>
	 */
	private static function block( array $block, string $address, array &$work ): array {
		if ( ! $block['innerBlocks'] ) {
			return $block;
		}
		return self::with_children( $block, self::children( $block, $address, $work ) );
	}

	/**
	 * Give a block other children, keeping its own markup around them.
	 *
	 * @param array<string, mixed>             $block    Block.
	 * @param array<int, array<string, mixed>> $children Children.
	 * @return array<string, mixed>
	 */
	private static function with_children( array $block, array $children ): array {
		$first   = is_string( $block['innerContent'][0] ?? null ) ? $block['innerContent'][0] : '';
		$last    = end( $block['innerContent'] );
		$content = [ $first ];
		foreach ( array_keys( $children ) as $i ) {
			if ( $i ) {
				$content[] = "\n";
			}
			$content[] = null;
		}
		$content[]             = is_string( $last ) && count( $block['innerContent'] ) > 1 ? $last : '';
		$block['innerBlocks']  = $children;
		$block['innerContent'] = $content;
		$block['innerHTML']    = implode( '', array_filter( $content, 'is_string' ) );
		return $block;
	}

	/**
	 * A copy of a card, with slots of its own.
	 *
	 * @param array<string, mixed> $block Block.
	 * @param string               $tag   "c3".
	 * @param array<string, mixed> $work  Working state, by reference.
	 * @return array<string, mixed>
	 */
	private static function copy_of( array $block, string $tag, array &$work ): array {
		$markup = serialize_block( $block );
		$rename = [];
		foreach ( Slot_Renderer::token_contexts( $markup ) as $token ) {
			$slot = $work['known'][ $token['name'] ] ?? null;
			// Contact details stay the same everywhere; a second button is
			// there to say something else.
			if ( $slot && ( 'site/basics' !== ( $slot['group'] ?? '' ) || 'core/button' === $block['blockName'] ) ) {
				$rename[ $token['name'] ] = self::prefix( $token['name'], $work['prefix'] . '.' . $tag );
			}
		}
		$slots          = self::renamed_slots( $rename, $work['known'], $work['group'] );
		$work['slots'] += $slots;
		$work['known'] += $slots;
		return parse_blocks( self::rename_tokens( $markup, $rename ) )[0];
	}

	/**
	 * Which children of a block are the same kind of thing repeated: cards,
	 * plans, people, questions, buttons.
	 *
	 * @param array<string, mixed> $block Block.
	 * @return array<int, int> Their positions, or none.
	 */
	private static function run( array $block ): array {
		$children = $block['innerBlocks'];
		$name     = $block['blockName'];

		if ( 'core/buttons' === $name ) {
			return array_keys( $children );
		}
		if ( 'core/columns' === $name ) {
			$first = self::shape( $children[0] ?? null );
			foreach ( $children as $child ) {
				if ( self::shape( $child ) !== $first ) {
					return [];
				}
			}
			return count( $children ) > 1 && '' !== $first ? array_keys( $children ) : [];
		}

		// Questions with lines between them, or cards one under another.
		foreach ( $children as $start => $child ) {
			$shape = self::shape( $child );
			if ( '' === $shape || ! in_array( $child['blockName'], [ 'core/details', 'core/group', 'core/columns', 'core/media-text' ], true ) ) {
				continue;
			}
			$found = [ $start ];
			for ( $i = $start + 1, $n = count( $children ); $i < $n; $i++ ) {
				if ( self::shape( $children[ $i ] ) === $shape ) {
					$found[] = $i;
				} elseif ( 'core/separator' !== $children[ $i ]['blockName'] || self::shape( $children[ $i + 1 ] ?? null ) !== $shape ) {
					break;
				}
			}
			if ( count( $found ) > 1 ) {
				return $found;
			}
		}
		return [];
	}

	/**
	 * What a block looks like from the outside: its kind and how it begins.
	 *
	 * @param array<string, mixed>|null $block Block.
	 * @return string
	 */
	private static function shape( ?array $block ): string {
		if ( null === $block || null === $block['blockName'] || ! preg_match( Slot_Renderer::TOKEN_PATTERN, serialize_block( $block ) ) ) {
			return '';
		}
		$inner = $block['innerBlocks'];
		// A lone wrapper says nothing; look inside it.
		while ( 1 === count( $inner ) && in_array( $inner[0]['blockName'], [ 'core/group' ], true ) && $inner[0]['innerBlocks'] ) {
			$inner = $inner[0]['innerBlocks'];
		}
		$names = array_map( static fn( $b ) => (string) $b['blockName'], $inner );
		$has   = array_unique( $names );
		sort( $has );
		// A label or a button more does not make it another kind of card.
		$has = array_diff( $has, [ 'core/paragraph', 'core/buttons', 'core/separator' ] );
		return $block['blockName'] . '(' . implode( ',', $has ) . ')' . ( 'core/columns' === $block['blockName'] ? count( $inner ) : '' );
	}

	/**
	 * Whether pieces can be put between a block's children.
	 *
	 * @param array<string, mixed> $block Block.
	 * @return bool
	 */
	private static function is_flow( array $block ): bool {
		return in_array( $block['blockName'], [ 'core/column', 'core/cover', 'core/details' ], true )
			|| ( 'core/group' === $block['blockName'] && ! in_array( $block['attrs']['layout']['type'] ?? '', [ 'flex', 'grid' ], true ) );
	}

	/**
	 * Lay columns out again after cards were added or removed: at most four
	 * side by side, the rest in further rows of the same width.
	 *
	 * @param array<string, mixed> $block Columns block.
	 * @param int                  $was   How many columns the template has.
	 * @return array<int, array<string, mixed>>
	 */
	private static function rows( array $block, int $was ): array {
		$columns = $block['innerBlocks'];
		$count   = count( $columns );
		if ( $count === $was ) {
			return [ $block ];
		}

		// Widths made for another number of columns no longer add up.
		foreach ( $columns as &$column ) {
			unset( $column['attrs']['width'] );
			$column['innerContent'][0] = (string) preg_replace( [ '/flex-basis:[^;"]*;?/', '/ style=""/' ], '', (string) ( $column['innerContent'][0] ?? '' ), 1 );
		}
		unset( $column );

		$per = $count <= max( 4, $was ) ? $count : ( $was >= 2 && $was <= 4 ? $was : 3 );
		if ( $count > 4 && $was < 3 ) {
			$per = 3;
		}
		$empty = parse_blocks( "<!-- wp:column -->\n<div class=\"wp-block-column\"></div>\n<!-- /wp:column -->" )[0];
		$rows  = [];
		foreach ( array_chunk( $columns, max( 1, $per ) ) as $i => $chunk ) {
			$row = self::with_children( $block, array_pad( $chunk, $count > $per ? $per : count( $chunk ), $empty ) );
			$gap = $block['attrs']['style']['spacing']['blockGap']['top'] ?? null;
			if ( $i && is_string( $gap ) ) {
				$row['attrs']['style']['spacing']['margin']['top'] = $gap;
				$row = Section_Styler::css( $row, 'margin-top', Section_Styler::value( $gap ) );
			}
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Put marks on a block's own tag, for the editor's private preview.
	 *
	 * @param array<string, mixed>  $block Block.
	 * @param array<string, string> $marks Attributes.
	 * @return array<string, mixed>
	 */
	private static function mark( array $block, array $marks ): array {
		if ( ! $marks ) {
			return $block;
		}
		// Pieces that are drawn later carry their marks with them.
		if ( Section_Elements::BLOCK === $block['blockName'] ) {
			$block['attrs']['marks'] = array_merge( (array) ( $block['attrs']['marks'] ?? [] ), $marks );
			return $block;
		}
		$text = '';
		foreach ( $marks as $name => $value ) {
			$text .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		if ( is_string( $block['innerContent'][0] ?? null ) ) {
			$block['innerContent'][0] = (string) preg_replace( '/^(\s*<[a-z0-9]+)/i', '$1' . $text, $block['innerContent'][0], 1 );
		}
		return $block;
	}

	/**
	 * Slot ids in a piece of markup, in order.
	 *
	 * @param string $markup Markup.
	 * @return array<int, string>
	 */
	private static function tokens( string $markup ): array {
		preg_match_all( Slot_Renderer::TOKEN_PATTERN, $markup, $found );
		return array_map( 'strtolower', $found[1] );
	}

	/* ------------------------------------------------------------------ */
	/* Changing a section                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * Carry out one change to a section's structure.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State, normalized.
	 * @param array<string, mixed> $op    do, page, section, and block or type.
	 * @return array{state: array<string, mixed>, focus: string}|\WP_Error
	 */
	public static function change( Starter_Site $site, array $state, array $op ) {
		$page    = (string) ( $op['page'] ?? '' );
		$at      = (string) ( $op['block'] ?? '' );
		$entries = (array) ( $state['layout'][ $page ] ?? [] );
		$index   = array_search( (string) ( $op['section'] ?? '' ), array_column( $entries, 'id' ), true );
		$fail    = new \WP_Error( 'mysitehand_bad_change', __( 'That part of the page has changed. Reload the editor and try again.', 'my-site-hand' ), [ 'status' => 409 ] );
		if ( false === $index ) {
			return $fail;
		}

		$entry  = $entries[ $index ];
		$before = self::compile( $site, $page, $entry );
		$edit   = (array) ( $entry['edit'] ?? [] );
		$focus  = '';
		$copied = null;

		switch ( (string) ( $op['do'] ?? '' ) ) {
			case 'duplicate':
				if ( count( array_filter( $entries, static fn( $e ) => ! empty( $e['type'] ) || ! empty( $e['copy'] ) ) ) >= Site_Build::MAX_ADDED_SECTIONS ) {
					return new \WP_Error( 'mysitehand_full', __( 'This page has as many extra sections as it can hold.', 'my-site-hand' ), [ 'status' => 400 ] );
				}
				$new       = $entry;
				$new['id'] = Site_Build::next_section_id( $entries );
				if ( empty( $entry['type'] ) && empty( $entry['copy'] ) ) {
					$new['copy'] = $page . '/' . $entry['id'];
				}
				$new['hidden'] = false;
				array_splice( $entries, $index + 1, 0, [ $new ] );
				$state['layout'][ $page ] = $entries;
				$state['values']          = self::copy_values( $state['values'], self::tokens( $before['markup'] ), self::tokens( self::compile( $site, $page, $new )['markup'] ) );
				return [
					'state' => $state,
					'focus' => $page . '/' . $new['id'],
				];

			case 'copy-item':
			case 'remove-item':
			case 'left':
			case 'right':
				$marked = self::compile( $site, $page, $entry, true );
				if ( ! preg_match( '/data-msh-i="' . preg_quote( $at, '/' ) . '\|(\d+)\|(\d+)"/', html_entity_decode( str_replace( '\u0022', '"', $marked['markup'] ) ), $m ) ) {
					return $fail;
				}
				$cut    = strrpos( $at, '.' );
				$holder = false === $cut ? '' : substr( $at, 0, $cut );
				$name   = false === $cut ? $at : substr( $at, $cut + 1 );
				$list   = $edit['items'][ $holder ] ?? self::natural_items( $marked['markup'], $holder );
				$place  = array_search( $name, $list, true );
				if ( false === $place || '' === $holder ) {
					return $fail;
				}
				if ( 'copy-item' === $op['do'] ) {
					if ( count( $list ) >= self::MAX_ITEMS ) {
						/* translators: %d: number */
						return new \WP_Error( 'mysitehand_full', sprintf( __( 'There can be %d of these at most.', 'my-site-hand' ), self::MAX_ITEMS ), [ 'status' => 400 ] );
					}
					$new   = (int) $name . 'c' . self::next_number( $edit, 'c' );
					$there = $holder . '.' . $new;
					array_splice( $list, $place + 1, 0, [ $new ] );
					$edit   = self::copy_edits( $edit, $at, $there );
					$copied = [ $at, $there ];
					$focus  = $there;
				} elseif ( 'remove-item' === $op['do'] ) {
					if ( count( $list ) < 2 ) {
						// The last button of a row goes as a piece.
						$edit['gone'][] = $at;
					} else {
						array_splice( $list, $place, 1 );
					}
				} else {
					$to = $place + ( 'left' === $op['do'] ? -1 : 1 );
					if ( ! isset( $list[ $to ] ) ) {
						return $fail;
					}
					[ $list[ $place ], $list[ $to ] ] = [ $list[ $to ], $list[ $place ] ];
					$focus                            = $at;
				}
				$edit['items'][ $holder ] = $list;
				break;

			case 'remove':
				$plus = strpos( $at, '+' );
				if ( ! isset( $before['tokens'][ $at ] ) && ! str_contains( self::compile( $site, $page, $entry, true )['markup'], $at ) ) {
					return $fail;
				}
				if ( false === $plus ) {
					$edit['gone'][] = $at;
				} else {
					$holder                 = substr( $at, 0, $plus );
					$edit['add'][ $holder ] = array_values( array_filter( (array) ( $edit['add'][ $holder ] ?? [] ), static fn( $piece ) => substr( $at, $plus + 1 ) !== $piece['id'] ) );
				}
				break;

			case 'add':
				$type = (string) ( $op['type'] ?? '' );
				$have = array_sum( array_map( 'count', (array) ( $edit['add'] ?? [] ) ) );
				if ( ! Section_Elements::available( $type ) || $have >= self::MAX_ADDED ) {
					return new \WP_Error( 'mysitehand_full', __( 'That cannot be added here.', 'my-site-hand' ), [ 'status' => 400 ] );
				}
				if ( ! str_contains( self::compile( $site, $page, $entry, true )['markup'], $at ) ) {
					return $fail;
				}
				$plus   = strpos( $at, '+' );
				$holder = false === $plus ? $at : substr( $at, 0, $plus );
				$list   = (array) ( $edit['add'][ $holder ] ?? [] );
				$place  = false === $plus ? 0 : 1 + (int) array_search( substr( $at, $plus + 1 ), array_column( $list, 'id' ), true );
				$id     = 'e' . self::next_number( $edit, 'e' );
				array_splice(
					$list,
					$place,
					0,
					[
						[
							'id'   => $id,
							'type' => $type,
						],
					]
				);
				$edit['add'][ $holder ] = $list;
				$focus                  = $holder . '+' . $id;
				break;

			default:
				return $fail;
		}

		$entry['edit'] = self::normalize_edit( $edit );
		$after         = self::compile( $site, $page, $entry );
		if ( $copied ) {
			$state['values'] = self::copy_values( $state['values'], $before['tokens'][ $copied[0] ] ?? self::compile( $site, $page, $entry )['tokens'][ $copied[0] ] ?? [], $after['tokens'][ $copied[1] ] ?? [] );
		}
		$state['layout'][ $page ][ $index ] = $entry;

		return [
			'state' => $state,
			'focus' => $focus,
		];
	}

	/**
	 * Give a copy the words and pictures of the original.
	 *
	 * @param array<string, string|int> $values Values.
	 * @param array<int, string>        $from   Slots of the original, in order.
	 * @param array<int, string>        $to     Slots of the copy, in order.
	 * @return array<string, string|int>
	 */
	public static function copy_values( array $values, array $from, array $to ): array {
		if ( count( $from ) === count( $to ) ) {
			foreach ( $from as $i => $id ) {
				if ( $to[ $i ] !== $id && isset( $values[ $id ] ) ) {
					$values[ $to[ $i ] ] = $values[ $id ];
				}
			}
		}
		return $values;
	}

	/**
	 * The items of a holder as the template has them.
	 *
	 * @param string $markup Marked markup.
	 * @param string $holder Address.
	 * @return array<int, string>
	 */
	private static function natural_items( string $markup, string $holder ): array {
		preg_match_all( '/data-msh-i="' . preg_quote( $holder, '/' ) . '\.(\d+(?:c\d+)?)\|/', $markup, $found );
		return array_values( array_unique( $found[1] ) );
	}

	/**
	 * Next free number for a copy ("c") or an added piece ("e").
	 *
	 * @param array<string, mixed> $edit Edits.
	 * @param string               $kind c or e.
	 * @return int
	 */
	private static function next_number( array $edit, string $kind ): int {
		preg_match_all( '/(?:\d|")' . $kind . '(\d+)/', (string) wp_json_encode( $edit ), $found );
		preg_match_all( '/\+' . $kind . '(\d+)/', (string) wp_json_encode( $edit ), $more );
		return 1 + (int) max( array_merge( [ 0 ], array_map( 'intval', $found[1] ), array_map( 'intval', $more[1] ) ) );
	}

	/**
	 * A copied card keeps the changes made inside the original.
	 *
	 * @param array<string, mixed> $edit Edits.
	 * @param string               $from Address of the original.
	 * @param string               $to   Address of the copy.
	 * @return array<string, mixed>
	 */
	private static function copy_edits( array $edit, string $from, string $to ): array {
		$inside = static fn( string $at ): bool => $at === $from || str_starts_with( $at, $from . '.' ) || str_starts_with( $at, $from . '+' );
		$move   = static fn( string $at ): string => $to . substr( $at, strlen( $from ) );

		foreach ( (array) ( $edit['items'] ?? [] ) as $at => $list ) {
			if ( $inside( (string) $at ) ) {
				$edit['items'][ $move( (string) $at ) ] = $list;
			}
		}
		foreach ( (array) ( $edit['gone'] ?? [] ) as $at ) {
			if ( $inside( $at ) && $at !== $from ) {
				$edit['gone'][] = $move( $at );
			}
		}
		$next = self::next_number( $edit, 'e' );
		foreach ( (array) ( $edit['add'] ?? [] ) as $at => $list ) {
			// What was added after the card is not part of it.
			if ( $inside( (string) $at ) && (string) $at !== $from ) {
				foreach ( $list as $piece ) {
					$edit['add'][ $move( (string) $at ) ][] = [
						'id'   => 'e' . $next++,
						'type' => $piece['type'],
					];
				}
			}
		}
		return $edit;
	}
}
