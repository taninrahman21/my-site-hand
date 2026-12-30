<?php
/**
 * The change history, in everyday words.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the activity log and the Site Builder snapshots as one list of changes.
 *
 * Only changes: looking at the site is in the full log, not here. Only what
 * really happened: a refused or failed call changed nothing.
 */
class Activity {

	/**
	 * Entries that are not registered abilities: repairs made from the checkup.
	 *
	 * @var string[]
	 */
	public const REPAIRS = [ 'my-site-hand/quick-fix', 'my-site-hand/ai-bulk-fix' ];

	/**
	 * Entry written when a change is put back or done again. The change itself
	 * shows its state, so this one is only in the full log.
	 *
	 * @var string
	 */
	public const PUT_BACK = 'my-site-hand/put-back';

	/**
	 * How close a log entry must be to a snapshot to describe the same build.
	 *
	 * @var int
	 */
	private const SAME_BUILD = 3 * MINUTE_IN_SECONDS;

	/**
	 * Log name of opening the live website in the editor. It changes nothing.
	 *
	 * @var string
	 */
	private const OPENED = 'my-site-hand/customize-live-site';

	/**
	 * Abilities that prepare something private and change nothing visitors see.
	 *
	 * @var string[]
	 */
	private const PRIVATE_WORK = [ 'my-site-hand/stage-starter-site', 'my-site-hand/update-staged-slots' ];

	/**
	 * Log.
	 *
	 * @var Audit_Logger
	 */
	private Audit_Logger $log;

	/**
	 * Abilities.
	 *
	 * @var Abilities_Registry
	 */
	private Abilities_Registry $registry;

	/**
	 * Site Builder snapshots.
	 *
	 * @var Site_Applier
	 */
	private Site_Applier $applier;

	/**
	 * Token labels by id, including revoked ones.
	 *
	 * @var array<int, string>
	 */
	private array $apps = [];

	/**
	 * Domains the apps signed in through, by token id.
	 *
	 * @var array<int, string>
	 */
	private array $hosts = [];

	/**
	 * Constructor.
	 *
	 * @param Audit_Logger       $log      Log.
	 * @param Abilities_Registry $registry Abilities.
	 * @param Site_Applier       $applier  Site Builder snapshots.
	 * @param Auth_Manager       $auth     Tokens.
	 */
	public function __construct( Audit_Logger $log, Abilities_Registry $registry, Site_Applier $applier, Auth_Manager $auth ) {
		$this->log      = $log;
		$this->registry = $registry;
		$this->applier  = $applier;

		foreach ( $auth->list_tokens( 0 ) as $token ) {
			$this->apps[ (int) $token['id'] ]  = (string) $token['label'];
			$this->hosts[ (int) $token['id'] ] = (string) $token['client_host'];
		}
	}

	/**
	 * AI apps that can appear in the history.
	 *
	 * @return array<int, string> Labels by token id.
	 */
	public function get_apps(): array {
		return $this->apps;
	}

	/**
	 * One page of changes, newest first.
	 *
	 * @param array{per_page?: int, page?: int, who?: string} $args 'who' is '' for everyone, 'you' for people, or a token id.
	 * @return array{changes: array<int, array<string, mixed>>, pages: int}
	 */
	public function get_changes( array $args = [] ): array {
		$who  = (string) ( $args['who'] ?? '' );
		$page = max( 1, (int) ( $args['page'] ?? 1 ) );

		$filters = [
			'per_page'          => max( 1, (int) ( $args['per_page'] ?? 30 ) ),
			'page'              => $page,
			'status'            => 'success',
			'exclude_abilities' => array_merge(
				[ self::PUT_BACK, self::OPENED ],
				array_keys( array_filter( $this->registry->get_all(), static fn( $a ) => ! empty( $a['annotations']['readonly'] ) ) )
			),
		];

		if ( 'you' === $who ) {
			$filters['by_people'] = true;
		} elseif ( '' !== $who ) {
			$filters['token_id'] = absint( $who );
		}

		$result  = $this->log->get_logs( $filters );
		$changes = array_map( [ $this, 'from_log' ], $result['logs'] );
		$oldest  = $changes ? end( $changes )['time'] : 0;
		$newest  = $changes ? $changes[0]['time'] : PHP_INT_MAX;

		$snapshots = $this->applier->list_snapshots();
		$applied   = $snapshots ? $this->builds_by_apps() : [];

		foreach ( $snapshots as $snapshot ) {
			$build = $this->from_snapshot( $snapshot );

			// An AI app applied this one: one row, with the app's name and the
			// build's undo.
			foreach ( $applied as $entry ) {
				if ( abs( $entry['time'] - $build['time'] ) <= self::SAME_BUILD ) {
					$build['who']  = $entry['who'];
					$build['app']  = $entry['app'];
					$build['host'] = $entry['host'];
					$build['by']   = $entry['by'];
					break;
				}
			}

			// The log holds one page of entries; a build belongs to the page
			// its date falls on.
			if ( ( $page > 1 && $build['time'] > $newest ) || ( $page < $result['pages'] && $build['time'] < $oldest ) ) {
				continue;
			}

			$changes = array_filter(
				$changes,
				static fn( $c ) => 'my-site-hand/apply-staged-site' !== $c['ability'] || abs( $c['time'] - $build['time'] ) > self::SAME_BUILD
			);

			if ( '' === $who || ( 'you' === $who ? 0 : absint( $who ) ) === $build['by'] ) {
				$changes[] = $build;
			}
		}

		usort( $changes, static fn( $a, $b ) => $b['time'] <=> $a['time'] );

		return [
			'changes' => $changes,
			'pages'   => max( 1, $result['pages'] ),
		];
	}

	/**
	 * Log entries of websites put live by an AI app.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function builds_by_apps(): array {
		$logs = $this->log->get_logs(
			[
				'ability_name' => 'my-site-hand/apply-staged-site',
				'status'       => 'success',
				'per_page'     => 20,
			]
		)['logs'];

		return array_map( [ $this, 'from_log' ], $logs );
	}

	/**
	 * Name of a log entry's ability, for the full log.
	 *
	 * @param string $ability Ability name.
	 * @return string
	 */
	public function ability_label( string $ability ): string {
		if ( 'my-site-hand/quick-fix' === $ability ) {
			return __( 'Quick Fix', 'my-site-hand' );
		}
		if ( 'my-site-hand/ai-bulk-fix' === $ability ) {
			return __( 'AI Bulk Fix', 'my-site-hand' );
		}

		if ( self::PUT_BACK === $ability ) {
			return __( 'Put back', 'my-site-hand' );
		}

		return (string) ( $this->registry->get( $ability )['label'] ?? $ability );
	}

	/**
	 * Who made a log entry.
	 *
	 * @param array<string, mixed> $row Log row.
	 * @return array{0: string, 1: bool} Name, and whether it is an AI app.
	 */
	public function who( array $row ): array {
		if ( ! empty( $row['token_id'] ) ) {
			return [ $this->apps[ (int) $row['token_id'] ] ?? __( 'An AI app you removed', 'my-site-hand' ), true ];
		}

		return [ $this->person( (int) ( $row['user_id'] ?? 0 ) ), false ];
	}

	/**
	 * Unix time of a log row. The log stores local time.
	 *
	 * @param array<string, mixed> $row Log row.
	 * @return int
	 */
	public static function log_time( array $row ): int {
		$date = date_create( (string) $row['executed_at'], wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	/**
	 * Heading for the day a change was made.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	public static function day_label( int $time ): string {
		$day = wp_date( 'Y-m-d', $time );

		if ( wp_date( 'Y-m-d' ) === $day ) {
			return __( 'Today', 'my-site-hand' );
		}

		if ( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) === $day ) {
			return __( 'Yesterday', 'my-site-hand' );
		}

		return (string) wp_date( (string) get_option( 'date_format' ), $time );
	}

	/**
	 * A person's name, or "You".
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function person( int $user_id ): string {
		if ( $user_id > 0 && get_current_user_id() === $user_id ) {
			return __( 'You', 'my-site-hand' );
		}

		$user = $user_id > 0 ? get_userdata( $user_id ) : false;
		return $user ? $user->display_name : __( 'Someone', 'my-site-hand' );
	}

	/**
	 * Read one log row as a change.
	 *
	 * @param array<string, mixed> $row Log row.
	 * @return array<string, mixed>
	 */
	private function from_log( array $row ): array {
		$input   = json_decode( (string) $row['input_json'], true );
		$input   = is_array( $input ) ? $input : [];
		$ability = (string) $row['ability_name'];

		[ $who, $app ] = $this->who( $row );

		$change = json_decode( (string) ( $row['change_json'] ?? '' ), true );
		$change = is_array( $change ) ? $change : [];
		$swap   = ! empty( $change['items'] ) && Way_Back::is_possible( $change );

		return [
			'id'      => (int) $row['id'],
			'old'     => (string) ( $change['old'] ?? '' ),
			'now'     => (string) ( $change['now'] ?? '' ),
			'more'    => (int) ( $change['more'] ?? 0 ),
			'swap'    => $swap,
			'undone'  => ! empty( $change['undone'] ),
			'ability' => $ability,
			'time'    => self::log_time( $row ),
			'by'      => (int) ( $row['token_id'] ?? 0 ),
			'who'     => $who,
			'app'     => $app,
			'host'    => $this->hosts[ (int) ( $row['token_id'] ?? 0 ) ] ?? '',
			'title'   => $this->sentence( $ability, $input, $row ),
			'note'    => in_array( $ability, self::PRIVATE_WORK, true ) ? __( 'Private draft. Not live.', 'my-site-hand' ) : '',
			'action'  => $swap ? null : $this->way_back( $ability, $input ),
		];
	}

	/**
	 * Read one Site Builder snapshot as a change.
	 *
	 * @param array<string, mixed> $snapshot Snapshot summary.
	 * @return array<string, mixed>
	 */
	private function from_snapshot( array $snapshot ): array {
		$undone = 'applied' !== $snapshot['status'];

		return [
			'id'      => 0,
			'old'     => '',
			'now'     => '',
			'more'    => 0,
			'swap'    => false,
			'undone'  => $undone,
			'ability' => '',
			'time'    => (int) strtotime( (string) $snapshot['created_at'] ),
			'by'      => 0,
			'who'     => $this->person( (int) ( $snapshot['user_id'] ?? 0 ) ),
			'app'     => false,
			'host'    => '',
			'title'   => 'update' === ( $snapshot['kind'] ?? 'new' )
				? ( $snapshot['changed']
					? sprintf(
						/* translators: %s: list of changed pages and parts */
						__( 'Updated your website: %s', 'my-site-hand' ),
						implode( ', ', $snapshot['changed'] )
					)
					: __( 'Updated your website', 'my-site-hand' ) )
				: sprintf(
					/* translators: %s: starter site name */
					__( 'Put a new website live: %s', 'my-site-hand' ),
					(string) $snapshot['starter']
				),
			'note'    => $undone ? '' : __( 'Your old website is saved.', 'my-site-hand' ),
			'action'  => $undone ? null : [
				'label' => __( 'Put back', 'my-site-hand' ),
				'icon'  => 'undo',
				'url'   => add_query_arg(
					[
						'page'     => 'my-site-hand-builder',
						'view'     => 'gallery',
						'msh-undo' => (string) $snapshot['id'],
					],
					admin_url( 'admin.php' )
				),
			],
		];
	}

	/**
	 * Say what a call did.
	 *
	 * @param string               $ability Ability name.
	 * @param array<string, mixed> $input   What was sent.
	 * @param array<string, mixed> $row     Log row.
	 * @return string
	 */
	private function sentence( string $ability, array $input, array $row ): string {
		$post  = $this->title_of( absint( $input['post_id'] ?? $input['product_id'] ?? 0 ) );
		$given = isset( $input['title'] ) || isset( $input['name'] )
			? wp_strip_all_tags( (string) ( $input['title'] ?? $input['name'] ) )
			: '';

		switch ( str_replace( 'my-site-hand/', '', $ability ) ) {
			case 'create-post':
				return 'publish' === ( $input['status'] ?? 'draft' )
					/* translators: %s: title */
					? sprintf( __( 'Published “%s”', 'my-site-hand' ), $given )
					/* translators: %s: title */
					: sprintf( __( 'Wrote a draft: “%s”', 'my-site-hand' ), $given );
			case 'update-post':
				/* translators: %s: title */
				return sprintf( __( 'Edited “%s”', 'my-site-hand' ), $post );
			case 'delete-post':
			case 'woo-delete-product':
				if ( ! empty( $input['force'] ) ) {
					return __( 'Deleted an item for good', 'my-site-hand' );
				}
				/* translators: %s: title */
				return sprintf( __( 'Moved “%s” to the trash', 'my-site-hand' ), $post );
			case 'bulk-update-posts':
				$count = count( (array) ( $input['post_ids'] ?? [] ) );
				/* translators: %d: number of posts and pages */
				return sprintf( _n( 'Edited %d page', 'Edited %d pages', $count, 'my-site-hand' ), $count );
			case 'set-meta-description':
				/* translators: %s: title */
				return sprintf( __( 'Changed the Google summary of “%s”', 'my-site-hand' ), $post );
			case 'set-focus-keyword':
				/* translators: %s: title */
				return sprintf( __( 'Set the search word for “%s”', 'my-site-hand' ), $post );
			case 'update-media-alt-text':
				/* translators: %s: file name */
				return sprintf( __( 'Described the image “%s”', 'my-site-hand' ), $this->title_of( absint( $input['attachment_id'] ?? 0 ) ) );
			case 'bulk-update-alt-text':
				$count = count( (array) ( $input['items'] ?? [] ) );
				/* translators: %d: number of images */
				return sprintf( _n( 'Described %d image', 'Described %d images', $count, 'my-site-hand' ), $count );
			case 'update-user-role':
				$user = get_userdata( absint( $input['user_id'] ?? 0 ) );
				/* translators: %s: person's name */
				return sprintf( __( 'Changed what %s may do on this website', 'my-site-hand' ), $user ? $user->display_name : __( 'someone', 'my-site-hand' ) );
			case 'stage-starter-site':
				return __( 'Prepared a new website for you to look at', 'my-site-hand' );
			case 'update-staged-slots':
				return __( 'Changed the website draft', 'my-site-hand' );
			case 'apply-staged-site':
				return __( 'Put a new website live', 'my-site-hand' );
			case 'restore-snapshot':
				return __( 'Went back to the website you had before', 'my-site-hand' );
			case 'woo-create-product':
				/* translators: %s: product name */
				return sprintf( __( 'Added the product “%s”', 'my-site-hand' ), $given );
			case 'woo-update-product':
				/* translators: %s: product name */
				return sprintf( __( 'Edited the product “%s”', 'my-site-hand' ), $post );
			case 'woo-update-order-status':
				/* translators: %d: order number */
				return sprintf( __( 'Changed the status of order %d', 'my-site-hand' ), absint( $input['order_id'] ?? 0 ) );
			case 'woo-create-coupon':
				/* translators: %s: coupon code */
				return sprintf( __( 'Created the coupon “%s”', 'my-site-hand' ), sanitize_text_field( (string) ( $input['code'] ?? '' ) ) );
			case 'quick-fix':
			case 'ai-bulk-fix':
				return $this->repair_sentence( $input, $row );
		}

		return $this->ability_label( $ability );
	}

	/**
	 * Say what a repair from the checkup did.
	 *
	 * @param array<string, mixed> $input What was sent.
	 * @param array<string, mixed> $row   Log row.
	 * @return string
	 */
	private function repair_sentence( array $input, array $row ): string {
		$meta  = (array) ( $input['fix_meta'] ?? [] );
		$title = $this->title_of( absint( $meta['post_id'] ?? $meta['attachment_id'] ?? $meta['object_id'] ?? 0 ) );

		switch ( (string) ( $input['check'] ?? '' ) ) {
			case 'missing-alt-text':
				/* translators: %s: file name */
				return sprintf( __( 'Described the image “%s”', 'my-site-hand' ), $title );
			case 'missing-meta-description':
				/* translators: %s: title */
				return sprintf( __( 'Wrote the Google summary of “%s”', 'my-site-hand' ), $title );
			case 'broken-links':
				/* translators: %s: title */
				return sprintf( __( 'Fixed a broken link on “%s”', 'my-site-hand' ), $title );
			case 'orphan-media':
				/* translators: %s: file name */
				return sprintf( __( 'Moved the file “%s” to the trash', 'my-site-hand' ), $title );
		}

		return ! empty( $row['result_summary'] ) ? (string) $row['result_summary'] : __( 'Fixed something from the checkup', 'my-site-hand' );
	}

	/**
	 * A link to WordPress's own way back, when there is one.
	 *
	 * @param string               $ability Ability name.
	 * @param array<string, mixed> $input   What was sent.
	 * @return array{label: string, icon: string, url: string}|null
	 */
	private function way_back( string $ability, array $input ): ?array {
		$post_id = absint( $input['post_id'] ?? $input['product_id'] ?? 0 );
		$post    = $post_id > 0 ? get_post( $post_id ) : null;

		if ( null === $post || ! current_user_can( 'edit_post', $post_id ) ) {
			return null;
		}

		if ( 'trash' === $post->post_status ) {
			if ( ! in_array( $ability, [ 'my-site-hand/delete-post', 'my-site-hand/woo-delete-product' ], true ) ) {
				return null;
			}

			return [
				'label' => __( 'Open the trash', 'my-site-hand' ),
				'icon'  => 'undo',
				'url'   => add_query_arg(
					[
						'post_status' => 'trash',
						'post_type'   => $post->post_type,
					],
					admin_url( 'edit.php' )
				),
			];
		}

		if ( 'my-site-hand/update-post' !== $ability || ! wp_revisions_enabled( $post ) ) {
			return null;
		}

		$revisions = wp_get_post_revisions( $post_id, [ 'posts_per_page' => 2 ] );
		if ( count( $revisions ) < 2 ) {
			return null;
		}

		return [
			'label' => __( 'Compare', 'my-site-hand' ),
			'icon'  => 'history',
			'url'   => (string) get_edit_post_link( (int) array_key_first( $revisions ), 'raw' ),
		];
	}

	/**
	 * Title of a post, page, product or file.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function title_of( int $post_id ): string {
		$title = $post_id > 0 ? wp_strip_all_tags( get_the_title( $post_id ) ) : '';

		if ( '' !== $title ) {
			return html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
		}

		return $post_id > 0
			/* translators: %d: post ID */
			? sprintf( __( 'item %d', 'my-site-hand' ), $post_id )
			: __( 'an item', 'my-site-hand' );
	}
}
