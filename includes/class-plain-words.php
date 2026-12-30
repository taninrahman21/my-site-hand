<?php
/**
 * Everyday wording for checkup results.
 *
 * @package MySiteHand
 */

namespace MySiteHand;

defined( 'ABSPATH' ) || exit;

/**
 * Turns check ids and counts into sentences a site owner understands.
 *
 * The scanner keeps its own technical labels: exports, emails and the REST API
 * still use those. This is only what the admin screens say.
 *
 * assets/js/health-scan.js repeats the titles and headlines so they stay right
 * while a scan runs. Change both together.
 */
class Plain_Words {

	/**
	 * What to do about a check, with its number of findings.
	 *
	 * @param string $id    Check id.
	 * @param int    $count Number of findings.
	 * @return string Empty for a check this class does not know.
	 */
	public static function to_do( string $id, int $count ): string {
		switch ( $id ) {
			case 'broken-links':
				/* translators: %d: number of broken links */
				$text = _n( 'Fix %d broken link', 'Fix %d broken links', $count, 'my-site-hand' );
				break;
			case 'site-status':
				/* translators: %d: number of plugin and WordPress issues */
				$text = _n( 'Look at %d plugin or WordPress issue', 'Look at %d plugin and WordPress issues', $count, 'my-site-hand' );
				break;
			case 'exposed-files':
				/* translators: %d: number of files */
				$text = _n( 'Hide %d file that strangers can open', 'Hide %d files that strangers can open', $count, 'my-site-hand' );
				break;
			case 'missing-alt-text':
				/* translators: %d: number of images */
				$text = _n( 'Describe %d image', 'Describe %d images', $count, 'my-site-hand' );
				break;
			case 'missing-meta-description':
				/* translators: %d: number of pages */
				$text = _n( 'Write a Google summary for %d page', 'Write Google summaries for %d pages', $count, 'my-site-hand' );
				break;
			case 'accessibility-basics':
				/* translators: %d: number of places */
				$text = _n( 'Make %d place easier for everyone to use', 'Make %d places easier for everyone to use', $count, 'my-site-hand' );
				break;
			case 'missing-image-dimensions':
				/* translators: %d: number of images */
				$text = _n( 'Stop %d image from making the page jump', 'Stop %d images from making the page jump', $count, 'my-site-hand' );
				break;
			case 'missing-lazy-loading':
				/* translators: %d: number of images */
				$text = _n( 'Load %d image only when needed', 'Load %d images only when needed', $count, 'my-site-hand' );
				break;
			case 'large-media':
				/* translators: %d: number of files */
				$text = _n( 'Shrink %d large file', 'Shrink %d large files', $count, 'my-site-hand' );
				break;
			case 'orphan-media':
				/* translators: %d: number of files */
				$text = _n( 'Tidy up %d unused file', 'Tidy up %d unused files', $count, 'my-site-hand' );
				break;
			case 'thin-content':
				/* translators: %d: number of pages */
				$text = _n( 'Add more to %d short page', 'Add more to %d short pages', $count, 'my-site-hand' );
				break;
			case 'xmlrpc-enabled':
				return __( 'Close an old login door (XML-RPC)', 'my-site-hand' );
			default:
				return '';
		}

		return sprintf( $text, $count );
	}

	/**
	 * Name of a check when there is nothing to do about it.
	 *
	 * @param string $id Check id.
	 * @return string Empty for a check this class does not know.
	 */
	public static function name( string $id ): string {
		$names = [
			'broken-links'             => __( 'Links', 'my-site-hand' ),
			'site-status'              => __( 'Plugins and WordPress', 'my-site-hand' ),
			'exposed-files'            => __( 'Private files', 'my-site-hand' ),
			'missing-alt-text'         => __( 'Image descriptions', 'my-site-hand' ),
			'missing-meta-description' => __( 'Google summaries', 'my-site-hand' ),
			'accessibility-basics'     => __( 'Easy for everyone to use', 'my-site-hand' ),
			'missing-image-dimensions' => __( 'Pages that hold still while loading', 'my-site-hand' ),
			'missing-lazy-loading'     => __( 'Image loading', 'my-site-hand' ),
			'large-media'              => __( 'Large files', 'my-site-hand' ),
			'orphan-media'             => __( 'Unused files', 'my-site-hand' ),
			'thin-content'             => __( 'Page length', 'my-site-hand' ),
			'xmlrpc-enabled'           => __( 'Old login door (XML-RPC)', 'my-site-hand' ),
		];

		return $names[ $id ] ?? '';
	}

	/**
	 * Why a check matters, in one line.
	 *
	 * @param string $id Check id.
	 * @return string Empty for a check this class does not know.
	 */
	public static function why( string $id ): string {
		$why = [
			'broken-links'             => __( 'Visitors who click one reach an error page.', 'my-site-hand' ),
			'site-status'              => __( 'Updates and settings that affect safety and speed.', 'my-site-hand' ),
			'exposed-files'            => __( 'They can tell a stranger how your website is set up.', 'my-site-hand' ),
			'missing-alt-text'         => __( 'Blind visitors and Google rely on these words.', 'my-site-hand' ),
			'missing-meta-description' => __( 'This is the text people read under your link on Google.', 'my-site-hand' ),
			'accessibility-basics'     => __( 'Some visitors use a keyboard or a screen reader.', 'my-site-hand' ),
			'missing-image-dimensions' => __( 'Text moves while a page loads, and people click the wrong thing.', 'my-site-hand' ),
			'missing-lazy-loading'     => __( 'Pages open faster when images further down wait their turn.', 'my-site-hand' ),
			'large-media'              => __( 'Smaller files load faster on phones.', 'my-site-hand' ),
			'orphan-media'             => __( 'They take up space and no page uses them.', 'my-site-hand' ),
			'thin-content'             => __( 'Pages with very little text are hard to find on Google.', 'my-site-hand' ),
			'xmlrpc-enabled'           => __( 'Few websites still need it, and attackers like to try it.', 'my-site-hand' ),
		];

		return $why[ $id ] ?? '';
	}

	/**
	 * Icon for a check. See Admin\UI::icon().
	 *
	 * @param string $id Check id.
	 * @return string
	 */
	public static function icon( string $id ): string {
		$icons = [
			'broken-links'             => 'link',
			'site-status'              => 'plug',
			'exposed-files'            => 'shield',
			'missing-alt-text'         => 'image',
			'missing-meta-description' => 'search',
			'accessibility-basics'     => 'person',
			'missing-image-dimensions' => 'image',
			'missing-lazy-loading'     => 'image',
			'large-media'              => 'image',
			'orphan-media'             => 'image',
			'thin-content'             => 'page',
			'xmlrpc-enabled'           => 'shield',
		];

		return $icons[ $id ] ?? 'checkup';
	}

	/**
	 * Button text that opens a check's findings.
	 *
	 * @param string $id Check id.
	 * @return string
	 */
	public static function button( string $id ): string {
		$labels = [
			'broken-links'             => __( 'Fix', 'my-site-hand' ),
			'missing-alt-text'         => __( 'Describe', 'my-site-hand' ),
			'missing-meta-description' => __( 'Write', 'my-site-hand' ),
		];

		return $labels[ $id ] ?? __( 'Review', 'my-site-hand' );
	}

	/**
	 * What an AI app may do, in one line.
	 *
	 * @param array<string, mixed> $token    Token record.
	 * @param Abilities_Registry   $registry Abilities.
	 * @return array{level: string, label: string, text: string} Level is 'full', 'drafts', 'look', 'some' or 'none'.
	 */
	public static function access( array $token, Abilities_Registry $registry ): array {
		$allowed = (array) $token['abilities'];

		if ( in_array( '*', $allowed, true ) ) {
			return [
				'level' => 'full',
				'label' => __( 'Full help', 'my-site-hand' ),
				'text'  => __( 'It can do everything you allow AI apps to do.', 'my-site-hand' ),
			];
		}

		if ( Access_Levels::DRAFTS === ( $token['access_level'] ?? '' ) ) {
			return [
				'level' => 'drafts',
				'label' => __( 'Write drafts', 'my-site-hand' ),
				'text'  => __( 'It can read your website and write drafts. It cannot publish, delete or change anything visitors see.', 'my-site-hand' ),
			];
		}

		if ( Access_Levels::LOOK === ( $token['access_level'] ?? '' ) ) {
			$allowed = array_keys( array_filter( $registry->get_all(), static fn( $a ) => Access_Levels::allows( Access_Levels::LOOK, $a ) ) );
		}

		$known  = array_intersect_key( $registry->get_all(), array_flip( $allowed ) );
		$writes = array_filter( $known, static fn( $a ) => empty( $a['annotations']['readonly'] ) );

		if ( ! $known ) {
			return [
				'level' => 'none',
				'label' => __( 'No access', 'my-site-hand' ),
				'text'  => __( 'It can connect, but it may not do anything.', 'my-site-hand' ),
			];
		}

		if ( ! $writes ) {
			return [
				'level' => 'look',
				'label' => __( 'Look only', 'my-site-hand' ),
				'text'  => __( 'It can read your website and answer questions. It cannot change anything.', 'my-site-hand' ),
			];
		}

		return [
			'level' => 'some',
			'label' => __( 'Chosen actions', 'my-site-hand' ),
			'text'  => sprintf(
				/* translators: %d: number of actions */
				_n( 'It can do the %d action you picked.', 'It can do the %d actions you picked.', count( $known ), 'my-site-hand' ),
				count( $known )
			),
		];
	}

	/**
	 * Which part of the checkup page a result belongs to.
	 *
	 * @param string $status   Check status: pending, running, done, skipped or error.
	 * @param string $severity Check severity.
	 * @param int    $count    Number of findings.
	 * @return string 'first', 'next' or 'rest'.
	 */
	public static function group( string $status, string $severity, int $count ): string {
		if ( 'done' !== $status || $count < 1 ) {
			return 'rest';
		}

		if ( Health_Check_Base::SEVERITY_CRITICAL === $severity ) {
			return 'first';
		}

		return Health_Check_Base::SEVERITY_WARNING === $severity ? 'next' : 'rest';
	}

	/**
	 * The one sentence at the top of the Website screen.
	 *
	 * @param int $count Number of things that need the owner.
	 * @return string
	 */
	public static function headline( int $count ): string {
		if ( $count < 1 ) {
			return __( 'Live, and nothing needs you', 'my-site-hand' );
		}

		return 1 === $count
			? __( 'Live, and one thing needs you', 'my-site-hand' )
			/* translators: %d: number of things to do, two or more */
			: sprintf( _n( 'Live, and %d thing needs you', 'Live, and %d things need you', $count, 'my-site-hand' ), $count );
	}

	/**
	 * How many things need the owner, from the stored report alone. Cheap
	 * enough for the number in the WordPress menu.
	 *
	 * @return int
	 */
	public static function waiting(): int {
		$report = get_option( Site_Health_Scanner::REPORT_OPTION, null );
		$count  = 0;

		foreach ( is_array( $report ) ? (array) ( $report['checks'] ?? [] ) : [] as $entry ) {
			if ( 'rest' !== self::group( (string) ( $entry['status'] ?? '' ), (string) ( $entry['severity'] ?? '' ), (int) ( $entry['issue_count'] ?? 0 ) ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Findings that need the owner, most urgent first.
	 *
	 * @param Site_Health_Scanner       $scanner Scanner.
	 * @param array<string, mixed>|null $report  Latest report.
	 * @return array<int, array{id: string, count: int, severity: string, title: string, why: string, icon: string}>
	 */
	public static function to_dos( Site_Health_Scanner $scanner, ?array $report ): array {
		$out = [];

		foreach ( null !== $report ? $scanner->get_checks() : [] as $id => $check ) {
			$entry = $report['checks'][ $id ] ?? null;
			$count = (int) ( $entry['issue_count'] ?? 0 );

			if ( null === $entry || 'done' !== ( $entry['status'] ?? '' ) || $count < 1 ) {
				continue;
			}

			$out[] = [
				'id'       => (string) $id,
				'count'    => $count,
				'severity' => $check->get_severity(),
				'title'    => self::to_do( (string) $id, $count ) ?: $check->get_label(),
				'why'      => self::why( (string) $id ) ?: $check->get_description(),
				'icon'     => self::icon( (string) $id ),
			];
		}

		$rank = [
			Health_Check_Base::SEVERITY_CRITICAL => 0,
			Health_Check_Base::SEVERITY_WARNING  => 1,
		];

		usort( $out, static fn( $a, $b ) => ( $rank[ $a['severity'] ] ?? 2 ) <=> ( $rank[ $b['severity'] ] ?? 2 ) );

		return $out;
	}
}
