<?php
/**
 * Quiz service.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\Curriculum;
use ShapeLMS\Content\PostTypes;
use ShapeLMS\Core\Events;
use ShapeLMS\Database\AttemptRepository;
use ShapeLMS\Quiz\Question;
use ShapeLMS\Quiz\QuestionTypes;

/**
 * Starts, answers, submits and grades quiz attempts. Grading is always server-side.
 */
class QuizService {

	/**
	 * Seconds after the time limit in which a submit still counts as on time (network delay).
	 */
	const LATE_GRACE = 30;

	/**
	 * Seconds after the time limit that a timed attempt stays open, so the browser's submit with
	 * its answers can still arrive (a background tab may run the timer up to a minute late).
	 * After that the attempt is closed without them.
	 */
	const CLOSE_GRACE = 120;

	/**
	 * Attempts.
	 *
	 * @var AttemptRepository
	 */
	private $attempts;

	/**
	 * Enrollment service.
	 *
	 * @var EnrollmentService
	 */
	private $enrollment;

	/**
	 * Progress.
	 *
	 * @var ProgressService
	 */
	private $progress;

	/**
	 * Constructor.
	 *
	 * @param AttemptRepository $attempts   Attempts.
	 * @param EnrollmentService $enrollment Enrollment service.
	 * @param ProgressService   $progress   Progress.
	 */
	public function __construct( AttemptRepository $attempts, EnrollmentService $enrollment, ProgressService $progress ) {
		$this->attempts   = $attempts;
		$this->enrollment = $enrollment;
		$this->progress   = $progress;
	}

	/**
	 * Quiz settings.
	 *
	 * @param int $quiz_id Quiz id.
	 * @return array<string, mixed>
	 */
	public static function settings( $quiz_id ) {
		return array(
			'time_limit'         => (int) get_post_meta( $quiz_id, '_shapelms_time_limit', true ),
			'attempts_allowed'   => (int) get_post_meta( $quiz_id, '_shapelms_attempts_allowed', true ),
			'pass_mark'          => (int) get_post_meta( $quiz_id, '_shapelms_pass_mark', true ),
			'randomize'          => (bool) get_post_meta( $quiz_id, '_shapelms_randomize', true ),
			'feedback_mode'      => (string) get_post_meta( $quiz_id, '_shapelms_feedback_mode', true ),
			'show_answers'       => (bool) get_post_meta( $quiz_id, '_shapelms_show_answers', true ),
			'questions_per_page' => (int) get_post_meta( $quiz_id, '_shapelms_questions_per_page', true ),
			'question_limit'     => (int) get_post_meta( $quiz_id, '_shapelms_question_limit', true ),
			'grade_method'       => self::grade_method( (string) get_post_meta( $quiz_id, '_shapelms_grade_method', true ) ),
			'negative_marking'   => min( 100, max( 0, (int) get_post_meta( $quiz_id, '_shapelms_negative_marking', true ) ) ),
		);
	}

	/**
	 * Grade methods: which attempts make the quiz grade when a quiz is taken more than once.
	 *
	 * @return array<string, string> Method => label.
	 */
	public static function grade_methods() {
		return array(
			'highest' => __( 'Highest grade', 'shapelms' ),
			'average' => __( 'Average grade', 'shapelms' ),
			'first'   => __( 'First attempt', 'shapelms' ),
			'last'    => __( 'Last attempt', 'shapelms' ),
		);
	}

	/**
	 * A known grade method (highest when unknown or empty).
	 *
	 * @param string $method Method.
	 * @return string
	 */
	public static function grade_method( $method ) {
		return in_array( $method, array( 'highest', 'average', 'first', 'last' ), true ) ? $method : 'highest';
	}

	/**
	 * The quiz grade of a student from their graded attempts, by the quiz's grade method. Attempts
	 * waiting for review and archived attempts (from before a course retake) do not count.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return array{method: string, percentage: float|null, passed: bool, attempts: int}
	 */
	public function final_grade( $user_id, $quiz_id ) {
		$settings = self::settings( $quiz_id );
		$method   = $settings['grade_method'];
		$rows     = $this->attempts->graded( $user_id, $quiz_id );

		if ( ! $rows ) {
			return array(
				'method'     => $method,
				'percentage' => null,
				'passed'     => false,
				'attempts'   => 0,
			);
		}

		switch ( $method ) {
			case 'first':
			case 'last':
				$row        = 'first' === $method ? reset( $rows ) : end( $rows );
				$percentage = (float) $row->percentage;
				$passed     = (bool) (int) $row->passed;
				break;

			case 'average':
				$sum = 0.0;
				foreach ( $rows as $row ) {
					$sum += (float) $row->percentage;
				}
				$percentage = round( $sum / count( $rows ), 2 );
				$passed     = $percentage >= $settings['pass_mark'];
				break;

			default:
				$percentage = 0.0;
				$passed     = false;
				foreach ( $rows as $row ) {
					$percentage = max( $percentage, (float) $row->percentage );
					$passed     = $passed || (bool) (int) $row->passed;
				}
		}

		return array(
			'method'     => $method,
			'percentage' => $percentage,
			'passed'     => $passed,
			'attempts'   => count( $rows ),
		);
	}

	/**
	 * Records the quiz in course progress from its grade: complete when the grade passes (or when
	 * the course does not require passing), open again when a pass was lost (average or last
	 * attempt grading, or a re-grade).
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return void
	 */
	private function sync_progress( $user_id, $quiz_id ) {
		$passed = $this->final_grade( $user_id, $quiz_id )['passed'];

		$this->progress->complete_quiz( $user_id, $quiz_id, $passed );

		if ( ! $passed && (bool) shapelms_get_setting( 'course', 'completion_requires_quizzes', true ) ) {
			$this->progress->reopen_quiz( $user_id, $quiz_id );
		}
	}

	/**
	 * Questions of a quiz in order.
	 *
	 * @param int $quiz_id Quiz id.
	 * @return Question[]
	 */
	public static function questions( $quiz_id ) {
		$posts = get_posts(
			array(
				'post_type'     => PostTypes::QUESTION,
				'post_parent'   => (int) $quiz_id,
				'post_status'   => 'publish',
				'numberposts'   => -1,
				'orderby'       => array(
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
				'no_found_rows' => true,
			)
		);

		return array_map(
			static function ( $post ) {
				return new Question( $post );
			},
			$posts
		);
	}

	/**
	 * Questions for a new attempt: the quiz's own questions, plus any an add-on adds (for example
	 * random questions drawn from a question bank).
	 *
	 * @param int $quiz_id Quiz id.
	 * @param int $user_id User id (0 for a preview count).
	 * @return Question[]
	 */
	public static function attempt_questions( $quiz_id, $user_id = 0 ) {
		/**
		 * Filters the questions of a new attempt. Return Question objects; each attempt stores its own
		 * list, so different attempts can get different questions.
		 *
		 * @param Question[] $questions Questions.
		 * @param int        $quiz_id   Quiz id.
		 * @param int        $user_id   User id.
		 */
		$questions = self::limit_questions( self::questions( $quiz_id ), (int) $quiz_id, (int) $user_id );
		$questions = (array) apply_filters( 'shapelms_quiz_attempt_questions', $questions, (int) $quiz_id, (int) $user_id );
		$types     = QuestionTypes::all();

		// Skip questions whose type is no longer registered (for example after its add-on was switched off).
		return array_values(
			array_filter(
				$questions,
				static function ( $question ) use ( $types ) {
					return $question instanceof Question && isset( $types[ $question->type ] );
				}
			)
		);
	}

	/**
	 * With a question limit, a new attempt gets that many of the quiz's own questions, picked at
	 * random (they keep their order unless the quiz also randomizes it). Without a user (a preview
	 * count) the first ones stand in for the random pick.
	 *
	 * @param Question[] $questions Questions in order.
	 * @param int        $quiz_id   Quiz id.
	 * @param int        $user_id   User id (0 for a preview count).
	 * @return Question[]
	 */
	private static function limit_questions( array $questions, $quiz_id, $user_id ) {
		$limit     = (int) get_post_meta( $quiz_id, '_shapelms_question_limit', true );
		$questions = array_values( $questions );

		if ( $limit <= 0 || count( $questions ) <= $limit ) {
			return $questions;
		}

		if ( ! $user_id ) {
			return array_slice( $questions, 0, $limit );
		}

		$keys = array_keys( $questions );

		// Fisher-Yates with a cryptographic source, so students cannot predict the pick.
		for ( $i = count( $keys ) - 1; $i > 0; $i-- ) {
			$j          = random_int( 0, $i );
			$tmp        = $keys[ $i ];
			$keys[ $i ] = $keys[ $j ];
			$keys[ $j ] = $tmp;
		}

		$picked = array_slice( $keys, 0, $limit );
		sort( $picked );

		$out = array();
		foreach ( $picked as $key ) {
			$out[] = $questions[ $key ];
		}

		return $out;
	}

	/**
	 * Total points available.
	 *
	 * @param Question[] $questions Questions.
	 * @return float
	 */
	public static function max_score( array $questions ) {
		$total = 0.0;
		foreach ( $questions as $question ) {
			$total += $question->points;
		}

		return $total;
	}

	/**
	 * Quiz info for a student (no answers).
	 *
	 * @param int $quiz_id Quiz id.
	 * @param int $user_id User id.
	 * @return array<string, mixed>
	 */
	public function overview( $quiz_id, $user_id ) {
		$settings  = self::settings( $quiz_id );
		$questions = self::attempt_questions( $quiz_id, 0 );
		$finished  = $this->attempts->count_finished( $user_id, $quiz_id );
		$open      = $this->attempts->open_attempt( $user_id, $quiz_id );
		$history   = $this->attempts->for_user_quiz( $user_id, $quiz_id );
		$grade     = $this->final_grade( $user_id, $quiz_id );

		return array(
			'id'              => (int) $quiz_id,
			'title'           => get_the_title( $quiz_id ),
			'description'     => apply_filters( 'the_content', get_post_field( 'post_content', $quiz_id ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			'settings'        => $settings,
			'question_count'  => count( $questions ),
			'max_score'       => self::max_score( $questions ),
			'attempts_used'   => $finished,
			'attempts_left'   => $settings['attempts_allowed'] > 0 ? max( 0, $settings['attempts_allowed'] - $finished ) : -1,
			'open_attempt_id' => $open ? (int) $open->id : 0,
			'passed'          => $grade['passed'],
			'grade'           => $grade,
			'history'         => array_values(
				array_map(
					array( $this, 'attempt_to_array' ),
					array_filter(
						$history,
						static function ( $row ) {
							return ! in_array( $row->status, array( 'in_progress', 'archived' ), true );
						}
					)
				)
			),
		);
	}

	/**
	 * Starts (or resumes) an attempt.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return array<string, mixed>|\WP_Error Attempt payload with questions.
	 */
	public function start( $user_id, $quiz_id ) {
		$course_id = Curriculum::course_id_for( $quiz_id );

		if ( ! $course_id || PostTypes::QUIZ !== get_post_type( $quiz_id ) || 'publish' !== get_post_status( $quiz_id ) ) {
			return new \WP_Error( 'shapelms_invalid_quiz', __( 'Quiz not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		if ( ! $this->enrollment->can_access( $user_id, $course_id ) ) {
			return new \WP_Error( 'shapelms_not_enrolled', __( 'You are not enrolled in this course.', 'shapelms' ), array( 'status' => 403 ) );
		}

		if ( $this->progress->is_locked( $user_id, $course_id, $quiz_id ) ) {
			return new \WP_Error( 'shapelms_item_locked', __( 'Complete the previous lessons before taking this quiz.', 'shapelms' ), array( 'status' => 403 ) );
		}

		// Parallel /start requests must not each pass the attempt-limit check.
		$lock = self::lock_name( 'start', (int) $user_id, (int) $quiz_id );

		if ( ! self::acquire_lock( $lock ) ) {
			return self::busy_error();
		}

		try {
			return $this->start_locked( (int) $user_id, (int) $quiz_id, (int) $course_id );
		} finally {
			self::release_lock( $lock );
		}
	}

	/**
	 * Starts (or resumes) an attempt while the per-user, per-quiz lock is held.
	 *
	 * @param int $user_id   User id.
	 * @param int $quiz_id   Quiz id.
	 * @param int $course_id Course id.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function start_locked( $user_id, $quiz_id, $course_id ) {
		$open = $this->attempts->open_attempt( $user_id, $quiz_id );

		if ( $open ) {
			if ( self::past_deadline( $open, self::CLOSE_GRACE ) ) {
				$this->finish( (int) $open->id, true );
			} else {
				return $this->attempt_payload( $open );
			}
		}

		$settings  = self::settings( $quiz_id );
		$questions = self::attempt_questions( $quiz_id, (int) $user_id );

		if ( empty( $questions ) ) {
			return new \WP_Error( 'shapelms_empty_quiz', __( 'This quiz has no questions yet.', 'shapelms' ) );
		}

		$finished = $this->attempts->count_finished( $user_id, $quiz_id );

		if ( $settings['attempts_allowed'] > 0 && $finished >= $settings['attempts_allowed'] ) {
			return new \WP_Error( 'shapelms_no_attempts', __( 'You have used all your attempts for this quiz.', 'shapelms' ) );
		}

		$order = array_map(
			static function ( $question ) {
				return $question->id();
			},
			$questions
		);

		if ( $settings['randomize'] ) {
			shuffle( $order );
		}

		$now        = time();
		$expires_at = $settings['time_limit'] > 0 ? gmdate( 'Y-m-d H:i:s', $now + ( $settings['time_limit'] * 60 ) ) : null;

		$attempt_id = $this->attempts->insert(
			array(
				'user_id'        => (int) $user_id,
				'course_id'      => $course_id,
				'quiz_id'        => (int) $quiz_id,
				'attempt_number' => $finished + 1,
				'status'         => 'in_progress',
				'max_score'      => self::max_score( $questions ),
				'question_order' => wp_json_encode( $order ),
				'started_at'     => gmdate( 'Y-m-d H:i:s', $now ),
				'expires_at'     => $expires_at,
			)
		);

		$this->progress->start( $user_id, $quiz_id );

		Events::fire(
			Events::QUIZ_STARTED,
			$user_id,
			array(
				'course_id'  => $course_id,
				'quiz_id'    => (int) $quiz_id,
				'attempt_id' => $attempt_id,
			)
		);

		return $this->attempt_payload( $this->attempts->find( $attempt_id ) );
	}

	/**
	 * Saves an answer to an open attempt. With feedback_mode = instant the grade is returned.
	 *
	 * @param int   $user_id     User id.
	 * @param int   $attempt_id  Attempt id.
	 * @param int   $question_id Question id.
	 * @param mixed $raw_answer  Raw answer.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function answer( $user_id, $attempt_id, $question_id, $raw_answer ) {
		// Parallel answers to one question must not each get instant feedback.
		$lock = self::lock_name( 'answer', (int) $user_id, (int) $attempt_id );

		if ( ! self::acquire_lock( $lock ) ) {
			return self::busy_error();
		}

		try {
			return $this->answer_locked( $user_id, $attempt_id, $question_id, $raw_answer );
		} finally {
			self::release_lock( $lock );
		}
	}

	/**
	 * Saves an answer while the per-attempt lock is held.
	 *
	 * @param int   $user_id     User id.
	 * @param int   $attempt_id  Attempt id.
	 * @param int   $question_id Question id.
	 * @param mixed $raw_answer  Raw answer.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function answer_locked( $user_id, $attempt_id, $question_id, $raw_answer ) {
		$attempt = $this->owned_open_attempt( $user_id, $attempt_id, self::LATE_GRACE );

		if ( is_wp_error( $attempt ) ) {
			return $attempt;
		}

		$question = $this->attempt_question( $attempt, (int) $question_id );

		if ( is_wp_error( $question ) ) {
			return $question;
		}

		$checkable = self::is_checkable( $question, (int) $attempt->quiz_id );

		if ( ! $checkable && ! self::saves_now( $question, $attempt ) ) {
			return new \WP_Error( 'shapelms_answer_on_submit', __( 'Answers are sent when the quiz is submitted.', 'shapelms' ), array( 'status' => 403 ) );
		}

		if ( $checkable ) {
			if ( empty( $raw_answer ) ) {
				return new \WP_Error( 'shapelms_answer_required', __( 'Choose an answer first.', 'shapelms' ), array( 'status' => 400 ) );
			}

			$saved = $this->attempts->answers( (int) $attempt->id );

			if ( isset( $saved[ $question->id() ] ) ) {
				return new \WP_Error( 'shapelms_answer_committed', __( 'This question has already been answered.', 'shapelms' ), array( 'status' => 409 ) );
			}
		}

		$grade = $this->store_answer( $attempt, $question, $raw_answer, (int) $user_id );

		if ( is_wp_error( $grade ) ) {
			return $grade;
		}

		$response = array( 'saved' => true );

		return $checkable ? array_merge( $response, self::instant_feedback( $question, (int) $attempt->quiz_id, $grade['is_correct'], $grade['points'] ) ) : $response;
	}

	/**
	 * Question types a student can check one at a time in instant feedback mode. The rest are
	 * graded when the quiz is submitted.
	 *
	 * @return string[]
	 */
	public static function checkable_types() {
		/**
		 * Filters the question types that can be checked during an attempt.
		 *
		 * @param string[] $types Question types.
		 */
		return (array) apply_filters( 'shapelms_quiz_checkable_types', array( 'single_choice', 'multiple_choice', 'true_false', 'image_choice' ) );
	}

	/**
	 * Whether a student may check this question during the attempt.
	 *
	 * @param Question $question Question.
	 * @param int      $quiz_id  Quiz id.
	 * @return bool
	 */
	private static function is_checkable( Question $question, $quiz_id ) {
		return 'instant' === self::settings( $quiz_id )['feedback_mode'] && in_array( $question->type, self::checkable_types(), true );
	}

	/**
	 * Whether this question's answer goes to the server as soon as it changes, instead of on submit.
	 *
	 * @param Question $question Question.
	 * @param object   $attempt  Attempt row.
	 * @return bool
	 */
	private static function saves_now( Question $question, $attempt ) {
		/**
		 * Filters whether an answer is saved as soon as it changes. For add-ons whose rules depend on
		 * when the answer arrives, such as per-question time limits.
		 *
		 * @param bool     $now      Save now.
		 * @param Question $question Question.
		 * @param object   $attempt  Attempt row.
		 */
		return (bool) apply_filters( 'shapelms_quiz_save_answer_now', false, $question, $attempt );
	}

	/**
	 * What a student sees after checking a question.
	 *
	 * @param Question  $question   Question.
	 * @param int       $quiz_id    Quiz id.
	 * @param bool|null $is_correct Whether the answer is right.
	 * @param float     $points     Points earned.
	 * @return array<string, mixed>
	 */
	private static function instant_feedback( Question $question, $quiz_id, $is_correct, $points ) {
		$feedback = array(
			'is_correct'  => $is_correct,
			'points'      => $points,
			'explanation' => wp_kses_post( $question->explanation ),
		);

		if ( self::settings( $quiz_id )['show_answers'] ) {
			$feedback['correct'] = QuestionTypes::get( $question->type )->correct_answer( $question );
		}

		return $feedback;
	}

	/**
	 * A question that belongs to the attempt.
	 *
	 * @param object $attempt     Attempt row.
	 * @param int    $question_id Question id.
	 * @return Question|\WP_Error
	 */
	private function attempt_question( $attempt, $question_id ) {
		$order = (array) json_decode( (string) $attempt->question_order, true );

		if ( ! in_array( $question_id, array_map( 'intval', $order ), true ) ) {
			return new \WP_Error( 'shapelms_invalid_question', __( 'Question is not part of this attempt.', 'shapelms' ) );
		}

		$question = Question::load( $question_id );

		return $question ? $question : new \WP_Error( 'shapelms_invalid_question', __( 'Question not found.', 'shapelms' ) );
	}

	/**
	 * Grades and stores one answer.
	 *
	 * @param object   $attempt    Attempt row.
	 * @param Question $question   Question.
	 * @param mixed    $raw_answer Raw answer.
	 * @param int      $user_id    User id.
	 * @return array<string, mixed>|\WP_Error Grade.
	 */
	private function store_answer( $attempt, Question $question, $raw_answer, $user_id ) {
		/**
		 * Filters whether an answer may be saved now (add-ons use it for per-question time limits).
		 * Return a WP_Error to refuse it.
		 *
		 * @param true|\WP_Error $allowed  True to allow.
		 * @param object         $attempt  Attempt row.
		 * @param Question       $question Question.
		 * @param int            $user_id  User id.
		 */
		$allowed = apply_filters( 'shapelms_quiz_can_answer', true, $attempt, $question, $user_id );

		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}

		$type   = QuestionTypes::get( $question->type );
		$answer = $type->sanitize_answer( $raw_answer, $question );
		$grade  = $type->grade( $answer, $question );

		$this->attempts->save_answer( (int) $attempt->id, $question->id(), $answer, $grade );

		return $grade;
	}

	/**
	 * Whether the student has an attempt still running on this quiz. One whose time ran out is
	 * closed here, so the quiz page never reopens it.
	 *
	 * @param int $user_id User id.
	 * @param int $quiz_id Quiz id.
	 * @return bool
	 */
	public function has_running_attempt( $user_id, $quiz_id ) {
		$open = $this->attempts->open_attempt( $user_id, $quiz_id );

		if ( ! $open ) {
			return false;
		}

		if ( self::past_deadline( $open, self::CLOSE_GRACE ) ) {
			$this->finish( (int) $open->id, true );
			return false;
		}

		return true;
	}

	/**
	 * Submits an attempt: grades everything and closes it.
	 *
	 * @param int               $user_id    User id.
	 * @param int               $attempt_id Attempt id.
	 * @param array<int, mixed> $answers    Optional question_id => answer map submitted all at once.
	 * @return array<string, mixed>|\WP_Error Result.
	 */
	public function submit( $user_id, $attempt_id, array $answers = array() ) {
		// A double click, or a timer auto-submit next to a manual one, must not close the attempt
		// twice. The answer lock also keeps a late answer() from landing in the middle.
		$lock = self::lock_name( 'answer', (int) $user_id, (int) $attempt_id );

		if ( ! self::acquire_lock( $lock ) ) {
			return self::busy_error();
		}

		try {
			return $this->submit_locked( $user_id, $attempt_id, $answers );
		} finally {
			self::release_lock( $lock );
		}
	}

	/**
	 * Submits an attempt while the per-attempt lock is held.
	 *
	 * @param int               $user_id    User id.
	 * @param int               $attempt_id Attempt id.
	 * @param array<int, mixed> $answers    Optional question_id => answer map.
	 * @return array<string, mixed>|\WP_Error Result.
	 */
	private function submit_locked( $user_id, $attempt_id, array $answers ) {
		// Answers are only sent on submit, so a late submit still brings them (up to CLOSE_GRACE).
		$attempt = $this->owned_open_attempt( $user_id, $attempt_id, self::CLOSE_GRACE );

		// The other request closed it first: give its result instead of an error.
		if ( is_wp_error( $attempt ) && 'shapelms_attempt_closed' === $attempt->get_error_code() ) {
			return $this->result( (int) $user_id, (int) $attempt_id );
		}

		if ( is_wp_error( $attempt ) ) {
			return $attempt;
		}

		$saved = $this->attempts->answers( (int) $attempt->id );

		foreach ( $answers as $question_id => $raw ) {
			$question = $this->attempt_question( $attempt, (int) $question_id );

			if ( is_wp_error( $question ) ) {
				continue;
			}

			// An answer checked during the attempt is final.
			if ( isset( $saved[ $question->id() ] ) && self::is_checkable( $question, (int) $attempt->quiz_id ) ) {
				continue;
			}

			$this->store_answer( $attempt, $question, $raw, (int) $user_id );
		}

		return $this->finish( (int) $attempt->id, self::past_deadline( $attempt, self::LATE_GRACE ) );
	}

	/**
	 * Closes an attempt and stores the result.
	 *
	 * @param int  $attempt_id Attempt id.
	 * @param bool $expired    Whether it timed out.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function finish( $attempt_id, $expired = false ) {
		// Submit, the expiry check and the cron sweep can all reach an attempt at once.
		$lock = self::lock_name( 'finish', 0, (int) $attempt_id );

		if ( ! self::acquire_lock( $lock ) ) {
			return self::busy_error();
		}

		try {
			$attempt = $this->attempts->find( $attempt_id );

			if ( ! $attempt ) {
				return new \WP_Error( 'shapelms_not_found', __( 'Attempt not found.', 'shapelms' ), array( 'status' => 404 ) );
			}

			// Already closed by the other request: nothing to grade or announce again.
			if ( 'in_progress' !== $attempt->status ) {
				return $this->result( (int) $attempt->user_id, (int) $attempt_id );
			}

			return $this->finish_locked( $attempt, $expired );
		} finally {
			self::release_lock( $lock );
		}
	}

	/**
	 * Closes an open attempt while the finish lock is held.
	 *
	 * @param object $attempt Attempt row.
	 * @param bool   $expired Whether it timed out.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function finish_locked( $attempt, $expired ) {
		$attempt_id = (int) $attempt->id;
		$tally      = $this->tally( $attempt );

		// An answer a question type could not grade on its own (is_correct NULL) waits for a person.
		if ( $tally['pending'] ) {
			$this->attempts->update(
				$attempt_id,
				array(
					'status'      => 'pending_review',
					'score'       => $tally['score'],
					'max_score'   => $tally['max'],
					'percentage'  => $tally['percentage'],
					'passed'      => 0,
					'finished_at' => shapelms_now(),
				)
			);

			Events::fire(
				Events::QUIZ_PENDING_REVIEW,
				(int) $attempt->user_id,
				array(
					'course_id'  => (int) $attempt->course_id,
					'quiz_id'    => (int) $attempt->quiz_id,
					'attempt_id' => (int) $attempt_id,
					'object_id'  => (int) $attempt->quiz_id,
				)
			);

			return $this->result( (int) $attempt->user_id, $attempt_id );
		}

		return $this->close( $attempt, $tally, $expired ? 'expired' : 'completed' );
	}

	/**
	 * Score of an attempt from its saved answers.
	 *
	 * @param object $attempt Attempt row.
	 * @return array{score: float, max: float, percentage: float, pending: int, penalty: float}
	 */
	private function tally( $attempt ) {
		$order   = array_map( 'intval', (array) json_decode( (string) $attempt->question_order, true ) );
		$answers = $this->attempts->answers( (int) $attempt->id );
		$rate    = self::settings( (int) $attempt->quiz_id )['negative_marking'] / 100;
		$score   = 0.0;
		$pending = 0;
		$max     = 0.0;
		$penalty = 0.0;

		foreach ( $order as $question_id ) {
			$question = Question::load( $question_id );
			if ( ! $question ) {
				continue;
			}
			$max += (float) $question->points;
			if ( isset( $answers[ $question_id ] ) ) {
				$row    = $answers[ $question_id ];
				$score += (float) $row->points;
				if ( null === $row->is_correct ) {
					++$pending;
				} elseif ( $rate > 0 && ! (int) $row->is_correct && (float) $row->points <= 0 && ! self::is_blank( $row->answer ) ) {
					// Negative marking: a wrong answer that earned nothing costs a share of the
					// question's points. Skipped questions and partly right answers cost nothing.
					$penalty += (float) $question->points * $rate;
				}
			}
		}

		$penalty = round( $penalty, 2 );
		$score   = max( 0.0, $score - $penalty );

		return array(
			'score'      => $score,
			'max'        => $max,
			'percentage' => $max > 0 ? round( ( $score / $max ) * 100, 2 ) : 0,
			'pending'    => $pending,
			'penalty'    => $penalty,
		);
	}

	/**
	 * Whether a stored answer (JSON) is empty, so the question was skipped.
	 *
	 * @param string|null $json Stored answer.
	 * @return bool
	 */
	private static function is_blank( $json ) {
		$value = json_decode( (string) $json, true );

		if ( is_array( $value ) ) {
			foreach ( $value as $part ) {
				if ( is_array( $part ) ? ! empty( $part ) : '' !== trim( (string) $part ) ) {
					return false;
				}
			}
			return true;
		}

		return null === $value || '' === trim( (string) $value );
	}

	/**
	 * Closes an attempt with its final score and records progress.
	 *
	 * @param object                   $attempt Attempt row.
	 * @param array<string, float|int> $tally   Score.
	 * @param string                   $status  completed|expired.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function close( $attempt, array $tally, $status ) {
		$attempt_id = (int) $attempt->id;
		$settings   = self::settings( (int) $attempt->quiz_id );
		$score      = $tally['score'];
		$max        = $tally['max'];
		$percentage = $tally['percentage'];
		$passed     = $percentage >= $settings['pass_mark'];

		$this->attempts->update(
			$attempt_id,
			array(
				'status'      => $status,
				'score'       => $score,
				'max_score'   => $max,
				'percentage'  => $percentage,
				'passed'      => $passed ? 1 : 0,
				'finished_at' => $attempt->finished_at ? $attempt->finished_at : shapelms_now(),
			)
		);

		// The quiz grade (by the quiz's grade method) decides progress, not this attempt alone.
		$this->sync_progress( (int) $attempt->user_id, (int) $attempt->quiz_id );

		Events::fire(
			Events::QUIZ_FINISHED,
			(int) $attempt->user_id,
			array(
				'course_id'  => (int) $attempt->course_id,
				'quiz_id'    => (int) $attempt->quiz_id,
				'attempt_id' => $attempt_id,
				'score'      => $percentage,
				'passed'     => $passed,
			)
		);

		return $this->result( (int) $attempt->user_id, $attempt_id );
	}

	/**
	 * Grades one answer that is waiting for review. When nothing else is waiting, the attempt is
	 * scored, closed and the quiz progress recorded. Callers check that the user may grade.
	 *
	 * @param int   $attempt_id  Attempt id.
	 * @param int   $question_id Question id.
	 * @param float $points      Points awarded (clamped to the question's points).
	 * @return array<string, mixed>|\WP_Error The attempt result.
	 */
	public function grade_answer( $attempt_id, $question_id, $points ) {
		$attempt = $this->attempts->find( $attempt_id );

		if ( ! $attempt || ! in_array( $attempt->status, array( 'pending_review', 'completed', 'expired' ), true ) ) {
			return new \WP_Error( 'shapelms_not_pending', __( 'This attempt cannot be graded.', 'shapelms' ), array( 'status' => 409 ) );
		}

		$was_closed = 'pending_review' !== $attempt->status;

		$answers  = $this->attempts->answers( (int) $attempt_id );
		$question = Question::load( $question_id );

		if ( ! $question || ! isset( $answers[ (int) $question_id ] ) ) {
			return new \WP_Error( 'shapelms_invalid_question', __( 'Question not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		$max    = (float) $question->points;
		$points = max( 0.0, min( $max, (float) $points ) );

		$this->attempts->save_answer(
			(int) $attempt_id,
			(int) $question_id,
			json_decode( (string) $answers[ (int) $question_id ]->answer, true ),
			array(
				'is_correct' => $points >= $max,
				'points'     => $points,
				'max_points' => $max,
			)
		);

		$attempt = $this->attempts->find( $attempt_id );
		$tally   = $this->tally( $attempt );

		if ( $tally['pending'] ) {
			$this->attempts->update(
				(int) $attempt_id,
				array(
					'score'      => $tally['score'],
					'percentage' => $tally['percentage'],
				)
			);

			return $this->result( (int) $attempt->user_id, (int) $attempt_id );
		}

		if ( ! $was_closed ) {
			return $this->close( $attempt, $tally, 'completed' );
		}

		return $this->regrade( $attempt, $tally );
	}

	/**
	 * Applies a changed grade to a finished attempt: new score and pass state, course progress
	 * follows the quiz grade (a quiz whose grade no longer passes is not complete any more).
	 *
	 * @param object                   $attempt Attempt row.
	 * @param array<string, float|int> $tally   Score.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function regrade( $attempt, array $tally ) {
		$settings = self::settings( (int) $attempt->quiz_id );
		$passed   = $tally['percentage'] >= $settings['pass_mark'];

		$this->attempts->update(
			(int) $attempt->id,
			array(
				'score'      => $tally['score'],
				'max_score'  => $tally['max'],
				'percentage' => $tally['percentage'],
				'passed'     => $passed ? 1 : 0,
			)
		);

		// Always: with average grading a new score moves the quiz grade even when this attempt's pass does not.
		$this->sync_progress( (int) $attempt->user_id, (int) $attempt->quiz_id );

		Events::fire(
			'shapelms_quiz_regraded',
			(int) $attempt->user_id,
			array(
				'course_id'  => (int) $attempt->course_id,
				'quiz_id'    => (int) $attempt->quiz_id,
				'attempt_id' => (int) $attempt->id,
				'score'      => $tally['percentage'],
				'passed'     => $passed,
			)
		);

		return $this->result( (int) $attempt->user_id, (int) $attempt->id );
	}

	/**
	 * Result of a finished attempt with per-question review when allowed.
	 *
	 * @param int $user_id    User id.
	 * @param int $attempt_id Attempt id.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function result( $user_id, $attempt_id ) {
		$attempt = $this->attempts->find( $attempt_id );

		if ( ! $attempt || ( (int) $attempt->user_id !== (int) $user_id && ! current_user_can( 'manage_shapelms' ) && ! InstructorService::is_course_instructor( $user_id, (int) $attempt->course_id ) ) ) {
			return new \WP_Error( 'shapelms_not_found', __( 'Attempt not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		// The result holds the correct answers, so its owner only gets it once the attempt is closed.
		if ( 'in_progress' === $attempt->status && (int) $attempt->user_id === (int) $user_id ) {
			if ( self::past_deadline( $attempt, self::CLOSE_GRACE ) ) {
				return $this->finish( (int) $attempt->id, true );
			}

			return new \WP_Error( 'shapelms_attempt_open', __( 'Submit the quiz to see the result.', 'shapelms' ), array( 'status' => 409 ) );
		}

		$settings = self::settings( (int) $attempt->quiz_id );
		$data     = $this->attempt_to_array( $attempt );
		$review   = 'none' !== $settings['feedback_mode'] || (int) $attempt->user_id !== (int) $user_id;

		if ( $review ) {
			$answers = $this->attempts->answers( $attempt_id );
			$order   = (array) json_decode( (string) $attempt->question_order, true );
			$list    = array();

			foreach ( $order as $question_id ) {
				$question = Question::load( (int) $question_id );
				if ( ! $question ) {
					continue;
				}
				$type   = QuestionTypes::get( $question->type );
				$answer = isset( $answers[ $question->id() ] ) ? $answers[ $question->id() ] : null;
				if ( ! $answer && 'in_progress' === $attempt->status ) {
					continue;
				}
				$item = array(
					'id'          => $question->id(),
					'type'        => $question->type,
					'title'       => $question->text(),
					'description' => wp_kses_post( $question->description() ),
					'data'        => $type->public_data( $question ),
					'answer'      => $answer ? json_decode( (string) $answer->answer, true ) : null,
					'is_correct'  => $answer ? ( null === $answer->is_correct ? null : (bool) $answer->is_correct ) : false,
					'points'      => $answer ? (float) $answer->points : 0,
					'max_points'  => $question->points,
					'explanation' => wp_kses_post( $question->explanation ),
				);
				if ( $settings['show_answers'] || (int) $attempt->user_id !== (int) $user_id ) {
					$item['correct'] = $type->correct_answer( $question );
				}
				$list[] = $item;
			}

			$data['questions'] = $list;
		}

		$data['settings'] = $settings;
		$data['penalty']  = $settings['negative_marking'] > 0 ? $this->tally( $attempt )['penalty'] : 0.0;
		$data['grade']    = $this->final_grade( (int) $attempt->user_id, (int) $attempt->quiz_id );

		/**
		 * Filters an attempt result (add-ons can add per-question feedback).
		 *
		 * @param array  $data    Result.
		 * @param object $attempt Attempt row.
		 */
		return apply_filters( 'shapelms_quiz_result', $data, $attempt );
	}

	/**
	 * Attempt payload with public question data for the player.
	 *
	 * @param object $attempt Attempt row.
	 * @return array<string, mixed>
	 */
	private function attempt_payload( $attempt ) {
		$order     = (array) json_decode( (string) $attempt->question_order, true );
		$answers   = $this->attempts->answers( (int) $attempt->id );
		$questions = array();

		foreach ( $order as $question_id ) {
			$question = Question::load( (int) $question_id );
			if ( ! $question ) {
				continue;
			}
			$row  = isset( $answers[ $question->id() ] ) ? $answers[ $question->id() ] : null;
			$item = self::question_payload( $question, $attempt, $row ? json_decode( (string) $row->answer, true ) : null );
			if ( $row && $item['checkable'] ) {
				$item['checked'] = self::instant_feedback( $question, (int) $attempt->quiz_id, null === $row->is_correct ? null : (bool) $row->is_correct, (float) $row->points );
			}
			$questions[] = $item;
		}

		return array(
			'attempt'     => $this->attempt_to_array( $attempt ),
			'settings'    => self::settings( (int) $attempt->quiz_id ),
			'questions'   => $questions,
			'server_time' => time(),
		);
	}

	/**
	 * One question as the player gets it (no correct answers).
	 *
	 * @param Question $question Question.
	 * @param object   $attempt  Attempt row.
	 * @param mixed    $answer   Saved answer, if any.
	 * @return array<string, mixed>
	 */
	public static function question_payload( Question $question, $attempt, $answer = null ) {
		$type = QuestionTypes::get( $question->type );
		$item = array(
			'id'          => $question->id(),
			'type'        => $question->type,
			'title'       => $question->text(),
			'description' => 'fill_blank' === $question->type ? '' : wp_kses_post( $question->description() ),
			'points'      => $question->points,
			'data'        => $type->public_data( $question ),
			'answer'      => $answer,
			'checkable'   => self::is_checkable( $question, (int) $attempt->quiz_id ),
			'save_now'    => self::saves_now( $question, $attempt ),
		);

		/**
		 * Filters one question in the attempt sent to the player (never add correct answers here).
		 *
		 * @param array<string, mixed> $item     Question data.
		 * @param Question             $question Question.
		 * @param object               $attempt  Attempt row.
		 */
		$item = (array) apply_filters( 'shapelms_quiz_question_payload', $item, $question, $attempt );

		// The card the player shows, from quiz/question.php: rendered last, so it matches the data.
		$item['html'] = shapelms_quiz_question_html( $item );

		return $item;
	}

	/**
	 * Database lock name, unique per site, action and pair of ids (MySQL allows 64 characters).
	 *
	 * @param string $action Action.
	 * @param int    $user_id User id.
	 * @param int    $id      Quiz or attempt id.
	 * @return string
	 */
	private static function lock_name( $action, $user_id, $id ) {
		global $wpdb;

		return 'shapelms_' . md5( $wpdb->prefix . '|' . $action . '|' . $user_id . '|' . $id );
	}

	/**
	 * Takes a MySQL named lock. Returns false only when another request holds it past the timeout;
	 * databases without GET_LOCK (e.g. SQLite) return NULL and are let through.
	 *
	 * @param string $name Lock name.
	 * @return bool
	 */
	private static function acquire_lock( $name ) {
		global $wpdb;

		$result = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $name, 10 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return '0' !== (string) $result;
	}

	/**
	 * Releases a MySQL named lock.
	 *
	 * @param string $name Lock name.
	 * @return void
	 */
	private static function release_lock( $name ) {
		global $wpdb;

		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Error returned when the lock could not be taken in time.
	 *
	 * @return \WP_Error
	 */
	private static function busy_error() {
		return new \WP_Error( 'shapelms_busy', __( 'Another request for this quiz is still running. Please try again.', 'shapelms' ), array( 'status' => 409 ) );
	}

	/**
	 * Whether a timed attempt's time limit passed more than $grace seconds ago.
	 *
	 * @param object $attempt Attempt row.
	 * @param int    $grace   Seconds.
	 * @return bool
	 */
	private static function past_deadline( $attempt, $grace ) {
		return ! empty( $attempt->expires_at ) && strtotime( $attempt->expires_at . ' UTC' ) < ( time() - (int) $grace );
	}

	/**
	 * Finds an in-progress attempt owned by the user. Past the time limit the request is refused
	 * after $grace seconds, and the attempt is closed once CLOSE_GRACE has passed too.
	 *
	 * @param int $user_id    User id.
	 * @param int $attempt_id Attempt id.
	 * @param int $grace      Seconds after the time limit the request is still accepted.
	 * @return object|\WP_Error
	 */
	private function owned_open_attempt( $user_id, $attempt_id, $grace = self::LATE_GRACE ) {
		$attempt = $this->attempts->find( $attempt_id );

		if ( ! $attempt || (int) $attempt->user_id !== (int) $user_id ) {
			return new \WP_Error( 'shapelms_not_found', __( 'Attempt not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		if ( 'in_progress' !== $attempt->status ) {
			return new \WP_Error( 'shapelms_attempt_closed', __( 'This attempt has already been submitted.', 'shapelms' ) );
		}

		// Access can end mid-attempt (refund, cancelled or expired enrollment): check it again.
		$course_id = Curriculum::course_id_for( (int) $attempt->quiz_id );

		if ( ! $course_id || ! $this->enrollment->can_access( $user_id, $course_id ) ) {
			return new \WP_Error( 'shapelms_not_enrolled', __( 'You are not enrolled in this course.', 'shapelms' ), array( 'status' => 403 ) );
		}

		if ( self::past_deadline( $attempt, self::CLOSE_GRACE ) ) {
			$this->finish( (int) $attempt->id, true );
			return new \WP_Error( 'shapelms_attempt_expired', __( 'Time is up. The attempt has been submitted.', 'shapelms' ) );
		}

		// Time is up, but the browser's submit with the answers may still be on its way: refuse
		// this request and keep the attempt open for it.
		if ( self::past_deadline( $attempt, $grace ) ) {
			return new \WP_Error( 'shapelms_attempt_time_up', __( 'Time is up. Your answers are being submitted.', 'shapelms' ), array( 'status' => 409 ) );
		}

		return $attempt;
	}

	/**
	 * Row to API shape.
	 *
	 * @param object $row Attempt row.
	 * @return array<string, mixed>
	 */
	public function attempt_to_array( $row ) {
		return array(
			'id'             => (int) $row->id,
			'user_id'        => (int) $row->user_id,
			'course_id'      => (int) $row->course_id,
			'quiz_id'        => (int) $row->quiz_id,
			'attempt_number' => (int) $row->attempt_number,
			'status'         => (string) $row->status,
			'score'          => (float) $row->score,
			'max_score'      => (float) $row->max_score,
			'percentage'     => (float) $row->percentage,
			'passed'         => (bool) $row->passed,
			'started_at'     => (string) $row->started_at,
			'expires_at'     => $row->expires_at,
			'finished_at'    => $row->finished_at,
		);
	}
}
