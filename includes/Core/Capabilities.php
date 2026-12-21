<?php
/**
 * Roles and capabilities.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the instructor and student roles and the LMS capabilities.
 */
class Capabilities {

	const MANAGE       = 'manage_shapelms';
	const EDIT_COURSES = 'edit_shapelms_courses';
	const INSTRUCTOR   = 'shapelms_instructor';
	const STUDENT      = 'shapelms_student';

	/**
	 * Registers roles and hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'map_meta_cap', array( $this, 'map_meta_cap' ), 10, 4 );
		add_filter( 'post_password_required', array( $this, 'skip_password_with_access' ), 10, 2 );
		add_filter( 'gettext_with_context_default', array( $this, 'translate_role_name' ), 10, 3 );
	}

	/**
	 * Translates the Instructor and Student role names where WordPress shows them. Core passes
	 * role names through translate_user_role() with the "default" text domain.
	 *
	 * @param string $translation Translation.
	 * @param string $text        Original text.
	 * @param string $context     Context.
	 * @return string
	 */
	public function translate_role_name( $translation, $text, $context ) {
		if ( 'User role' !== $context ) {
			return $translation;
		}

		if ( 'Instructor' === $text ) {
			return _x( 'Instructor', 'User role', 'shapelms' );
		}

		if ( 'Student' === $text ) {
			return _x( 'Student', 'User role', 'shapelms' );
		}

		return $translation;
	}

	/**
	 * Students, instructors and managers of a password-protected course never see the form.
	 *
	 * @param bool     $required Whether the password is required.
	 * @param \WP_Post $post     Post.
	 * @return bool
	 */
	public function skip_password_with_access( $required, $post ) {
		if ( ! $required || 'shapelms_course' !== $post->post_type ) {
			return $required;
		}

		return ! shapelms()->get( \ShapeLMS\Services\EnrollmentService::class )->can_access( get_current_user_id(), (int) $post->ID );
	}

	/**
	 * Returns the capability map for each role.
	 *
	 * @return array<string, string[]>
	 */
	public static function role_caps() {
		$instructor = array(
			self::EDIT_COURSES,
			'read',
			'upload_files',
			'delete_shapelms_courses',
			'edit_published_shapelms_courses',
			'delete_published_shapelms_courses',
		);

		$admin = array_merge(
			$instructor,
			array(
				self::MANAGE,
				'edit_others_shapelms_courses',
				'delete_others_shapelms_courses',
				'publish_shapelms_courses',
				'read_private_shapelms_courses',
				'edit_private_shapelms_courses',
				'delete_private_shapelms_courses',
			)
		);

		return array(
			'administrator'  => $admin,
			self::INSTRUCTOR => $instructor,
			self::STUDENT    => array( 'read' ),
		);
	}

	/**
	 * Re-applies role capabilities once per plugin version (covers upgrades that add caps).
	 *
	 * @return void
	 */
	public function maybe_sync() {
		if ( get_option( 'shapelms_caps_version' ) === SHAPELMS_VERSION ) {
			return;
		}

		$this->add_caps();
		update_option( 'shapelms_caps_version', SHAPELMS_VERSION );
	}

	/**
	 * Creates the roles and adds the capabilities. Called on activation.
	 *
	 * @return void
	 */
	public function add_caps() {
		// Stored in English: this can run before init (activation), when translating is too early.
		// translate_role_name() translates them wherever WordPress shows role names.
		add_role( self::INSTRUCTOR, 'Instructor', array( 'read' => true ) );
		add_role( self::STUDENT, 'Student', array( 'read' => true ) );

		foreach ( self::role_caps() as $role_name => $caps ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Maps course-level meta capabilities so instructors can edit only their own content.
	 *
	 * @param string[] $caps    Required capabilities.
	 * @param string   $cap     Requested capability.
	 * @param int      $user_id User id.
	 * @param array    $args    Extra arguments (usually the post id).
	 * @return string[]
	 */
	public function map_meta_cap( $caps, $cap, $user_id, $args ) {
		$lms_types = array( 'shapelms_course', 'shapelms_topic', 'shapelms_lesson', 'shapelms_quiz', 'shapelms_question', 'shapelms_announce' );

		if ( in_array( $cap, array( 'edit_post', 'delete_post', 'read_post' ), true ) && ! empty( $args[0] ) ) {
			$post = get_post( (int) $args[0] );

			if ( ! $post || ! in_array( $post->post_type, $lms_types, true ) ) {
				return $caps;
			}

			if ( 'read_post' === $cap && 'publish' === $post->post_status ) {
				return array( 'read' );
			}

			// A private course stays open to the students already in it.
			if ( 'read_post' === $cap && 'private' === $post->post_status && 'shapelms_course' === $post->post_type
				&& shapelms()->get( \ShapeLMS\Services\EnrollmentService::class )->can_access( (int) $user_id, (int) $post->ID ) ) {
				return array( 'read' );
			}

			// Trashing, restoring or deleting a whole course is for a manager, or for its author when the
			// "instructors can trash" setting is on. Co-instructors never can.
			if ( 'delete_post' === $cap && 'shapelms_course' === $post->post_type && ! user_can( $user_id, self::MANAGE )
				&& ( (int) $post->post_author !== (int) $user_id || ! shapelms_get_setting( 'instructor', 'can_delete', true ) ) ) {
				return array( 'do_not_allow' );
			}

			$cap = 'shapelms_edit_course';
		}

		if ( 'shapelms_edit_course' !== $cap ) {
			return $caps;
		}

		$post_id = isset( $args[0] ) ? (int) $args[0] : 0;

		if ( user_can( $user_id, self::MANAGE ) ) {
			return array( self::MANAGE );
		}

		if ( ! user_can( $user_id, self::EDIT_COURSES ) ) {
			return array( 'do_not_allow' );
		}

		if ( ! $post_id ) {
			return array( self::EDIT_COURSES );
		}

		if ( \ShapeLMS\Services\InstructorService::is_course_instructor( $user_id, $post_id ) ) {
			return array( self::EDIT_COURSES );
		}

		return array( 'do_not_allow' );
	}

	/**
	 * Whether the user is an instructor (has the role or can manage).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function is_instructor( $user_id ) {
		return user_can( $user_id, self::EDIT_COURSES );
	}
}
