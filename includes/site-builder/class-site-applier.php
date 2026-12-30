<?php
/**
 * Applies a staged build to the live site, and undoes it.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Site_Applier class.
 *
 * The only part of the Site Builder that changes what visitors see. Apply
 * runs only after an explicit confirmation, takes a snapshot first, and
 * writes nothing but ordinary WordPress content: published pages, the active
 * theme's user template and template part customizations, user global
 * styles, a core navigation menu and media library images. Everything stays
 * readable and editable in the Site Editor after this plugin is removed.
 *
 * Updating a site that is already live changes the same pages, and only the
 * ones that are different, so their ids, comments, SEO settings and web
 * addresses stay. Something that was also changed in WordPress is never
 * overwritten without asking.
 *
 * Undo restores the snapshot and moves everything Apply created to the
 * trash. Nothing is ever deleted permanently.
 */
class Site_Applier {

	/**
	 * Option holding the snapshot list, newest first.
	 *
	 * @var string
	 */
	public const OPTION = 'mysitehand_site_snapshots';

	/**
	 * Snapshots kept.
	 *
	 * @var int
	 */
	public const KEEP = 5;

	/**
	 * Lock so two applies cannot run at once.
	 *
	 * @var string
	 */
	private const LOCK = 'mysitehand_apply_lock';

	/**
	 * Options captured and restored.
	 *
	 * @var array<int, string>
	 */
	private const OPTIONS = [ 'show_on_front', 'page_on_front', 'page_for_posts', 'blogname', 'blogdescription', 'site_logo' ];

	/**
	 * Site builder service.
	 *
	 * @var Site_Builder
	 */
	private Site_Builder $builder;

	/**
	 * Constructor.
	 *
	 * @param Site_Builder $builder Site builder service.
	 */
	public function __construct( Site_Builder $builder ) {
		$this->builder = $builder;
	}

	/**
	 * Exactly what Apply would change, for the confirmation dialog.
	 *
	 * @param int $user_id User id.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function plan( int $user_id ) {
		$resolved = $this->builder->resolve_staged( $user_id );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		$build = $resolved['build'];
		$front = '';
		foreach ( $build['pages'] as $page ) {
			if ( ! empty( $page['is_front_page'] ) ) {
				$front = $page['title'];
			}
		}

		$images = count( array_unique( array_column( $this->bundled_images( $resolved['site'], $resolved['state'] ), 'default' ) ) );

		$replace = $this->replaces( $resolved['state'] );
		$changes = $replace ? $this->changes( $resolved['site'], $resolved['state'], $replace ) : null;

		// An update keeps its own pages, so only a new build can clash with
		// pages already there.
		$existing = [];
		foreach ( $replace ? [] : $build['pages'] as $page ) {
			if ( get_page_by_path( $page['slug'], OBJECT, 'page' ) ) {
				$existing[] = $page['slug'];
			}
		}

		return [
			'name'          => $build['name'],
			'theme'         => wp_get_theme()->get( 'Name' ),
			'pages'         => array_column( $build['pages'], 'title' ),
			'front_page'    => $front,
			'site_title'    => [
				'from' => (string) get_option( 'blogname' ),
				'to'   => $build['settings']['blogname'],
			],
			'tagline'       => [
				'from' => (string) get_option( 'blogdescription' ),
				'to'   => $build['settings']['blogdescription'],
			],
			'parts'         => array_keys( $build['parts'] ),
			'templates'     => array_column( $build['templates'], 'title' ),
			'menu_items'    => array_column( $build['navigation'], 'label' ),
			'images'        => $images,
			'existing_slugs' => $existing,
			'replaces'      => $replace ? [
				'name' => (string) $replace['starter']['name'],
				'date' => wp_date( get_option( 'date_format' ), (int) $replace['created_at'] ),
			] + $this->describe( $changes ) : null,
		];
	}

	/**
	 * Apply the user's staged build.
	 *
	 * @param int                   $user_id User id.
	 * @param array<string, string> $choices For things also changed in WordPress: key => 'keep' or 'replace'.
	 * @return array<string, mixed>|\WP_Error Snapshot summary.
	 */
	public function apply( int $user_id, array $choices = [] ) {
		if ( ! wp_is_block_theme() ) {
			return new \WP_Error( 'mysitehand_needs_block_theme', __( 'Applying a starter site needs a block theme. Switch to Twenty Twenty-Five first.', 'my-site-hand' ), [ 'status' => 409 ] );
		}

		$staged = $this->builder->resolve_staged( $user_id );
		if ( is_wp_error( $staged ) ) {
			return $staged;
		}

		if ( get_transient( self::LOCK ) ) {
			return new \WP_Error( 'mysitehand_apply_busy', __( 'A starter site is already being applied. Wait a minute and try again.', 'my-site-hand' ), [ 'status' => 409 ] );
		}
		set_transient( self::LOCK, $user_id, 2 * MINUTE_IN_SECONDS );

		$site    = $staged['site'];
		$state   = $staged['state'];
		$replace = $this->replaces( $state );
		$changes = null;

		if ( $replace ) {
			$changes = $this->choose( $this->changes( $site, $state, $replace ), $choices );
			if ( is_wp_error( $changes ) ) {
				delete_transient( self::LOCK );
				return $changes;
			}
		}

		$snapshot = $this->capture( $site, $staged['build'], $user_id );
		if ( $replace ) {
			$snapshot = $this->carry_over( $snapshot, $replace, $changes );
		}

		// Kept so the build can be customized again later.
		$snapshot['state'] = array_merge( $state, [ 'based_on' => '' ] );

		$result = $this->run_steps( $site, $state, $snapshot, $replace, $changes );

		if ( is_wp_error( $result ) ) {
			// Put everything back the way it was, then report.
			$this->restore_one( $snapshot );
			delete_transient( self::LOCK );

			return new \WP_Error(
				$result->get_error_code(),
				sprintf(
					/* translators: %s: the underlying error message */
					__( 'The starter site could not be applied, so nothing was changed: %s', 'my-site-hand' ),
					$result->get_error_message()
				),
				[ 'status' => 500 ]
			);
		}

		$snapshot['status']     = 'applied';
		$snapshot['applied_at'] = time();
		$this->store( $snapshot );

		$this->builder->discard( $user_id );
		Plugin::get_instance()->get_site_preview()->revoke( $user_id );
		$this->clean_caches();
		delete_transient( self::LOCK );

		return $this->summarize( $snapshot );
	}

	/**
	 * Every apply step, recording what it creates in the snapshot as it goes.
	 *
	 * @param Starter_Site              $site     Package.
	 * @param array<string, mixed>      $state    State.
	 * @param array<string, mixed>      $snapshot Snapshot, by reference.
	 * @param array<string, mixed>|null $replace  The live build this one updates, if any.
	 * @param array<string, mixed>|null $changes  What to write, for an update. A new build writes everything.
	 * @return true|\WP_Error
	 */
	private function run_steps( Starter_Site $site, array $state, array &$snapshot, ?array $replace = null, ?array $changes = null ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$theme = get_stylesheet();

		$writes = static fn( string $key ): bool => null === $changes || ! empty( $changes['items'][ $key ]['write'] );

		// 1. Pages. New ones are empty for now, so their permalinks exist for
		// links. An update keeps the pages it has.
		$step = $this->step( 'pages' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		$page_ids  = [];
		$page_urls = [];
		$new_pages = [];
		$moved     = [];
		foreach ( Site_Build::pages( $site, $state ) as $index => $page ) {
			$slug = $page['slug'];
			$old  = (int) ( $snapshot['pages'][ $slug ] ?? $snapshot['retired'][ $slug ] ?? 0 );
			$post = $old ? get_post( $old ) : null;

			if ( $post && 'trash' !== $post->post_status ) {
				$page_ids[ $slug ]  = $old;
				$page_urls[ $slug ] = (string) get_permalink( $old );
				continue;
			}

			// Removed in WordPress since. It stays removed, unless this
			// draft changed it.
			if ( ! $writes( 'page:' . $slug ) ) {
				continue;
			}

			if ( $post ) {
				add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
				$back = wp_untrash_post( $old );
				remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );
				if ( ! $back ) {
					/* translators: %d: post id */
					return new \WP_Error( 'mysitehand_untrash_failed', sprintf( __( 'Could not restore item %d from the trash.', 'my-site-hand' ), $old ) );
				}
				$id = $old;
			} else {
				$id = wp_insert_post(
					[
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $page['title'],
						'post_name'    => $slug,
						'post_content' => '',
						'menu_order'   => $index,
						'post_author'  => $snapshot['user_id'],
					],
					true
				);
				if ( is_wp_error( $id ) ) {
					return $id;
				}
				$new_pages[ $slug ] = (int) $id;
				if ( $old ) {
					$moved[ $old ] = (int) $id;
				}
			}

			$snapshot['created']['pages'][] = (int) $id;
			$snapshot['pages'][ $slug ]     = (int) $id;
			unset( $snapshot['retired'][ $slug ] );
			$page_ids[ $slug ]              = (int) $id;
			$page_urls[ $slug ]             = (string) get_permalink( $id );
		}

		// Pages taken out of the draft go to the trash; Undo brings them back.
		foreach ( $changes['items'] ?? [] as $key => $item ) {
			if ( empty( $item['gone'] ) || ! $item['write'] ) {
				continue;
			}
			$slug = substr( $key, 5 );
			$old  = (int) $snapshot['pages'][ $slug ];
			if ( ! wp_trash_post( $old ) ) {
				/* translators: %d: post id */
				return new \WP_Error( 'mysitehand_trash_failed', sprintf( __( 'Could not move item %d to the trash.', 'my-site-hand' ), $old ) );
			}
			$snapshot['replaced']['pages'][] = $old;
			$snapshot['retired'][ $slug ]    = $old;
			unset( $snapshot['pages'][ $slug ] );
		}

		// 2. Bundled images into the media library.
		$step = $this->step( 'media' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		$images = $replace ? $this->kept_images( $replace, $state ) : [];
		$slots  = Site_Build::slots( $site, $state );
		$have   = [];
		foreach ( $images as $id => $attachment ) {
			if ( isset( $slots[ $id ] ) ) {
				$have[ (string) $slots[ $id ]['default'] ] = $attachment;
			}
		}
		foreach ( $this->bundled_images( $site, $state ) as $id => $slot ) {
			if ( isset( $images[ $id ] ) ) {
				continue;
			}

			// An update adds only the pictures its new content shows.
			if ( null !== $changes && ! str_contains( $changes['markup'], $site->asset_url( (string) $slot['default'] ) ) ) {
				continue;
			}

			// A copied section or card shows the same picture.
			if ( isset( $have[ (string) $slot['default'] ] ) ) {
				$images[ $id ] = $have[ (string) $slot['default'] ];
				continue;
			}

			$attachment = $this->sideload( $site, (string) $slot['default'], (string) ( $slot['label'] ?? $id ) );
			if ( is_wp_error( $attachment ) ) {
				return $attachment;
			}
			$snapshot['created']['media'][] = $attachment;
			$images[ $id ]                  = $attachment;
			$have[ (string) $slot['default'] ] = $attachment;
		}
		// The ones not shown now are remembered too: going back to a bundled
		// picture must not add it twice.
		$snapshot['images'] = $images + (array) ( $snapshot['images'] ?? [] );

		// 3. The menu. An update keeps the one it has, with whatever was
		// added to it in WordPress.
		$step = $this->step( 'navigation' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		$nav_id   = $replace ? $this->navigation_id( $replace ) : 0;
		$nav_post = $nav_id ? get_post( $nav_id ) : null;
		$nav_gone = ! $nav_post || 'trash' === $nav_post->post_status;

		if ( ! $nav_gone && ( $moved || ( null !== $changes && $writes( 'menu' ) ) ) ) {
			$content = null !== $changes && $writes( 'menu' )
				? $this->menu_markup( $site, $state, $page_ids )
				: $this->move_links( $nav_post->post_content, $moved );
			if ( $content !== $nav_post->post_content ) {
				$ours = md5( $nav_post->post_content ) === ( $snapshot['shared_hashes']['menu'] ?? '' ) || $writes( 'menu' );
				$snapshot['updated']['navigation'][ $nav_id ] = $nav_post->post_content;
				$updated                                      = wp_update_post(
					[
						'ID'           => $nav_id,
						'post_content' => wp_slash( $content ),
					],
					true
				);
				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
				if ( $ours ) {
					$snapshot['shared_hashes']['menu'] = md5( get_post( $nav_id )->post_content );
				}
			}
		}

		if ( null === $changes || ( $nav_gone && $changes['needs_menu'] ) ) {
			$links  = $this->menu_markup( $site, $state, $page_ids );
			$nav_id = 0;
			if ( '' !== $links ) {
				$nav_id = wp_insert_post(
					[
						'post_type'    => 'wp_navigation',
						'post_status'  => 'publish',
						/* translators: %s: starter site name */
						'post_title'   => sprintf( __( '%s menu', 'my-site-hand' ), $site->get_name() ),
						'post_content' => wp_slash( $links ),
					],
					true
				);
				if ( is_wp_error( $nav_id ) ) {
					return $nav_id;
				}
				$snapshot['created']['navigation'][] = (int) $nav_id;
				$snapshot['shared_hashes']['menu']   = md5( get_post( $nav_id )->post_content );
			}
		}
		$snapshot['menu'] = (int) $nav_id;

		// 4. Resolve for real: permalinks, attachment ids, the menu ref.
		$build = Site_Build::resolve(
			$site,
			$state,
			[
				'page_urls' => $page_urls,
				'images'    => $images,
				'nav_mode'  => 'ref',
				'nav_ref'   => (int) $nav_id,
				'font_url'  => fn( string $file ): string => $this->install_font( $site, $file, $writes( 'styles' ) ),
			]
		);

		// 5. Page content.
		$step = $this->step( 'content' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		foreach ( $build['pages'] as $page ) {
			if ( ! $writes( 'page:' . $page['slug'] ) ) {
				continue;
			}

			$page_id = $page_ids[ $page['slug'] ];
			$item    = $changes['items'][ 'page:' . $page['slug'] ] ?? [];
			if ( isset( $item['retitle'] ) && ! isset( $new_pages[ $page['slug'] ] ) ) {
				$snapshot['updated']['titles'][ $page_id ] = get_post( $page_id )->post_title;
				$updated                                   = $this->save_title( $page_id, $item['retitle'] );
				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
				if ( ! $item['content'] ) {
					continue;
				}
			}
			if ( ! isset( $new_pages[ $page['slug'] ] ) ) {
				$snapshot['updated']['pages'][ $page_id ] = get_post( $page_id )->post_content;
			}

			$updated = $this->save_page( $page_id, $page['content'] );
			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
			// As saved, so a later hand edit can be told apart.
			$snapshot['page_hashes'][ $page_id ] = md5( get_post( $page_id )->post_content );
		}

		// 6. Header, footer and the page template, as user customizations
		// of the active theme, the same records the Site Editor writes.
		$step = $this->step( 'templates' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		foreach ( $build['parts'] as $slug => $content ) {
			if ( ! $writes( 'part:' . $slug ) ) {
				continue;
			}
			$saved = $this->save_template( 'wp_template_part', (string) $slug, ucfirst( (string) $slug ), (string) $content, $theme, $snapshot );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		foreach ( $build['templates'] as $slug => $template ) {
			if ( ! $writes( 'template:' . $slug ) ) {
				continue;
			}
			$saved = $this->save_template( 'wp_template', (string) $slug, (string) $template['title'], (string) $template['content'], $theme, $snapshot );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}
		}

		// The page template can only be assigned once it exists: core
		// validates it on every later page update.
		foreach ( Site_Build::pages( $site, $state ) as $page ) {
			if ( '' !== $page['template'] && isset( $new_pages[ $page['slug'] ] ) ) {
				update_post_meta( $page_ids[ $page['slug'] ], '_wp_page_template', $page['template'] );
			}
		}

		// 7. Global styles.
		$step = $this->step( 'styles' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		if ( $writes( 'styles' ) ) {
			$styles_id = \WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
			if ( ! $styles_id ) {
				return new \WP_Error( 'mysitehand_styles_failed', __( 'The global styles could not be saved.', 'my-site-hand' ) );
			}
			if ( ! $snapshot['styles']['existed'] ) {
				$snapshot['created']['styles'][] = (int) $styles_id;
			}
			$snapshot['styles']['id'] = (int) $styles_id;

			$updated = wp_update_post(
				[
					'ID'           => $styles_id,
					'post_content' => wp_slash( (string) wp_json_encode( $build['styles'] ) ),
				],
				true
			);
			if ( is_wp_error( $updated ) ) {
				return $updated;
			}
			$snapshot['shared_hashes']['styles'] = md5( get_post( $styles_id )->post_content );
		}

		// 8. Front page, title and tagline.
		$step = $this->step( 'options' );
		if ( is_wp_error( $step ) ) {
			return $step;
		}

		foreach ( $build['pages'] as $page ) {
			// An update leaves the front page setting alone, unless it just
			// put the front page back.
			if ( ! empty( $page['is_front_page'] ) && in_array( $page_ids[ $page['slug'] ] ?? 0, $snapshot['created']['pages'], true ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $page_ids[ $page['slug'] ] );
				if ( (int) get_option( 'page_for_posts' ) === $page_ids[ $page['slug'] ] ) {
					update_option( 'page_for_posts', 0 );
				}
			}
		}
		foreach ( [ 'blogname', 'blogdescription' ] as $option ) {
			if ( null === $changes || in_array( $option, $changes['options'], true ) ) {
				update_option( $option, $build['settings'][ $option ] );
			}
		}
		$logo = $build['settings']['site_logo'];
		if ( null === $changes ? $logo : in_array( 'site_logo', $changes['options'], true ) ) {
			self::put_option( 'site_logo', $logo ? $logo : false );
		}

		return true;
	}

	/**
	 * Set an option, or remove it when it was not there before.
	 *
	 * @param string $option Option.
	 * @param mixed  $value  Value, false for none.
	 * @return void
	 */
	private static function put_option( string $option, $value ): void {
		if ( 'site_logo' === $option && ! $value ) {
			delete_option( $option );
			return;
		}
		update_option( $option, $value );
	}

	/**
	 * Picture slots that show one of the starter site's own pictures.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<string, array<string, mixed>>
	 */
	private function bundled_images( Starter_Site $site, array $state ): array {
		return array_filter(
			Site_Build::slots( $site, $state ),
			static fn( $slot, $id ) => 'image' === ( $slot['type'] ?? '' ) && '' !== (string) $slot['default'] && ! isset( $state['values'][ $id ] )
				&& ! in_array( strtok( (string) ( $slot['group'] ?? '' ), '/' ), $state['pages']['removed'], true ),
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * The menu as it is saved.
	 *
	 * @param Starter_Site         $site     Package.
	 * @param array<string, mixed> $state    State.
	 * @param array<string, int>   $page_ids Page slug => id.
	 * @param bool                 $compare  To compare two drafts: keeps items whose page is not on the site.
	 * @return string
	 */
	private function menu_markup( Starter_Site $site, array $state, array $page_ids, bool $compare = false ): string {
		$links = [];
		foreach ( Site_Build::menu( $site, $state ) as $item ) {
			$new  = str_starts_with( $item['link'], 'new:' );
			$link = $new ? substr( $item['link'], 4 ) : $item['link'];
			$id   = 0;
			if ( str_starts_with( $link, 'page:' ) ) {
				$id = $page_ids[ substr( $link, 5 ) ] ?? 0;
				if ( $id ) {
					$link = (string) get_permalink( $id );
				} elseif ( ! $compare ) {
					continue;
				}
			}
			$links[] = serialize_block(
				Site_Build::navigation_link(
					[
						'label' => $item['label'],
						'url'   => $link,
						'id'    => $id,
						'new'   => $new,
					]
				)
			);
		}
		return implode( "\n", $links );
	}

	/**
	 * Test seam: lets a test make one step fail to prove the rollback.
	 *
	 * @param string $step Step name.
	 * @return true|\WP_Error
	 */
	private function step( string $step ) {
		$result = apply_filters( 'my_site_hand_apply_step', true, $step );
		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Copy a bundled image into the media library.
	 *
	 * @param Starter_Site $site     Package.
	 * @param string       $relative Package-relative path.
	 * @param string       $title    Attachment title.
	 * @return int|\WP_Error Attachment id.
	 */
	private function sideload( Starter_Site $site, string $relative, string $title ) {
		$source = $site->resolve_path( $relative );
		if ( null === $source ) {
			return new \WP_Error( 'mysitehand_image_missing', __( 'A bundled image is missing from the starter site.', 'my-site-hand' ) );
		}

		$tmp = wp_tempnam( basename( $source ) );
		if ( ! $tmp || ! copy( $source, $tmp ) ) {
			return new \WP_Error( 'mysitehand_image_copy', __( 'A bundled image could not be copied. Check that the uploads folder is writable.', 'my-site-hand' ) );
		}

		$id = media_handle_sideload(
			[
				'name'     => $site->get_slug() . '-' . basename( $source ),
				'tmp_name' => $tmp,
			],
			0,
			$site->get_name() . ': ' . $title
		);

		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
		}

		return $id;
	}

	/**
	 * Copy a bundled font into the site's own fonts folder.
	 *
	 * The live site must not depend on this plugin, so its fonts are served
	 * from the folder the WordPress Font Library uses. If that folder is not
	 * writable, the plugin's copy is used: a font is no reason to stop.
	 *
	 * @param Starter_Site $site     Package.
	 * @param string       $relative Package-relative path.
	 * @param bool         $copy     False to only look up the address, without copying.
	 * @return string Font URL.
	 */
	private function install_font( Starter_Site $site, string $relative, bool $copy = true ): string {
		$source = $site->resolve_path( $relative );
		$dir    = wp_font_dir();

		if ( null === $source || ! empty( $dir['error'] ) ) {
			return $site->asset_url( $relative );
		}

		$name   = 'msh-' . sanitize_file_name( basename( $source ) );
		$target = trailingslashit( $dir['path'] ) . $name;

		if ( ! file_exists( $target ) || filesize( $target ) !== filesize( $source ) ) {
			if ( ! $copy || ! wp_is_writable( $dir['path'] ) || ! copy( $source, $target ) ) {
				return $site->asset_url( $relative );
			}
		}

		return trailingslashit( $dir['url'] ) . $name;
	}

	/**
	 * Create or update a template (part) customization for the theme.
	 *
	 * @param string               $type     wp_template or wp_template_part.
	 * @param string               $slug     Slug.
	 * @param string               $title    Title.
	 * @param string               $content  Block markup.
	 * @param string               $theme    Theme stylesheet.
	 * @param array<string, mixed> $snapshot Snapshot, by reference.
	 * @return int|\WP_Error Post id.
	 */
	private function save_template( string $type, string $slug, string $title, string $content, string $theme, array &$snapshot ) {
		$existing = self::find_template( $type, $slug, $theme );

		if ( $existing ) {
			$id = wp_update_post(
				[
					'ID'           => $existing->ID,
					'post_content' => wp_slash( $content ),
					'post_status'  => 'publish',
				],
				true
			);
		} else {
			$id = wp_insert_post(
				[
					'post_type'    => $type,
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $title,
					'post_content' => wp_slash( $content ),
				],
				true
			);

			if ( ! is_wp_error( $id ) ) {
				$snapshot['created']['templates'][] = (int) $id;
			}
		}

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		// Set directly: tax_input is silently skipped without assign_terms.
		wp_set_post_terms( $id, [ $theme ], 'wp_theme' );
		if ( 'wp_template_part' === $type ) {
			wp_set_post_terms( $id, [ in_array( $slug, [ 'header', 'footer' ], true ) ? $slug : 'uncategorized' ], 'wp_template_part_area' );
		}

		$snapshot['shared_hashes'][ ( 'wp_template_part' === $type ? 'part:' : 'template:' ) . $slug ] = md5( get_post( $id )->post_content );

		return (int) $id;
	}

	/**
	 * Save a page's content and nothing else.
	 *
	 * @param int    $page_id Page id.
	 * @param string $content Block markup.
	 * @return int|\WP_Error
	 */
	private function save_page( int $page_id, string $content ) {
		return wp_update_post(
			[
				'ID'            => $page_id,
				'post_content'  => wp_slash( $content ),
				// Leaves the assigned template as it is. Without this, core
				// refuses the save when that template no longer exists.
				'page_template' => '',
			],
			true
		);
	}

	/**
	 * Save a page's title and nothing else.
	 *
	 * @param int    $page_id Page id.
	 * @param string $title   Title.
	 * @return int|\WP_Error
	 */
	private function save_title( int $page_id, string $title ) {
		return wp_update_post(
			[
				'ID'            => $page_id,
				'post_title'    => wp_slash( $title ),
				'page_template' => '',
			],
			true
		);
	}

	/**
	 * A theme's stored customization of a template or part.
	 *
	 * @param string $type  wp_template or wp_template_part.
	 * @param string $slug  Slug.
	 * @param string $theme Theme stylesheet.
	 * @return \WP_Post|null
	 */
	private static function find_template( string $type, string $slug, string $theme ): ?\WP_Post {
		$posts = get_posts(
			[
				'post_type'        => $type,
				'post_status'      => [ 'publish', 'draft', 'auto-draft' ],
				'name'             => $slug,
				'posts_per_page'   => 1,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- One lookup, by the same taxonomy core uses for this.
				'tax_query'        => [
					[
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $theme,
					],
				],
			]
		);

		return $posts[0] ?? null;
	}

	/**
	 * Record everything Apply might change, before it changes anything.
	 *
	 * @param Starter_Site         $site    Package.
	 * @param array<string, mixed> $build   Resolved build.
	 * @param int                  $user_id User id.
	 * @return array<string, mixed>
	 */
	private function capture( Starter_Site $site, array $build, int $user_id ): array {
		$theme = get_stylesheet();

		$options = [];
		foreach ( self::OPTIONS as $option ) {
			$options[ $option ] = get_option( $option );
		}

		$templates = [];
		$by_type = [
			'wp_template_part' => array_keys( $build['parts'] ),
			'wp_template'      => array_keys( $build['templates'] ),
		];
		foreach ( $by_type as $type => $slugs ) {
			foreach ( $slugs as $slug ) {
				$post = self::find_template( $type, (string) $slug, $theme );
				if ( $post ) {
					$templates[] = [
						'id'      => (int) $post->ID,
						'type'    => $type,
						'slug'    => (string) $slug,
						'content' => $post->post_content,
						'status'  => $post->post_status,
					];
				}
			}
		}

		$styles = \WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );

		return [
			'id'         => wp_generate_uuid4(),
			'status'     => 'applying',
			'created_at' => time(),
			'user_id'    => $user_id,
			'starter'    => [
				'slug'    => $site->get_slug(),
				'name'    => $site->get_name(),
				'version' => (string) ( $site->get_manifest()['version'] ?? '' ),
			],
			'theme'      => $theme,
			'plugin'     => MYSITEHAND_VERSION,
			'kind'       => 'new',
			'based_on'   => '',
			'pages'      => [],
			'retired'    => [],
			'replaced'   => [],
			'options'    => $options,
			'templates'  => $templates,
			'styles'     => [
				'existed' => ! empty( $styles['ID'] ),
				'id'      => (int) ( $styles['ID'] ?? 0 ),
				'content' => (string) ( $styles['post_content'] ?? '' ),
			],
			'navigation' => $this->header_navigation_ref( $theme ),
			'created'    => [
				'pages'      => [],
				'media'      => [],
				'navigation' => [],
				'templates'  => [],
				'styles'     => [],
			],
			'updated'    => [
				'pages'      => [],
				'titles'     => [],
				'navigation' => [],
			],
		];
	}

	/**
	 * The wp_navigation post the current header uses, for the record.
	 *
	 * Apply never edits it (it creates a new menu), so restoring the header
	 * restores the reference.
	 *
	 * @param string $theme Theme stylesheet.
	 * @return int
	 */
	private function header_navigation_ref( string $theme ): int {
		$template = get_block_template( $theme . '//header', 'wp_template_part' );
		if ( $template && preg_match( '/<!-- wp:navigation \{[^}]*"ref":(\d+)/', (string) $template->content, $match ) ) {
			return (int) $match[1];
		}
		return 0;
	}

	/**
	 * Snapshot list for the UI, newest first.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_snapshots(): array {
		return array_map( [ $this, 'summarize' ], $this->all() );
	}

	/**
	 * Undo an apply. Newer applies are undone first, newest to oldest, so
	 * the site is never left half way between builds.
	 *
	 * @param string $id Snapshot id.
	 * @return array<string, mixed>|\WP_Error Result with the undone snapshot summaries.
	 */
	public function restore( string $id ) {
		$all   = $this->all();
		$index = null;

		foreach ( $all as $i => $snapshot ) {
			if ( $snapshot['id'] === $id ) {
				$index = $i;
				break;
			}
		}

		if ( null === $index ) {
			return new \WP_Error( 'mysitehand_unknown_snapshot', __( 'That snapshot no longer exists. Only the last five are kept.', 'my-site-hand' ), [ 'status' => 404 ] );
		}

		if ( 'applied' !== $all[ $index ]['status'] ) {
			return new \WP_Error( 'mysitehand_already_undone', __( 'This build has already been undone.', 'my-site-hand' ), [ 'status' => 409 ] );
		}

		$undone = [];
		$errors = [];

		for ( $i = 0; $i <= $index; $i++ ) {
			if ( 'applied' !== $all[ $i ]['status'] ) {
				continue;
			}

			$errors             = array_merge( $errors, $this->restore_one( $all[ $i ] ) );
			$all[ $i ]['status'] = 'undone';
			$all[ $i ]['undone_at'] = time();
			$undone[]           = $this->summarize( $all[ $i ] );
		}

		update_option( self::OPTION, $all, false );
		$this->clean_caches();

		return [
			'undone' => $undone,
			'errors' => $errors,
		];
	}

	/**
	 * Put one snapshot back. Best effort: carries on past a failed step and
	 * returns the messages.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return array<int, string> Error messages.
	 */
	private function restore_one( array $snapshot ): array {
		$errors = [];

		foreach ( (array) $snapshot['options'] as $option => $value ) {
			self::put_option( (string) $option, $value );
		}

		foreach ( (array) $snapshot['templates'] as $template ) {
			$result = wp_update_post(
				[
					'ID'           => (int) $template['id'],
					'post_content' => wp_slash( (string) $template['content'] ),
					'post_status'  => (string) $template['status'],
				],
				true
			);
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}

		// Pages an update changed get their earlier content back. Edits made
		// since then stay in each page's revisions.
		foreach ( (array) ( $snapshot['updated']['pages'] ?? [] ) as $post_id => $content ) {
			if ( ! get_post( (int) $post_id ) ) {
				continue;
			}
			$result = $this->save_page( (int) $post_id, (string) $content );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}
		foreach ( (array) ( $snapshot['updated']['titles'] ?? [] ) as $post_id => $title ) {
			$result = get_post( (int) $post_id ) ? $this->save_title( (int) $post_id, (string) $title ) : 0;
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}
		foreach ( (array) ( $snapshot['updated']['navigation'] ?? [] ) as $post_id => $content ) {
			if ( ! get_post( (int) $post_id ) ) {
				continue;
			}
			$result = wp_update_post(
				[
					'ID'           => (int) $post_id,
					'post_content' => wp_slash( (string) $content ),
				],
				true
			);
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}

		if ( empty( $snapshot['styles']['skip'] ) && $snapshot['styles']['existed'] && $snapshot['styles']['id'] ) {
			$result = wp_update_post(
				[
					'ID'           => (int) $snapshot['styles']['id'],
					'post_content' => wp_slash( (string) $snapshot['styles']['content'] ),
				],
				true
			);
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			}
		}

		// Everything Apply created goes to the trash, never further.
		foreach ( [ 'pages', 'navigation', 'templates', 'styles', 'media' ] as $kind ) {
			foreach ( (array) ( $snapshot['created'][ $kind ] ?? [] ) as $post_id ) {
				$post = get_post( (int) $post_id );
				if ( $post && 'trash' !== $post->post_status && ! wp_trash_post( (int) $post_id ) ) {
					/* translators: %d: post id */
					$errors[] = sprintf( __( 'Could not move item %d to the trash.', 'my-site-hand' ), (int) $post_id );
				}
			}
		}

		// Pages that were taken out come back with their old status and web
		// addresses. So do the ones earlier versions of this plugin replaced
		// instead of updating them.
		add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
		foreach ( [ 'pages', 'navigation' ] as $kind ) {
			foreach ( (array) ( $snapshot['replaced'][ $kind ] ?? [] ) as $post_id ) {
				$post = get_post( (int) $post_id );
				if ( $post && 'trash' === $post->post_status && ! wp_untrash_post( (int) $post_id ) ) {
					/* translators: %d: post id */
					$errors[] = sprintf( __( 'Could not restore item %d from the trash.', 'my-site-hand' ), (int) $post_id );
				}
			}
		}
		remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );

		return $errors;
	}

	/**
	 * The build that is live now: the newest applied snapshot, as long as
	 * its pages have not all been removed since.
	 *
	 * @return array<string, mixed>|null
	 */
	public function live(): ?array {
		foreach ( $this->all() as $snapshot ) {
			if ( 'applied' === $snapshot['status'] ) {
				return $this->live_page_ids( $snapshot ) ? $snapshot : null;
			}
		}
		return null;
	}

	/**
	 * The live build for the UI and MCP clients.
	 *
	 * @return array<string, mixed>|null
	 */
	public function live_summary(): ?array {
		$live = $this->live();
		if ( null === $live ) {
			return null;
		}

		return $this->summarize( $live ) + [
			'slug'      => (string) $live['starter']['slug'],
			'has_edits' => ! empty( $live['state'] ),
			// False when it was made from a starter site the plugin no longer has.
			'can_edit'  => ! is_wp_error( $this->builder->get_site( (string) $live['starter']['slug'] ) ),
		];
	}

	/**
	 * Stage the live build again, with the edits it was applied with, so
	 * the user can keep customizing it. Applying that draft updates the
	 * live build's pages instead of adding a second set.
	 *
	 * @param int $user_id User id.
	 * @return array{staged: array<string, mixed>, has_edits: bool, edited: array<int, string>}|\WP_Error
	 */
	public function customize_live( int $user_id ) {
		$live = $this->live();
		if ( null === $live ) {
			return new \WP_Error( 'mysitehand_nothing_live', __( 'No starter site is live on your site right now.', 'my-site-hand' ), [ 'status' => 404 ] );
		}

		// Builds applied before this version did not keep their edits;
		// those start again from the starter site's own text.
		$state             = is_array( $live['state'] ?? null ) ? $live['state'] : [];
		$state['based_on'] = (string) $live['id'];

		$staged = $this->builder->stage_state( $user_id, (string) $live['starter']['slug'], $state );
		if ( is_wp_error( $staged ) ) {
			return $staged;
		}

		// The draft holds the builder's own version. Say which pages look
		// different on the site because they were edited in WordPress.
		$edited = [];
		$site   = $this->builder->get_site( (string) $live['starter']['slug'] );
		if ( ! is_wp_error( $site ) ) {
			foreach ( $this->changes( $site, Site_Build::normalize( $site, $state ), $live )['items'] as $item ) {
				if ( $item['edited'] ) {
					$edited[] = $item['title'];
				}
			}
		}

		return [
			'staged'    => $staged,
			'has_edits' => ! empty( $live['state'] ),
			'edited'    => $edited,
		];
	}

	/**
	 * The live build a staged state continues.
	 *
	 * A draft opened from an earlier version still updates the live site: a
	 * second set of pages is never what was meant. changes() then asks before
	 * anything newer is overwritten.
	 *
	 * @param array<string, mixed> $state Staged state.
	 * @return array<string, mixed>|null
	 */
	private function replaces( array $state ): ?array {
		$live = $this->live();
		if ( null === $live || '' === (string) ( $state['based_on'] ?? '' ) ) {
			return null;
		}
		return ( $state['slug'] ?? '' ) === $live['starter']['slug'] ? $live : null;
	}

	/**
	 * Compare a draft with the live build, one page or shared piece at a time.
	 *
	 * Reads only. "Changed" means changed in the draft since the site was last
	 * put live, never "different from the site": what was edited in WordPress
	 * and left alone in the draft is not touched.
	 *
	 * @param Starter_Site         $site    Package.
	 * @param array<string, mixed> $state   Draft state, normalized.
	 * @param array<string, mixed> $replace Live snapshot.
	 * @return array{items: array<string, array<string, mixed>>, options: array<int, string>, markup: string, needs_menu: bool}
	 */
	private function changes( Starter_Site $site, array $state, array $replace ): array {
		$theme      = get_stylesheet();
		$same_theme = (string) $replace['theme'] === $theme;
		$menu       = $this->navigation_id( $replace );
		$pages      = $this->page_map( $replace, $site );
		$page_urls  = [];
		foreach ( $pages as $slug => $page_id ) {
			$post = get_post( $page_id );
			if ( $post && 'trash' !== $post->post_status ) {
				$page_urls[ $slug ] = (string) get_permalink( $post );
			}
		}

		$build = fn( array $of ): array => Site_Build::resolve(
			$site,
			$of,
			[
				'page_urls' => $page_urls,
				'images'    => $this->kept_images( $replace, $of ),
				'nav_mode'  => 'ref',
				'nav_ref'   => $menu,
				'font_url'  => fn( string $file ): string => $this->install_font( $site, $file, false ),
			]
		);

		$new = $build( $state );
		// Builds applied before edits were kept have no state to compare with.
		$old = is_array( $replace['state'] ?? null ) ? $build( Site_Build::normalize( $site, $replace['state'] ) ) : null;

		// A plugin update can bring better markup and styles. What nobody
		// edited follows it, so the live site matches the preview.
		$upgraded = ( $replace['plugin'] ?? '' ) !== MYSITEHAND_VERSION || $replace['starter']['version'] !== $new['version'];
		$stale    = (string) $state['based_on'] !== (string) $replace['id'];
		$applied  = (int) ( $replace['applied_at'] ?? $replace['created_at'] );

		$compare = static function ( array $item, ?\WP_Post $post, string $new, ?string $old, ?string $hash ) use ( $upgraded, $stale, $applied ): array {
			$changed = null === $old || $new !== $old;
			$current = $post ? $post->post_content : null;

			if ( null === $current || $current === $old || $current === $new ) {
				$edited = false;
			} elseif ( null === $hash ) {
				$edited = (int) get_post_modified_time( 'U', true, $post ) > $applied + MINUTE_IN_SECONDS;
			} else {
				$edited = md5( $current ) !== $hash;
			}

			$write = $current !== $new && ( $changed || ( $upgraded && ! $edited && null !== $current ) );

			return $item + [
				'edited'   => $edited,
				'write'    => $write,
				'conflict' => $write && null !== $current && ( $edited || ( $stale && $changed ) ),
				'missing'  => null === $current,
				'markup'   => $new,
			];
		};

		$items       = [];
		$old_content = $old ? array_column( $old['pages'], 'content', 'slug' ) : [];
		$old_titles  = $old ? array_column( $old['pages'], 'title', 'slug' ) : [];
		foreach ( $new['pages'] as $page ) {
			$page_id = (int) ( $pages[ $page['slug'] ] ?? 0 );
			$post    = $page_id ? get_post( $page_id ) : null;
			$post    = $post && 'trash' !== $post->post_status ? $post : null;

			$items[ 'page:' . $page['slug'] ] = $compare(
				[
					'kind'  => 'page',
					'title' => $post ? wp_strip_all_tags( get_the_title( $post ) ) : $page['title'],
				],
				$post,
				$page['content'],
				// A page this site never had is new.
				$page_id ? ( $old_content[ $page['slug'] ] ?? null ) : null,
				$replace['page_hashes'][ $page_id ] ?? null
			);

			// A new name. The web address stays as it is.
			$was = $old_titles[ $page['slug'] ] ?? $page['title'];
			if ( $post && $was !== $page['title'] && $post->post_title !== $page['title'] ) {
				$item              = &$items[ 'page:' . $page['slug'] ];
				$item['content']   = $item['write'];
				$item['retitle']   = $page['title'];
				$item['write']     = true;
				$item['conflict']  = $item['conflict'] || $stale || html_entity_decode( $post->post_title ) !== html_entity_decode( $was );
				unset( $item );
			}
		}

		// Pages the draft no longer has.
		$kept = array_column( $new['pages'], 'slug' );
		foreach ( $pages as $slug => $page_id ) {
			$post = get_post( $page_id );
			if ( in_array( (string) $slug, $kept, true ) || ! $post || 'trash' === $post->post_status ) {
				continue;
			}
			// Taken out before, and kept on the site when asked.
			if ( $old && ! isset( $old_titles[ $slug ] ) ) {
				continue;
			}
			$hash   = $replace['page_hashes'][ $page_id ] ?? null;
			$edited = null === $hash
				? (int) get_post_modified_time( 'U', true, $post ) > $applied + MINUTE_IN_SECONDS
				: md5( $post->post_content ) !== $hash;

			$items[ 'page:' . $slug ] = [
				'kind'     => 'page',
				'title'    => wp_strip_all_tags( get_the_title( $post ) ),
				'gone'     => true,
				'edited'   => $edited,
				'write'    => true,
				'conflict' => $edited || $stale,
				'missing'  => false,
				'markup'   => '',
			];
		}

		$names  = [
			'header' => __( 'Header', 'my-site-hand' ),
			'footer' => __( 'Footer', 'my-site-hand' ),
		];
		$shared = [];
		foreach ( $new['parts'] as $slug => $content ) {
			$shared[ 'part:' . $slug ] = [ 'wp_template_part', $names[ $slug ] ?? ucfirst( (string) $slug ), (string) $content, $old['parts'][ $slug ] ?? null ];
		}
		foreach ( $new['templates'] as $slug => $template ) {
			$shared[ 'template:' . $slug ] = [ 'wp_template', (string) $template['title'], (string) $template['content'], $old['templates'][ $slug ]['content'] ?? null ];
		}
		foreach ( $shared as $key => list( $type, $title, $content, $before ) ) {
			$slug = substr( $key, strpos( $key, ':' ) + 1 );
			$item = $compare(
				[
					'kind'  => 'shared',
					'title' => $title,
				],
				self::find_template( $type, $slug, $theme ),
				$content,
				$before,
				$replace['shared_hashes'][ $key ] ?? null
			);

			// The pages are assigned to this template, so it has to exist.
			if ( ! $same_theme || ( $item['missing'] && 'wp_template' === $type ) ) {
				$item = [ 'write' => true, 'conflict' => false, 'edited' => false ] + $item;
			}
			$items[ $key ] = $item;
		}

		// The menu keeps whatever was added to it in WordPress, unless the
		// draft has another one.
		$nav = $menu ? get_post( $menu ) : null;
		$nav = $nav && 'trash' !== $nav->post_status ? $nav : null;
		$ids = array_intersect_key( $pages, $page_urls );
		$old_menu = $old ? $this->menu_markup( $site, Site_Build::normalize( $site, $replace['state'] ), $ids, true ) : null;
		$new_menu = $this->menu_markup( $site, $state, $ids, true );
		if ( null !== $old_menu && $old_menu !== $new_menu ) {
			$items['menu'] = $compare(
				[
					'kind'  => 'shared',
					'title' => __( 'Menu', 'my-site-hand' ),
				],
				$nav,
				$new_menu,
				$old_menu,
				$replace['shared_hashes']['menu'] ?? null
			);
			// Nothing in the menu's own markup needs a picture.
			$items['menu']['markup'] = '';
			if ( ! $nav && isset( $items['part:header'] ) ) {
				// A new menu, so the header has to point at it.
				$items['part:header']['write'] = true;
			}
		}

		// Global styles are JSON: compare what they say, not how it is spelled.
		$record = \WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( wp_get_theme() );
		$post   = empty( $record['ID'] ) ? null : get_post( (int) $record['ID'] );
		$spell  = static fn( $value ): string => (string) wp_json_encode( is_string( $value ) ? json_decode( $value, true ) : json_decode( (string) wp_json_encode( $value ), true ) );
		$hash   = $replace['shared_hashes']['styles'] ?? null;
		if ( $post ) {
			$raw                = $post->post_content;
			$post               = clone $post;
			$post->post_content = $spell( $raw );
			if ( null !== $hash && md5( $raw ) === $hash ) {
				$hash = md5( $post->post_content );
			}
		}
		$items['styles'] = $compare(
			[
				'kind'  => 'shared',
				'title' => __( 'Colours and fonts', 'my-site-hand' ),
			],
			$post,
			$spell( $new['styles'] ),
			$old ? $spell( $old['styles'] ) : null,
			$hash
		);
		if ( ! $same_theme ) {
			$items['styles'] = [ 'write' => true, 'conflict' => false, 'edited' => false ] + $items['styles'];
		}

		$options = [];
		foreach ( [ 'blogname', 'blogdescription' ] as $option ) {
			if ( ( null === $old || $new['settings'][ $option ] !== $old['settings'][ $option ] ) && get_option( $option ) !== $new['settings'][ $option ] ) {
				$options[] = $option;
			}
		}
		$logo = $new['settings']['site_logo'];
		if ( ( null === $old ? 0 !== $logo : $logo !== $old['settings']['site_logo'] ) && (int) get_option( 'site_logo' ) !== $logo ) {
			$options[] = 'site_logo';
		}

		return $this->weigh(
			[
				'items'   => $items,
				'options' => $options,
				'menu'    => $menu,
			]
		);
	}

	/**
	 * Work out what the items to write need: pictures and the menu.
	 *
	 * @param array<string, mixed> $changes Changes.
	 * @return array<string, mixed>
	 */
	private function weigh( array $changes ): array {
		$changes['markup'] = '';
		foreach ( $changes['items'] as $item ) {
			$changes['markup'] .= $item['write'] ? $item['markup'] . "\n" : '';
		}
		$changes['needs_menu'] = (bool) preg_match( '/<!-- wp:navigation \{[^\n]*?"ref":' . (int) $changes['menu'] . '\b/', $changes['markup'] );

		return $changes;
	}

	/**
	 * Settle what was changed both in the draft and in WordPress.
	 *
	 * @param array<string, mixed>  $changes Changes.
	 * @param array<string, string> $choices Key => 'keep' or 'replace'.
	 * @return array<string, mixed>|\WP_Error Changes, or an error when a choice is missing.
	 */
	private function choose( array $changes, array $choices ) {
		$open  = [];
		$write = (bool) $changes['options'];

		foreach ( $changes['items'] as $key => $item ) {
			$write = $write || $item['write'];
			if ( ! $item['conflict'] ) {
				continue;
			}
			$choice = $choices[ $key ] ?? '';
			if ( 'keep' === $choice ) {
				$changes['items'][ $key ]['write'] = false;
			} elseif ( 'replace' !== $choice ) {
				$open[ $key ] = $item['title'];
			}
		}

		if ( ! $write ) {
			return new \WP_Error( 'mysitehand_no_changes', __( 'There is nothing new to put live. Your site already has everything in this draft.', 'my-site-hand' ), [ 'status' => 409 ] );
		}

		if ( $open ) {
			$list = [];
			foreach ( $open as $key => $title ) {
				$list[] = $title . ' (' . $key . ')';
			}
			return new \WP_Error(
				'mysitehand_conflicts',
				sprintf(
					/* translators: %s: list of pages or parts of the site */
					__( 'These were also changed on your site: %s. Choose which version to keep, then update again.', 'my-site-hand' ),
					implode( ', ', $list )
				),
				[
					'status'    => 409,
					'conflicts' => $open,
				]
			);
		}

		if ( ! $changes['options'] && ! array_filter( array_column( $changes['items'], 'write' ) ) ) {
			return new \WP_Error( 'mysitehand_kept', __( 'You kept the version on your site, so nothing was updated. Your draft is still here.', 'my-site-hand' ), [ 'status' => 409 ] );
		}

		return $this->weigh( $changes );
	}

	/**
	 * What an update changes, for the confirmation dialog.
	 *
	 * @param array<string, mixed> $changes Changes.
	 * @return array<string, mixed>
	 */
	private function describe( array $changes ): array {
		$out = [
			'updated'   => [],
			'added'     => [],
			'shared'    => [],
			'conflicts' => [],
			'removed'   => [],
			'untouched' => 0,
			'options'   => $changes['options'],
			'nothing'   => ! $changes['options'],
		];

		foreach ( $changes['items'] as $key => $item ) {
			if ( ! $item['write'] ) {
				$out['untouched'] += 'page' === $item['kind'] && ! $item['missing'] ? 1 : 0;
				continue;
			}
			$out['nothing'] = false;
			if ( $item['conflict'] ) {
				$out['conflicts'][] = [
					'key'   => $key,
					'title' => $item['title'],
					'gone'  => ! empty( $item['gone'] ),
				];
			} elseif ( 'page' !== $item['kind'] ) {
				$out['shared'][] = $item['title'];
			} elseif ( ! empty( $item['gone'] ) ) {
				$out['removed'][] = $item['title'];
			} else {
				$out[ $item['missing'] ? 'added' : 'updated' ][] = $item['title'];
			}
		}

		return $out;
	}

	/**
	 * Start an update's snapshot from the live one, and keep in it only what
	 * this update will change: Undo then leaves everything else alone.
	 *
	 * @param array<string, mixed> $snapshot New snapshot.
	 * @param array<string, mixed> $replace  Live snapshot.
	 * @param array<string, mixed> $changes  Changes.
	 * @return array<string, mixed>
	 */
	private function carry_over( array $snapshot, array $replace, array $changes ): array {
		$items = $changes['items'];
		$site  = $this->builder->get_site( (string) $replace['starter']['slug'] );

		$snapshot['kind']          = 'update';
		$snapshot['based_on']      = (string) $replace['id'];
		$snapshot['pages']         = is_wp_error( $site ) ? [] : $this->page_map( $replace, $site );
		$snapshot['page_hashes']   = (array) ( $replace['page_hashes'] ?? [] );
		$snapshot['shared_hashes'] = (array) ( $replace['shared_hashes'] ?? [] );
		$snapshot['images']        = (array) ( $replace['images'] ?? [] );
		$snapshot['retired']       = (array) ( $replace['retired'] ?? [] );
		$snapshot['changed']       = array_values(
			array_map(
				/* translators: %s: page title */
				static fn( $item ) => empty( $item['gone'] ) ? ( $item['retitle'] ?? $item['title'] ) : sprintf( __( '%s (removed)', 'my-site-hand' ), $item['title'] ),
				array_filter( $items, static fn( $item ) => $item['write'] )
			)
		);

		$snapshot['templates'] = array_values(
			array_filter(
				$snapshot['templates'],
				static fn( $template ) => ! empty( $items[ ( 'wp_template_part' === $template['type'] ? 'part:' : 'template:' ) . $template['slug'] ]['write'] )
			)
		);
		if ( ! $items['styles']['write'] ) {
			$snapshot['styles']['skip'] = true;
		}

		$options = $changes['options'];
		// WordPress forgets a front page or blog page that goes to the trash.
		if ( array_filter( $items, static fn( $item ) => ! empty( $item['gone'] ) && $item['write'] ) ) {
			$options = array_merge( $options, [ 'show_on_front', 'page_on_front', 'page_for_posts' ] );
		}
		foreach ( is_wp_error( $site ) ? [] : $site->get_pages() as $page ) {
			$item = $items[ 'page:' . $page['slug'] ] ?? [];
			if ( ! empty( $page['is_front_page'] ) && ! empty( $item['write'] ) && $item['missing'] ) {
				$options = array_merge( $options, [ 'show_on_front', 'page_on_front', 'page_for_posts' ] );
			}
		}
		$snapshot['options'] = array_intersect_key( $snapshot['options'], array_flip( $options ) );

		return $snapshot;
	}

	/**
	 * Point a menu's links at pages that had to be made again.
	 *
	 * @param string          $content Menu content.
	 * @param array<int, int> $moved   Old page id => new page id.
	 * @return string
	 */
	private function move_links( string $content, array $moved ): string {
		$blocks = parse_blocks( $content );
		$found  = false;

		$walk = static function ( array &$blocks ) use ( &$walk, &$found, $moved ): void {
			foreach ( $blocks as &$block ) {
				$id = (int) ( $block['attrs']['id'] ?? 0 );
				if ( isset( $moved[ $id ] ) && 'page' === ( $block['attrs']['type'] ?? 'page' ) ) {
					$block['attrs']['id']  = $moved[ $id ];
					$block['attrs']['url'] = (string) get_permalink( $moved[ $id ] );
					$found                 = true;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$walk( $block['innerBlocks'] );
				}
			}
		};
		$walk( $blocks );

		return $found ? serialize_blocks( $blocks ) : $content;
	}

	/**
	 * Bundled pictures the live build already has in the media library,
	 * except where a state shows the user's own picture.
	 *
	 * @param array<string, mixed> $replace Live snapshot.
	 * @param array<string, mixed> $state   State.
	 * @return array<string, int> Slot id => attachment id.
	 */
	private function kept_images( array $replace, array $state ): array {
		$images = [];
		foreach ( (array) ( $replace['images'] ?? [] ) as $slot => $image_id ) {
			$post = get_post( (int) $image_id );
			if ( ! isset( $state['values'][ $slot ] ) && $post && 'attachment' === $post->post_type && 'trash' !== $post->post_status ) {
				$images[ (string) $slot ] = (int) $image_id;
			}
		}
		return $images;
	}

	/**
	 * The menu a build made or kept.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return int
	 */
	private function navigation_id( array $snapshot ): int {
		return (int) ( $snapshot['menu'] ?? $snapshot['created']['navigation'][0] ?? 0 );
	}

	/**
	 * Page ids of a build: the ones it made and the ones it kept.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return array<int, int>
	 */
	private function page_ids( array $snapshot ): array {
		return array_values( array_map( 'intval', ! empty( $snapshot['pages'] ) ? $snapshot['pages'] : (array) ( $snapshot['created']['pages'] ?? [] ) ) );
	}

	/**
	 * Which starter page each page id is.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @param Starter_Site         $site     Package.
	 * @return array<string, int> Starter page slug => page id.
	 */
	private function page_map( array $snapshot, Starter_Site $site ): array {
		if ( ! empty( $snapshot['pages'] ) ) {
			return array_map( 'intval', $snapshot['pages'] );
		}

		// Older snapshots kept only the ids, in the order of the package.
		$ids   = $this->page_ids( $snapshot );
		$slugs = array_column( $site->get_pages(), 'slug' );
		if ( count( $ids ) === count( $slugs ) ) {
			return array_combine( $slugs, $ids );
		}

		$map = [];
		foreach ( $ids as $page_id ) {
			$post = get_post( $page_id );
			$name = $post ? (string) preg_replace( '/__trashed$/', '', $post->post_name ) : '';
			foreach ( [ $name, (string) preg_replace( '/-\d+$/', '', $name ) ] as $slug ) {
				if ( in_array( $slug, $slugs, true ) && ! isset( $map[ $slug ] ) ) {
					$map[ $slug ] = $page_id;
					break;
				}
			}
		}
		return $map;
	}

	/**
	 * Pages of the live build that are still on the site, for edit links.
	 *
	 * @return array<int, string> Page id => starter page slug.
	 */
	public function editable_pages(): array {
		$live = $this->live();
		$site = $live ? $this->builder->get_site( (string) $live['starter']['slug'] ) : null;
		if ( ! $site instanceof Starter_Site ) {
			return [];
		}
		return array_flip( $this->page_map( $live, $site ) );
	}

	/**
	 * Pages of a build that are still on the site.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return array<int, int>
	 */
	private function live_page_ids( array $snapshot ): array {
		$ids = [];
		foreach ( $this->page_ids( $snapshot ) as $page_id ) {
			$post = get_post( $page_id );
			if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
				$ids[] = $page_id;
			}
		}
		return $ids;
	}

	/**
	 * Add a snapshot to the front of the list, keeping KEEP.
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return void
	 */
	private function store( array $snapshot ): void {
		$all = $this->all();
		array_unshift( $all, $snapshot );

		while ( count( $all ) > self::KEEP ) {
			// One that was undone has nothing left to undo.
			$undone = array_keys( array_filter( $all, static fn( $one ) => 'applied' !== $one['status'] ) );
			if ( $undone ) {
				array_splice( $all, (int) end( $undone ), 1 );
				continue;
			}

			$first = array_pop( $all );
			$next  = array_key_last( $all );
			if ( ( $all[ $next ]['based_on'] ?? '' ) !== $first['id'] || $all[ $next ]['theme'] !== $first['theme'] ) {
				continue;
			}

			// The oldest two become one, so many small updates never push out
			// the way back to the site as it was before My Site Hand.
			$merged_id    = $all[ $next ]['id'];
			$all[ $next ] = self::merge( $first, $all[ $next ] );
			if ( $next > 0 && ( $all[ $next - 1 ]['based_on'] ?? '' ) === $merged_id ) {
				$all[ $next - 1 ]['based_on'] = $first['id'];
			}
		}

		update_option( self::OPTION, $all, false );
	}

	/**
	 * One snapshot for a build and the update that followed it: the site as
	 * the update left it, with the way back to before the build.
	 *
	 * @param array<string, mixed> $first  Earlier snapshot.
	 * @param array<string, mixed> $second The update made on top of it.
	 * @return array<string, mixed>
	 */
	private static function merge( array $first, array $second ): array {
		$out = $second;
		foreach ( [ 'id', 'created_at', 'user_id', 'navigation' ] as $key ) {
			$out[ $key ] = $first[ $key ];
		}
		$out['kind']     = $first['kind'] ?? 'new';
		$out['based_on'] = $first['based_on'] ?? '';
		$out['changed']  = array_values( array_unique( array_merge( (array) ( $first['changed'] ?? [] ), (array) ( $second['changed'] ?? [] ) ) ) );
		$out['options']  = (array) $first['options'] + (array) $second['options'];
		foreach ( [ 'pages', 'navigation' ] as $kind ) {
			// A page the first one made and the second took out was not there
			// before either of them.
			$out['replaced'][ $kind ] = array_values(
				array_diff(
					array_unique( array_merge( (array) ( $first['replaced'][ $kind ] ?? [] ), (array) ( $second['replaced'][ $kind ] ?? [] ) ) ),
					(array) ( $first['created'][ $kind ] ?? [] )
				)
			);
		}

		foreach ( $first['created'] as $kind => $ids ) {
			$out['created'][ $kind ] = array_values( array_unique( array_merge( $ids, (array) ( $second['created'][ $kind ] ?? [] ) ) ) );
		}

		// What the first one made goes to the trash on undo, so its earlier
		// content is of no use.
		$known            = array_merge( array_column( $first['templates'], 'id' ), $first['created']['templates'] );
		$out['templates'] = array_merge(
			$first['templates'],
			array_filter( $second['templates'], static fn( $template ) => ! in_array( $template['id'], $known, true ) )
		);
		$out['styles']    = empty( $first['styles']['skip'] ) ? $first['styles'] : $second['styles'];

		foreach ( [ 'pages', 'navigation' ] as $kind ) {
			$before                  = (array) ( $first['updated'][ $kind ] ?? [] ) + (array) ( $second['updated'][ $kind ] ?? [] );
			$out['updated'][ $kind ] = array_diff_key( $before, array_flip( $first['created'][ $kind ] ) );
		}
		$titles                   = (array) ( $first['updated']['titles'] ?? [] ) + (array) ( $second['updated']['titles'] ?? [] );
		$out['updated']['titles'] = array_diff_key( $titles, array_flip( $first['created']['pages'] ) );

		return $out;
	}

	/**
	 * Stored snapshots.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function all(): array {
		$all = get_option( self::OPTION, [] );
		return is_array( $all ) ? array_values( array_filter( $all, 'is_array' ) ) : [];
	}

	/**
	 * Public view of a snapshot (no stored content).
	 *
	 * @param array<string, mixed> $snapshot Snapshot.
	 * @return array<string, mixed>
	 */
	public function summarize( array $snapshot ): array {
		$front = 0;
		$pages = $this->page_ids( $snapshot );
		foreach ( $pages as $page_id ) {
			if ( (int) get_option( 'page_on_front' ) === (int) $page_id ) {
				$front = (int) $page_id;
			}
		}

		return [
			'id'         => (string) $snapshot['id'],
			'status'     => (string) $snapshot['status'],
			'starter'    => (string) $snapshot['starter']['name'],
			'theme'      => (string) $snapshot['theme'],
			'created_at' => gmdate( 'c', (int) $snapshot['created_at'] ),
			'user_id'    => (int) ( $snapshot['user_id'] ?? 0 ),
			'date'       => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $snapshot['created_at'] ),
			'undone_at'  => isset( $snapshot['undone_at'] ) ? gmdate( 'c', (int) $snapshot['undone_at'] ) : null,
			'kind'       => (string) ( $snapshot['kind'] ?? 'new' ),
			'changed'    => array_values( (array) ( $snapshot['changed'] ?? [] ) ),
			'pages'      => count( $pages ),
			'images'     => count( (array) $snapshot['created']['media'] ),
			'front_url'  => $front ? (string) get_permalink( $front ) : '',
		];
	}

	/**
	 * Clear every cache Apply or Undo affects.
	 *
	 * @return void
	 */
	private function clean_caches(): void {
		wp_clean_theme_json_cache();
		\WP_Theme_JSON_Resolver::clean_cached_data();
		if ( function_exists( 'wp_cache_flush_group' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'theme_json' );
		}
	}
}
