<?php
/**
 * Scheduled courses.
 *
 * @package ShapeLMS
 */

/**
 * Rules for a course WordPress has scheduled (post status "future"), and the hook that lets
 * other code change the post fields a builder update saves.
 */
class ShapeLMS_CourseScheduleTest extends ShapeLMS_TestCase {

	/**
	 * Sends a course update as a user.
	 *
	 * @param int                  $user_id   User.
	 * @param int                  $course_id Course.
	 * @param array<string, mixed> $body      Body.
	 * @return WP_REST_Response
	 */
	private function put( $user_id, $course_id, array $body ) {
		wp_set_current_user( $user_id );
		$request = new WP_REST_Request( 'PUT', '/shapelms/v1/courses/' . $course_id );
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( (string) wp_json_encode( $body ) );

		return rest_do_request( $request );
	}

	/**
	 * Schedules a course the way core does: a future date with the publish status.
	 *
	 * @param int $course_id Course.
	 * @return void
	 */
	private function schedule( $course_id ) {
		$date = gmdate( 'Y-m-d H:i:s', time() + 2 * DAY_IN_SECONDS );
		wp_update_post(
			array(
				'ID'            => $course_id,
				'post_status'   => 'publish',
				'post_date'     => get_date_from_gmt( $date ),
				'post_date_gmt' => $date,
				'edit_date'     => true,
			)
		);
		$this->assertSame( 'future', get_post_status( $course_id ) );
	}

	/**
	 * Publish on a scheduled course goes live now, not on the scheduled date.
	 */
	public function test_publish_now() {
		$course_id = $this->make_course( array( 'status' => 'draft' ) );
		$this->schedule( $course_id );

		$this->assertSame( 'publish', $this->put( $this->make_instructor(), $course_id, array( 'status' => 'publish' ) )->get_data()['status'] );
		$this->assertLessThanOrEqual( time(), get_post_timestamp( $course_id ) );
	}

	/**
	 * A scheduled course cannot be read, enrolled in or bought.
	 */
	public function test_scheduled_course_stays_closed() {
		$course_id = $this->make_course( array( 'status' => 'draft' ) );
		$student   = $this->make_student();
		$this->schedule( $course_id );

		wp_set_current_user( $student );
		$request = new WP_REST_Request( 'GET', '/shapelms/v1/courses/' . $course_id );
		$this->assertSame( 404, rest_do_request( $request )->get_status() );
		$this->assertWPError( $this->service( \ShapeLMS\Services\EnrollmentService::class )->enroll_free( $student, $course_id ) );
		$this->assertWPError( $this->service( \ShapeLMS\Services\OrderService::class )->can_purchase( $student, $course_id ) );
	}

	/**
	 * The update fields filter can change what is saved or refuse the whole update.
	 */
	public function test_update_fields_filter() {
		$course_id = $this->make_course(
			array(
				'status' => 'draft',
				'title'  => 'Old title',
			)
		);
		$admin     = $this->make_instructor();

		$change = static function ( $update ) {
			$update['post_excerpt'] = 'From the filter';
			return $update;
		};
		add_filter( 'shapelms_course_update_fields', $change );
		$this->put( $admin, $course_id, array( 'title' => 'New title' ) );
		remove_filter( 'shapelms_course_update_fields', $change );
		$this->assertSame( 'From the filter', get_post_field( 'post_excerpt', $course_id ) );

		$refuse = static function () {
			return new WP_Error( 'test_refused', 'No.', array( 'status' => 400 ) );
		};
		add_filter( 'shapelms_course_update_fields', $refuse );
		$this->assertSame( 400, $this->put( $admin, $course_id, array( 'title' => 'Refused title' ) )->get_status() );
		remove_filter( 'shapelms_course_update_fields', $refuse );
		$this->assertSame( 'New title', get_the_title( $course_id ) );
	}
}
