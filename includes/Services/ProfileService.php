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
}
