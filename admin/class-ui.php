<?php
/**
 * Small drawing helpers shared by the admin templates.
 *
 * @package MySiteHand
 */

namespace MySiteHand\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Icons, avatars and the page list.
 */
class UI {

	/**
	 * Inner shapes of each icon, drawn on a 24x24 grid.
	 *
	 * @var array<string, string>
	 */
	private const ICONS = [
		'home'     => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
		'website'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
		'checkup'  => '<path d="M3 12h4l3-7 4 14 3-7h4"/>',
		'ai'       => '<path d="M20 12a8 8 0 0 1-8 8 8.6 8.6 0 0 1-3.6-.8L4 20l.9-3.9A8 8 0 1 1 20 12z"/>',
		'history'  => '<path d="M4 5v5h5"/><path d="M4.6 14a8 8 0 1 0 .8-6.6L4 10"/><path d="M12 8v4l3 2"/>',
		'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
		'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.6 2.2c-.7.4-1.1.9-1.1 1.8M12 16.8v.1"/>',
		'link'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3A4 4 0 0 0 13 5.3l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'image'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m4 18 5-5 3 3 3-3 5 5"/>',
		'page'     => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
		'plug'     => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4"/>',
		'shield'   => '<path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6z"/><path d="m9 12 2 2 4-4"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'person'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'check'    => '<path d="m5 12 5 5 9-10"/>',
		'cross'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'chevron'  => '<path d="m6 9 6 6 6-6"/>',
		'pencil'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
		'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'copy'     => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4V5a1 1 0 0 1 1-1h10v1"/>',
		'pause'    => '<path d="M9 5v14M15 5v14"/>',
		'play'     => '<path d="M7 5l12 7-12 7z"/>',
		'undo'     => '<path d="M4 5v5h5"/><path d="M5 10a8 8 0 1 1-1 5"/>',
		'spark'    => '<path d="M12 4l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>',
	];

	/**
	 * Logos of AI apps, on a 24x24 grid. Shapes from Simple Icons (CC0). The
	 * logos are trademarks of their owners and only point out their apps.
	 *
	 * @var array<string, string>
	 */
	private const LOGOS = [
		'cursor'  => 'M11.503.131 1.891 5.678a.84.84 0 0 0-.42.726v11.188c0 .3.162.575.42.724l9.609 5.55a1 1 0 0 0 .998 0l9.61-5.55a.84.84 0 0 0 .42-.724V6.404a.84.84 0 0 0-.42-.726L12.497.131a1.01 1.01 0 0 0-.996 0M2.657 6.338h18.55c.263 0 .43.287.297.515L12.23 22.918c-.062.107-.229.064-.229-.06V12.335a.59.59 0 0 0-.295-.51l-9.11-5.257c-.109-.063-.064-.23.061-.23',
		'vscode'  => 'M90.767 127.126a7.968 7.968 0 0 0 6.35-.244l26.353-12.681a8 8 0 0 0 4.53-7.209V21.009a8 8 0 0 0-4.53-7.21L97.117 1.12a7.97 7.97 0 0 0-9.093 1.548l-50.45 46.026L15.6 32.013a5.328 5.328 0 0 0-6.807.302l-7.048 6.411a5.335 5.335 0 0 0-.006 7.888L20.796 64 1.74 81.387a5.336 5.336 0 0 0 .006 7.887l7.048 6.411a5.327 5.327 0 0 0 6.807.303l21.974-16.68 50.45 46.025a7.96 7.96 0 0 0 2.743 1.793Zm5.252-92.183L57.74 64l38.28 29.058V34.943Z',
		'claude'  => 'm4.7144 15.9555 4.7174-2.6471.079-.2307-.079-.1275h-.2307l-.7893-.0486-2.6956-.0729-2.3375-.0971-2.2646-.1214-.5707-.1215-.5343-.7042.0546-.3522.4797-.3218.686.0608 1.5179.1032 2.2767.1578 1.6514.0972 2.4468.255h.3886l.0546-.1579-.1336-.0971-.1032-.0972L6.973 9.8356l-2.55-1.6879-1.3356-.9714-.7225-.4918-.3643-.4614-.1578-1.0078.6557-.7225.8803.0607.2246.0607.8925.686 1.9064 1.4754 2.4893 1.8336.3643.3035.1457-.1032.0182-.0728-.164-.2733-1.3539-2.4467-1.445-2.4893-.6435-1.032-.17-.6194c-.0607-.255-.1032-.4674-.1032-.7285L6.287.1335 6.6997 0l.9957.1336.419.3642.6192 1.4147 1.0018 2.2282 1.5543 3.0296.4553.8985.2429.8318.091.255h.1579v-.1457l.1275-1.706.2368-2.0947.2307-2.6957.0789-.7589.3764-.9107.7468-.4918.5828.2793.4797.686-.0668.4433-.2853 1.8517-.5586 2.9021-.3643 1.9429h.2125l.2429-.2429.9835-1.3053 1.6514-2.0643.7286-.8196.85-.9046.5464-.4311h1.0321l.759 1.1293-.34 1.1657-1.0625 1.3478-.8804 1.1414-1.2628 1.7-.7893 1.36.0729.1093.1882-.0183 2.8535-.607 1.5421-.2794 1.8396-.3157.8318.3886.091.3946-.3278.8075-1.967.4857-2.3072.4614-3.4364.8136-.0425.0304.0486.0607 1.5482.1457.6618.0364h1.621l3.0175.2247.7892.522.4736.6376-.079.4857-1.2142.6193-1.6393-.3886-3.825-.9107-1.3113-.3279h-.1822v.1093l1.0929 1.0686 2.0035 1.8092 2.5075 2.3314.1275.5768-.3218.4554-.34-.0486-2.2039-1.6575-.85-.7468-1.9246-1.621h-.1275v.17l.4432.6496 2.3436 3.5214.1214 1.0807-.17.3521-.6071.2125-.6679-.1214-1.3721-1.9246L14.38 17.959l-1.1414-1.9428-.1397.079-.674 7.2552-.3156.3703-.7286.2793-.6071-.4614-.3218-.7468.3218-1.4753.3886-1.9246.3157-1.53.2853-1.9004.17-.6314-.0121-.0425-.1397.0182-1.4328 1.9672-2.1796 2.9446-1.7243 1.8456-.4128.164-.7164-.3704.0667-.6618.4008-.5889 2.386-3.0357 1.4389-1.882.929-1.0868-.0062-.1579h-.0546l-6.3385 4.1164-1.1293.1457-.4857-.4554.0608-.7467.2307-.2429 1.9064-1.3114Z',
		'chatgpt' => 'M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z',
	];

	/**
	 * Drawing size of the logos that are not 24 wide.
	 *
	 * @var array<string, int>
	 */
	private const LOGO_SIZES = [
		'cursor' => 24,
		'vscode' => 128,
	];

	/**
	 * Print an icon. Decorative: the text next to it carries the meaning.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Size in pixels.
	 * @return void
	 */
	public static function icon( string $name, int $size = 20 ): void {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return;
		}

		printf(
			'<svg class="msh-ico" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
			absint( $size ),
			self::ICONS[ $name ] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Constant defined above, never user input.
		);
	}

	/**
	 * Which well-known AI app this is.
	 *
	 * An app chooses its own name when it signs in, so the domain it signed in
	 * through decides. The name counts only when there is no domain.
	 *
	 * @param string $name Name of the connection.
	 * @param string $host Domain it signed in through, or ''.
	 * @return string Key of LOGOS, or ''.
	 */
	public static function brand( string $name, string $host = '' ): string {
		if ( '' === $host && preg_match( '/\bcursor\b/i', $name ) ) {
			return 'cursor';
		}
		if ( '' === $host && preg_match( '/\b(vs ?code|visual studio code)\b/i', $name ) ) {
			return 'vscode';
		}

		if ( '' !== $host ) {
			return [
				'claude.ai'   => 'claude',
				'claude.com'  => 'claude',
				'chatgpt.com' => 'chatgpt',
			][ $host ] ?? '';
		}

		if ( preg_match( '/\bclaude\b/i', $name ) ) {
			return 'claude';
		}

		return preg_match( '/\bchat ?gpt\b/i', $name ) ? 'chatgpt' : '';
	}

	/**
	 * Print the logo of an AI app. Decorative: its name stands next to it.
	 *
	 * @param string $brand Key of LOGOS.
	 * @param int    $size  Size in pixels.
	 * @return void
	 */
	public static function logo( string $brand, int $size = 26 ): void {
		if ( ! isset( self::LOGOS[ $brand ] ) ) {
			return;
		}

		printf(
			'<svg class="msh-logo msh-logo--%1$s" width="%2$d" height="%2$d" viewBox="0 0 %4$d %4$d" fill="currentColor" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="%3$s"/></svg>',
			esc_attr( $brand ),
			absint( $size ),
			esc_attr( self::LOGOS[ $brand ] ),
			absint( self::LOGO_SIZES[ $brand ] ?? 24 )
		);
	}

	/**
	 * Print a badge: the logo of a well-known AI app, or the first letter of
	 * the name.
	 *
	 * @param string $name Person or AI app.
	 * @param bool   $app  True for an AI app, false for a person.
	 * @param string $host Domain the app signed in through, or ''.
	 * @return void
	 */
	public static function avatar( string $name, bool $app, string $host = '' ): void {
		$brand = $app ? self::brand( $name, $host ) : '';

		if ( '' !== $brand ) {
			echo '<span class="msh-avatar msh-avatar--app msh-avatar--' . esc_attr( $brand ) . '" aria-hidden="true">';
			self::logo( $brand );
			echo '</span>';
			return;
		}

		$letter = '' !== $name ? mb_substr( $name, 0, 1 ) : '?';

		printf(
			'<span class="msh-avatar%1$s" aria-hidden="true">%2$s</span>',
			$app ? ' msh-avatar--app' : '',
			esc_html( $letter )
		);
	}

	/**
	 * The three main places, in order.
	 *
	 * @return array<string, array{label: string, icon: string}> Keyed by page slug.
	 */
	public static function places(): array {
		return [
			'my-site-hand'        => [ 'label' => __( 'Website', 'my-site-hand' ), 'icon' => 'website' ],
			'my-site-hand-tokens' => [ 'label' => __( 'AI apps', 'my-site-hand' ), 'icon' => 'ai' ],
			'my-site-hand-audit'  => [ 'label' => __( 'History', 'my-site-hand' ), 'icon' => 'history' ],
		];
	}

	/**
	 * Settings and Help, shown quietly at the end of the bar.
	 *
	 * @return array<string, array{label: string, icon: string}> Keyed by page slug.
	 */
	public static function side_places(): array {
		return [
			'my-site-hand-settings'      => [ 'label' => __( 'Settings', 'my-site-hand' ), 'icon' => 'settings' ],
			'my-site-hand-documentation' => [ 'label' => __( 'Help', 'my-site-hand' ), 'icon' => 'help' ],
		];
	}

	/**
	 * Whether Freemius still waits for an answer to its opt-in question.
	 *
	 * @return bool
	 */
	public static function is_asking_to_opt_in(): bool {
		return function_exists( 'mysitehand_fs' ) && mysitehand_fs()->is_activation_mode();
	}

	/**
	 * Address of the website about this plugin, opened only by a click.
	 *
	 * @param string $place Where the link is, so visits can be told apart. Nothing about the site is sent.
	 * @return string
	 */
	public static function tour_url( string $place ): string {
		return 'https://mysitehand.netlify.app/?utm_source=plugin&utm_medium=' . rawurlencode( $place );
	}

	/**
	 * Pages without a tab of their own, and the tab they belong to.
	 *
	 * @return array<string, string> Page slug to parent page slug.
	 */
	public static function parents(): array {
		return [
			'my-site-hand-builder'         => 'my-site-hand',
			'my-site-hand-health'          => 'my-site-hand',
			'my-site-hand-abilities'       => 'my-site-hand-tokens',
			'my-site-hand-tools'           => 'my-site-hand-documentation',
			'my-site-hand-feature-request' => 'my-site-hand-documentation',
		];
	}

	/**
	 * Print one problem of the checkup.
	 *
	 * The repair control inside .msh-hissue-fix is built by health-scan.js from
	 * the data attributes, so rows printed here and rows added after a scan
	 * behave the same.
	 *
	 * @param array<string, mixed> $issue    Issue from the stored report.
	 * @param string               $check_id Check it belongs to.
	 * @return void
	 */
	public static function issue_row( array $issue, string $check_id ): void {
		$fix_meta = wp_json_encode($issue['fix_meta'] ?? []);
		?>
	<li class="msh-hissue msh-hissue--<?php echo esc_attr($issue['severity']); ?>"
		data-check="<?php echo esc_attr($check_id); ?>"
		data-object-id="<?php echo esc_attr((string) ($issue['object_id'] ?? '')); ?>"
		data-fix-type="<?php echo esc_attr((string) ($issue['fix_type'] ?? '')); ?>"
		data-fix-meta="<?php echo esc_attr(false !== $fix_meta ? $fix_meta : '{}'); ?>"
		data-severity="<?php echo esc_attr($issue['severity']); ?>">
		<div class="msh-hissue-main">
			<span class="msh-hissue-title"><?php echo esc_html($issue['title']); ?></span>
			<?php if (!empty($issue['context'])): ?>
				<span class="msh-hissue-context"><?php echo esc_html($issue['context']); ?></span>
			<?php endif; ?>
		</div>
		<div class="msh-hissue-fix"></div>
		<?php if (!empty($issue['link'])): ?>
			<a class="msh-hissue-link" href="<?php echo esc_url($issue['link']); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e('Open in WordPress', 'my-site-hand'); ?>
			</a>
		<?php endif; ?>
	</li>
		<?php
	}
}
