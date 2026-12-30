<?php
/**
 * The pieces a user can add inside a section.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Section_Elements class.
 *
 * Simple pieces (text, a button, a picture) are core block markup with
 * {{slot}} tokens, like every section. Pieces whose markup depends on what
 * was filled in (a video, a gallery, a map) are written as a placeholder
 * block that is swapped for core blocks once the values are known. The
 * placeholder itself is never saved.
 */
class Section_Elements {

	/**
	 * Placeholder block for pieces that are drawn once their values are known.
	 *
	 * @var string
	 */
	public const BLOCK = 'msh/el';

	/**
	 * Matches one placeholder; group 1 is its settings.
	 *
	 * @var string
	 */
	private const PATTERN = '/<!-- wp:msh\/el (\{.*?\}) \/-->/s';

	/**
	 * Colours a piece may take from its section.
	 *
	 * @var array<int, string>
	 */
	private const COLORS = [ 'base', 'contrast', 'on-primary', 'primary' ];

	/**
	 * Social networks by web address, for the social links.
	 *
	 * @var array<string, string>
	 */
	private const SERVICES = [
		'500px.com'       => 'fivehundredpx',
		'bandcamp.com'    => 'bandcamp',
		'behance.net'     => 'behance',
		'bsky.app'        => 'bluesky',
		'codepen.io'      => 'codepen',
		'deviantart.com'  => 'deviantart',
		'discord.com'     => 'discord',
		'discord.gg'      => 'discord',
		'dribbble.com'    => 'dribbble',
		'etsy.com'        => 'etsy',
		'facebook.com'    => 'facebook',
		'fb.com'          => 'facebook',
		'flickr.com'      => 'flickr',
		'github.com'      => 'github',
		'goodreads.com'   => 'goodreads',
		'instagram.com'   => 'instagram',
		'linkedin.com'    => 'linkedin',
		'medium.com'      => 'medium',
		'patreon.com'     => 'patreon',
		'pinterest.com'   => 'pinterest',
		'reddit.com'      => 'reddit',
		'snapchat.com'    => 'snapchat',
		'soundcloud.com'  => 'soundcloud',
		'spotify.com'     => 'spotify',
		'telegram.org'    => 'telegram',
		't.me'            => 'telegram',
		'threads.com'     => 'threads',
		'threads.net'     => 'threads',
		'tiktok.com'      => 'tiktok',
		'tumblr.com'      => 'tumblr',
		'twitch.tv'       => 'twitch',
		'twitter.com'     => 'x',
		'vimeo.com'       => 'vimeo',
		'wa.me'           => 'whatsapp',
		'whatsapp.com'    => 'whatsapp',
		'x.com'           => 'x',
		'yelp.com'        => 'yelp',
		'youtu.be'        => 'youtube',
		'youtube.com'     => 'youtube',
	];

	/**
	 * Every kind of piece, in the order they are offered.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	private static function kinds(): array {
		return [
			'heading' => [
				'label'       => __( 'Heading', 'my-site-hand' ),
				'description' => __( 'A title for what follows.', 'my-site-hand' ),
			],
			'text'    => [
				'label'       => __( 'Text', 'my-site-hand' ),
				'description' => __( 'A paragraph.', 'my-site-hand' ),
			],
			'button'  => [
				'label'       => __( 'Button', 'my-site-hand' ),
				'description' => __( 'Links to a page, a website, an email or a phone number.', 'my-site-hand' ),
			],
			'image'   => [
				'label'       => __( 'Picture', 'my-site-hand' ),
				'description' => __( 'One picture.', 'my-site-hand' ),
			],
			'gallery' => [
				'label'       => __( 'Gallery', 'my-site-hand' ),
				'description' => __( 'Several pictures in a grid.', 'my-site-hand' ),
			],
			'video'   => [
				'label'       => __( 'Video', 'my-site-hand' ),
				'description' => __( 'From YouTube, Vimeo or your media library.', 'my-site-hand' ),
			],
			'icon'    => [
				'label'       => __( 'Icon', 'my-site-hand' ),
				'description' => __( 'A small drawing in your main colour.', 'my-site-hand' ),
			],
			'map'     => [
				'label'       => __( 'Map', 'my-site-hand' ),
				'description' => __( 'A Google map of your address.', 'my-site-hand' ),
			],
			'form'    => [
				'label'       => __( 'Contact form', 'my-site-hand' ),
				'description' => __( 'Messages arrive in your email and are kept in WordPress.', 'my-site-hand' ),
			],
			'divider' => [
				'label'       => __( 'Line', 'my-site-hand' ),
				'description' => __( 'A thin line between two things.', 'my-site-hand' ),
			],
		];
	}

	/**
	 * The pieces that can be added on this site, for the editor.
	 *
	 * @return array<int, array{type: string, label: string, description: string}>
	 */
	public static function types(): array {
		$out = [];
		foreach ( self::kinds() as $type => $kind ) {
			if ( self::available( $type ) ) {
				$out[] = [ 'type' => $type ] + $kind;
			}
		}
		return $out;
	}

	/**
	 * Whether a kind of piece is known.
	 *
	 * @param string $type Kind.
	 * @return bool
	 */
	public static function exists( string $type ): bool {
		return isset( self::kinds()[ $type ] );
	}

	/**
	 * Whether a kind of piece works here, for the current user.
	 *
	 * @param string $type Kind.
	 * @return bool
	 */
	public static function available( string $type ): bool {
		if ( 'icon' === $type ) {
			return (bool) self::icons();
		}
		// WordPress takes maps out of pages saved by someone who may not add
		// their own HTML.
		if ( 'map' === $type ) {
			return current_user_can( 'unfiltered_html' );
		}
		return self::exists( $type );
	}

	/**
	 * Icons WordPress has (7.0 and later).
	 *
	 * @return array<string, array{label: string, svg: string}> Name => icon.
	 */
	public static function icons(): array {
		static $icons = null;
		if ( null === $icons ) {
			$icons = [];
			if ( class_exists( '\WP_Icons_Registry' ) && \WP_Block_Type_Registry::get_instance()->is_registered( 'core/icon' ) ) {
				foreach ( \WP_Icons_Registry::get_instance()->get_registered_icons() as $icon ) {
					$name = (string) ( $icon['name'] ?? '' );
					// Editor controls such as "Block default" say nothing on a website.
					if ( str_starts_with( $name, 'core/' ) && ! preg_match( '#^core/(block-|chevron-|drawer-|more-|symbol|styles|shadow|verse|table|group|cover|paragraph|heading|category|post-comments|published|menu|next|previous)#', $name ) ) {
						$icons[ $name ] = [
							'label' => (string) ( $icon['label'] ?? $name ),
							'svg'   => (string) ( $icon['content'] ?? '' ),
						];
					}
				}
			}
		}
		return $icons;
	}

	/**
	 * A new piece and the slots it needs.
	 *
	 * @param string $type   Kind.
	 * @param string $prefix Slot id prefix, e.g. "home.about.e1".
	 * @param string $group  Editor group.
	 * @return array{block: array<string, mixed>, slots: array<string, array<string, mixed>>}
	 */
	public static function block( string $type, string $prefix, string $group ): array {
		$slots = [];
		$slot  = static function ( string $id, string $kind, string $label, string $value = '', array $more = [] ) use ( &$slots, $group ): string {
			$slots[ $id ] = [
				'id'      => $id,
				'group'   => $group,
				'type'    => $kind,
				'label'   => $label,
				'default' => $value,
			] + $more;
			return '{{' . $id . '}}';
		};

		switch ( $type ) {
			case 'heading':
				$markup = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $slot( $prefix . '.text', 'text', __( 'Heading', 'my-site-hand' ), __( 'A new heading', 'my-site-hand' ), [ 'max' => 120 ] ) . "</h2>\n<!-- /wp:heading -->";
				break;

			case 'text':
				$markup = "<!-- wp:paragraph -->\n<p>" . $slot( $prefix . '.text', 'richtext', __( 'Text', 'my-site-hand' ), __( 'Write something here. Click to change it.', 'my-site-hand' ), [ 'max' => 1200 ] ) . "</p>\n<!-- /wp:paragraph -->";
				break;

			case 'button':
				$label  = $slot( $prefix . '.label', 'text', __( 'Button', 'my-site-hand' ), __( 'Contact us', 'my-site-hand' ), [ 'max' => 40 ] );
				$link   = $slot( 'link:' . $prefix . '.label', 'link', __( 'Button: link', 'my-site-hand' ), 'page:-last' );
				$markup = "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"" . $link . '">' . $label . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->";
				break;

			case 'image':
				$src    = $slot( 'image:' . $prefix, 'image', __( 'Picture', 'my-site-hand' ), 'lib:assets/feature.webp' );
				$alt    = $slot( $prefix . '.alt', 'text', __( 'Picture description', 'my-site-hand' ), __( 'Illustration of abstract shapes, a plant and a sunny window', 'my-site-hand' ), [ 'max' => 200 ] );
				$markup = "<!-- wp:image {\"sizeSlug\":\"large\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"" . $src . '" alt="' . $alt . "\"/></figure>\n<!-- /wp:image -->";
				break;

			case 'divider':
				$markup = "<!-- wp:separator {\"className\":\"is-style-wide\"} -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity is-style-wide\"/>\n<!-- /wp:separator -->";
				break;

			case 'video':
				$markup = self::placeholder( 'video', [ 'url' => $slot( $prefix . '.video', 'url', __( 'Video', 'my-site-hand' ), '', [ 'hint' => __( 'A YouTube or Vimeo address, or a video file.', 'my-site-hand' ) ] ) ] );
				break;

			case 'gallery':
				$markup = self::placeholder( 'gallery', [ 'images' => $slot( $prefix . '.pictures', 'images', __( 'Pictures', 'my-site-hand' ) ) ] );
				break;

			case 'icon':
				$markup = self::placeholder( 'icon', [ 'icon' => $slot( $prefix . '.icon', 'icon', __( 'Icon', 'my-site-hand' ), 'core/star-filled' ) ] );
				break;

			case 'map':
				$markup = self::placeholder( 'map', [ 'address' => $slot( $prefix . '.address', 'text', __( 'Map address', 'my-site-hand' ), '', [ 'max' => 120, 'hint' => __( 'Leave empty to use the address in your business details.', 'my-site-hand' ) ] ), 'or' => '{{biz.address}}' ] );
				break;

			case 'form':
			default:
				$markup = self::placeholder(
					'form',
					[
						'to'     => $slot( $prefix . '.to', 'text', __( 'Send messages to', 'my-site-hand' ), '', [ 'max' => 100, 'hint' => __( 'An email address. Leave empty to use the one WordPress has for your site.', 'my-site-hand' ) ] ),
						'button' => $slot( $prefix . '.button', 'text', __( 'Form button', 'my-site-hand' ), __( 'Send message', 'my-site-hand' ), [ 'max' => 40 ] ),
						'thanks' => $slot( $prefix . '.thanks', 'text', __( 'Message after sending', 'my-site-hand' ), __( 'Thank you. Your message is on its way and we will reply soon.', 'my-site-hand' ), [ 'max' => 200 ] ),
					]
				);
				break;
		}

		return [
			'block' => parse_blocks( $markup )[0],
			'slots' => $slots,
		];
	}

	/**
	 * Placeholder markup.
	 *
	 * @param string               $type  Kind.
	 * @param array<string, mixed> $attrs Settings.
	 * @return string
	 */
	private static function placeholder( string $type, array $attrs ): string {
		return '<!-- wp:' . self::BLOCK . ' ' . serialize_block_attributes( [ 'type' => $type ] + $attrs ) . ' /-->';
	}

	/**
	 * Note on every placeholder which slots it shows, so the editor can offer
	 * them when it is clicked. Before any value is filled in.
	 *
	 * @param string $markup Markup with tokens.
	 * @return string
	 */
	public static function mark( string $markup ): string {
		return (string) preg_replace_callback(
			self::PATTERN,
			static function ( array $m ): string {
				$attrs = json_decode( $m[1], true );
				if ( ! is_array( $attrs ) ) {
					return $m[0];
				}
				$ids = [];
				foreach ( $attrs as $key => $value ) {
					if ( 'or' !== $key && is_string( $value ) && preg_match( Slot_Renderer::TOKEN_PATTERN, $value, $token ) ) {
						$ids[] = strtolower( $token[1] );
					}
				}
				$attrs['ids'] = implode( ' ', $ids );
				return '<!-- wp:' . self::BLOCK . ' ' . serialize_block_attributes( $attrs ) . ' /-->';
			},
			$markup
		);
	}

	/**
	 * Swap every placeholder for real blocks, now that values are filled in.
	 *
	 * @param string $markup  Markup.
	 * @param bool   $edit    For the editor's private preview: marked, and with a note where something is still empty.
	 * @param bool   $preview For any preview: a video plays without WordPress looking it up and storing the result.
	 * @return string
	 */
	public static function expand( string $markup, bool $edit = false, bool $preview = false ): string {
		if ( ! str_contains( $markup, '<!-- wp:' . self::BLOCK ) ) {
			return $markup;
		}
		return (string) preg_replace_callback(
			self::PATTERN,
			static function ( array $m ) use ( $edit, $preview ): string {
				$attrs = json_decode( $m[1], true );
				$attrs = is_array( $attrs ) ? $attrs : [];
				$type  = (string) ( $attrs['type'] ?? '' );
				$made  = self::draw( $type, $attrs, $preview || $edit );
				if ( ! $edit ) {
					return $made;
				}

				if ( '' === $made ) {
					$made = '<div class="msh-pe-empty">' . esc_html( self::missing( $type, $attrs ) ) . '</div>';
				}
				$marks = ' data-msh-el="' . esc_attr( $type ) . '" data-msh-slots="' . esc_attr( (string) ( $attrs['ids'] ?? '' ) ) . '"';
				foreach ( (array) ( $attrs['marks'] ?? [] ) as $name => $value ) {
					if ( preg_match( '/^data-msh-[a-z]$/', (string) $name ) ) {
						$marks .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
					}
				}
				return '<div' . $marks . '>' . $made . '</div>';
			},
			$markup
		);
	}

	/**
	 * What the editor says where a piece has nothing to show yet.
	 *
	 * @param string               $type  Kind.
	 * @param array<string, mixed> $attrs Settings.
	 * @return string
	 */
	private static function missing( string $type, array $attrs ): string {
		switch ( $type ) {
			case 'video':
				return '' === trim( (string) ( $attrs['url'] ?? '' ) )
					? __( 'Click to choose a video', 'my-site-hand' )
					: __( 'This address is not a YouTube, Vimeo or video file address. Click to change it.', 'my-site-hand' );
			case 'gallery':
				return __( 'Click to choose pictures', 'my-site-hand' );
			case 'map':
				return __( 'Click to enter an address', 'my-site-hand' );
			case 'icon':
				return __( 'Click to choose an icon', 'my-site-hand' );
		}
		return '';
	}

	/**
	 * Core blocks for one piece, or '' when it has nothing to show.
	 *
	 * @param string               $type    Kind.
	 * @param array<string, mixed> $attrs   Settings, as plain values.
	 * @param bool                 $preview Whether this is a preview.
	 * @return string
	 */
	private static function draw( string $type, array $attrs, bool $preview ): string {
		$text = static fn( string $key ): string => trim( is_string( $attrs[ $key ] ?? null ) ? $attrs[ $key ] : '' );

		switch ( $type ) {
			case 'video':
				return self::video( $text( 'url' ), $preview );

			case 'gallery':
				return self::gallery( wp_parse_id_list( $text( 'images' ) ) );

			case 'map':
				$address = '' !== $text( 'address' ) ? $text( 'address' ) : $text( 'or' );
				if ( '' === $address ) {
					return '';
				}
				return '<!-- wp:html -->' . "\n"
					. '<iframe title="' . esc_attr(
						/* translators: %s: address */
						sprintf( __( 'Map of %s', 'my-site-hand' ), $address )
					) . '" src="' . esc_url( 'https://www.google.com/maps?q=' . rawurlencode( $address ) . '&z=15&output=embed' )
					. '" width="100%" height="420" style="border:0;display:block" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>'
					. "\n<!-- /wp:html -->";

			case 'icon':
				$icon = $text( 'icon' );
				if ( ! isset( self::icons()[ $icon ] ) ) {
					return '';
				}
				$color    = $text( 'color' );
				$settings = [
					'icon'      => $icon,
					'textColor' => in_array( $color, self::COLORS, true ) ? $color : 'primary',
					'style'     => [ 'dimensions' => [ 'width' => '48px' ] ],
				];
				if ( in_array( $text( 'align' ), [ 'center', 'right' ], true ) ) {
					$settings['align'] = $text( 'align' );
				}
				return '<!-- wp:icon ' . serialize_block_attributes( $settings ) . ' /-->';

			case 'form':
				return '<!-- wp:' . Contact_Form::BLOCK . ' ' . serialize_block_attributes(
					array_filter(
						[
							'to'     => (string) sanitize_email( $text( 'to' ) ),
							'button' => $text( 'button' ),
							'thanks' => $text( 'thanks' ),
						]
					)
				) . ' /-->';
		}
		return '';
	}

	/**
	 * Video markup.
	 *
	 * @param string $url     Address.
	 * @param bool   $preview Whether this is a preview.
	 * @return string
	 */
	private static function video( string $url, bool $preview ): string {
		$provider = '';
		$frame    = '';

		if ( preg_match( '#^https?://(?:www\.|m\.|music\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\#]*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m ) ) {
			$provider = 'youtube';
			$url      = 'https://www.youtube.com/watch?v=' . $m[1];
			$frame    = 'https://www.youtube-nocookie.com/embed/' . $m[1];
		} elseif ( preg_match( '#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/|channels/[^/]+/)?(\d{5,14})(?:/([a-z0-9]+))?#', $url, $m ) ) {
			$provider = 'vimeo';
			$url      = 'https://vimeo.com/' . $m[1] . ( empty( $m[2] ) ? '' : '/' . $m[2] );
			$frame    = 'https://player.vimeo.com/video/' . $m[1] . ( empty( $m[2] ) ? '' : '?h=' . $m[2] );
		} elseif ( preg_match( '#^https?://[^?\#]+\.(mp4|m4v|webm|ogv|mov)(?:[?\#]|$)#i', $url ) ) {
			return "<!-- wp:video -->\n<figure class=\"wp-block-video\"><video controls src=\"" . esc_url( $url ) . "\"></video></figure>\n<!-- /wp:video -->";
		} else {
			return '';
		}

		$ratio = 'wp-embed-aspect-16-9 wp-has-aspect-ratio';
		$inner = $preview
			? '<iframe title="' . esc_attr__( 'Video', 'my-site-hand' ) . '" src="' . esc_url( $frame ) . '" width="1280" height="720" allowfullscreen></iframe>'
			: "\n" . esc_url( $url ) . "\n";

		return '<!-- wp:embed ' . serialize_block_attributes(
			[
				'url'              => $url,
				'type'             => 'video',
				'providerNameSlug' => $provider,
				'responsive'       => true,
				'className'        => $ratio,
			]
		) . " -->\n<figure class=\"wp-block-embed is-type-video is-provider-$provider wp-block-embed-$provider $ratio\"><div class=\"wp-block-embed__wrapper\">" . $inner . "</div></figure>\n<!-- /wp:embed -->";
	}

	/**
	 * Gallery markup.
	 *
	 * @param array<int, int> $ids Media library ids.
	 * @return string
	 */
	private static function gallery( array $ids ): string {
		$images = '';
		$count  = 0;
		foreach ( $ids as $id ) {
			$url = wp_get_attachment_image_url( $id, 'large' );
			if ( ! $url ) {
				continue;
			}
			$images .= '<!-- wp:image {"id":' . $id . ",\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"" . esc_url( $url ) . '" alt="' . esc_attr( trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) ) . '" class="wp-image-' . $id . "\"/></figure>\n<!-- /wp:image -->\n";
			++$count;
		}
		if ( ! $count ) {
			return '';
		}
		$columns = min( 3, $count );
		return "<!-- wp:gallery {\"columns\":$columns,\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-$columns is-cropped\">" . trim( $images ) . "</figure>\n<!-- /wp:gallery -->";
	}

	/**
	 * Which network a web address belongs to.
	 *
	 * @param string $url Address.
	 * @return string Core social link service.
	 */
	public static function service( string $url ): string {
		if ( str_starts_with( $url, 'mailto:' ) ) {
			return 'mail';
		}
		$host = (string) preg_replace( '/^(www|m|web)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		foreach ( self::SERVICES as $domain => $service ) {
			if ( $host === $domain || str_ends_with( $host, '.' . $domain ) ) {
				return $service;
			}
		}
		return str_contains( $host, 'mastodon' ) ? 'mastodon' : 'chain';
	}

	/**
	 * Markup of the row of social links.
	 *
	 * @param array<int, string> $urls Addresses.
	 * @return string
	 */
	public static function social( array $urls ): string {
		$links = '';
		foreach ( $urls as $url ) {
			$links .= '<!-- wp:social-link ' . serialize_block_attributes(
				[
					'url'     => str_starts_with( $url, 'mailto:' ) ? substr( $url, 7 ) : $url,
					'service' => self::service( $url ),
				]
			) . " /-->\n";
		}
		return "<!-- wp:social-links {\"iconColor\":\"contrast\",\"iconColorValue\":\"var(--wp--preset--color--contrast)\",\"openInNewTab\":true,\"className\":\"is-style-logos-only\"} -->\n<ul class=\"wp-block-social-links has-icon-color is-style-logos-only\">" . trim( $links ) . "</ul>\n<!-- /wp:social-links -->";
	}
}
