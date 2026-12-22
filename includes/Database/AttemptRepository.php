<?php
/**
 * Quiz attempt repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access for quiz attempts and their answers.
 */
class AttemptRepository extends Repository {

	/**
	 * Table.
	 *
	 * @var string
	 */
	protected $table = 'quiz_attempts';

	/**
	 * Columns.
	 *
	 * @var string[]
	 */
	protected $columns = array( 'id', 'user_id', 'course_id', 'quiz_id', 'attempt_number', 'status', 'score', 'max_score', 'percentage', 'passed', 'question_order', 'started_at', 'expires_at', 'finished_at' );

	/**
	 * Formats.
	 *
	 * @var array<string, string>
	 */
	protected $formats = array(
		'id'             => '%d',
		'user_id'        => '%d',
		'course_id'      => '%d',
		'quiz_id'        => '%d',
		'attempt_number' => '%d',
		'status'         => '%s',
		'score'          => '%f',
		'max_score'      => '%f',
		'percentage'     => '%f',
		'passed'         => '%d',
		'question_order' => '%s',
		'started_at'     => '%s',
		'expires_at'     => '%s',
		'finished_at'    => '%s',
	);

	/**
	 * Returns the open (in progress) attempt for a user on a quiz.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return object|null
	 */
	public function open_attempt( $user_id, $quiz_id ) {
		return $this->find_by(
			array(
				'user_id' => (int) $user_id,
				'quiz_id' => (int) $quiz_id,
				'status'  => 'in_progress',
			)
		);
	}

	/**
	 * Returns all attempts for a user on a quiz, latest first.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return object[]
	 */
	public function for_user_quiz( $user_id, $quiz_id ) {
		return $this->where(
			array(
				'user_id' => (int) $user_id,
				'quiz_id' => (int) $quiz_id,
			),
			array(
				'orderby' => 'id',
				'order'   => 'DESC',
			)
		);
	}

	/**
	 * Counts finished attempts.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return int
	 */
	public function count_finished( $user_id, $quiz_id ) {
		return $this->count(
			array(
				'user_id' => (int) $user_id,
				'quiz_id' => (int) $quiz_id,
				'status'  => array( 'completed', 'expired', 'pending_review' ),
			)
		);
	}

	/**
	 * Whether the user has passed the quiz in any attempt.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return bool
	 */
	public function has_passed( $user_id, $quiz_id ) {
		return $this->count(
			array(
				'user_id' => (int) $user_id,
				'quiz_id' => (int) $quiz_id,
				'status'  => array( 'completed', 'expired' ),
				'passed'  => 1,
			)
		) > 0;
	}

	/**
	 * Graded attempts of a user on a quiz (completed or expired), oldest first. Archived attempts
	 * (from before a course retake) and attempts still waiting for review are left out.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return object[]
	 */
	public function graded( $user_id, $quiz_id ) {
		return $this->where(
			array(
				'user_id' => (int) $user_id,
				'quiz_id' => (int) $quiz_id,
				'status'  => array( 'completed', 'expired' ),
			),
			array(
				'orderby' => 'id',
				'order'   => 'ASC',
			)
		);
	}

	/**
	 * Archives every attempt of a user in a course (course retake). Archived attempts stay in the
	 * history for instructors but no longer count towards attempt limits, grades or progress.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return void
	 */
	public function archive_for_course( $user_id, $course_id ) {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'archived' WHERE user_id = %d AND course_id = %d AND status != 'archived'", $this->table(), (int) $user_id, (int) $course_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Returns answers of an attempt keyed by question id.
	 *
	 * @param int $attempt_id Attempt id.
	 * @return array<int, object>
	 */
	public function answers( $attempt_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE attempt_id = %d', shapelms_table( 'attempt_answers' ), (int) $attempt_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$map = array();
		foreach ( (array) $rows as $row ) {
			$map[ (int) $row->question_id ] = $row;
		}

		return $map;
	}

	/**
	 * Saves (upserts) an answer.
	 *
	 * @param int   $attempt_id  Attempt id.
	 * @param int   $question_id Question id.
	 * @param mixed $answer      Raw answer (stored as JSON).
	 * @param array $grade       { is_correct, points, max_points }.
	 * @return void
	 */
	public function save_answer( $attempt_id, $question_id, $answer, array $grade ) {
		global $wpdb;

		$table = shapelms_table( 'attempt_answers' );
		$data  = array(
			'attempt_id'  => (int) $attempt_id,
			'question_id' => (int) $question_id,
			'answer'      => wp_json_encode( $answer ),
			'is_correct'  => isset( $grade['is_correct'] ) ? (int) $grade['is_correct'] : null,
			'points'      => (float) ( $grade['points'] ?? 0 ),
			'max_points'  => (float) ( $grade['max_points'] ?? 0 ),
			'answered_at' => shapelms_now(),
		);

		$existing = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE attempt_id = %d AND question_id = %d', $table, $data['attempt_id'], $data['question_id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$formats = array( '%d', '%d', '%s', '%d', '%f', '%f', '%s' );

		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'id' => (int) $existing ), $formats, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		} else {
			$wpdb->insert( $table, $data, $formats ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	/**
	 * Deletes an attempt and its answers.
	 *
	 * @param int $id Attempt id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		$wpdb->delete( shapelms_table( 'attempt_answers' ), array( 'attempt_id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return parent::delete( $id );
	}

	/**
	 * Result filters of the attempts list. Pending = waiting for manual review.
	 *
	 * @var string[]
	 */
	const RESULTS = array( 'pass', 'fail', 'pending' );

	/**
	 * Attempts per result for the result filter (finished attempts only).
	 *
	 * An id of 0 turns that filter off ( 0 = 0 is always true ).
	 *
	 * @param array<string, mixed> $args { quiz_id, course_id, user_id }.
	 * @return array{all: int, pass: int, fail: int, pending: int}
	 */
	public function counts( array $args = array() ) {
		global $wpdb;

		$quiz_id   = empty( $args['quiz_id'] ) ? 0 : (int) $args['quiz_id'];
		$course_id = empty( $args['course_id'] ) ? 0 : (int) $args['course_id'];
		$user_id   = empty( $args['user_id'] ) ? 0 : (int) $args['user_id'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live counts.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS all_count,
					SUM(CASE WHEN a.status != 'pending_review' AND a.passed = 1 THEN 1 ELSE 0 END) AS pass,
					SUM(CASE WHEN a.status != 'pending_review' AND a.passed = 0 THEN 1 ELSE 0 END) AS fail,
					SUM(CASE WHEN a.status = 'pending_review' THEN 1 ELSE 0 END) AS pending
				FROM %i a
				WHERE a.status != 'in_progress' AND ( %d = 0 OR a.quiz_id = %d ) AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.user_id = %d )",
				$this->table(),
				$quiz_id,
				$quiz_id,
				$course_id,
				$course_id,
				$user_id,
				$user_id
			)
		);

		return array(
			'all'     => (int) ( $row->all_count ?? 0 ),
			'pass'    => (int) ( $row->pass ?? 0 ),
			'fail'    => (int) ( $row->fail ?? 0 ),
			'pending' => (int) ( $row->pending ?? 0 ),
		);
	}

	/**
	 * Paginated attempts for admin/instructor screens.
	 *
	 * @param array<string, mixed> $args { quiz_id, course_id, user_id, result, page, per_page }.
	 * @return array{items: object[], total: int}
	 */
	public function paginate( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'quiz_id'   => 0,
				'course_id' => 0,
				'user_id'   => 0,
				'result'    => '',
				'page'      => 1,
				'per_page'  => 20,
			)
		);

		// An id of 0 / an empty result turns that filter off ( 0 = 0 and '' = '' are always true ).
		$quiz_id   = (int) $args['quiz_id'];
		$course_id = (int) $args['course_id'];
		$user_id   = (int) $args['user_id'];
		$result    = in_array( $args['result'], self::RESULTS, true ) ? (string) $args['result'] : '';
		$per_page  = max( 1, min( 100, (int) $args['per_page'] ) );
		$offset    = max( 0, ( (int) $args['page'] - 1 ) * $per_page );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i a
				WHERE a.status != 'in_progress' AND ( %d = 0 OR a.quiz_id = %d ) AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.user_id = %d )
				AND ( %s = '' OR ( %s = 'pass' AND a.status != 'pending_review' AND a.passed = 1 ) OR ( %s = 'fail' AND a.status != 'pending_review' AND a.passed = 0 ) OR ( %s = 'pending' AND a.status = 'pending_review' ) )",
				$this->table(),
				$quiz_id,
				$quiz_id,
				$course_id,
				$course_id,
				$user_id,
				$user_id,
				$result,
				$result,
				$result,
				$result
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, u.display_name, u.user_email, p.post_title AS quiz_title FROM %i a
				INNER JOIN {$wpdb->users} u ON u.ID = a.user_id
				LEFT JOIN {$wpdb->posts} p ON p.ID = a.quiz_id
				WHERE a.status != 'in_progress' AND ( %d = 0 OR a.quiz_id = %d ) AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.user_id = %d )
				AND ( %s = '' OR ( %s = 'pass' AND a.status != 'pending_review' AND a.passed = 1 ) OR ( %s = 'fail' AND a.status != 'pending_review' AND a.passed = 0 ) OR ( %s = 'pending' AND a.status = 'pending_review' ) )
				ORDER BY a.id DESC LIMIT %d OFFSET %d",
				$this->table(),
				$quiz_id,
				$quiz_id,
				$course_id,
				$course_id,
				$user_id,
				$user_id,
				$result,
				$result,
				$result,
				$result,
				$per_page,
				$offset
			)
		);

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}

	/**
	 * Sort orders of the dashboard attempts lists.
	 *
	 * @var string[]
	 */
	const SORTS = array( 'newest', 'oldest', 'score_desc', 'score_asc' );

	/**
	 * Normalizes the filters of a dashboard attempts list.
	 *
	 * Scope: user_id > 0 lists one learner's attempts; course_ids lists the attempts in those
	 * courses (instructor); all = true lists every attempt (site managers). With no scope at all
	 * nothing is listed, so a missing argument can never expose other people's attempts.
	 *
	 * Dates are Y-m-d in the site time zone; they become GMT bounds of whole days.
	 *
	 * Filters: user_id, course_ids, all, course_id, quiz_id, result, from, to, search,
	 * search_people (search also matches the student's name and email), sort, page, per_page.
	 *
	 * @param array<string, mixed> $args Filters.
	 * @return array<string, mixed>|null Null when the scope is empty.
	 */
	private function dashboard_args( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'user_id'       => 0,
				'course_ids'    => array(),
				'all'           => false,
				'course_id'     => 0,
				'quiz_id'       => 0,
				'result'        => '',
				'from'          => '',
				'to'            => '',
				'search'        => '',
				'search_people' => false,
				'sort'          => 'newest',
				'page'          => 1,
				'per_page'      => 20,
			)
		);

		$user_id    = (int) $args['user_id'];
		$all        = (bool) $args['all'];
		$course_ids = array_values( array_filter( array_map( 'absint', (array) $args['course_ids'] ) ) );

		if ( ! $user_id && ! $all && ! $course_ids ) {
			return null;
		}

		$date = static function ( $value, $time ) {
			$value = (string) $value;
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) || ! wp_checkdate( (int) substr( $value, 5, 2 ), (int) substr( $value, 8, 2 ), (int) substr( $value, 0, 4 ), $value ) ) {
				return '';
			}
			return get_gmt_from_date( $value . ' ' . $time );
		};

		$search   = trim( (string) $args['search'] );
		$per_page = max( 1, min( 100, (int) $args['per_page'] ) );
		$from     = $date( $args['from'], '00:00:00' );
		$to       = $date( $args['to'], '23:59:59' );

		return array(
			'user_id'    => $user_id,
			// A learner's own list and the site-wide list skip the course scope.
			'any_course' => ( $user_id || $all ) ? 1 : 0,
			'course_ids' => implode( ',', $course_ids ),
			'course_id'  => (int) $args['course_id'],
			'quiz_id'    => (int) $args['quiz_id'],
			'result'     => in_array( $args['result'], self::RESULTS, true ) ? (string) $args['result'] : '',
			'dated'      => ( '' !== $from || '' !== $to ) ? 1 : 0,
			// Real dates even when off: strict MySQL rejects comparing a DATETIME with ''.
			'from'       => '' !== $from ? $from : '1000-01-01 00:00:00',
			'to'         => '' !== $to ? $to : '9999-12-31 23:59:59',
			'like'       => '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%',
			'people'     => $args['search_people'] ? 1 : 0,
			'sort'       => in_array( $args['sort'], self::SORTS, true ) ? (string) $args['sort'] : 'newest',
			'per_page'   => $per_page,
			'offset'     => max( 0, ( max( 1, (int) $args['page'] ) - 1 ) * $per_page ),
		);
	}


	/**
	 * Finished attempts for a dashboard list, filtered, sorted and paginated.
	 *
	 * An id of 0 / an empty string turns that filter off ( 0 = 0 and '' = '' are always true ).
	 *
	 * @param array<string, mixed> $args See dashboard_args().
	 * @return array{items: object[], total: int}
	 */
	public function dashboard_list( array $args ) {
		global $wpdb;

		$a = $this->dashboard_args( $args );

		if ( null === $a ) {
			return array(
				'items' => array(),
				'total' => 0,
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i a
				LEFT JOIN {$wpdb->posts} p ON p.ID = a.quiz_id
				LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id
				WHERE a.status IN ('completed','expired','pending_review')
				AND ( %d = 0 OR a.user_id = %d ) AND ( %d = 1 OR FIND_IN_SET( a.course_id, %s ) )
				AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.quiz_id = %d )
				AND ( %d = 0 OR a.finished_at BETWEEN %s AND %s )
				AND ( %s = '' OR p.post_title LIKE %s OR ( %d = 1 AND ( u.display_name LIKE %s OR u.user_email LIKE %s ) ) )
				AND ( %s = '' OR ( %s = 'pass' AND a.status != 'pending_review' AND a.passed = 1 ) OR ( %s = 'fail' AND a.status != 'pending_review' AND a.passed = 0 ) OR ( %s = 'pending' AND a.status = 'pending_review' ) )",
				$this->table(),
				$a['user_id'],
				$a['user_id'],
				$a['any_course'],
				$a['course_ids'],
				$a['course_id'],
				$a['course_id'],
				$a['quiz_id'],
				$a['quiz_id'],
				$a['dated'],
				$a['from'],
				$a['to'],
				$a['like'],
				$a['like'],
				$a['people'],
				$a['like'],
				$a['like'],
				$a['result'],
				$a['result'],
				$a['result'],
				$a['result']
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, p.post_title AS quiz_title, u.display_name, u.user_email FROM %i a
				LEFT JOIN {$wpdb->posts} p ON p.ID = a.quiz_id
				LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id
				WHERE a.status IN ('completed','expired','pending_review')
				AND ( %d = 0 OR a.user_id = %d ) AND ( %d = 1 OR FIND_IN_SET( a.course_id, %s ) )
				AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.quiz_id = %d )
				AND ( %d = 0 OR a.finished_at BETWEEN %s AND %s )
				AND ( %s = '' OR p.post_title LIKE %s OR ( %d = 1 AND ( u.display_name LIKE %s OR u.user_email LIKE %s ) ) )
				AND ( %s = '' OR ( %s = 'pass' AND a.status != 'pending_review' AND a.passed = 1 ) OR ( %s = 'fail' AND a.status != 'pending_review' AND a.passed = 0 ) OR ( %s = 'pending' AND a.status = 'pending_review' ) )
				ORDER BY CASE WHEN %s = 'score_desc' THEN a.percentage END DESC,
					CASE WHEN %s = 'score_asc' THEN a.percentage END ASC,
					CASE WHEN %s = 'oldest' THEN a.id END ASC,
					a.id DESC
				LIMIT %d OFFSET %d",
				$this->table(),
				$a['user_id'],
				$a['user_id'],
				$a['any_course'],
				$a['course_ids'],
				$a['course_id'],
				$a['course_id'],
				$a['quiz_id'],
				$a['quiz_id'],
				$a['dated'],
				$a['from'],
				$a['to'],
				$a['like'],
				$a['like'],
				$a['people'],
				$a['like'],
				$a['like'],
				$a['result'],
				$a['result'],
				$a['result'],
				$a['result'],
				$a['sort'],
				$a['sort'],
				$a['sort'],
				$a['per_page'],
				$a['offset']
			)
		);

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}

	/**
	 * Totals per result and score figures of a dashboard list.
	 *
	 * Uses every filter except the result, so each result count matches its filter link.
	 * Average and best leave out attempts that still wait for review (their score is not final).
	 *
	 * @param array<string, mixed> $args See dashboard_args().
	 * @return array{all: int, pass: int, fail: int, pending: int, average: float|null, best: float|null, students: int, pass_rate: float|null}
	 */
	public function dashboard_stats( array $args ) {
		global $wpdb;

		$empty = array(
			'all'       => 0,
			'pass'      => 0,
			'fail'      => 0,
			'pending'   => 0,
			'average'   => null,
			'best'      => null,
			'students'  => 0,
			'pass_rate' => null,
		);

		$a = $this->dashboard_args( $args );

		if ( null === $a ) {
			return $empty;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live counts.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS all_count,
					SUM(CASE WHEN a.status != 'pending_review' AND a.passed = 1 THEN 1 ELSE 0 END) AS pass,
					SUM(CASE WHEN a.status != 'pending_review' AND a.passed = 0 THEN 1 ELSE 0 END) AS fail,
					SUM(CASE WHEN a.status = 'pending_review' THEN 1 ELSE 0 END) AS pending,
					AVG(CASE WHEN a.status != 'pending_review' THEN a.percentage END) AS average,
					MAX(CASE WHEN a.status != 'pending_review' THEN a.percentage END) AS best,
					COUNT(DISTINCT a.user_id) AS students
				FROM %i a
				LEFT JOIN {$wpdb->posts} p ON p.ID = a.quiz_id
				LEFT JOIN {$wpdb->users} u ON u.ID = a.user_id
				WHERE a.status IN ('completed','expired','pending_review')
				AND ( %d = 0 OR a.user_id = %d ) AND ( %d = 1 OR FIND_IN_SET( a.course_id, %s ) )
				AND ( %d = 0 OR a.course_id = %d ) AND ( %d = 0 OR a.quiz_id = %d )
				AND ( %d = 0 OR a.finished_at BETWEEN %s AND %s )
				AND ( %s = '' OR p.post_title LIKE %s OR ( %d = 1 AND ( u.display_name LIKE %s OR u.user_email LIKE %s ) ) )",
				$this->table(),
				$a['user_id'],
				$a['user_id'],
				$a['any_course'],
				$a['course_ids'],
				$a['course_id'],
				$a['course_id'],
				$a['quiz_id'],
				$a['quiz_id'],
				$a['dated'],
				$a['from'],
				$a['to'],
				$a['like'],
				$a['like'],
				$a['people'],
				$a['like'],
				$a['like']
			)
		);

		if ( ! $row ) {
			return $empty;
		}

		$graded = (int) $row->pass + (int) $row->fail;

		return array(
			'all'       => (int) $row->all_count,
			'pass'      => (int) $row->pass,
			'fail'      => (int) $row->fail,
			'pending'   => (int) $row->pending,
			'average'   => null !== $row->average ? round( (float) $row->average, 1 ) : null,
			'best'      => null !== $row->best ? round( (float) $row->best, 1 ) : null,
			'students'  => (int) $row->students,
			'pass_rate' => $graded ? round( (int) $row->pass * 100 / $graded, 1 ) : null,
		);
	}

	/**
	 * Courses and quizzes that have finished attempts in a scope (for the filter dropdowns).
	 *
	 * The quiz list follows the chosen course, so it only offers quizzes that can match.
	 *
	 * @param array<string, mixed> $args { user_id, course_ids, all, course_id }.
	 * @return array{courses: int[], quizzes: int[]}
	 */
	public function dashboard_choices( array $args ) {
		global $wpdb;

		$a = $this->dashboard_args( $args );

		if ( null === $a ) {
			return array(
				'courses' => array(),
				'quizzes' => array(),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$courses = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT a.course_id FROM %i a
				WHERE a.status IN ('completed','expired','pending_review') AND a.course_id > 0
				AND ( %d = 0 OR a.user_id = %d ) AND ( %d = 1 OR FIND_IN_SET( a.course_id, %s ) )",
				$this->table(),
				$a['user_id'],
				$a['user_id'],
				$a['any_course'],
				$a['course_ids']
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$quizzes = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT a.quiz_id FROM %i a
				WHERE a.status IN ('completed','expired','pending_review') AND a.quiz_id > 0
				AND ( %d = 0 OR a.user_id = %d ) AND ( %d = 1 OR FIND_IN_SET( a.course_id, %s ) )
				AND ( %d = 0 OR a.course_id = %d )",
				$this->table(),
				$a['user_id'],
				$a['user_id'],
				$a['any_course'],
				$a['course_ids'],
				$a['course_id'],
				$a['course_id']
			)
		);

		return array(
			'courses' => array_map( 'intval', (array) $courses ),
			'quizzes' => array_map( 'intval', (array) $quizzes ),
		);
	}
}
