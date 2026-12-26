<?php
/**
 * Abstract base class for all ability modules.
 *
 * @package MySiteHand
 */

namespace MySiteHand\Modules;

defined( 'ABSPATH' ) || exit;

use MySiteHand\Abilities_Registry;

/**
 * Module Base abstract class.
 *
 * All ability modules extend this class. Provides helper methods for
 * registering abilities, checking enabled state, and formatting results.
 */
abstract class Module_Base {

	/**
	 * Abilities registry instance.
	 *
	 * @var Abilities_Registry
	 */
	protected Abilities_Registry $registry;

	/**
	 * Protected meta keys used by the plugin's own SEO features. Users who can
	 * edit the post may read and write them through the post abilities.
	 *
	 * @var array<string>
	 */
	protected const PLUGIN_META_KEYS = [
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_focuskw',
		'_mysitehand_meta_description',
		'_mysitehand_focus_keyword',
	];

	/**
	 * User the current call runs as (the token's user), recorded by the
	 * permission check. 0 means the logged-in user.
	 *
	 * @var int
	 */
	protected int $acting_user_id = 0;

	/**
	 * Constructor.
	 *
	 * @param Abilities_Registry $registry The abilities registry.
	 */
	public function __construct( Abilities_Registry $registry ) {
		$this->registry = $registry;
	}

	/**
	 * Get the module's machine-readable name.
	 *
	 * @return string Module name (e.g. 'content', 'seo').
	 */
	abstract public function get_module_name(): string;

	/**
	 * Register all abilities for this module.
	 *
	 * Called only when the module is enabled.
	 *
	 * @return void
	 */
	abstract public function register_abilities(): void;

	/**
	 * Boot the module — registers abilities if enabled.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->is_enabled() ) {
			$this->register_abilities();
		}
	}

	/**
	 * Check if this module is enabled in plugin settings.
	 *
	 * @return bool
	 */
	protected function is_enabled(): bool {
		$default = [ 'content', 'seo', 'diagnostics', 'media', 'users', 'woocommerce', 'site-builder' ];
		$enabled = get_option( 'mysitehand_enabled_modules', $default );

		// If it's set but empty, we still want to default to enabled for core functionality
		if ( empty( $enabled ) ) {
			$enabled = $default;
		}

		return in_array( $this->get_module_name(), (array) $enabled, true );
	}

	/**
	 * Get the count of abilities registered by this module.
	 *
	 * @return int
	 */
	public function get_ability_count(): int {
		$all     = $this->registry->get_all();
		$prefix  = 'my-site-hand/';
		$count   = 0;

		foreach ( array_keys( $all ) as $name ) {
			// We can't easily know which module registered which ability, so we
			// expose a method modules can override.
			if ( in_array( $name, $this->get_ability_names(), true ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Get all ability names registered by this module.
	 *
	 * Override in each module to return the list of ability names.
	 *
	 * @return array<string>
	 */
	public function get_ability_names(): array {
		return [];
	}

	/**
	 * Register an ability via the central registry.
	 *
	 * @param string               $name Ability name.
	 * @param array<string, mixed> $args Ability definition.
	 * @return void
	 */
	protected function register( string $name, array $args ): void {
		$this->registry->register( $name, $args );
	}

	/**
	 * Build a success result array.
	 *
	 * @param mixed  $data    Result data.
	 * @param string $message Optional message.
	 * @return array{success: bool, data: mixed, message: string}
	 */
	protected function success( mixed $data, string $message = '' ): array {
		return [
			'success' => true,
			'data'    => $data,
			'message' => $message,
		];
	}

	/**
	 * Build an error WP_Error.
	 *
	 * @param string $message Error message.
	 * @param string $code    Error code.
	 * @return \WP_Error
	 */
	protected function error( string $message, string $code = 'error' ): \WP_Error {
		return new \WP_Error( $code, $message );
	}

	/**
	 * Move a post to the trash, or delete it for good when forced.
	 *
	 * Not wp_delete_post( $id, false ): core only trashes posts and pages that
	 * way. Every other post type, WooCommerce products included, is deleted
	 * permanently whatever the second argument says.
	 *
	 * @param int  $post_id Post ID.
	 * @param bool $force   True to delete for good.
	 * @return string|\WP_Error 'trashed' or 'deleted': what really happened.
	 */
	protected function trash_or_delete( int $post_id, bool $force ): string|\WP_Error {
		$is_file = 'attachment' === get_post_type( $post_id );

		if ( ! $force && ( ! EMPTY_TRASH_DAYS || ( $is_file && ! MEDIA_TRASH ) ) ) {
			return $this->error( __( 'This site has no trash for this item, so nothing was deleted. Set force to true to delete it for good.', 'my-site-hand' ), 'no_trash' );
		}

		if ( ! $force && 'trash' === get_post_status( $post_id ) ) {
			return 'trashed';
		}

		$result = $force ? wp_delete_post( $post_id, true ) : wp_trash_post( $post_id );

		if ( ! $result ) {
			return $this->error( __( 'Failed to delete post.', 'my-site-hand' ) );
		}

		return $force ? 'deleted' : 'trashed';
	}

	/**
	 * Check if the given user has a capability.
	 *
	 * When user_id is 0, checks the currently logged-in user.
	 *
	 * @param string $cap     Capability to check.
	 * @param int    $user_id User ID (0 = current user).
	 * @param mixed  ...$args Optional object ID (and more) for meta capabilities.
	 * @return bool
	 */
	protected function user_can( string $cap, int $user_id = 0, mixed ...$args ): bool {
		if ( 0 === $user_id ) {
			return current_user_can( $cap, ...$args );
		}
		$user = get_user_by( 'id', $user_id );
		return $user ? $user->has_cap( $cap, ...$args ) : false;
	}

	/**
	 * Permission check for read abilities that filter their results per item.
	 * Records the token's user so results only include what that user may read.
	 *
	 * @param int $user_id Token owner (0 = current user).
	 * @return bool
	 */
	public function record_caller( int $user_id = 0 ): bool {
		$this->acting_user_id = $user_id;
		return true;
	}

	/**
	 * Check if a user may read a post.
	 *
	 * Published posts of public post types can be read by anyone. Anything
	 * else needs read_post or edit_post. With $content, password-protected
	 * posts need edit_post.
	 *
	 * @param \WP_Post $post    Post.
	 * @param int      $user_id User ID (0 = current user).
	 * @param bool     $content Whether the post content is returned.
	 * @return bool
	 */
	protected function can_read_post( \WP_Post $post, int $user_id, bool $content = false ): bool {
		if ( $this->user_can( 'edit_post', $user_id, $post->ID ) ) {
			return true;
		}
		if ( $content && '' !== $post->post_password ) {
			return false;
		}
		return is_post_publicly_viewable( $post ) || $this->user_can( 'read_post', $user_id, $post->ID );
	}

	/**
	 * Write post meta for each key the user may edit.
	 *
	 * Protected keys are refused, except the plugin's own SEO keys.
	 *
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $meta    Meta key => value.
	 * @param int                  $user_id User ID (0 = current user).
	 * @return array<int, string> Keys that were refused.
	 */
	protected function update_allowed_post_meta( int $post_id, array $meta, int $user_id ): array {
		$rejected = [];
		foreach ( $meta as $raw_key => $value ) {
			$key = sanitize_key( (string) $raw_key );
			if ( in_array( $key, self::PLUGIN_META_KEYS, true ) ) {
				$allowed = $this->user_can( 'edit_post', $user_id, $post_id );
			} else {
				$allowed = '' !== $key && ! is_protected_meta( $key, 'post' ) && $this->user_can( 'edit_post_meta', $user_id, $post_id, $key );
			}
			if ( ! $allowed ) {
				$rejected[] = (string) $raw_key;
				continue;
			}
			update_post_meta( $post_id, $key, $value );
		}
		return $rejected;
	}
}




