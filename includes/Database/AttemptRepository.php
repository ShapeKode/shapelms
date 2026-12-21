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
}
