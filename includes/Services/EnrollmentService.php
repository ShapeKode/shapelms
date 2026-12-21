<?php
/**
 * Enrollment service.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Core\Capabilities;
use ShapeLMS\Core\Events;
use ShapeLMS\Database\AttemptRepository;
use ShapeLMS\Database\EnrollmentRepository;
use ShapeLMS\Database\ProgressRepository;

/**
 * Enrolls and unenrolls students and answers access questions.
 */
class EnrollmentService {

	/**
	 * Enrollments.
	 *
	 * @var EnrollmentRepository
	 */
	private $enrollments;

	/**
	 * Progress.
	 *
	 * @var ProgressRepository
	 */
	private $progress;

	/**
	 * Courses.
	 *
	 * @var CourseService
	 */
	private $courses;

	/**
	 * Constructor.
	 *
	 * @param EnrollmentRepository $enrollments Enrollments.
	 * @param ProgressRepository   $progress    Progress.
	 * @param CourseService        $courses     Courses.
	 */
	public function __construct( EnrollmentRepository $enrollments, ProgressRepository $progress, CourseService $courses ) {
		$this->enrollments = $enrollments;
		$this->progress    = $progress;
		$this->courses     = $courses;
	}

	/**
	 * Returns the enrollment row, or null.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return object|null
	 */
	public function get( $user_id, $course_id ) {
		return $this->enrollments->get( $user_id, $course_id );
	}

	/**
	 * Whether the user has an active or completed enrollment.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function is_enrolled( $user_id, $course_id ) {
		$row = $this->get( $user_id, $course_id );

		if ( ! $row || ! in_array( $row->status, array( 'active', 'completed' ), true ) ) {
			return false;
		}

		if ( $row->expires_at && strtotime( $row->expires_at ) < time() ) {
			return false;
		}

		/**
		 * Filters an active enrollment. Add-ons that grant time-limited access can
		 * check that the access they gave still applies.
		 *
		 * @param bool   $enrolled  Whether the enrollment counts.
		 * @param object $row       Enrollment row.
		 * @param int    $user_id   User id.
		 * @param int    $course_id Course id.
		 */
		return (bool) apply_filters( 'shapelms_is_enrolled', true, $row, (int) $user_id, (int) $course_id );
	}

	/**
	 * Whether the user can view course content (enrolled, instructor or admin).
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function can_access( $user_id, $course_id ) {
		if ( ! $user_id ) {
			return false;
		}

		if ( user_can( $user_id, Capabilities::MANAGE ) || InstructorService::is_course_instructor( $user_id, $course_id ) ) {
			return true;
		}

		/**
		 * Filters whether a user can access a course. Add-ons that grant access in other ways hook here.
		 *
		 * @param bool $can       Current decision.
		 * @param int  $user_id   User id.
		 * @param int  $course_id Course id.
		 */
		return (bool) apply_filters( 'shapelms_can_access_course', $this->is_enrolled( $user_id, $course_id ), $user_id, $course_id );
	}

	/**
	 * Enrolls a user.
	 *
	 * @param int    $user_id   User id.
	 * @param int    $course_id Course id.
	 * @param string $source    manual|free|order|woocommerce|import.
	 * @param int    $order_id  Order id when the source is a purchase.
	 * @return int|\WP_Error Enrollment id.
	 */
	public function enroll( $user_id, $course_id, $source = 'manual', $order_id = 0 ) {
		$user_id   = (int) $user_id;
		$course_id = (int) $course_id;

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return new \WP_Error( 'shapelms_invalid_user', __( 'User not found.', 'shapelms' ) );
		}

		if ( ! CourseService::is_course( $course_id ) ) {
			return new \WP_Error( 'shapelms_invalid_course', __( 'Course not found.', 'shapelms' ) );
		}

		$existing = $this->get( $user_id, $course_id );

		if ( $existing && in_array( $existing->status, array( 'active', 'completed' ), true ) ) {
			if ( ! $existing->expires_at || strtotime( $existing->expires_at ) >= time() ) {
				return (int) $existing->id;
			}

			// Time-limited access that ran out: reopen it for the new source and keep the progress.
			$this->enrollments->update(
				(int) $existing->id,
				array(
					'expires_at'       => null,
					'source'           => sanitize_key( $source ),
					'order_id'         => (int) $order_id,
					'last_activity_at' => shapelms_now(),
				)
			);

			Events::fire(
				Events::COURSE_ENROLLED,
				$user_id,
				array(
					'course_id' => $course_id,
					'source'    => $source,
					'order_id'  => (int) $order_id,
				)
			);

			return (int) $existing->id;
		}

		// Admin, import and paid enrollments skip the capacity and prerequisite checks:
		// paid orders were already checked when the order was created, and a buyer who has paid must get access.
		$self_service = 'manual' !== $source && 'import' !== $source && ! $order_id;

		if ( $self_service && $this->courses->is_full( $course_id ) ) {
			return new \WP_Error( 'shapelms_course_full', __( 'This course is full.', 'shapelms' ) );
		}

		if ( $self_service ) {
			$missing = $this->missing_prerequisites( $user_id, $course_id );
			if ( $missing ) {
				return new \WP_Error(
					'shapelms_prerequisites',
					sprintf(
						/* translators: %s: course titles */
						__( 'Complete these courses first: %s', 'shapelms' ),
						implode( ', ', array_map( 'get_the_title', $missing ) )
					),
					array( 'courses' => $missing )
				);
			}
		}

		$data = array(
			'user_id'          => $user_id,
			'course_id'        => $course_id,
			'status'           => 'active',
			'source'           => sanitize_key( $source ),
			'order_id'         => (int) $order_id,
			'progress'         => 0,
			'started_at'       => shapelms_now(),
			'completed_at'     => null,
			'expires_at'       => null,
			'last_activity_at' => shapelms_now(),
		);

		if ( $existing ) {
			$this->enrollments->update( (int) $existing->id, $data );
			$id = (int) $existing->id;
		} else {
			$id = $this->enrollments->insert( $data );
		}

		if ( ! $id ) {
			return new \WP_Error( 'shapelms_enroll_failed', __( 'Could not enroll the user.', 'shapelms' ) );
		}

		if ( ! user_can( $user_id, Capabilities::EDIT_COURSES ) && ! in_array( Capabilities::STUDENT, (array) $user->roles, true ) ) {
			$user->add_role( Capabilities::STUDENT );
		}

		Events::fire(
			Events::COURSE_ENROLLED,
			$user_id,
			array(
				'course_id' => $course_id,
				'source'    => $source,
				'order_id'  => (int) $order_id,
			)
		);

		return $id;
	}

	/**
	 * Published courses that must be completed before enrolling.
	 *
	 * @param int $course_id Course id.
	 * @return int[]
	 */
	public static function prerequisites( $course_id ) {
		$ids = get_post_meta( $course_id, '_shapelms_prerequisites', true );
		$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		$out = array();

		foreach ( array_unique( $ids ) as $id ) {
			if ( $id && $id !== (int) $course_id && CourseService::is_course( $id ) && 'publish' === get_post_status( $id ) ) {
				$out[] = $id;
			}
		}

		return $out;
	}

	/**
	 * Prerequisite courses the user has not completed yet.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return int[]
	 */
	public function missing_prerequisites( $user_id, $course_id ) {
		$missing = array();

		foreach ( self::prerequisites( $course_id ) as $id ) {
			$row = $this->get( $user_id, $id );
			if ( ! $row || 'completed' !== $row->status ) {
				$missing[] = $id;
			}
		}

		/**
		 * Filters the prerequisite courses a user still has to complete.
		 *
		 * @param int[] $missing   Course ids.
		 * @param int   $user_id   User id.
		 * @param int   $course_id Course being enrolled in.
		 */
		return apply_filters( 'shapelms_missing_prerequisites', $missing, $user_id, $course_id );
	}

	/**
	 * Enrolls the current user in a free course.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return int|\WP_Error
	 */
	public function enroll_free( $user_id, $course_id ) {
		$pricing = CourseService::pricing( $course_id );

		if ( ! $pricing['is_free'] ) {
			return new \WP_Error( 'shapelms_not_free', __( 'This course must be purchased.', 'shapelms' ) );
		}

		if ( 'publish' !== get_post_status( $course_id ) ) {
			return new \WP_Error( 'shapelms_not_published', __( 'This course is not available yet.', 'shapelms' ) );
		}

		if ( post_password_required( $course_id ) ) {
			return new \WP_Error( 'shapelms_password_required', __( 'Enter the password on the course page first.', 'shapelms' ) );
		}

		return $this->enroll( $user_id, $course_id, 'free' );
	}

	/**
	 * Cancels an enrollment (keeps progress unless reset is true).
	 *
	 * @param int    $user_id   User id.
	 * @param int    $course_id Course id.
	 * @param string $status    cancelled|expired.
	 * @param bool   $reset     Delete progress rows too.
	 * @return bool
	 */
	public function unenroll( $user_id, $course_id, $status = 'cancelled', $reset = false ) {
		$row = $this->get( $user_id, $course_id );

		if ( ! $row ) {
			return false;
		}

		$this->enrollments->update(
			(int) $row->id,
			array(
				'status' => 'expired' === $status ? 'expired' : 'cancelled',
			)
		);

		if ( $reset ) {
			$this->progress->reset( $user_id, $course_id );
		}

		Events::fire( Events::COURSE_UNENROLLED, $user_id, array( 'course_id' => (int) $course_id ) );

		return true;
	}

	/**
	 * Deletes an enrollment for good: the row and the student's lesson progress in that course.
	 * Quiz attempts and orders are kept as records.
	 *
	 * @param int $enrollment_id Enrollment id.
	 * @return bool
	 */
	public function delete( $enrollment_id ) {
		$row = $this->enrollments->find( (int) $enrollment_id );

		if ( ! $row ) {
			return false;
		}

		$this->progress->reset( (int) $row->user_id, (int) $row->course_id );

		if ( ! $this->enrollments->delete( (int) $row->id ) ) {
			return false;
		}

		// Add-ons that react to losing access still hear about it.
		if ( in_array( $row->status, array( 'active', 'completed' ), true ) ) {
			Events::fire( Events::COURSE_UNENROLLED, (int) $row->user_id, array( 'course_id' => (int) $row->course_id ) );
		}

		/**
		 * Fires after an enrollment was deleted permanently.
		 *
		 * @param object $row Enrollment row as it was.
		 */
		do_action( 'shapelms_enrollment_deleted', $row );

		return true;
	}

	/**
	 * Resets progress and reopens a completed enrollment.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function reset_progress( $user_id, $course_id ) {
		$row = $this->get( $user_id, $course_id );

		if ( ! $row ) {
			return false;
		}

		$this->progress->reset( $user_id, $course_id );

		return $this->enrollments->update(
			(int) $row->id,
			array(
				'status'       => 'active',
				'progress'     => 0,
				'completed_at' => null,
			)
		);
	}

	/**
	 * Whether a student may start a course over: retakes are on in the settings, access is still
	 * open and the course is complete.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function can_retake( $user_id, $course_id ) {
		if ( ! $user_id || ! (bool) shapelms_get_setting( 'course', 'course_retake', false ) || ! $this->can_access( $user_id, $course_id ) ) {
			return false;
		}

		$row = $this->get( $user_id, $course_id );

		return $row && 'completed' === $row->status;
	}

	/**
	 * Course retake by the student: lessons and quizzes start over. Earlier quiz attempts are
	 * archived (instructors still see them), so attempt limits and quiz grades start fresh too.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return true|\WP_Error
	 */
	public function retake( $user_id, $course_id ) {
		if ( ! $this->can_retake( $user_id, $course_id ) ) {
			return new \WP_Error( 'shapelms_retake_not_allowed', __( 'This course cannot be retaken.', 'shapelms' ), array( 'status' => 403 ) );
		}

		shapelms()->get( AttemptRepository::class )->archive_for_course( $user_id, $course_id );
		$this->reset_progress( $user_id, $course_id );

		/**
		 * Fires after a student started a completed course over.
		 *
		 * @param int $user_id   User id.
		 * @param int $course_id Course id.
		 */
		do_action( 'shapelms_course_retaken', (int) $user_id, (int) $course_id );

		return true;
	}

	/**
	 * Unenrolls every student who bought through an order (refund). Native orders and WooCommerce
	 * orders number their ids separately, so the enrollment source must match as well.
	 *
	 * @param int    $order_id Order id.
	 * @param string $source   Enrollment source of the order (order = native checkout).
	 * @return void
	 */
	public function revoke_order( $order_id, $source = 'order' ) {
		$rows = $this->enrollments->where(
			array(
				'order_id' => (int) $order_id,
				'source'   => sanitize_key( $source ),
			)
		);

		foreach ( $rows as $row ) {
			$this->unenroll( (int) $row->user_id, (int) $row->course_id );
		}
	}

	/**
	 * Enrollment list for a user with course data.
	 *
	 * @param int    $user_id User id.
	 * @param string $status  active|completed|all.
	 * @return array<int, array<string, mixed>>
	 */
	public function for_user( $user_id, $status = 'all' ) {
		$where = array( 'user_id' => (int) $user_id );

		if ( 'all' === $status ) {
			$where['status'] = array( 'active', 'completed' );
		} else {
			$where['status'] = sanitize_key( $status );
		}

		$rows = $this->enrollments->where(
			$where,
			array(
				'orderby' => 'last_activity_at',
				'order'   => 'DESC',
			)
		);

		$list = array();

		foreach ( $rows as $row ) {
			// Time-limited access that has ended is not listed as current learning.
			if ( $row->expires_at && strtotime( $row->expires_at ) < time() ) {
				continue;
			}
			$course = $this->courses->to_array( (int) $row->course_id, false );
			if ( ! $course || 'trash' === $course['status'] ) {
				continue;
			}
			$list[] = array(
				'enrollment' => $this->row_to_array( $row ),
				'course'     => $course,
			);
		}

		return $list;
	}

	/**
	 * Converts a row to the API shape.
	 *
	 * @param object $row Row.
	 * @return array<string, mixed>
	 */
	public function row_to_array( $row ) {
		return array(
			'id'               => (int) $row->id,
			'user_id'          => (int) $row->user_id,
			'course_id'        => (int) $row->course_id,
			'status'           => (string) $row->status,
			'source'           => (string) $row->source,
			'order_id'         => (int) $row->order_id,
			'progress'         => (int) $row->progress,
			'started_at'       => (string) $row->started_at,
			'completed_at'     => $row->completed_at,
			'expires_at'       => $row->expires_at,
			'last_activity_at' => $row->last_activity_at,
		);
	}
}
