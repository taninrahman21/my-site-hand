<?php
/**
 * Public, tokenized Site Health report.
 *
 * Served to anyone holding the link, logged in or not. It renders ONLY the
 * redacted payload built by Shared_Reports::build_payload() — it never sees
 * the stored report, has no access to one, and must never be given one. If a
 * value is not in the payload it cannot appear on this page, which is the
 * entire point of building that payload separately.
 *
 * No admin stylesheet, no script and no nonce. One stylesheet of its own.
 *
 * Expects:
 *   $my_site_hand_payload array The redacted snapshot.
 *   $my_site_hand_expires string Expiry, as a formatted local date.
 *
 * @package MySiteHand
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.Commenting.DocComment.MissingShort -- Type hints for the caller's locals, not documented blocks.
/** @var array<string, mixed> $my_site_hand_payload The redacted snapshot. */
/** @var string $my_site_hand_expires Expiry, formatted for display. */
// phpcs:enable Generic.Commenting.DocComment.MissingShort

$my_site_hand_delta = isset( $my_site_hand_payload['previous_score'] ) && null !== $my_site_hand_payload['previous_score']
	? (int) $my_site_hand_payload['score'] - (int) $my_site_hand_payload['previous_score']
	: null;

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="referrer" content="no-referrer">
	<title><?php
		printf(
			/* translators: %s: site name */
			esc_html__( 'Site Health Report — %s', 'my-site-hand' ),
			esc_html( (string) $my_site_hand_payload['site_name'] )
		);
	?></title>
	<?php
	wp_register_style('mysitehand-report-shared', MYSITEHAND_URL . 'assets/css/report-shared.css', [], MYSITEHAND_VERSION);
	wp_print_styles('mysitehand-report-shared');
	?>
</head>
<body>

	<main class="msh-card">
		<h1 class="msh-site-name"><?php echo esc_html( (string) $my_site_hand_payload['site_name'] ); ?></h1>
		<p class="msh-scanned"><?php
			printf(
				/* translators: %s: date the scan ran */
				esc_html__( 'Site health scan of %s', 'my-site-hand' ),
				esc_html( wp_date( get_option( 'date_format' ), (int) $my_site_hand_payload['generated_at'] ) )
			);
		?></p>

		<div class="msh-score">
			<span class="msh-score-num msh-band-<?php echo esc_attr( (string) $my_site_hand_payload['band'] ); ?>">
				<?php echo esc_html( (string) $my_site_hand_payload['score'] ); ?>
			</span>
			<span class="msh-score-of"><?php esc_html_e( '/ 100', 'my-site-hand' ); ?></span>
			<span class="msh-score-band msh-band-<?php echo esc_attr( (string) $my_site_hand_payload['band'] ); ?>">
				<?php echo esc_html( (string) $my_site_hand_payload['band_label'] ); ?>
			</span>
			<?php if ( null !== $my_site_hand_delta ) : ?>
				<span class="msh-score-delta"><?php
					printf(
						/* translators: %s: signed score change such as "+6" */
						esc_html__( '%s since the previous scan', 'my-site-hand' ),
						esc_html( ( $my_site_hand_delta >= 0 ? '+' : '' ) . $my_site_hand_delta )
					);
				?></span>
			<?php endif; ?>
		</div>

		<table class="msh-checks">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Check', 'my-site-hand' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Issues found', 'my-site-hand' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( (array) $my_site_hand_payload['checks'] as $my_site_hand_check ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $my_site_hand_check['label'] ); ?></td>
						<td>
							<?php
							$my_site_hand_status = (string) $my_site_hand_check['status'];
							$my_site_hand_count  = (int) $my_site_hand_check['issue_count'];

							if ( 'skipped' === $my_site_hand_status ) {
								echo '<span class="msh-count msh-count--muted">' . esc_html__( 'Not applicable', 'my-site-hand' ) . '</span>';
							} elseif ( 'error' === $my_site_hand_status ) {
								echo '<span class="msh-count msh-count--muted">' . esc_html__( 'Could not run', 'my-site-hand' ) . '</span>';
							} elseif ( 0 === $my_site_hand_count ) {
								echo '<span class="msh-count msh-count--clean">' . esc_html__( 'Nothing found', 'my-site-hand' ) . '</span>';
							} else {
								printf(
									'<span class="msh-count msh-band-%1$s">%2$s</span>',
									esc_attr( (string) $my_site_hand_check['severity'] ),
									esc_html(
										sprintf(
											/* translators: %d: number of issues */
											_n( '%d issue', '%d issues', $my_site_hand_count, 'my-site-hand' ),
											$my_site_hand_count
										)
									)
								);
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="msh-note">
			<p><?php esc_html_e( 'This is a summary. It shows how many issues each check found and nothing about what they were — no file names, no page addresses, no plugin or version details.', 'my-site-hand' ); ?></p>
			<p><?php
				printf(
					/* translators: %s: date the link stops working */
					esc_html__( 'This link stops working on %s.', 'my-site-hand' ),
					esc_html( $my_site_hand_expires )
				);
			?></p>
		</div>
	</main>

	<p class="msh-foot">
		<?php esc_html_e( 'Generated by My Site Hand', 'my-site-hand' ); ?> —
		<a href="https://wordpress.org/plugins/my-site-hand/" rel="noopener noreferrer nofollow">wordpress.org/plugins/my-site-hand</a>
	</p>

</body>
</html>
