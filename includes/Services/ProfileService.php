<?php
/**
 * Profile service: account fields and profile/cover photos edited from the dashboard.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name, display name, phone and the two profile pictures of a user.
 */
class ProfileService {

	const META_PHONE  = 'shapelms_phone';
	const META_AVATAR = 'shapelms_avatar';
	const META_COVER  = 'shapelms_cover';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar_data' ), 10, 2 );
	}

	/**
	 * Photo kinds and their user meta keys.
	 *
	 * @return array<string, string>
	 */
	public static function photo_types() {
		return array(
			'avatar' => self::META_AVATAR,
			'cover'  => self::META_COVER,
		);
	}

	/**
	 * Account fields for the dashboard form.
	 *
	 * @param int $user_id User id.
	 * @return array<string, mixed>
	 */
	public static function account( $user_id ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return array();
		}

		return array(
			'first_name'           => (string) $user->first_name,
			'last_name'            => (string) $user->last_name,
			'display_name'         => (string) $user->display_name,
			'display_name_options' => self::display_name_options( $user ),
			'phone'                => (string) get_user_meta( $user_id, self::META_PHONE, true ),
			'avatar_id'            => (int) get_user_meta( $user_id, self::META_AVATAR, true ),
			'cover_id'             => (int) get_user_meta( $user_id, self::META_COVER, true ),
			'cover'                => self::photo_url( $user_id, 'cover', 'large' ),
		);
	}

	/**
	 * Names a user may show publicly, the same choices as the WordPress profile screen.
	 *
	 * @param \WP_User $user       User.
	 * @param string   $first_name First name to use instead of the stored one.
	 * @param string   $last_name  Last name to use instead of the stored one.
	 * @return string[]
	 */
	public static function display_name_options( \WP_User $user, $first_name = null, $last_name = null ) {
		$first = null === $first_name ? (string) $user->first_name : (string) $first_name;
		$last  = null === $last_name ? (string) $user->last_name : (string) $last_name;

		$options = array( (string) $user->nickname, (string) $user->user_login );

		if ( '' !== $first ) {
			$options[] = $first;
		}
		if ( '' !== $last ) {
			$options[] = $last;
		}
		if ( '' !== $first && '' !== $last ) {
			$options[] = $first . ' ' . $last;
			$options[] = $last . ' ' . $first;
		}

		// The current name always stays available.
		array_unshift( $options, (string) $user->display_name );

		return array_values( array_unique( array_filter( array_map( 'trim', $options ), 'strlen' ) ) );
	}

	/**
	 * Saves first name, last name, display name and phone. Missing keys are left alone.
	 *
	 * @param int                  $user_id User id.
	 * @param array<string, mixed> $data    { first_name, last_name, display_name, phone }.
	 * @return true|\WP_Error
	 */
	public static function save_account( $user_id, array $data ) {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return new \WP_Error( 'shapelms_no_user', __( 'User not found.', 'shapelms' ) );
		}

		$update = array( 'ID' => (int) $user->ID );

		foreach ( array( 'first_name', 'last_name' ) as $key ) {
			if ( isset( $data[ $key ] ) ) {
				$update[ $key ] = mb_substr( sanitize_text_field( (string) $data[ $key ] ), 0, 60 );
			}
		}

		if ( isset( $data['display_name'] ) ) {
			$wanted  = trim( sanitize_text_field( (string) $data['display_name'] ) );
			$allowed = self::display_name_options(
				$user,
				isset( $update['first_name'] ) ? $update['first_name'] : null,
				isset( $update['last_name'] ) ? $update['last_name'] : null
			);

			if ( '' !== $wanted && ! in_array( $wanted, $allowed, true ) ) {
				return new \WP_Error( 'shapelms_display_name', __( 'Choose a display name from the list.', 'shapelms' ) );
			}

			if ( '' !== $wanted ) {
				$update['display_name'] = $wanted;
			}
		}

		if ( count( $update ) > 1 ) {
			$result = wp_update_user( $update );

			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		if ( isset( $data['phone'] ) ) {
			$phone = self::sanitize_phone( (string) $data['phone'] );

			if ( '' === $phone ) {
				delete_user_meta( $user->ID, self::META_PHONE );
			} else {
				update_user_meta( $user->ID, self::META_PHONE, $phone );
			}
		}

		return true;
	}

	/**
	 * Keeps digits, spaces and + - ( ) . in a phone number.
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function sanitize_phone( $phone ) {
		$phone = (string) preg_replace( '/[^0-9+\-(). ]/', '', sanitize_text_field( $phone ) );

		return trim( mb_substr( $phone, 0, 30 ) );
	}

	/**
	 * Largest upload for a profile picture, in bytes.
	 *
	 * @return int
	 */
	public static function max_photo_size() {
		/**
		 * Filters the largest profile or cover photo a user may upload, in bytes.
		 *
		 * @param int $bytes Default 2 MB.
		 */
		return (int) apply_filters( 'shapelms_profile_photo_max_size', 2 * MB_IN_BYTES );
	}

	/**
	 * Stores an uploaded image as the user's profile or cover photo. The previous one is deleted.
	 *
	 * @param int                  $user_id User id.
	 * @param string               $type    avatar|cover.
	 * @param array<string, mixed> $file    One entry of $_FILES.
	 * @return int|\WP_Error Attachment id.
	 */
	public static function save_photo( $user_id, $type, array $file ) {
		$types = self::photo_types();

		if ( ! isset( $types[ $type ] ) ) {
			return new \WP_Error( 'shapelms_photo_type', __( 'Unknown photo type.', 'shapelms' ) );
		}

		if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new \WP_Error( 'shapelms_photo_upload', __( 'The upload failed. Please try again.', 'shapelms' ) );
		}

		if ( (int) $file['size'] > self::max_photo_size() ) {
			return new \WP_Error(
				'shapelms_photo_size',
				/* translators: %s: size such as 2 MB */
				sprintf( __( 'The image is too large. The limit is %s.', 'shapelms' ), size_format( self::max_photo_size() ) )
			);
		}

		$mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
		);

		$check = wp_check_filetype_and_ext( (string) $file['tmp_name'], (string) $file['name'], $mimes );

		if ( empty( $check['type'] ) || ! in_array( $check['type'], $mimes, true ) ) {
			return new \WP_Error( 'shapelms_photo_mime', __( 'Upload a JPG, PNG, GIF or WebP image.', 'shapelms' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $mimes,
			)
		);

		if ( isset( $upload['error'] ) ) {
			return new \WP_Error( 'shapelms_photo_upload', (string) $upload['error'] );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $upload['type'],
				'post_title'     => sanitize_file_name( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_author'    => (int) $user_id,
			),
			$upload['file'],
			0,
			true
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $upload['file'] );
			return $attachment_id;
		}

		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
		update_post_meta( $attachment_id, '_shapelms_profile_photo', $type );

		self::delete_photo( $user_id, $type );
		update_user_meta( $user_id, $types[ $type ], (int) $attachment_id );

		return (int) $attachment_id;
	}

	/**
	 * Removes the user's profile or cover photo. The file is deleted only when this
	 * feature uploaded it for the same user, so a shared media item is never lost.
	 *
	 * @param int    $user_id User id.
	 * @param string $type    avatar|cover.
	 * @return void
	 */
	public static function delete_photo( $user_id, $type ) {
		$types = self::photo_types();

		if ( ! isset( $types[ $type ] ) ) {
			return;
		}

		$attachment_id = (int) get_user_meta( $user_id, $types[ $type ], true );
		delete_user_meta( $user_id, $types[ $type ] );

		if ( $attachment_id && get_post_meta( $attachment_id, '_shapelms_profile_photo', true ) && (int) get_post_field( 'post_author', $attachment_id ) === (int) $user_id ) {
			wp_delete_attachment( $attachment_id, true );
		}
	}

	/**
	 * Photo URL, or '' when none is set.
	 *
	 * @param int    $user_id User id.
	 * @param string $type    avatar|cover.
	 * @param string $size    Image size.
	 * @return string
	 */
	public static function photo_url( $user_id, $type, $size = 'thumbnail' ) {
		$types = self::photo_types();

		if ( ! isset( $types[ $type ] ) ) {
			return '';
		}

		$attachment_id = (int) get_user_meta( (int) $user_id, $types[ $type ], true );

		if ( ! $attachment_id ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, $size );

		return $url ? (string) $url : '';
	}

	/**
	 * Uses the uploaded profile photo instead of Gravatar wherever WordPress shows the user's avatar.
	 *
	 * @param array<string, mixed> $args        Avatar args.
	 * @param mixed                $id_or_email User id, email, WP_User, WP_Post or WP_Comment.
	 * @return array<string, mixed>
	 */
	public static function avatar_data( $args, $id_or_email ) {
		if ( ! empty( $args['url'] ) || ! empty( $args['force_default'] ) ) {
			return $args;
		}

		$user_id = self::resolve_user_id( $id_or_email );

		if ( ! $user_id ) {
			return $args;
		}

		$attachment_id = (int) get_user_meta( $user_id, self::META_AVATAR, true );

		if ( ! $attachment_id ) {
			return $args;
		}

		$size = isset( $args['size'] ) ? (int) $args['size'] : 96;
		$url  = wp_get_attachment_image_url( $attachment_id, $size > 150 ? 'medium' : 'thumbnail' );

		if ( $url ) {
			$args['url']          = $url;
			$args['found_avatar'] = true;
		}

		return $args;
	}

	/**
	 * User id behind the value get_avatar() receives.
	 *
	 * @param mixed $id_or_email Value.
	 * @return int
	 */
	private static function resolve_user_id( $id_or_email ) {
		if ( is_numeric( $id_or_email ) ) {
			return (int) $id_or_email;
		}
		if ( $id_or_email instanceof \WP_User ) {
			return (int) $id_or_email->ID;
		}
		if ( $id_or_email instanceof \WP_Post ) {
			return (int) $id_or_email->post_author;
		}
		if ( $id_or_email instanceof \WP_Comment ) {
			return (int) $id_or_email->user_id;
		}
		if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$user = get_user_by( 'email', $id_or_email );
			return $user ? (int) $user->ID : 0;
		}

		return 0;
	}

	/**
	 * Wrong current-password tries allowed per user before a short lock.
	 *
	 * @return int
	 */
	public static function password_attempts() {
		/**
		 * Filters how many wrong current passwords a user may enter in the dashboard
		 * before password changes are locked for 15 minutes.
		 *
		 * @param int $attempts Allowed attempts.
		 */
		return max( 1, (int) apply_filters( 'shapelms_password_change_attempts', 5 ) );
	}

	/**
	 * Changes the password of a signed-in user after checking the current one.
	 *
	 * wp_update_user() re-issues the auth cookie of the current session (so the user
	 * stays signed in) and sends the core "password changed" email. Every other
	 * session of the user is signed out.
	 *
	 * @param int    $user_id  User ID.
	 * @param string $current  Current password, as typed.
	 * @param string $password New password, as typed.
	 * @param string $confirm  New password again.
	 * @return true|\WP_Error
	 */
	public static function change_password( $user_id, $current, $password, $confirm ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user ) {
			return new \WP_Error( 'shapelms_user_missing', __( 'User not found.', 'shapelms' ), array( 'status' => 404 ) );
		}

		$lock_key = 'shapelms_pass_tries_' . $user->ID;
		$tries    = (int) get_transient( $lock_key );
		if ( $tries >= self::password_attempts() ) {
			return new \WP_Error( 'shapelms_password_locked', __( 'Too many wrong passwords. Please try again in 15 minutes.', 'shapelms' ), array( 'status' => 429 ) );
		}

		$current  = (string) $current;
		$password = (string) $password;

		if ( '' === $current || ! wp_check_password( $current, $user->user_pass, $user->ID ) ) {
			set_transient( $lock_key, $tries + 1, 15 * MINUTE_IN_SECONDS );
			return new \WP_Error( 'shapelms_password_wrong', __( 'Your current password is not correct.', 'shapelms' ), array( 'status' => 400, 'field' => 'current_password' ) );
		}

		$error = \ShapeLMS\Frontend\Auth::password_error( $password );
		if ( '' !== $error ) {
			return new \WP_Error( 'shapelms_password_weak', $error, array( 'status' => 400, 'field' => 'new_password' ) );
		}
		if ( $password !== (string) $confirm ) {
			return new \WP_Error( 'shapelms_password_mismatch', __( 'The new passwords do not match.', 'shapelms' ), array( 'status' => 400, 'field' => 'confirm_password' ) );
		}
		if ( $password === $current ) {
			return new \WP_Error( 'shapelms_password_same', __( 'Choose a password that is different from your current one.', 'shapelms' ), array( 'status' => 400, 'field' => 'new_password' ) );
		}

		// Let password-policy plugins add their rules, as the reset form does.
		$policy = new \WP_Error();
		do_action( 'validate_password_reset', $policy, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
		if ( $policy->has_errors() ) {
			return new \WP_Error( 'shapelms_password_policy', implode( ' ', $policy->get_error_messages() ), array( 'status' => 400, 'field' => 'new_password' ) );
		}

		$token  = wp_get_session_token();
		$result = wp_update_user(
			array(
				'ID'        => $user->ID,
				'user_pass' => $password,
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		delete_transient( $lock_key );

		$sessions = \WP_Session_Tokens::get_instance( $user->ID );
		if ( '' !== $token ) {
			$sessions->destroy_others( $token );
		} else {
			$sessions->destroy_all();
		}

		/**
		 * Fires after a user changed their password from the dashboard.
		 *
		 * @param int $user_id User ID.
		 */
		do_action( 'shapelms_password_changed', $user->ID );

		return true;
	}
}
