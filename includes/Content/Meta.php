<?php
/**
 * Post meta registration.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers typed, sanitized meta for courses, lessons, quizzes and questions.
 */
class Meta {

	/**
	 * Returns the meta definitions per post type: key => [ type, default, single, sanitize? ].
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public static function definitions() {
		$definitions = array(
			PostTypes::COURSE   => array(
				'_shapelms_level'          => array(
					'type'     => 'string',
					'default'  => 'all',
					'sanitize' => array( __CLASS__, 'sanitize_level' ),
				),
				'_shapelms_duration'       => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_requirements'   => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'string',
					'sanitize' => array( __CLASS__, 'sanitize_string_list' ),
				),
				'_shapelms_outcomes'       => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'string',
					'sanitize' => array( __CLASS__, 'sanitize_string_list' ),
				),
				'_shapelms_audience'       => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'string',
					'sanitize' => array( __CLASS__, 'sanitize_string_list' ),
				),
				'_shapelms_intro_video'    => array(
					'type'     => 'string',
					'default'  => '',
					'sanitize' => 'esc_url_raw',
				),
				'_shapelms_intro_poster'   => array(
					'type'     => 'integer',
					'default'  => 0,
					'sanitize' => 'absint',
				),
				'_shapelms_price_type'     => array(
					'type'     => 'string',
					'default'  => 'free',
					'sanitize' => array( __CLASS__, 'sanitize_price_type' ),
				),
				'_shapelms_price'          => array(
					'type'    => 'number',
					'default' => 0,
				),
				'_shapelms_sale_price'     => array(
					'type'    => 'number',
					'default' => 0,
				),
				'_shapelms_max_students'   => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_instructors'    => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'integer',
					'sanitize' => array( __CLASS__, 'sanitize_int_list' ),
				),
				'_shapelms_woo_product_id' => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_featured'       => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'_shapelms_public'         => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'_shapelms_progression'    => array(
					'type'     => 'string',
					'default'  => 'default',
					'sanitize' => array( __CLASS__, 'sanitize_progression' ),
				),
				'_shapelms_prerequisites'  => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'integer',
					'sanitize' => array( __CLASS__, 'sanitize_int_list' ),
				),
			),
			PostTypes::LESSON   => array(
				'_shapelms_video_source'   => array(
					'type'     => 'string',
					'default'  => 'none',
					'sanitize' => array( __CLASS__, 'sanitize_video_source' ),
				),
				'_shapelms_video_url'      => array(
					'type'     => 'string',
					'default'  => '',
					'sanitize' => 'esc_url_raw',
				),
				'_shapelms_video_embed'    => array(
					'type'     => 'string',
					'default'  => '',
					'sanitize' => array( __CLASS__, 'sanitize_embed' ),
				),
				'_shapelms_video_duration' => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_attachments'    => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'integer',
					'sanitize' => array( __CLASS__, 'sanitize_int_list' ),
				),
				'_shapelms_preview'        => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			PostTypes::QUIZ     => array(
				'_shapelms_time_limit'         => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_attempts_allowed'   => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_pass_mark'          => array(
					'type'    => 'integer',
					'default' => 70,
				),
				'_shapelms_randomize'          => array(
					'type'    => 'boolean',
					'default' => false,
				),
				'_shapelms_feedback_mode'      => array(
					'type'     => 'string',
					'default'  => 'end',
					'sanitize' => array( __CLASS__, 'sanitize_feedback_mode' ),
				),
				'_shapelms_show_answers'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'_shapelms_questions_per_page' => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_question_limit'     => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'_shapelms_grade_method'       => array(
					'type'     => 'string',
					'default'  => 'highest',
					'sanitize' => array( __CLASS__, 'sanitize_grade_method' ),
				),
				'_shapelms_negative_marking'   => array(
					'type'    => 'integer',
					'default' => 0,
				),
			),
			PostTypes::QUESTION => array(
				'_shapelms_type'        => array(
					'type'     => 'string',
					'default'  => 'single_choice',
					'sanitize' => 'sanitize_key',
				),
				'_shapelms_points'      => array(
					'type'    => 'number',
					'default' => 1,
				),
				'_shapelms_options'     => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'object',
					'sanitize' => array( __CLASS__, 'sanitize_options' ),
				),
				'_shapelms_correct'     => array(
					'type'     => 'array',
					'default'  => array(),
					'items'    => 'string',
					'sanitize' => array( __CLASS__, 'sanitize_answer_list' ),
				),
				'_shapelms_explanation' => array(
					'type'     => 'string',
					'default'  => '',
					'sanitize' => 'wp_kses_post',
				),
				'_shapelms_settings'    => array(
					'type'     => 'object',
					'default'  => array(),
					'sanitize' => array( __CLASS__, 'sanitize_settings' ),
				),
			),
		);

		/**
		 * Filters the meta definitions.
		 *
		 * @param array $definitions Definitions keyed by post type.
		 */
		return apply_filters( 'shapelms_meta_definitions', $definitions );
	}

	/**
	 * Registers meta.
	 *
	 * @return void
	 */
	public function register() {
		foreach ( self::definitions() as $post_type => $fields ) {
			foreach ( $fields as $key => $field ) {
				$args = array(
					'type'          => $field['type'],
					'single'        => true,
					'default'       => $field['default'],
					'show_in_rest'  => false,
					'auth_callback' => array( $this, 'auth' ),
				);

				if ( isset( $field['sanitize'] ) ) {
					$args['sanitize_callback'] = $field['sanitize'];
				}

				register_post_meta( $post_type, $key, $args );
			}
		}
	}

	/**
	 * Sanitizes one meta value before it is saved.
	 *
	 * Every ShapeLMS meta key is named here with its sanitizer. Keys added by
	 * add-ons through the shapelms_meta_definitions filter run the
	 * sanitize_callback they were registered with (register_post_meta()).
	 *
	 * @param string $key       Meta key, with the _shapelms_ prefix.
	 * @param mixed  $value     Raw value.
	 * @param string $post_type Post type the meta belongs to.
	 * @return mixed
	 */
	public static function sanitize_value( $key, $value, $post_type ) {
		switch ( $key ) {
			case '_shapelms_level':
				return self::sanitize_level( $value );

			case '_shapelms_requirements':
			case '_shapelms_outcomes':
			case '_shapelms_audience':
				return self::sanitize_string_list( $value );

			case '_shapelms_intro_video':
			case '_shapelms_video_url':
				return esc_url_raw( (string) $value );

			case '_shapelms_price_type':
				return self::sanitize_price_type( $value );

			case '_shapelms_instructors':
			case '_shapelms_prerequisites':
			case '_shapelms_attachments':
				return self::sanitize_int_list( $value );

			case '_shapelms_progression':
				return self::sanitize_progression( $value );

			case '_shapelms_video_source':
				return self::sanitize_video_source( $value );

			case '_shapelms_video_embed':
				return self::sanitize_embed( $value );

			case '_shapelms_feedback_mode':
				return self::sanitize_feedback_mode( $value );

			case '_shapelms_grade_method':
				return self::sanitize_grade_method( $value );

			case '_shapelms_negative_marking':
				return min( 100, absint( $value ) );

			case '_shapelms_type':
				return sanitize_key( (string) $value );

			case '_shapelms_options':
				return self::sanitize_options( $value );

			case '_shapelms_correct':
				return self::sanitize_answer_list( $value );

			case '_shapelms_explanation':
				return wp_kses_post( (string) $value );

			case '_shapelms_settings':
				return self::sanitize_settings( $value );

			case '_shapelms_duration':
			case '_shapelms_intro_poster':
			case '_shapelms_max_students':
			case '_shapelms_woo_product_id':
			case '_shapelms_video_duration':
			case '_shapelms_time_limit':
			case '_shapelms_attempts_allowed':
			case '_shapelms_pass_mark':
			case '_shapelms_questions_per_page':
			case '_shapelms_question_limit':
				return absint( $value );

			case '_shapelms_price':
			case '_shapelms_sale_price':
				return (float) $value;

			case '_shapelms_points':
				return max( 0, (float) $value );

			case '_shapelms_featured':
			case '_shapelms_public':
			case '_shapelms_preview':
			case '_shapelms_randomize':
			case '_shapelms_show_answers':
				return rest_sanitize_boolean( $value );
		}

		// Add-on meta: its registered sanitize_callback, or a sanitizer for its declared type.
		$definitions = self::definitions();
		$field       = isset( $definitions[ $post_type ][ $key ] ) ? $definitions[ $post_type ][ $key ] : array();

		if ( isset( $field['sanitize'] ) ) {
			return sanitize_meta( $key, $value, 'post', $post_type );
		}

		$type = isset( $field['type'] ) ? $field['type'] : 'string';

		switch ( $type ) {
			case 'integer':
				return absint( $value );
			case 'number':
				return (float) $value;
			case 'boolean':
				return rest_sanitize_boolean( $value );
			case 'array':
			case 'object':
				return is_array( $value ) ? map_deep( $value, 'sanitize_text_field' ) : array();
			default:
				return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		}
	}

	/**
	 * Only users who can edit the post may write its meta.
	 *
	 * @param bool   $allowed  Current value.
	 * @param string $meta_key Meta key.
	 * @param int    $post_id  Post id.
	 * @return bool
	 */
	public function auth( $allowed, $meta_key, $post_id ) {
		// ShapeLMS data is edited through its own API, which validates each field; XML-RPC custom fields skip that.
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return false;
		}

		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Sanitizes a list of quiz answers kept as plain text (literal "<h1>" stays intact).
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function sanitize_answer_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();

		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$item = shapelms_sanitize_plain_text( $item );
				if ( '' !== $item ) {
					$clean[] = $item;
				}
			}
		}

		return $clean;
	}

	/**
	 * Sanitizes a list of plain strings.
	 *
	 * @param mixed $value Value.
	 * @return string[]
	 */
	public static function sanitize_string_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map( 'sanitize_text_field', array_map( 'strval', $value ) ),
				static function ( $item ) {
					return '' !== $item;
				}
			)
		);
	}

	/**
	 * Sanitizes a list of ints.
	 *
	 * @param mixed $value Value.
	 * @return int[]
	 */
	public static function sanitize_int_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $value ) ) );
	}

	/**
	 * Sanitizes the level.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_level( $value ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, array( 'all', 'beginner', 'intermediate', 'advanced' ), true ) ? $value : 'all';
	}

	/**
	 * Sanitizes the course progression mode (default|linear|free).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_progression( $value ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, array( 'default', 'linear', 'free' ), true ) ? $value : 'default';
	}

	/**
	 * Sanitizes the price type.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_price_type( $value ) {
		return 'paid' === $value ? 'paid' : 'free';
	}

	/**
	 * Sanitizes the video source.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_video_source( $value ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, array( 'none', 'youtube', 'vimeo', 'html5', 'embed' ), true ) ? $value : 'none';
	}

	/**
	 * Sanitizes the feedback mode.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_feedback_mode( $value ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, array( 'instant', 'end', 'none' ), true ) ? $value : 'end';
	}

	/**
	 * Sanitizes the quiz grade method (which attempts make the grade).
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_grade_method( $value ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, array( 'highest', 'average', 'first', 'last' ), true ) ? $value : 'highest';
	}

	/**
	 * Sanitizes embed code: only iframes from known video hosts are kept.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_embed( $value ) {
		$allowed = array(
			'iframe' => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'frameborder'     => true,
				'title'           => true,
				'loading'         => true,
			),
		);

		$clean = wp_kses( (string) $value, $allowed );

		/**
		 * Filters the hosts allowed in lesson embed codes.
		 *
		 * @param string[] $hosts Allowed hosts (suffix match).
		 */
		$hosts = apply_filters( 'shapelms_allowed_embed_hosts', array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be', 'vimeo.com', 'player.vimeo.com', 'wistia.com', 'wistia.net', 'loom.com', 'bunny.net', 'mediadelivery.net', 'dailymotion.com', 'vidyard.com' ) );

		$tags  = new \WP_HTML_Tag_Processor( $clean );
		$found = false;

		while ( $tags->next_tag( array( 'tag_name' => 'IFRAME' ) ) ) {
			$src    = (string) $tags->get_attribute( 'src' );
			$scheme = wp_parse_url( $src, PHP_URL_SCHEME );
			$host   = strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
			$ok     = 'https' === $scheme && false === strpos( $src, '\\' ) && '' !== $host;

			if ( $ok ) {
				$ok = false;
				foreach ( $hosts as $allowed_host ) {
					if ( $host === $allowed_host || substr( $host, -strlen( '.' . $allowed_host ) ) === '.' . $allowed_host ) {
						$ok = true;
						break;
					}
				}
			}

			if ( ! $ok ) {
				return '';
			}

			$found = true;
		}

		return $found ? $clean : '';
	}

	/**
	 * Sanitizes answer options: [ { id, text, image? } ].
	 *
	 * @param mixed $value Value.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_options( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();

		foreach ( $value as $option ) {
			if ( ! is_array( $option ) ) {
				continue;
			}
			$clean[] = array(
				'id'    => isset( $option['id'] ) ? sanitize_key( (string) $option['id'] ) : wp_generate_password( 8, false ),
				'text'  => isset( $option['text'] ) ? shapelms_sanitize_plain_text( $option['text'] ) : '',
				'image' => isset( $option['image'] ) ? absint( $option['image'] ) : 0,
			);
		}

		return $clean;
	}

	/**
	 * Sanitizes a free-form settings object (scalars only, one level deep).
	 *
	 * @param mixed $value Value.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();

		foreach ( $value as $key => $item ) {
			$key = sanitize_key( (string) $key );
			if ( is_bool( $item ) ) {
				$clean[ $key ] = $item;
			} elseif ( is_numeric( $item ) ) {
				$clean[ $key ] = $item + 0;
			} elseif ( is_string( $item ) ) {
				$clean[ $key ] = sanitize_text_field( $item );
			} elseif ( is_array( $item ) ) {
				$clean[ $key ] = self::sanitize_answer_list( $item );
			}
		}

		return $clean;
	}
}
