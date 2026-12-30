<?php
/**
 * The contact form block.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Contact_Form class.
 *
 * Name, email and message. A message is emailed to the site and kept in
 * WordPress, where only administrators can read it, so nothing is lost when
 * a server cannot send email.
 *
 * The address messages go to is read from the saved page, never from the
 * request, so the form cannot be used to send mail to anyone else. There is
 * no nonce: the form changes nothing on behalf of the visitor, and pages are
 * often cached for longer than a nonce lives.
 */
class Contact_Form {

	/**
	 * Block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'my-site-hand/contact-form';

	/**
	 * Post type that keeps the messages.
	 *
	 * @var string
	 */
	public const POST_TYPE = 'mysitehand_message';

	/**
	 * Messages one visitor may send in ten minutes.
	 *
	 * @var int
	 */
	private const LIMIT = 5;

	/**
	 * What was typed and what is wrong with it, when a message was refused.
	 *
	 * @var array<string, mixed>
	 */
	private static array $failed = [];

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', [ $this, 'register' ] );
		add_action( 'template_redirect', [ $this, 'receive' ], 1 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'column' ], 10, 2 );
		add_filter( 'post_row_actions', [ $this, 'row_actions' ], 10, 2 );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, [ $this, 'bulk_actions' ] );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ $this, 'meta_boxes' ] );
		add_action( 'admin_menu', [ $this, 'menu' ], 99 );

		add_filter( 'wp_privacy_personal_data_exporters', [ $this, 'exporters' ] );
		add_filter( 'wp_privacy_personal_data_erasers', [ $this, 'erasers' ] );
	}

	/**
	 * Register the block and the post type.
	 *
	 * @return void
	 */
	public function register(): void {
		$manage = array_fill_keys(
			[ 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'delete_posts', 'publish_posts', 'read_private_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ],
			'manage_options'
		);

		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'               => __( 'Messages', 'my-site-hand' ),
					'singular_name'      => __( 'Message', 'my-site-hand' ),
					'edit_item'          => __( 'Message', 'my-site-hand' ),
					'search_items'       => __( 'Search messages', 'my-site-hand' ),
					'not_found'          => __( 'No messages yet.', 'my-site-hand' ),
					'not_found_in_trash' => __( 'No messages in the trash.', 'my-site-hand' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'can_export'          => true,
				'supports'            => false,
				'capabilities'        => $manage + [ 'create_posts' => 'do_not_allow' ],
				'map_meta_cap'        => false,
			]
		);

		wp_register_script( 'mysitehand-contact-form-editor', MYSITEHAND_URL . 'assets/js/contact-form-block.js', [ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ], MYSITEHAND_VERSION, true );
		wp_set_script_translations( 'mysitehand-contact-form-editor', 'my-site-hand' );
		wp_register_style( 'mysitehand-contact-form', MYSITEHAND_URL . 'assets/css/contact-form.css', [], MYSITEHAND_VERSION );

		register_block_type(
			self::BLOCK,
			[
				'api_version'           => 3,
				'title'                 => __( 'Contact form', 'my-site-hand' ),
				'category'              => 'widgets',
				'attributes'            => [
					'to'     => [ 'type' => 'string', 'default' => '' ],
					'button' => [ 'type' => 'string', 'default' => '' ],
					'thanks' => [ 'type' => 'string', 'default' => '' ],
				],
				'supports'              => [ 'html' => false ],
				'editor_script_handles' => [ 'mysitehand-contact-form-editor' ],
				'style_handles'         => [ 'mysitehand-contact-form' ],
				'render_callback'       => [ $this, 'render' ],
			]
		);
	}

	/**
	 * What tells one form on a page from another: its settings.
	 *
	 * @param array<string, mixed> $attrs Settings.
	 * @return string
	 */
	private static function key( array $attrs ): string {
		return substr( md5( (string) wp_json_encode( [ (string) ( $attrs['to'] ?? '' ), (string) ( $attrs['button'] ?? '' ), (string) ( $attrs['thanks'] ?? '' ) ] ) ), 0, 8 );
	}

	/**
	 * The form.
	 *
	 * @param array<string, mixed> $attrs Settings.
	 * @return string
	 */
	public function render( $attrs ): string {
		$attrs = (array) $attrs;
		$key   = self::key( $attrs );
		$id    = wp_unique_id( 'msh-form-' );
		$wrap  = get_block_wrapper_attributes( [ 'id' => 'msh-form-' . $key ] );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses which text to show.
		$sent = isset( $_GET['mysitehand-sent'] ) ? sanitize_key( wp_unslash( (string) $_GET['mysitehand-sent'] ) ) : '';
		if ( $sent === $key ) {
			$thanks = trim( (string) ( $attrs['thanks'] ?? '' ) );
			return '<div ' . $wrap . '><p class="msh-form-done" role="status">' . esc_html( '' !== $thanks ? $thanks : __( 'Thank you. Your message is on its way and we will reply soon.', 'my-site-hand' ) ) . '</p></div>';
		}

		$failed  = ( self::$failed['key'] ?? '' ) === $key ? self::$failed : [];
		$button  = trim( (string) ( $attrs['button'] ?? '' ) );
		$preview = Plugin::get_instance()->get_site_preview()->is_active() || ( defined( 'REST_REQUEST' ) && REST_REQUEST );
		$fields  = [
			'name'    => [ __( 'Your name', 'my-site-hand' ), 'text', 'name' ],
			'email'   => [ __( 'Your email', 'my-site-hand' ), 'email', 'email' ],
			'message' => [ __( 'Message', 'my-site-hand' ), 'textarea', '' ],
		];

		ob_start();
		?>
		<div <?php echo $wrap; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>>
			<form method="post" action="#msh-form-<?php echo esc_attr( $key ); ?>"<?php echo $preview ? ' onsubmit="return false"' : ''; ?>>
				<?php if ( $failed ) : ?>
					<p class="msh-form-error" role="alert"><?php echo esc_html( $failed['error'] ); ?></p>
				<?php endif; ?>
				<?php foreach ( $fields as $name => list( $label, $type, $auto ) ) : ?>
					<p class="msh-form-field">
						<label for="<?php echo esc_attr( $id . $name ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php if ( 'textarea' === $type ) : ?>
							<textarea id="<?php echo esc_attr( $id . $name ); ?>" name="mysitehand_<?php echo esc_attr( $name ); ?>" rows="6" maxlength="5000" required><?php echo esc_textarea( $failed[ $name ] ?? '' ); ?></textarea>
						<?php else : ?>
							<input id="<?php echo esc_attr( $id . $name ); ?>" type="<?php echo esc_attr( $type ); ?>" name="mysitehand_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $failed[ $name ] ?? '' ); ?>" maxlength="200" autocomplete="<?php echo esc_attr( $auto ); ?>" required>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
				<p class="msh-form-more" aria-hidden="true">
					<label for="<?php echo esc_attr( $id ); ?>more"><?php esc_html_e( 'Leave this empty', 'my-site-hand' ); ?></label>
					<input id="<?php echo esc_attr( $id ); ?>more" type="text" name="mysitehand_more" value="" tabindex="-1" autocomplete="off">
				</p>
				<input type="hidden" name="mysitehand_form" value="<?php echo esc_attr( $key ); ?>">
				<input type="hidden" name="mysitehand_time" value="<?php echo esc_attr( (string) time() ); ?>">
				<div class="wp-block-button">
					<button type="<?php echo $preview ? 'button' : 'submit'; ?>" class="wp-block-button__link wp-element-button"><?php echo esc_html( '' !== $button ? $button : __( 'Send message', 'my-site-hand' ) ); ?></button>
				</div>
			</form>
		</div>
		<?php
		return trim( (string) preg_replace( '/>\s+</', '><', (string) ob_get_clean() ) );
	}

	/**
	 * Take in a sent form, before anything is printed.
	 *
	 * @return void
	 */
	public function receive(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- See the note on the class.
		if ( ! isset( $_POST['mysitehand_form'], $_POST['mysitehand_email'], $_POST['mysitehand_message'] ) || Plugin::get_instance()->get_site_preview()->is_active() ) {
			return;
		}

		$text  = static fn( string $field ): string => is_string( $_POST[ $field ] ?? null ) ? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) : '';
		$key   = sanitize_key( $text( 'mysitehand_form' ) );
		$name  = mb_substr( sanitize_text_field( $text( 'mysitehand_name' ) ), 0, 200 );
		$email = (string) sanitize_email( $text( 'mysitehand_email' ) );
		$body  = trim( mb_substr( $text( 'mysitehand_message' ), 0, 5000 ) );
		$bot   = '' !== $text( 'mysitehand_more' ) || time() - (int) $text( 'mysitehand_time' ) < 2;
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$back = add_query_arg( 'mysitehand-sent', $key, remove_query_arg( 'mysitehand-sent' ) ) . '#msh-form-' . $key;
		if ( $bot ) {
			// Say thank you and forget it.
			wp_safe_redirect( $back, 303 );
			exit;
		}

		$error = '';
		if ( '' === $name || '' === $body ) {
			$error = __( 'Please fill in your name and a message.', 'my-site-hand' );
		} elseif ( ! is_email( $email ) ) {
			$error = __( 'Please check your email address.', 'my-site-hand' );
		} elseif ( ! $this->allowed() ) {
			$error = __( 'That is a lot of messages. Please wait a few minutes and try again.', 'my-site-hand' );
		}

		if ( '' === $error ) {
			$saved = wp_insert_post(
				[
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'private',
					'post_title'   => wp_slash( $name ),
					'post_content' => wp_slash( $body ),
					'meta_input'   => [
						'_mysitehand_email' => $email,
						'_mysitehand_page'  => (int) get_queried_object_id(),
					],
				]
			);
			$mailed = $this->mail( $this->recipient( $key ), $name, $email, $body );
			if ( ! $saved && ! $mailed ) {
				$error = __( 'Your message could not be sent. Please try again, or contact us another way.', 'my-site-hand' );
			}
		}

		if ( '' !== $error ) {
			self::$failed = [
				'key'     => $key,
				'error'   => $error,
				'name'    => $name,
				'email'   => sanitize_text_field( mb_substr( $text( 'mysitehand_email' ), 0, 200 ) ),
				'message' => $body,
			];
			return;
		}

		wp_safe_redirect( $back, 303 );
		exit;
	}

	/**
	 * Count this visitor's messages.
	 *
	 * @return bool Whether one more is fine.
	 */
	private function allowed(): bool {
		$from  = sanitize_text_field( wp_unslash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ) );
		$name  = 'mysitehand_form_' . substr( hash_hmac( 'sha256', $from, wp_salt() ), 0, 24 );
		$count = (int) get_transient( $name );
		if ( $count >= self::LIMIT ) {
			return false;
		}
		set_transient( $name, $count + 1, 10 * MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Who gets the messages of a form on the page being shown.
	 *
	 * @param string $key Form.
	 * @return string
	 */
	private function recipient( string $key ): string {
		$post = get_queried_object();
		$to   = '';

		$walk = static function ( array $blocks ) use ( &$walk, &$to, $key ): void {
			foreach ( $blocks as $block ) {
				if ( self::BLOCK === $block['blockName'] && self::key( $block['attrs'] ) === $key ) {
					$to = (string) ( $block['attrs']['to'] ?? '' );
				}
				$walk( $block['innerBlocks'] );
			}
		};
		if ( $post instanceof \WP_Post ) {
			$walk( parse_blocks( $post->post_content ) );
		}

		return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
	}

	/**
	 * Email a message.
	 *
	 * @param string $to    Recipient.
	 * @param string $name  Sender's name.
	 * @param string $email Sender's address.
	 * @param string $body  Message.
	 * @return bool
	 */
	private function mail( string $to, string $name, string $email, string $body ): bool {
		$site = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
		return wp_mail(
			$to,
			/* translators: 1: site title 2: sender's name */
			sprintf( __( '[%1$s] Message from %2$s', 'my-site-hand' ), $site, $name ),
			$body . "\n\n-- \n" . $name . "\n" . $email . "\n" . get_permalink( get_queried_object_id() ),
			[ 'Reply-To: ' . str_replace( [ '"', '<', '>', ',', ';', ':' ], '', $name ) . ' <' . $email . '>' ]
		);
	}

	/* ------------------------------------------------------------------ */
	/* Reading messages                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Show the menu item once there is something to read.
	 *
	 * @return void
	 */
	public function menu(): void {
		if ( array_sum( (array) wp_count_posts( self::POST_TYPE ) ) > 0 ) {
			add_submenu_page( 'my-site-hand', __( 'Messages', 'my-site-hand' ), __( 'Messages', 'my-site-hand' ), 'manage_options', 'edit.php?post_type=' . self::POST_TYPE );
		}
	}

	/**
	 * List columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( $columns ): array {
		return [
			'cb'          => $columns['cb'] ?? '',
			'title'       => __( 'From', 'my-site-hand' ),
			'mysitehand_email'   => __( 'Email', 'my-site-hand' ),
			'mysitehand_message' => __( 'Message', 'my-site-hand' ),
			'date'        => __( 'Date', 'my-site-hand' ),
		];
	}

	/**
	 * One list cell.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Message id.
	 * @return void
	 */
	public function column( $column, $post_id ): void {
		if ( 'mysitehand_email' === $column ) {
			$email = (string) get_post_meta( $post_id, '_mysitehand_email', true );
			echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		} elseif ( 'mysitehand_message' === $column ) {
			echo esc_html( wp_trim_words( get_post( $post_id )->post_content, 20 ) );
		}
	}

	/**
	 * Messages can be read and thrown away, not edited.
	 *
	 * @param array<string, string> $actions Actions.
	 * @param \WP_Post              $post    Post.
	 * @return array<string, string>
	 */
	public function row_actions( $actions, $post ) {
		if ( self::POST_TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = '<a href="' . esc_url( (string) get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Read', 'my-site-hand' ) . '</a>';
			}
		}
		return $actions;
	}

	/**
	 * No bulk editing.
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public function bulk_actions( $actions ): array {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * The message on its own screen.
	 *
	 * @return void
	 */
	public function meta_boxes(): void {
		remove_meta_box( 'submitdiv', self::POST_TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::POST_TYPE, 'normal' );
		add_meta_box(
			'msh-message',
			__( 'Message', 'my-site-hand' ),
			static function ( \WP_Post $post ): void {
				$email = (string) get_post_meta( $post->ID, '_mysitehand_email', true );
				echo '<p><strong>' . esc_html( $post->post_title ) . '</strong> &lt;<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>&gt;<br>' . esc_html( (string) get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post ) ) . '</p>';
				echo wp_kses_post( wpautop( esc_html( $post->post_content ) ) );
				echo '<p><a class="button button-primary" href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html__( 'Reply by email', 'my-site-hand' ) . '</a></p>';
			},
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/* ------------------------------------------------------------------ */
	/* Personal data                                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * Messages from one address.
	 *
	 * @param string $email Address.
	 * @param int    $page  Page of results.
	 * @return array<int, \WP_Post>
	 */
	private function from( string $email, int $page ): array {
		return get_posts(
			[
				'post_type'      => self::POST_TYPE,
				'post_status'    => [ 'private', 'publish', 'trash' ],
				'posts_per_page' => 50,
				'paged'          => $page,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- A privacy request, run by hand.
				'meta_key'       => '_mysitehand_email',
				'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		);
	}

	/**
	 * Add messages to a personal data export.
	 *
	 * @param array<string, mixed> $exporters Exporters.
	 * @return array<string, mixed>
	 */
	public function exporters( $exporters ): array {
		$exporters['my-site-hand-messages'] = [
			'exporter_friendly_name' => __( 'Contact form messages', 'my-site-hand' ),
			'callback'               => function ( $email, $page = 1 ): array {
				$posts = $this->from( (string) $email, (int) $page );
				$data  = [];
				foreach ( $posts as $post ) {
					$data[] = [
						'group_id'    => 'msh-messages',
						'group_label' => __( 'Contact form messages', 'my-site-hand' ),
						'item_id'     => 'msh-message-' . $post->ID,
						'data'        => [
							[ 'name' => __( 'Name', 'my-site-hand' ), 'value' => $post->post_title ],
							[ 'name' => __( 'Email', 'my-site-hand' ), 'value' => $email ],
							[ 'name' => __( 'Date', 'my-site-hand' ), 'value' => $post->post_date ],
							[ 'name' => __( 'Message', 'my-site-hand' ), 'value' => $post->post_content ],
						],
					];
				}
				return [
					'data' => $data,
					'done' => count( $posts ) < 50,
				];
			},
		];
		return $exporters;
	}

	/**
	 * Remove messages on a personal data erasure request.
	 *
	 * @param array<string, mixed> $erasers Erasers.
	 * @return array<string, mixed>
	 */
	public function erasers( $erasers ): array {
		$erasers['my-site-hand-messages'] = [
			'eraser_friendly_name' => __( 'Contact form messages', 'my-site-hand' ),
			'callback'             => function ( $email ): array {
				// Always the first page: the ones before are gone by then.
				$posts = $this->from( (string) $email, 1 );
				foreach ( $posts as $post ) {
					wp_delete_post( $post->ID, true );
				}
				return [
					'items_removed'  => (bool) $posts,
					'items_retained' => false,
					'messages'       => [],
					'done'           => count( $posts ) < 50,
				];
			},
		];
		return $erasers;
	}
}
