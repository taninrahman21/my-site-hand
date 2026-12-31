<?php
/**
 * Site builder service: the operations the admin UI and MCP share.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Site_Builder class.
 *
 * Choosing, customizing and staging never touch anything a visitor can see:
 * they only read the bundled packages and write the user's private staged
 * build. Apply and restore are the only writes to the live site, and they
 * live in Site_Applier.
 */
class Site_Builder {

	/**
	 * Starter sites earlier versions had. Websites made from them stay as
	 * they are; only the visual editor needs the package.
	 *
	 * @var array<int, string>
	 */
	private const RETIRED = [ 'agency', 'clinic', 'coach', 'fitness', 'home-services', 'law', 'portfolio', 'real-estate', 'restaurant', 'salon' ];


	/**
	 * Starter site packages.
	 *
	 * @var Starter_Site_Library
	 */
	private Starter_Site_Library $library;

	/**
	 * Staged build storage.
	 *
	 * @var Staged_Sites
	 */
	private Staged_Sites $staged;

	/**
	 * Constructor.
	 *
	 * @param Starter_Site_Library|null $library Packages.
	 * @param Staged_Sites|null         $staged  Staged build storage.
	 */
	public function __construct( ?Starter_Site_Library $library = null, ?Staged_Sites $staged = null ) {
		$this->library = $library ?? new Starter_Site_Library();
		$this->staged  = $staged ?? new Staged_Sites();
	}

	/**
	 * Package library.
	 *
	 * @return Starter_Site_Library
	 */
	public function library(): Starter_Site_Library {
		return $this->library;
	}

	/**
	 * Staged build storage.
	 *
	 * @return Staged_Sites
	 */
	public function staged(): Staged_Sites {
		return $this->staged;
	}

	/**
	 * Gallery summaries of every starter site.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function list_sites(): array {
		$out = [];

		foreach ( $this->library->get_all() as $site ) {
			$manifest = $site->get_manifest();
			$out[]    = [
				'slug'        => $site->get_slug(),
				'name'        => $site->get_name(),
				'category'    => (string) ( $manifest['category'] ?? '' ),
				'description' => (string) ( $manifest['description'] ?? '' ),
				'version'     => (string) ( $manifest['version'] ?? '' ),
				'pages'       => array_column( $site->get_pages(), 'title' ),
				'screenshots' => $site->get_screenshot_urls(),
				'palettes'    => array_map(
					static fn( $p ) => [
						'id'     => (string) $p['id'],
						'name'   => (string) ( $p['name'] ?? $p['id'] ),
						'colors' => array_intersect_key( (array) $p['colors'], array_flip( [ 'base', 'accent', 'primary', 'contrast' ] ) ),
					],
					$site->get_palettes()
				),
			];
		}

		return $out;
	}

	/**
	 * Everything an editor (human or MCP client) needs about one starter site.
	 *
	 * @param string $slug Starter site slug.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_site_details( string $slug ) {
		$site = $this->get_site( $slug );
		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$summary = array_values( array_filter( $this->list_sites(), static fn( $s ) => $s['slug'] === $site->get_slug() ) )[0];
		$schema  = $site->get_slots_schema();

		return $summary + [
			'page_list'  => array_map(
				static fn( $p ) => [
					'slug'          => $p['slug'],
					'title'         => $p['title'],
					'is_front_page' => $p['is_front_page'],
					'sections'      => array_map(
						static fn( $sec ) => [
							'id'    => $sec['id'],
							'label' => $sec['label'],
						],
						$p['sections']
					),
				],
				$site->get_pages()
			),
			'groups'         => $schema['groups'],
			'slots'          => $this->format_slots( $site, $schema['slots'] ),
			'palettes'       => $site->get_palettes(),
			'font_pairs'     => $this->format_font_pairs( $site ),
			'navigation'     => $site->get_navigation(),
			'section_types'  => $this->section_types(),
			'design_options' => Site_Build::DESIGN_OPTIONS,
			'piece_types'    => Section_Elements::types(),
			'style_options'  => Section_Composer::STYLES,
		];
	}

	/**
	 * Font pairs, with a URL for every bundled font file so the editor can
	 * show each pair in its own fonts.
	 *
	 * @param Starter_Site $site Package.
	 * @return array<int, array<string, mixed>>
	 */
	private function format_font_pairs( Starter_Site $site ): array {
		$pairs = $site->get_font_pairs();
		foreach ( $pairs as &$pair ) {
			foreach ( [ 'heading', 'body' ] as $role ) {
				foreach ( (array) ( $pair[ $role ]['files'] ?? [] ) as $i => $file ) {
					$pair[ $role ]['files'][ $i ]['url'] = $site->asset_url( (string) $file['file'] );
				}
			}
		}
		unset( $pair );
		return $pairs;
	}

	/**
	 * Section types users can add, without their slot definitions.
	 *
	 * @return array<int, array{type: string, label: string, description: string}>
	 */
	public function section_types(): array {
		return array_values(
			array_map(
				static fn( $t ) => [
					'type'        => $t['type'],
					'label'       => $t['label'],
					'description' => $t['description'],
				],
				array_filter( $this->library->get_section_types(), static fn( $t ) => 'map' !== $t['type'] || Section_Elements::available( 'map' ) )
			)
		);
	}

	/**
	 * The editor's view of the user's draft: the site details with the
	 * groups and slots of added sections, and the layout with labels.
	 *
	 * @param int $user_id User id.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_editor_schema( int $user_id ) {
		$staged = $this->staged->get( $user_id );
		if ( null === $staged ) {
			return $this->no_staged_error();
		}

		$details = $this->get_site_details( (string) ( $staged['state']['slug'] ?? '' ) );
		if ( is_wp_error( $details ) ) {
			return $details;
		}

		$site  = $this->library->get( $details['slug'] );
		$state = Site_Build::normalize( $site, $staged['state'] );

		$details['page_list']     = [];
		$details['removed_pages'] = [];
		foreach ( Site_Build::pages( $site, $state, true ) as $page ) {
			$details[ $page['removed'] ? 'removed_pages' : 'page_list' ][] = [
				'slug'          => $page['slug'],
				'title'         => $page['title'],
				'is_front_page' => $page['is_front_page'],
				'added'         => $page['added'],
			];
		}
		$details['menu']        = Site_Build::menu( $site, $state );
		$details['page_starts'] = array_map( static fn( $start ) => array_diff_key( $start, [ 'sections' => 1 ] ), Site_Pages::starts() );
		$details['unused']      = Site_Build::unused_slots( $site, $state );

		$details['groups'] = Site_Build::groups( $site, $state );
		$details['slots']  = $this->format_slots( $site, array_values( Site_Build::slots( $site, $state ) ) );

		$layout = [];
		foreach ( $state['layout'] as $page => $entries ) {
			$layout[ $page ] = [];
			foreach ( $entries as $entry ) {
				$entry['label']    = Site_Build::section_label( $site, (string) $page, $entry );
				$entry['photo']    = str_starts_with( ltrim( Section_Composer::compile( $site, (string) $page, $entry )['markup'] ), '<!-- wp:cover' );
				$layout[ $page ][] = $entry;
			}
		}
		$details['layout'] = $layout;
		$details['live']   = '' !== $state['based_on'] ? $this->live_state( $site ) : null;

		return $details;
	}

	/**
	 * What visitors see now, in the same shape as the draft, so the editor
	 * can list every change before the site is updated.
	 *
	 * @param Starter_Site $site Package of the draft.
	 * @return array{state: array<string, mixed>, images: array<string, mixed>}|null Null when it is not known.
	 */
	private function live_state( Starter_Site $site ): ?array {
		$live = \MySiteHand\Plugin::get_instance()->get_site_applier()->live();
		if ( null === $live || ! is_array( $live['state'] ?? null ) || $site->get_slug() !== (string) $live['starter']['slug'] ) {
			return null;
		}

		$state = Site_Build::normalize( $site, $live['state'] );

		return [
			'state'  => $state,
			'images' => $this->image_previews( $site, $state ),
		];
	}

	/**
	 * Slots as the editor and MCP clients see them.
	 *
	 * @param Starter_Site                     $site  Package.
	 * @param array<int, array<string, mixed>> $slots Slot definitions.
	 * @return array<int, array<string, mixed>>
	 */
	private function format_slots( Starter_Site $site, array $slots ): array {
		$out = [];
		foreach ( $slots as $slot ) {
			$entry = [
				'id'      => (string) $slot['id'],
				'group'   => (string) $slot['group'],
				'type'    => (string) $slot['type'],
				'label'   => (string) ( $slot['label'] ?? $slot['id'] ),
				'default' => 'image' === $slot['type'] && '' !== $slot['default'] ? $site->asset_url( (string) $slot['default'] ) : (string) $slot['default'],
			];
			if ( isset( $slot['max'] ) ) {
				$entry['max'] = (int) $slot['max'];
			}
			if ( ! empty( $slot['hint'] ) ) {
				$entry['hint'] = (string) $slot['hint'];
			}
			$out[] = $entry;
		}

		return $out;
	}

	/**
	 * The user's staged build, summarised for the editor.
	 *
	 * @param int $user_id User id.
	 * @return array<string, mixed>|null
	 */
	public function get_staged( int $user_id ): ?array {
		$staged = $this->staged->get( $user_id );
		if ( null === $staged ) {
			return null;
		}

		$site = $this->library->get( (string) ( $staged['state']['slug'] ?? '' ) );
		if ( null === $site ) {
			return null;
		}

		$state = Site_Build::normalize( $site, $staged['state'] );

		return [
			'slug'     => $site->get_slug(),
			'name'     => $site->get_name(),
			'state'    => $state,
			'colors'   => Site_Build::colors( $site, $state ),
			'images'   => $this->image_previews( $site, $state ),
			'edited'   => count( $state['values'] ),
			'modified' => $staged['modified'],
		];
	}

	/**
	 * Start a staged build from a starter site, replacing any existing one.
	 *
	 * @param int                  $user_id User id.
	 * @param string               $slug    Starter site slug.
	 * @param array<string, mixed> $changes Optional initial values, palette, font_pair, custom_color.
	 * @return array<string, mixed>|\WP_Error The staged summary.
	 */
	public function stage( int $user_id, string $slug, array $changes = [] ) {
		$site = $this->get_site( $slug );
		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$state = Site_Build::apply_changes( $site, Site_Build::default_state( $site ), $changes );

		return $this->save( $user_id, $site, $state );
	}

	/**
	 * Start a staged build from a complete saved state, such as the one an
	 * earlier apply used.
	 *
	 * @param int                  $user_id User id.
	 * @param string               $slug    Starter site slug.
	 * @param array<string, mixed> $state   Saved state.
	 * @return array<string, mixed>|\WP_Error The staged summary.
	 */
	public function stage_state( int $user_id, string $slug, array $state ) {
		$site = $this->get_site( $slug );
		if ( is_wp_error( $site ) ) {
			return $site;
		}

		return $this->save( $user_id, $site, Site_Build::normalize( $site, $state ) );
	}

	/**
	 * Change the user's staged build.
	 *
	 * @param int                  $user_id User id.
	 * @param array<string, mixed> $changes values, reset, palette, font_pair, custom_color, design, layout, pages, site, and op: one change to a section's structure or the list of pages.
	 * @return array<string, mixed>|\WP_Error The staged summary, with "focus" after an op: what it made or changed.
	 */
	public function update( int $user_id, array $changes ) {
		$staged = $this->staged->get( $user_id );
		if ( null === $staged ) {
			return $this->no_staged_error();
		}

		$site = $this->get_site( (string) ( $staged['state']['slug'] ?? '' ) );
		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$state = Site_Build::apply_changes( $site, $staged['state'], $changes );
		if ( empty( $changes['op'] ) || ! is_array( $changes['op'] ) ) {
			return $this->save( $user_id, $site, $state );
		}

		$op     = array_map( static fn( $value ) => is_scalar( $value ) ? $value : '', $changes['op'] ) + [ 'do' => '' ];
		$result = str_starts_with( (string) $op['do'], 'page-' ) ? Site_Pages::change( $site, $state, $op ) : Section_Composer::change( $site, $state, $op );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$saved = $this->save( $user_id, $site, Site_Build::normalize( $site, $result['state'] ) );
		return is_wp_error( $saved ) ? $saved : $saved + [ 'focus' => $result['focus'] ];
	}

	/**
	 * Throw the staged build away.
	 *
	 * @param int $user_id User id.
	 * @return bool True if there was one.
	 */
	public function discard( int $user_id ): bool {
		return $this->staged->delete( $user_id );
	}

	/**
	 * Resolve the user's staged build.
	 *
	 * @param int                  $user_id User id.
	 * @param array<string, mixed> $context Site_Build::resolve() context.
	 * @return array{site: Starter_Site, state: array<string, mixed>, build: array<string, mixed>}|\WP_Error
	 */
	public function resolve_staged( int $user_id, array $context = [] ) {
		$staged = $this->staged->get( $user_id );
		if ( null === $staged ) {
			return $this->no_staged_error();
		}

		$site = $this->get_site( (string) ( $staged['state']['slug'] ?? '' ) );
		if ( is_wp_error( $site ) ) {
			return $site;
		}

		$state = Site_Build::normalize( $site, $staged['state'] );

		return [
			'site'  => $site,
			'state' => $state,
			'build' => Site_Build::resolve( $site, $state, $context ),
		];
	}

	/**
	 * Look up a starter site.
	 *
	 * @param string $slug Slug.
	 * @return Starter_Site|\WP_Error
	 */
	public function get_site( string $slug ) {
		$site = $this->library->get( $slug );

		if ( null === $site ) {
			return new \WP_Error(
				'mysitehand_unknown_starter_site',
				in_array( $slug, self::RETIRED, true )
					/* translators: %s: starter site slug */
					? sprintf( __( 'The starter site "%s" is no longer part of the plugin. A website made from it keeps working, and you can edit its pages in WordPress.', 'my-site-hand' ), $slug )
					/* translators: %s: starter site slug */
					: sprintf( __( 'There is no starter site called "%s".', 'my-site-hand' ), $slug ),
				[ 'status' => 404 ]
			);
		}

		return $site;
	}

	/**
	 * Error for operations that need a staged build when there is none.
	 *
	 * @return \WP_Error
	 */
	public function no_staged_error(): \WP_Error {
		return new \WP_Error(
			'mysitehand_nothing_staged',
			__( 'There is no staged site yet. Choose a starter site first.', 'my-site-hand' ),
			[ 'status' => 404 ]
		);
	}

	/**
	 * Resolve and store.
	 *
	 * @param int                  $user_id User id.
	 * @param Starter_Site         $site    Package.
	 * @param array<string, mixed> $state   State.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function save( int $user_id, Starter_Site $site, array $state ) {
		$saved = $this->staged->save( $user_id, $state, Site_Build::resolve( $site, $state ) );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return (array) $this->get_staged( $user_id );
	}

	/**
	 * Thumbnail URL for every image slot that holds a library image.
	 *
	 * @param Starter_Site         $site  Package.
	 * @param array<string, mixed> $state State.
	 * @return array<string, string|array<int, string>> Slot id => URL, or a list of them for a gallery.
	 */
	private function image_previews( Starter_Site $site, array $state ): array {
		$out   = [];
		$slots = Site_Build::slots( $site, $state );
		foreach ( $state['values'] as $id => $value ) {
			$type = $slots[ $id ]['type'] ?? '';
			if ( 'images' === $type ) {
				$out[ $id ] = array_values( array_filter( array_map( static fn( $one ) => wp_get_attachment_image_url( $one, 'thumbnail' ), wp_parse_id_list( (string) $value ) ) ) );
			} elseif ( 'image' === $type ) {
				$url = wp_get_attachment_image_url( (int) $value, 'medium' );
				if ( $url ) {
					$out[ $id ] = $url;
				}
			}
		}
		return $out;
	}
}
