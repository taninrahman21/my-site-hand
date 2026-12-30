<?php
/**
 * Gives one section another background, spacing or alignment.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Section_Styler class.
 *
 * Works on parsed blocks and changes each block's settings and its saved
 * markup together, so the block editor still accepts them. Colours are always
 * the site's own presets, and text is switched to one that can be read on the
 * new background.
 */
class Section_Styler {

	/**
	 * Spacing presets, shared by every starter site.
	 *
	 * @var array<string, string>
	 */
	private const SPACE = [
		'none'   => '0',
		'small'  => 'var:preset|spacing|40',
		'medium' => 'var:preset|spacing|60',
		'large'  => 'var:preset|spacing|80',
	];

	/**
	 * Readable text colour on each background.
	 *
	 * @var array<string, string>
	 */
	private const TEXT_ON = [
		'base'       => 'contrast',
		'surface'    => 'contrast',
		'accent'     => 'contrast',
		'primary'    => 'on-primary',
		'contrast'   => 'base',
		'muted'      => 'base',
		'on-primary' => 'primary',
	];

	/**
	 * Apply a section's look.
	 *
	 * @param array<int, array<string, mixed>> $blocks Section blocks.
	 * @param array<string, string>            $style  bg, space, align.
	 * @return array<int, array<string, mixed>>
	 */
	public static function apply( array $blocks, array $style ): array {
		foreach ( $blocks as &$block ) {
			if ( ! empty( $style['align'] ) ) {
				$block = self::align( $block, $style['align'] );
			}
			if ( ! in_array( $block['blockName'], [ 'core/group', 'core/cover' ], true ) ) {
				continue;
			}
			if ( ! empty( $style['space'] ) ) {
				$size = self::SPACE[ $style['space'] ];
				foreach ( [ 'top', 'bottom' ] as $side ) {
					$block['attrs']['style']['spacing']['padding'][ $side ] = $size;
					$block = self::css( $block, 'padding-' . $side, self::value( $size ) );
				}
			}
			// A picture is its own background.
			if ( ! empty( $style['bg'] ) && 'core/group' === $block['blockName'] ) {
				$text                                = self::TEXT_ON[ $style['bg'] ];
				$dark                                = in_array( $style['bg'], [ 'primary', 'contrast' ], true );
				$block                               = self::color( $block, 'background', $style['bg'] );
				$block                               = self::color( $block, 'text', $text );
				$block                               = self::links( $block, $dark ? $text : 'primary' );
				$block['innerBlocks']                = self::recolor( $block['innerBlocks'], $text, $dark );
			}
		}
		return $blocks;
	}

	/**
	 * Make everything on a changed background readable.
	 *
	 * @param array<int, array<string, mixed>> $blocks Blocks.
	 * @param string                           $text   Text colour.
	 * @param bool                             $dark   Whether the background is a strong colour.
	 * @return array<int, array<string, mixed>>
	 */
	private static function recolor( array $blocks, string $text, bool $dark ): array {
		foreach ( $blocks as &$block ) {
			$own = (string) ( $block['attrs']['backgroundColor'] ?? '' );

			if ( 'core/cover' === $block['blockName'] ) {
				continue;
			}
			if ( 'core/button' === $block['blockName'] ) {
				$outline = str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-outline' );
				if ( $dark ) {
					$block = $outline ? self::color( $block, 'text', $text ) : self::color( self::color( $block, 'background', 'base' ), 'text', 'contrast' );
				} elseif ( 'base' === $own || $outline ) {
					$block = self::color( self::color( $block, 'background', '' ), 'text', '' );
				}
				continue;
			}
			if ( '' !== $own && 'core/separator' !== $block['blockName'] ) {
				// A card keeps its own colours. Say them out loud, because it
				// used to take its text colour from the section.
				if ( empty( $block['attrs']['textColor'] ) ) {
					$block = self::color( $block, 'text', self::TEXT_ON[ $own ] ?? 'contrast' );
				}
				if ( ! in_array( $own, [ 'primary', 'contrast' ], true ) ) {
					$block = self::links( $block, 'primary' );
				}
				continue;
			}

			$now = (string) ( $block['attrs']['textColor'] ?? '' );
			if ( in_array( $block['blockName'], [ 'core/paragraph', 'core/heading', 'core/quote', 'core/list', 'core/group' ], true ) ) {
				if ( $dark && ( '' !== $now || 'core/heading' === $block['blockName'] ) ) {
					$block = self::color( $block, 'text', $text );
				} elseif ( ! $dark && in_array( $now, [ 'on-primary', 'base' ], true ) ) {
					$block = self::color( $block, 'text', $text );
				}
			} elseif ( Section_Elements::BLOCK === $block['blockName'] ) {
				$block['attrs']['color'] = $dark ? $text : '';
			}
			$block['innerBlocks'] = self::recolor( $block['innerBlocks'], $text, $dark );
		}
		return $blocks;
	}

	/**
	 * Align the text and buttons of a block and everything in it.
	 *
	 * @param array<string, mixed> $block Block.
	 * @param string               $align left, center or right.
	 * @return array<string, mixed>
	 */
	private static function align( array $block, string $align ): array {
		$name = $block['blockName'];
		if ( 'core/paragraph' === $name || 'core/heading' === $name ) {
			$block['attrs'][ 'core/heading' === $name ? 'textAlign' : 'align' ] = $align;
			$block = self::classes( $block, '/^has-text-align-/', [ 'has-text-align-' . $align ] );
		} elseif ( 'core/buttons' === $name ) {
			$block['attrs']['layout'] = array_merge(
				[ 'type' => 'flex' ],
				(array) ( $block['attrs']['layout'] ?? [] ),
				[ 'justifyContent' => $align ]
			);
		} elseif ( Section_Elements::BLOCK === $name ) {
			$block['attrs']['align'] = $align;
		}
		foreach ( $block['innerBlocks'] as &$child ) {
			$child = self::align( $child, $align );
		}
		return $block;
	}

	/**
	 * Set or clear a block's preset colour.
	 *
	 * @param array<string, mixed> $block Block.
	 * @param string               $what  background or text.
	 * @param string               $slug  Preset, '' to clear.
	 * @return array<string, mixed>
	 */
	private static function color( array $block, string $what, string $slug ): array {
		$back = 'background' === $what;
		$key  = $back ? 'backgroundColor' : 'textColor';
		unset( $block['attrs'][ $key ], $block['attrs']['style']['color'][ $back ? 'background' : 'text' ] );
		if ( $back ) {
			unset( $block['attrs']['gradient'], $block['attrs']['style']['color']['gradient'] );
		}
		if ( empty( $block['attrs']['style']['color'] ) ) {
			unset( $block['attrs']['style']['color'] );
		}
		if ( empty( $block['attrs']['style'] ) ) {
			unset( $block['attrs']['style'] );
		}
		if ( '' !== $slug ) {
			$block['attrs'][ $key ] = $slug;
		}
		$block = self::css( $block, $back ? 'background' : 'color', '' );
		return self::classes(
			$block,
			$back ? '/^has-(background|[a-z0-9-]+-background-color)$/' : '/^has-(text-color|(?!text-|link-|[a-z0-9-]*background)[a-z0-9-]+-color)$/',
			'' === $slug ? [] : ( $back ? [ 'has-' . $slug . '-background-color', 'has-background' ] : [ 'has-' . $slug . '-color', 'has-text-color' ] )
		);
	}

	/**
	 * Set the link colour inside a block.
	 *
	 * @param array<string, mixed> $block Block.
	 * @param string               $slug  Preset.
	 * @return array<string, mixed>
	 */
	private static function links( array $block, string $slug ): array {
		$block['attrs']['style']['elements']['link']['color']['text'] = 'var:preset|color|' . $slug;
		return self::classes( $block, '/^has-link-color$/', [ 'has-link-color' ] );
	}

	/**
	 * The tag that carries a block's classes: the link of a button, else its
	 * first tag.
	 *
	 * @param array<string, mixed> $block Block.
	 * @return \WP_HTML_Tag_Processor|null
	 */
	private static function tag( array $block ): ?\WP_HTML_Tag_Processor {
		$html = $block['innerContent'][0] ?? null;
		if ( ! is_string( $html ) ) {
			return null;
		}
		$tag = new \WP_HTML_Tag_Processor( $html );
		return $tag->next_tag( 'core/button' === $block['blockName'] ? 'a' : null ) ? $tag : null;
	}

	/**
	 * Swap the classes that match a pattern.
	 *
	 * @param array<string, mixed> $block   Block.
	 * @param string               $pattern Classes to take away.
	 * @param array<int, string>   $classes Classes to add.
	 * @return array<string, mixed>
	 */
	private static function classes( array $block, string $pattern, array $classes ): array {
		$tag = self::tag( $block );
		if ( $tag ) {
			$now = preg_split( '/\s+/', trim( (string) $tag->get_attribute( 'class' ) ), -1, PREG_SPLIT_NO_EMPTY );
			$now = array_merge( array_filter( $now, static fn( $c ) => ! preg_match( $pattern, $c ) ), $classes );
			if ( $now ) {
				$tag->set_attribute( 'class', implode( ' ', array_unique( $now ) ) );
			} else {
				$tag->remove_attribute( 'class' );
			}
			$block['innerContent'][0] = $tag->get_updated_html();
		}
		return $block;
	}

	/**
	 * Set or clear one inline style of a block.
	 *
	 * @param array<string, mixed> $block    Block.
	 * @param string               $property CSS property.
	 * @param string               $value    Value, '' to clear.
	 * @return array<string, mixed>
	 */
	public static function css( array $block, string $property, string $value ): array {
		$tag = self::tag( $block );
		if ( $tag ) {
			$rules = array_filter(
				array_map( 'trim', explode( ';', (string) $tag->get_attribute( 'style' ) ) ),
				static fn( $rule ) => '' !== $rule && ! str_starts_with( $rule, $property . ':' )
			);
			if ( '' !== $value ) {
				$rules[] = $property . ':' . $value;
			}
			if ( $rules ) {
				$tag->set_attribute( 'style', implode( ';', $rules ) );
			} else {
				$tag->remove_attribute( 'style' );
			}
			$block['innerContent'][0] = $tag->get_updated_html();
		}
		return $block;
	}

	/**
	 * A setting as CSS: "var:preset|spacing|40" becomes a custom property.
	 *
	 * @param string $value Setting.
	 * @return string
	 */
	public static function value( string $value ): string {
		return str_starts_with( $value, 'var:' ) ? 'var(--wp--' . str_replace( '|', '--', substr( $value, 4 ) ) . ')' : $value;
	}
}
