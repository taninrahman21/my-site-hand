<?php
/**
 * The three access levels an AI app can have.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Look only, Write drafts and Full help.
 *
 * A level is stored by name, not as a list of abilities, so an ability added
 * in a later version falls into the right level by itself. Anything a level
 * does not clearly allow is refused.
 */
class Access_Levels {

	public const LOOK   = 'look';
	public const DRAFTS = 'drafts';
	public const FULL   = 'full';

	/**
	 * Abilities that write, but only something visitors cannot see.
	 * check_input() makes sure of that for each call.
	 *
	 * @var array<int, string>
	 */
	private const DRAFT_ABILITIES = [
		'my-site-hand/create-post',
		'my-site-hand/update-post',
		'my-site-hand/set-meta-description',
		'my-site-hand/set-focus-keyword',
		'my-site-hand/stage-starter-site',
		'my-site-hand/update-staged-slots',
	];

	/**
	 * Post statuses "Write drafts" may set, and may edit.
	 *
	 * @var array<int, string>
	 */
	private const DRAFT_STATUSES = [ 'draft', 'pending' ];

	/**
	 * Names and descriptions, in the order they are offered.
	 *
	 * @return array<string, array{label: string, text: string, can: array<int, string>, cannot: array<int, string>}>
	 */
	public static function all(): array {
		return [
			self::LOOK   => [
				'label'  => __( 'Look only', 'my-site-hand' ),
				'text'   => __( 'Reads your website and answers questions.', 'my-site-hand' ),
				'say'    => class_exists( 'WooCommerce' )
					? __( 'It can read your pages, pictures, people, orders and settings, and tell you what it finds. It cannot change anything.', 'my-site-hand' )
					: __( 'It can read your pages, posts, pictures, people and settings, and tell you what it finds. It cannot change anything.', 'my-site-hand' ),
				'can'    => array_values(
					array_filter(
						[
							__( 'Read pages, posts, images, users and settings', 'my-site-hand' ),
							class_exists( 'WooCommerce' ) ? __( 'Read products, orders and customers', 'my-site-hand' ) : '',
							__( 'Find problems and suggest fixes', 'my-site-hand' ),
						]
					)
				),
				'cannot' => [
					__( 'Change anything', 'my-site-hand' ),
				],
			],
			self::DRAFTS => [
				'label'  => __( 'Write drafts', 'my-site-hand' ),
				'text'   => __( 'Prepares work. You put it live.', 'my-site-hand' ),
				'say'    => __( 'It can read everything, and write posts and pages. They stay drafts until you publish them. It cannot publish, delete or touch your live website.', 'my-site-hand' ),
				'can'    => [
					__( 'Everything in Look only', 'my-site-hand' ),
					__( 'Write and edit drafts', 'my-site-hand' ),
					__( 'Prepare a new website for you to preview', 'my-site-hand' ),
				],
				'cannot' => [
					__( 'Publish, delete or change people', 'my-site-hand' ),
					__( 'Change anything visitors see', 'my-site-hand' ),
				],
			],
			self::FULL   => [
				'label'  => __( 'Full help', 'my-site-hand' ),
				'text'   => __( 'Does the work for you, live. Can also delete.', 'my-site-hand' ),
				'say'    => __( 'It can write, publish, delete and change your live website and what people may do on it. Every change is listed in History. It cannot do more than your own account.', 'my-site-hand' ),
				'can'    => [
					__( 'Everything in Write drafts', 'my-site-hand' ),
					__( 'Publish and update live pages', 'my-site-hand' ),
					__( 'Delete content and change what people may do', 'my-site-hand' ),
					__( 'Put a new website live', 'my-site-hand' ),
				],
				'cannot' => [
					__( 'Go past what your own account may do', 'my-site-hand' ),
					__( 'Use an action you turned off', 'my-site-hand' ),
				],
			],
		];
	}

	/**
	 * Whether a value is one of the levels.
	 *
	 * @param mixed $level Value to test.
	 * @return bool
	 */
	public static function is_valid( mixed $level ): bool {
		return in_array( $level, [ self::LOOK, self::DRAFTS, self::FULL ], true );
	}

	/**
	 * What to store in the abilities column next to a level.
	 *
	 * Empty for the two limited levels: a version of the plugin that does not
	 * know levels then allows nothing, instead of too much.
	 *
	 * @param string $level Level.
	 * @return array<int, string>
	 */
	public static function stored_abilities( string $level ): array {
		return self::FULL === $level ? [ '*' ] : [];
	}

	/**
	 * Whether a limited level includes an ability.
	 *
	 * @param string                    $level   Level.
	 * @param array<string, mixed>|null $ability Ability definition.
	 * @return bool
	 */
	public static function allows( string $level, ?array $ability ): bool {
		if ( null === $ability || ! self::is_valid( $level ) ) {
			return false;
		}

		if ( self::FULL === $level || true === ( $ability['annotations']['readonly'] ?? false ) ) {
			return true;
		}

		return self::DRAFTS === $level && in_array( $ability['name'], self::DRAFT_ABILITIES, true );
	}

	/**
	 * Check one call against its level: "Write drafts" must stay a draft.
	 *
	 * @param string               $level   Level.
	 * @param string               $ability Ability name.
	 * @param array<string, mixed> $input   Arguments of the call.
	 * @return \WP_Error|null Null when the call is fine.
	 */
	public static function check_input( string $level, string $ability, array $input ): ?\WP_Error {
		if ( self::DRAFTS !== $level || ! in_array( $ability, self::DRAFT_ABILITIES, true ) ) {
			return null;
		}

		if ( isset( $input['status'] ) && ! in_array( $input['status'], self::DRAFT_STATUSES, true ) ) {
			return new \WP_Error(
				'drafts_only',
				__( 'This connection may only write drafts. Use status "draft" or "pending"; the site owner publishes.', 'my-site-hand' )
			);
		}

		$needs_post = [ 'my-site-hand/update-post', 'my-site-hand/set-meta-description', 'my-site-hand/set-focus-keyword' ];

		if ( in_array( $ability, $needs_post, true ) ) {
			// The same conversion the abilities use, so both look at one post.
			$post = get_post( absint( $input['post_id'] ?? 0 ) );

			if ( ! $post || ! in_array( $post->post_status, self::DRAFT_STATUSES, true ) ) {
				return new \WP_Error(
					'drafts_only',
					__( 'This connection may only change drafts, and this item is not a draft. Create a draft with your suggestion instead, or ask the site owner for Full help.', 'my-site-hand' )
				);
			}
		}

		return null;
	}

	/**
	 * Offer only draft statuses in a tool's schema, so the AI knows up front.
	 *
	 * @param string               $level  Level.
	 * @param array<string, mixed> $schema MCP tool schema.
	 * @return array<string, mixed>
	 */
	public static function narrow_schema( string $level, array $schema ): array {
		if (
			self::DRAFTS === $level
			&& in_array( $schema['name'], [ 'my-site-hand/create-post', 'my-site-hand/update-post' ], true )
			&& isset( $schema['inputSchema']['properties']['status']['enum'] )
		) {
			$schema['inputSchema']['properties']['status']['enum'] = self::DRAFT_STATUSES;
			$schema['description']                                .= ' This connection may only write drafts.';
		}

		return $schema;
	}
}
