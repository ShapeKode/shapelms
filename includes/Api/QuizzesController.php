<?php
/**
 * Quiz attempt endpoints (student side).
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Database\AttemptRepository;
use ShapeLMS\Services\QuizService;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Start, answer, submit and review attempts.
 */
class QuizzesController extends RestController {

	/**
	 * Base.
	 *
	 * @var string
	 */
	protected $rest_base = 'quizzes';

	/**
	 * Quiz service.
	 *
	 * @var QuizService
	 */
	private $quiz;

	/**
	 * Attempts.
	 *
	 * @var AttemptRepository
	 */
	private $attempts;

	/**
	 * Constructor.
	 *
	 * @param QuizService       $quiz     Quiz service.
	 * @param AttemptRepository $attempts Attempts.
	 */
	public function __construct( QuizService $quiz, AttemptRepository $attempts ) {
		$this->quiz     = $quiz;
		$this->attempts = $attempts;
	}

	/**
	 * Routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		$this->route(
			'/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'overview' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array( 'id' => $this->id_arg() ),
			)
		);

		$this->route(
			'/(?P<id>\d+)/start',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'start' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array( 'id' => $this->id_arg() ),
			)
		);

		$this->route(
			'/attempts/(?P<id>\d+)/answer',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'answer' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array(
					'id'          => $this->id_arg(),
					'question_id' => $this->id_arg(),
					'answer'      => array(
						'required'          => true,
						'sanitize_callback' => 'shapelms_rest_sanitize_plain_deep',
					),
				),
			)
		);

		$this->route(
			'/attempts/(?P<id>\d+)/submit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'submit' ),
				'permission_callback' => array( $this, 'allow_logged_in' ),
				'args'                => array(
					'id'      => $this->id_arg(),
					'answers' => array(
						'type'              => 'object',
						'default'           => array(),
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => 'shapelms_rest_sanitize_plain_deep',
					),
				),
			)
		);

		$this->route(
			'/attempts/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'result' ),
					'permission_callback' => array( $this, 'allow_logged_in' ),
					'args'                => array( 'id' => $this->id_arg() ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_attempt' ),
					'permission_callback' => array( $this, 'allow_instructor' ),
					'args'                => array( 'id' => $this->id_arg() ),
				),
			)
		);

		$this->route(
			'/attempts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_attempts' ),
				'permission_callback' => array( $this, 'allow_instructor' ),
				'args'                => array_merge(
					$this->pagination_args(),
					array(
						'quiz_id'   => $this->id_arg( false ),
						'course_id' => $this->id_arg( false ),
						'user_id'   => $this->id_arg( false ),
						'result'    => array(
							'type'    => 'string',
							'default' => '',
							'enum'    => array( '', 'pass', 'fail', 'pending' ),
						),
					)
				),
			)
		);

		$this->route(
			'/attempts/bulk',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'bulk_attempts' ),
				'permission_callback' => array( $this, 'allow_instructor' ),
				'args'                => array(
					'action' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'delete' ),
					),
					'ids'    => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'integer' ),
						'minItems' => 1,
						'maxItems' => 100,
					),
				),
			)
		);
	}

	/**
	 * Bulk delete of attempts (with their answers). Only attempts in courses the user can edit.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{done: int, skipped: int}
	 */
	public function bulk_attempts( WP_REST_Request $request ) {
		$ids  = array_values( array_unique( array_filter( array_map( 'absint', (array) $request->get_param( 'ids' ) ) ) ) );
		$done = 0;

		foreach ( $ids as $id ) {
			$attempt = $this->attempts->find( $id );

			if ( $attempt && current_user_can( 'shapelms_edit_course', (int) $attempt->course_id ) && $this->attempts->delete( $id ) ) {
				++$done;
			}
		}

		return array(
			'done'    => $done,
			'skipped' => count( $ids ) - $done,
		);
	}

	/**
	 * Quiz overview for the current user.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function overview( WP_REST_Request $request ) {
		$id        = (int) $request->get_param( 'id' );
		$course_id = \ShapeLMS\Content\Curriculum::course_id_for( $id );

		if ( \ShapeLMS\Content\PostTypes::QUIZ !== get_post_type( $id ) || ! $course_id || 'publish' !== get_post_status( $id ) ) {
			return $this->not_found();
		}

		if ( ! shapelms()->get( \ShapeLMS\Services\EnrollmentService::class )->can_access( get_current_user_id(), $course_id ) ) {
			return $this->forbidden();
		}

		$overview                 = $this->quiz->overview( $id, get_current_user_id() );
		$overview['history_html'] = shapelms_quiz_history_html( $overview['history'] );

		return $overview;
	}

	/**
	 * Starts an attempt.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function start( WP_REST_Request $request ) {
		$result = $this->quiz->start( get_current_user_id(), (int) $request->get_param( 'id' ) );

		return is_wp_error( $result ) ? $this->error( $result ) : $result;
	}

	/**
	 * Saves one answer.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function answer( WP_REST_Request $request ) {
		$result = $this->quiz->answer(
			get_current_user_id(),
			(int) $request->get_param( 'id' ),
			(int) $request->get_param( 'question_id' ),
			$request->get_param( 'answer' )
		);

		return is_wp_error( $result ) ? $this->error( $result ) : $result;
	}

	/**
	 * Submits the attempt.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function submit( WP_REST_Request $request ) {
		$answers = $request->get_param( 'answers' );
		$result  = $this->quiz->submit( get_current_user_id(), (int) $request->get_param( 'id' ), is_array( $answers ) ? $answers : array() );

		return is_wp_error( $result ) ? $this->error( $result ) : self::with_result_html( $result );
	}

	/**
	 * Attempt result.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function result( WP_REST_Request $request ) {
		$result = $this->quiz->result( get_current_user_id(), (int) $request->get_param( 'id' ) );

		return is_wp_error( $result ) ? $this->error( $result ) : self::with_result_html( $result );
	}

	/**
	 * Adds the result screen the quiz player shows (quiz/result.php).
	 *
	 * @param array<string, mixed> $result Result data.
	 * @return array<string, mixed>
	 */
	private static function with_result_html( array $result ) {
		$result['html'] = shapelms_quiz_result_html( $result );

		return $result;
	}

	/**
	 * Deletes an attempt (instructor of the course or manager).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{deleted: bool}|\WP_Error
	 */
	public function delete_attempt( WP_REST_Request $request ) {
		$attempt = $this->attempts->find( (int) $request->get_param( 'id' ) );

		if ( ! $attempt ) {
			return $this->not_found();
		}

		if ( ! current_user_can( 'shapelms_edit_course', (int) $attempt->course_id ) ) {
			return $this->forbidden();
		}

		return array( 'deleted' => $this->attempts->delete( (int) $attempt->id ) );
	}

	/**
	 * Lists attempts for instructors/admins.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function list_attempts( WP_REST_Request $request ) {
		$course_id = (int) $request->get_param( 'course_id' );
		$quiz_id   = (int) $request->get_param( 'quiz_id' );

		if ( ! current_user_can( 'manage_shapelms' ) ) {
			$check = $course_id ? $course_id : $quiz_id;
			if ( ! $check || ! current_user_can( 'shapelms_edit_course', $check ) ) {
				return $this->forbidden();
			}
		}

		$filters = array(
			'quiz_id'   => $quiz_id,
			'course_id' => $course_id,
			'user_id'   => (int) $request->get_param( 'user_id' ),
		);
		$result  = $this->attempts->paginate(
			array_merge(
				$filters,
				array(
					'result'   => (string) $request->get_param( 'result' ),
					'page'     => $request->get_param( 'page' ),
					'per_page' => $request->get_param( 'per_page' ),
				)
			)
		);

		$items = array();
		foreach ( $result['items'] as $row ) {
			$item               = $this->quiz->attempt_to_array( $row );
			$item['user_name']  = $row->display_name;
			$item['user_email'] = $row->user_email;
			$item['quiz_title'] = $row->quiz_title;
			// For the review modal header.
			$item['course_title'] = get_the_title( (int) $row->course_id );
			$item['duration']     = \ShapeLMS\Frontend\Dashboard::attempt_duration( $row );
			$items[]              = $item;
		}

		$response = $this->paginated( $items, $result['total'], (int) $request->get_param( 'per_page' ) );
		$data     = $response->get_data();

		// Counts for the result filter, within the same course/quiz/student.
		$data['counts'] = $this->attempts->counts( $filters );
		$response->set_data( $data );

		return $response;
	}
}
