<?php
/**
 * The way back: what a change replaced, and how to put it back.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the old and the new state of everything a change touched.
 *
 * begin() looks before a change, finish() looks after it and returns only the
 * differences. History stores that record and hands it to swap(), which puts
 * the old state back, or the new one again. Nothing is overwritten that was
 * edited after the change.
 */
class Way_Back {

	/**
	 * Fields of a post that can be put back.
	 *
	 * @var string[]
	 */
	private const FIELDS = [ 'post_title', 'post_content', 'post_excerpt', 'post_status', 'post_author', 'menu_order', 'post_date', 'post_date_gmt' ];

	/**
	 * Text kept beside a post: picture words, search words, summaries.
	 *
	 * @var string[]
	 */
	private const META = [
		'_wp_attachment_image_alt',
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_focuskw',
		'rank_math_description',
		'rank_math_focus_keyword',
		'_mysitehand_meta_description',
		'_mysitehand_focus_keyword',
		'_thumbnail_id',
	];

	/**
	 * Checkup entries a filled text settles.
	 *
	 * @var array<string, string>
	 */
	private const SETTLES = [
		'_wp_attachment_image_alt' => 'missing-alt-text',
		'_yoast_wpseo_metadesc'    => 'missing-meta-description',
		'rank_math_description'    => 'missing-meta-description',
	];

	/**
	 * Most items one record may hold.
	 *
	 * @var int
	 */
	private const MAX_ITEMS = 200;

	/**
	 * Checkup, whose report follows the changes.
	 *
	 * @var Site_Health_Scanner
	 */
	private Site_Health_Scanner $scanner;

	/**
	 * State before the change, by post ID.
	 *
	 * @var array<int, array<string, mixed>|null>
	 */
	private array $before = [];

	/**
	 * Meta keys to look at in this change.
	 *
	 * @var string[]
	 */
	private array $keys = [];

	/**
	 * Role before the change: user ID and role.
	 *
	 * @var array{0: int, 1: string}|null
	 */
	private ?array $role = null;

	/**
	 * Record of the last finished ability, until the log takes it.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $last = null;

	/**
	 * Constructor.
	 *
	 * @param Site_Health_Scanner $scanner Checkup.
	 */
	public function __construct( Site_Health_Scanner $scanner ) {
		$this->scanner = $scanner;
	}

	/**
	 * Watch what AI apps do.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'my_site_hand_before_execute', [ $this, 'before_ability' ], 10, 2 );
		add_action( 'my_site_hand_after_execute', [ $this, 'after_ability' ], 10, 2 );
	}

	/**
	 * Look before an ability runs.
	 *
	 * @param string               $ability Ability name.
	 * @param array<string, mixed> $input   What was sent.
	 * @return void
	 */
	public function before_ability( string $ability, array $input ): void {
		$this->last = null;
		$ids        = [];
		$meta       = [];

		switch ( str_replace( 'my-site-hand/', '', $ability ) ) {
			case 'update-post':
				$ids  = [ $input['post_id'] ?? 0 ];
				$meta = array_keys( (array) ( $input['meta'] ?? [] ) );
				break;
			case 'bulk-update-posts':
				$ids  = (array) ( $input['post_ids'] ?? [] );
				$meta = array_keys( (array) ( $input['updates']['meta'] ?? [] ) );
				break;
			case 'set-meta-description':
			case 'set-focus-keyword':
			case 'delete-post':
				$ids = [ $input['post_id'] ?? 0 ];
				break;
			case 'woo-delete-product':
				$ids = [ $input['product_id'] ?? 0 ];
				break;
			case 'update-media-alt-text':
				$ids = [ $input['attachment_id'] ?? 0 ];
				break;
			case 'bulk-update-alt-text':
				$ids = array_column( array_filter( (array) ( $input['items'] ?? [] ), 'is_array' ), 'attachment_id' );
				break;
		}

		$this->begin( $ids, $meta );

		if ( 'my-site-hand/update-user-role' === $ability ) {
			$user       = get_userdata( absint( $input['user_id'] ?? 0 ) );
			$this->role = $user ? [ $user->ID, (string) reset( $user->roles ) ] : null;
		}
	}

	/**
	 * Look after an ability ran.
	 *
	 * @param string $ability Ability name.
	 * @param mixed  $result  What it returned.
	 * @return void
	 */
	public function after_ability( string $ability, mixed $result ): void {
		$new = 'my-site-hand/create-post' === $ability && is_array( $result ) ? absint( $result['post_id'] ?? 0 ) : 0;

		if ( $new ) {
			$this->before = [ $new => null ];
		}

		$this->last = $this->finish();
	}

	/**
	 * Take the record of the ability that just ran. Only once.
	 *
	 * @return array<string, mixed>|null
	 */
	public function take(): ?array {
		$last       = $this->last;
		$this->last = null;
		return $last;
	}

	/**
	 * Look before a change.
	 *
	 * @param array<int, mixed> $ids  Post IDs.
	 * @param string[]          $meta More meta keys to look at.
	 * @return void
	 */
	public function begin( array $ids, array $meta = [] ): void {
		$this->role   = null;
		$this->before = [];
		$this->keys   = array_values( array_unique( array_merge( self::META, array_map( 'strval', $meta ) ) ) );

		foreach ( array_slice( array_unique( array_filter( array_map( 'absint', $ids ) ) ), 0, self::MAX_ITEMS ) as $id ) {
			$state = $this->state( $id );
			if ( null !== $state ) {
				$this->before[ $id ] = $state;
			}
		}
	}

	/**
	 * Look after a change.
	 *
	 * @return array<string, mixed>|null What is different, or null when nothing can be put back.
	 */
	public function finish(): ?array {
		$items = [];
		$words = [];

		foreach ( $this->before as $id => $old ) {
			$new = $this->state( $id );

			// Deleted for good: there is no way back.
			if ( null === $new ) {
				continue;
			}

			if ( null === $old ) {
				$items[] = [
					'do'  => 'create',
					'id'  => $id,
					'new' => $new['fields']['post_status'],
				];
				continue;
			}

			if ( 'trash' === $new['fields']['post_status'] && 'trash' !== $old['fields']['post_status'] ) {
				$items[] = [
					'do'  => 'trash',
					'id'  => $id,
					'old' => $old['fields']['post_status'],
				];
				continue;
			}

			$item = [
				'do' => 'edit',
				'id' => $id,
			];
			foreach ( [ 'fields', 'meta', 'terms' ] as $part ) {
				foreach ( $new[ $part ] as $key => $value ) {
					if ( $value !== ( $old[ $part ][ $key ] ?? null ) ) {
						$item['old'][ $part ][ $key ] = $old[ $part ][ $key ] ?? null;
						$item['new'][ $part ][ $key ] = $value;
					}
				}
			}

			if ( isset( $item['new'] ) ) {
				$items[] = $item;
				$words[] = $this->words( $item );
			}
		}

		if ( null !== $this->role ) {
			$user = get_userdata( $this->role[0] );
			$now  = $user ? (string) reset( $user->roles ) : '';
			if ( '' !== $now && $now !== $this->role[1] ) {
				$items[] = [
					'do'  => 'role',
					'id'  => $this->role[0],
					'old' => $this->role[1],
					'new' => $now,
				];
				$words[] = [ $this->role_name( $this->role[1] ), $this->role_name( $now ) ];
			}
		}

		$this->before = [];
		$this->role   = null;

		if ( ! $items ) {
			return null;
		}

		$words  = array_values( array_filter( $words ) );
		$record = [
			'items' => $items,
			'old'   => $words[0][0] ?? '',
			'now'   => $words[0][1] ?? '',
			'more'  => max( 0, count( $words ) - 1 ),
		];

		// What an app described or summarised is no longer missing.
		foreach ( $items as $item ) {
			foreach ( (array) ( $item['new']['meta'] ?? [] ) as $key => $value ) {
				if ( isset( self::SETTLES[ $key ] ) && '' !== trim( (string) $value ) ) {
					$this->settle( $record, self::SETTLES[ $key ], [ 'id' => $item['id'] ] );
				}
			}
		}

		return $record;
	}

	/**
	 * Take one problem out of the checkup report, and remember it.
	 *
	 * @param array<string, mixed> $record Record, changed in place.
	 * @param string               $check  Check ID.
	 * @param array<string, mixed> $meta   Which problem: fix_meta of the issue, or its 'id'.
	 * @return void
	 */
	public function settle( array &$record, string $check, array $meta ): void {
		$issue = $this->scanner->settle_issue( $check, $meta );
		if ( null !== $issue ) {
			$record['settled'][] = [ $check, $issue ];
		}
	}

	/**
	 * Put the old state back, or the new one again.
	 *
	 * @param array<string, mixed> $record Record from finish().
	 * @return array{record: array<string, mixed>, done: int, kept: int}|\WP_Error 'kept' counts items somebody edited later.
	 */
	public function swap( array $record ): array|\WP_Error {
		$undone = ! empty( $record['undone'] );
		$from   = $undone ? 'old' : 'new';
		$to     = $undone ? 'new' : 'old';
		$done   = 0;
		$kept   = 0;

		foreach ( (array) ( $record['items'] ?? [] ) as $item ) {
			$allowed = $this->may( $item );
			if ( ! $allowed ) {
				return new \WP_Error( 'my_site_hand_back_forbidden', __( 'You are not allowed to change that item.', 'my-site-hand' ), [ 'status' => 403 ] );
			}
		}

		foreach ( (array) ( $record['items'] ?? [] ) as $item ) {
			$this->swap_item( $item, $from, $to, $undone ) ? $done++ : $kept++;
		}

		if ( 0 === $done ) {
			return new \WP_Error(
				'my_site_hand_back_changed',
				__( 'This was changed again later, so we left it alone. Edit it by hand to be sure nothing is lost.', 'my-site-hand' ),
				[ 'status' => 409 ]
			);
		}

		$record['undone'] = ! $undone;

		foreach ( (array) ( $record['settled'] ?? [] ) as [ $check, $issue ] ) {
			if ( $undone ) {
				$this->scanner->settle_issue( $check, (array) ( $issue['fix_meta'] ?? [] ) + [ 'id' => (int) ( $issue['object_id'] ?? 0 ) ] );
			} else {
				$this->scanner->unsettle_issue( $check, $issue );
			}
		}

		return [
			'record' => $record,
			'done'   => $done,
			'kept'   => $kept,
		];
	}

	/**
	 * Whether the thing a record is about still exists.
	 *
	 * @param array<string, mixed> $record Record.
	 * @return bool
	 */
	public static function is_possible( array $record ): bool {
		foreach ( array_slice( (array) ( $record['items'] ?? [] ), 0, 20 ) as $item ) {
			if ( 'role' === $item['do'] ? (bool) get_userdata( (int) $item['id'] ) : null !== get_post( (int) $item['id'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the current user may touch an item.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return bool
	 */
	private function may( array $item ): bool {
		$id = (int) $item['id'];

		if ( 'role' === $item['do'] ) {
			return get_current_user_id() !== $id && current_user_can( 'promote_user', $id );
		}

		if ( null === get_post( $id ) ) {
			return true;
		}

		return current_user_can( 'edit' === $item['do'] ? 'edit_post' : 'delete_post', $id );
	}

	/**
	 * Change one item, unless it was edited since.
	 *
	 * @param array<string, mixed> $item   Item.
	 * @param string               $from   Side that should be there now: 'old' or 'new'.
	 * @param string               $to     Side to write.
	 * @param bool                 $undone Whether the change is undone at the moment.
	 * @return bool Whether it was changed.
	 */
	private function swap_item( array $item, string $from, string $to, bool $undone ): bool {
		$id = (int) $item['id'];

		if ( 'role' === $item['do'] ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			$user = get_userdata( $id );
			if ( ! $user || reset( $user->roles ) !== $item[ $from ] || ! array_key_exists( $item[ $to ], get_editable_roles() ) ) {
				return false;
			}
			$user->set_role( $item[ $to ] );
			return true;
		}

		$now = $this->state( $id );
		if ( null === $now ) {
			return false;
		}

		$in_trash = 'trash' === $now['fields']['post_status'];

		if ( 'edit' !== $item['do'] ) {
			// A new post goes to the trash when it is put back; a deleted one
			// comes out of it. Doing it again is the other way round.
			$to_trash = ( 'create' === $item['do'] ) !== $undone;

			if ( $to_trash ) {
				return ! $in_trash && EMPTY_TRASH_DAYS && (bool) wp_trash_post( $id );
			}

			return $in_trash && $this->untrash( $id, (string) ( $item['new'] ?? $item['old'] ) );
		}

		foreach ( $item[ $from ] as $part => $values ) {
			foreach ( $values as $key => $value ) {
				$there = 'meta' === $part && ! array_key_exists( $key, $now['meta'] ) ? $this->meta( $id, (string) $key ) : ( $now[ $part ][ $key ] ?? null );
				if ( $there !== $value ) {
					return false;
				}
			}
		}

		$values = $item[ $to ];

		foreach ( (array) ( $values['meta'] ?? [] ) as $key => $value ) {
			if ( null === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}

		foreach ( (array) ( $values['terms'] ?? [] ) as $taxonomy => $terms ) {
			wp_set_object_terms( $id, array_map( 'intval', (array) $terms ), $taxonomy );
		}

		if ( ! empty( $values['fields'] ) ) {
			$saved = wp_update_post(
				wp_slash(
					[
						'ID'        => $id,
						'edit_date' => true,
					] + $values['fields']
				),
				true
			);

			return ! is_wp_error( $saved );
		}

		return true;
	}

	/**
	 * Take a post out of the trash with the status it had.
	 *
	 * @param int    $id     Post ID.
	 * @param string $status Status.
	 * @return bool
	 */
	private function untrash( int $id, string $status ): bool {
		$same = static fn( $new, $post_id ) => (int) $post_id === $id ? $status : $new;

		add_filter( 'wp_untrash_post_status', $same, 20, 2 );
		$done = (bool) wp_untrash_post( $id );
		remove_filter( 'wp_untrash_post_status', $same, 20 );

		return $done;
	}

	/**
	 * Everything we can put back of one post.
	 *
	 * @param int $id Post ID.
	 * @return array{fields: array<string, string>, meta: array<string, mixed>, terms: array<string, int[]>}|null
	 */
	private function state( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post ) {
			return null;
		}

		$state = [
			'fields' => [],
			'meta'   => [],
			'terms'  => [],
		];

		foreach ( self::FIELDS as $field ) {
			$state['fields'][ $field ] = (string) $post->$field;
		}

		foreach ( $this->keys as $key ) {
			$state['meta'][ $key ] = $this->meta( $id, $key );
		}

		foreach ( [ 'category', 'post_tag' ] as $taxonomy ) {
			if ( is_object_in_taxonomy( $post, $taxonomy ) ) {
				$terms = wp_get_object_terms( $id, $taxonomy, [ 'fields' => 'ids' ] );
				$terms = is_wp_error( $terms ) ? [] : array_map( 'intval', $terms );
				sort( $terms );
				$state['terms'][ $taxonomy ] = $terms;
			}
		}

		return $state;
	}

	/**
	 * One meta value, or null when there is none.
	 *
	 * @param int    $id  Post ID.
	 * @param string $key Meta key.
	 * @return mixed
	 */
	private function meta( int $id, string $key ): mixed {
		return metadata_exists( 'post', $id, $key ) ? get_post_meta( $id, $key, true ) : null;
	}

	/**
	 * The words a person would notice: what was there, and what is there now.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return array{0: string, 1: string}|null
	 */
	private function words( array $item ): ?array {
		$old = $item['old'];
		$new = $item['new'];

		foreach ( self::META as $key ) {
			if ( '_thumbnail_id' !== $key && isset( $new['meta'][ $key ] ) ) {
				return [ self::cut( (string) ( $old['meta'][ $key ] ?? '' ) ), self::cut( (string) $new['meta'][ $key ] ) ];
			}
		}

		if ( isset( $new['fields']['post_content'] ) ) {
			$words = self::difference( (string) $old['fields']['post_content'], (string) $new['fields']['post_content'] );
			if ( null !== $words ) {
				return $words;
			}
		}

		foreach ( [ 'post_title', 'post_excerpt' ] as $field ) {
			if ( isset( $new['fields'][ $field ] ) ) {
				return [ self::cut( $old['fields'][ $field ] ), self::cut( $new['fields'][ $field ] ) ];
			}
		}

		if ( isset( $new['fields']['post_status'] ) ) {
			$name = static fn( $status ) => (string) ( get_post_status_object( $status )->label ?? $status );
			return [ $name( $old['fields']['post_status'] ), $name( $new['fields']['post_status'] ) ];
		}

		return null;
	}

	/**
	 * The part of a text that changed, with a few words around it.
	 *
	 * @param string $old Old HTML.
	 * @param string $new New HTML.
	 * @return array{0: string, 1: string}|null Null when the words are the same.
	 */
	public static function difference( string $old, string $new ): ?array {
		$a = self::split( $old );
		$b = self::split( $new );

		if ( $a === $b ) {
			return null;
		}

		$start = 0;
		$least = min( count( $a ), count( $b ) );
		while ( $start < $least && $a[ $start ] === $b[ $start ] ) {
			$start++;
		}

		$end = 0;
		while ( $end < $least - $start && $a[ count( $a ) - 1 - $end ] === $b[ count( $b ) - 1 - $end ] ) {
			$end++;
		}

		$from = max( 0, $start - 3 );
		$tail = max( 0, $end - 3 );
		$part = static function ( array $words ) use ( $from, $tail ): string {
			$cut  = array_slice( $words, $from, count( $words ) - $from - $tail );
			$text = implode( ' ', $cut );
			return self::cut( ( $from > 0 && $cut ? '… ' : '' ) . $text . ( $tail > 0 && $cut ? ' …' : '' ) );
		};

		return [ $part( $a ), $part( $b ) ];
	}

	/**
	 * Words of some HTML.
	 *
	 * @param string $html HTML.
	 * @return string[]
	 */
	private static function split( string $html ): array {
		// Blocks end sentences: without a space their words would stick together.
		$text = wp_strip_all_tags( (string) preg_replace( '/<(?=[a-z\/!])/i', ' <', $html ) );
		return preg_split( '/\s+/u', html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}

	/**
	 * Keep a text short enough for a list.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function cut( string $text ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		return mb_strlen( $text ) > 260 ? mb_substr( $text, 0, 257 ) . '…' : $text;
	}

	/**
	 * Name of a role.
	 *
	 * @param string $role Role.
	 * @return string
	 */
	private function role_name( string $role ): string {
		return translate_user_role( wp_roles()->role_names[ $role ] ?? $role );
	}
}
