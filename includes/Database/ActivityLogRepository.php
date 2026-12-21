<?php
/**
 * Activity log repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access for the activity log. Feeds reports and the dashboard.
 */
class ActivityLogRepository extends Repository {

	/**
	 * Table.
	 *
	 * @var string
	 */
	protected $table = 'activity_log';

	/**
	 * Columns.
	 *
	 * @var string[]
	 */
	protected $columns = array( 'id', 'event', 'user_id', 'course_id', 'object_id', 'value', 'context', 'created_at' );

	/**
	 * Formats.
	 *
	 * @var array<string, string>
	 */
	protected $formats = array(
		'id'         => '%d',
		'event'      => '%s',
		'user_id'    => '%d',
		'course_id'  => '%d',
		'object_id'  => '%d',
		'value'      => '%f',
		'context'    => '%s',
		'created_at' => '%s',
	);

	/**
	 * Writes a log row.
	 *
	 * @param string     $event     Event name.
	 * @param int        $user_id   User id.
	 * @param int        $course_id Course id.
	 * @param int        $object_id Object id.
	 * @param float|null $value     Numeric value (score, amount).
	 * @param array      $context   Extra context.
	 * @return int
	 */
	public static function log( $event, $user_id, $course_id = 0, $object_id = 0, $value = null, array $context = array() ) {
		$repo = new self();

		return $repo->insert(
			array(
				'event'      => sanitize_key( $event ),
				'user_id'    => (int) $user_id,
				'course_id'  => (int) $course_id,
				'object_id'  => (int) $object_id,
				'value'      => $value,
				'context'    => $context ? wp_json_encode( $context ) : null,
				'created_at' => shapelms_now(),
			)
		);
	}

	/**
	 * Counts events per day in a range. Days are the site's days, not UTC days: the range
	 * is split where the site's UTC offset changes (daylight saving), and each part is grouped
	 * with its own offset.
	 *
	 * @param string    $event      Event name.
	 * @param string    $from       Start (Y-m-d, site time).
	 * @param string    $to         End (Y-m-d, site time), inclusive.
	 * @param int|int[] $course_ids Course filter: one id, several, or 0 / empty for all.
	 * @return array<string, int> date => count.
	 */
	public function daily_counts( $event, $from, $to, $course_ids = 0 ) {
		global $wpdb;

		$course_ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		$filter     = count( $course_ids );
		$ids        = $course_ids ? $course_ids : array( 0 );
		$counts     = array();

		foreach ( self::local_segments( $from, $to ) as $segment ) {
			// A course filter of 0 turns it off ( 0 = 0 is always true ).
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live report.
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					'SELECT DATE( DATE_ADD( created_at, INTERVAL %d SECOND ) ) AS day, COUNT(*) AS total FROM %i WHERE event = %s AND created_at >= %s AND created_at < %s AND ( %d = 0 OR course_id IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ') ) GROUP BY day ORDER BY day ASC',
					array_merge( array( $segment['offset'], $this->table(), sanitize_key( $event ), $segment['from'], $segment['to'], $filter ), $ids )
				)
			);

			foreach ( $rows as $row ) {
				$day            = (string) $row->day;
				$counts[ $day ] = ( isset( $counts[ $day ] ) ? $counts[ $day ] : 0 ) + (int) $row->total;
			}
		}

		ksort( $counts );

		return $counts;
	}

	/**
	 * The UTC spans of a range of site days, one per UTC offset in force.
	 *
	 * @param string $from Start (Y-m-d, site time).
	 * @param string $to   End (Y-m-d, site time), inclusive.
	 * @return array<int, array{from: string, to: string, offset: int}> UTC datetimes; offset in seconds.
	 */
	private static function local_segments( $from, $to ) {
		$zone = wp_timezone();

		try {
			$start = new \DateTimeImmutable( $from . ' 00:00:00', $zone );
			$end   = ( new \DateTimeImmutable( $to . ' 00:00:00', $zone ) )->modify( '+1 day' );
		} catch ( \Exception $e ) {
			return array();
		}

		if ( $end <= $start ) {
			return array();
		}

		$first = $start->getTimestamp();
		$last  = $end->getTimestamp();
		$marks = array( $first => $start->getOffset() );

		$transitions = $zone->getTransitions( $first, $last );
		if ( is_array( $transitions ) ) {
			foreach ( $transitions as $transition ) {
				if ( $transition['ts'] > $first && $transition['ts'] < $last ) {
					$marks[ (int) $transition['ts'] ] = (int) $transition['offset'];
				}
			}
		}

		ksort( $marks );

		$segments = array();
		$times    = array_keys( $marks );
		foreach ( $times as $index => $time ) {
			$until      = isset( $times[ $index + 1 ] ) ? $times[ $index + 1 ] : $last;
			$segments[] = array(
				'from'   => gmdate( 'Y-m-d H:i:s', $time ),
				'to'     => gmdate( 'Y-m-d H:i:s', $until ),
				'offset' => $marks[ $time ],
			);
		}

		return $segments;
	}

	/**
	 * Returns the latest events with user and course titles.
	 *
	 * @param int   $limit  Number of rows.
	 * @param array $events Event names to include (empty = all).
	 * @return object[]
	 */
	public function recent( $limit = 20, array $events = array() ) {
		global $wpdb;

		$events = array_values( array_filter( array_map( 'sanitize_key', $events ) ) );
		$filter = $events ? 1 : 0;

		if ( ! $events ) {
			$events = array( '' ); // Placeholder value; the event filter is off ( 0 = 0 ).
		}

		$values = array_merge( array( $this->table(), $filter ), $events, array( max( 1, min( 100, (int) $limit ) ) ) );

		// Events whose user or course has since been deleted are skipped; they would read "Unknown enrolled in".
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live feed.
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT l.*, u.display_name, p.post_title AS course_title FROM %i l LEFT JOIN {$wpdb->users} u ON u.ID = l.user_id LEFT JOIN {$wpdb->posts} p ON p.ID = l.course_id WHERE ( %d = 0 OR l.event IN (" . implode( ', ', array_fill( 0, count( $events ), '%s' ) ) . ') ) AND ( l.user_id = 0 OR u.ID IS NOT NULL ) AND ( l.course_id = 0 OR p.ID IS NOT NULL ) ORDER BY l.id DESC LIMIT %d',
				$values
			)
		);
	}

	/**
	 * Events for one user, latest first.
	 *
	 * @param int $user_id User id.
	 * @param int $limit   Number of rows.
	 * @return object[]
	 */
	public function for_user( $user_id, $limit = 50 ) {
		global $wpdb;

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT l.*, p.post_title AS course_title FROM %i l LEFT JOIN {$wpdb->posts} p ON p.ID = l.course_id WHERE l.user_id = %d ORDER BY l.id DESC LIMIT %d",
				$this->table(),
				(int) $user_id,
				max( 1, min( 200, (int) $limit ) )
			)
		);
	}
}
