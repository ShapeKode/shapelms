<?php
/**
 * Global helper functions.
 *
 * @package ShapeLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns a plugin setting.
 *
 * @param string $section Settings section id.
 * @param string $key     Field key.
 * @param mixed  $fallback Default value when the field is not set.
 * @return mixed
 */
function shapelms_get_setting( $section, $key, $fallback = null ) {
	return \ShapeLMS\Core\Settings::get( $section, $key, $fallback );
}

/**
 * Returns the full table name for a ShapeLMS table.
 *
 * The name is raw (not SQL-escaped): pass it to $wpdb->prepare() as an %i identifier,
 * or to $wpdb->insert()/update()/delete(), never interpolate it into SQL.
 *
 * @param string $table Short table name, e.g. "enrollments".
 * @return string
 */
function shapelms_table( $table ) {
	global $wpdb;

	return $wpdb->prefix . 'shapelms_' . sanitize_key( $table );
}

/**
 * Checks whether the current user can manage the LMS.
 *
 * @return bool
 */
function shapelms_current_user_can_manage() {
	return current_user_can( 'manage_shapelms' );
}

/**
 * Returns the current time in MySQL format (UTC).
 *
 * @return string
 */
function shapelms_now() {
	return current_time( 'mysql', true );
}

/*
 * Read-only URL query args.
 *
 * Only for values that select what to show: list filters, tabs, paging, status flags after a
 * redirect, links sent by email (password reset, order pages). These URLs must stay bookmarkable
 * and shareable, so they carry no nonce. Nothing read through these helpers changes data; every
 * form handler verifies its own nonce and capability.
 *
 * The values come from the current request URL, which WordPress builds with add_query_arg(), and
 * are parsed with wp_parse_url() and wp_parse_str(). Every helper then sanitizes for its context.
 */

/**
 * All query args of the current request URL, unsanitized. Internal: use the helpers below.
 *
 * @return array<string, mixed>
 */
function shapelms_request_query() {
	$query = wp_parse_url( add_query_arg( array() ), PHP_URL_QUERY );
	$args  = array();

	if ( is_string( $query ) && '' !== $query ) {
		wp_parse_str( $query, $args );
	}

	return $args;
}

/**
 * A read-only text value from the URL query string.
 *
 * @param string $key Query arg name.
 * @return string Sanitized text, or '' when the arg is missing or not a string.
 */
function shapelms_query_arg( $key ) {
	$args = shapelms_request_query();

	if ( ! isset( $args[ $key ] ) || ! is_string( $args[ $key ] ) ) {
		return '';
	}

	return sanitize_text_field( $args[ $key ] );
}

/**
 * A read-only key (lowercase a-z, 0-9, '-' and '_') from the URL query string.
 *
 * @param string $key Query arg name.
 * @return string Sanitized key, or '' when the arg is missing or not a string.
 */
function shapelms_query_key( $key ) {
	$args = shapelms_request_query();

	if ( ! isset( $args[ $key ] ) || ! is_string( $args[ $key ] ) ) {
		return '';
	}

	return sanitize_key( $args[ $key ] );
}

/**
 * A read-only URL from the URL query string.
 *
 * @param string $key Query arg name.
 * @return string Sanitized URL, or '' when the arg is missing, not a string or not a valid URL.
 */
function shapelms_query_url( $key ) {
	$args = shapelms_request_query();

	if ( ! isset( $args[ $key ] ) || ! is_string( $args[ $key ] ) ) {
		return '';
	}

	return esc_url_raw( $args[ $key ] );
}

/**
 * A read-only non-negative integer from the URL query string.
 *
 * @param string $key Query arg name.
 * @return int The value, or 0 when the arg is missing or not a string.
 */
function shapelms_query_int( $key ) {
	$args = shapelms_request_query();

	if ( ! isset( $args[ $key ] ) || ! is_string( $args[ $key ] ) ) {
		return 0;
	}

	return absint( $args[ $key ] );
}

/**
 * Whether a query arg is present in the URL (read-only flag).
 *
 * @param string $key Query arg name.
 * @return bool
 */
function shapelms_has_query_arg( $key ) {
	return array_key_exists( (string) $key, shapelms_request_query() );
}

/**
 * All non-empty scalar query args of the current URL, sanitized as text (read-only).
 *
 * @return array<string, string>
 */
function shapelms_query_args() {
	$out = array();

	foreach ( shapelms_request_query() as $key => $value ) {
		if ( ! is_string( $value ) || sanitize_key( $key ) !== (string) $key ) {
			continue;
		}

		$value = sanitize_text_field( $value );
		if ( '' !== $value ) {
			$out[ $key ] = $value;
		}
	}

	return $out;
}

/**
 * The WordPress filesystem object (direct method), or null when it cannot be set up.
 *
 * @return \WP_Filesystem_Base|null
 */
function shapelms_filesystem() {
	global $wp_filesystem;

	if ( ! $wp_filesystem ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}

	return $wp_filesystem instanceof \WP_Filesystem_Base ? $wp_filesystem : null;
}

/**
 * The theme folder that holds template overrides, with a trailing slash ("shapelms/" by default).
 *
 * @return string Empty string when the filter points to the theme root.
 */
function shapelms_template_path() {
	/**
	 * Filters the theme folder ShapeLMS looks in for template overrides.
	 *
	 * @param string $path Folder relative to the theme, default "shapelms/".
	 */
	$path = trim( (string) apply_filters( 'shapelms_template_path', 'shapelms/' ), '/' );

	return '' === $path ? '' : $path . '/';
}

/**
 * Whether theme overrides are switched off, so the plugin's own templates always load.
 *
 * Add define( 'SHAPELMS_TEMPLATE_DEBUG_MODE', true ); to wp-config.php to check whether a
 * problem comes from a theme's template override.
 *
 * @return bool
 */
function shapelms_template_debug_mode() {
	return defined( 'SHAPELMS_TEMPLATE_DEBUG_MODE' ) && SHAPELMS_TEMPLATE_DEBUG_MODE;
}

/**
 * Finds a theme override for the first matching template (child theme, then parent).
 *
 * For each name it checks theme/{template path}/{name}, then theme/{name} when $root is true,
 * so a more specific name in the theme root wins over a generic one in the folder.
 *
 * @param string|string[] $templates Template names, most specific first.
 * @param bool            $root      Also look in the theme root.
 * @return string Full path, or '' when the theme has none.
 */
function shapelms_locate_theme_template( $templates, $root = false ) {
	if ( shapelms_template_debug_mode() ) {
		return '';
	}

	return shapelms_find_theme_template( $templates, $root );
}

/**
 * Finds a theme copy of a template even in debug mode, for tools that report on overrides.
 * Templates load through shapelms_locate_theme_template(), which honours debug mode.
 *
 * @param string|string[] $templates Template names, most specific first.
 * @param bool            $root      Also look in the theme root.
 * @return string Full path, or '' when the theme has none.
 */
function shapelms_find_theme_template( $templates, $root = false ) {
	$path       = shapelms_template_path();
	$templates  = array_values( array_filter( array_map( 'strval', (array) $templates ) ) );
	$candidates = array();

	foreach ( $templates as $template ) {
		$candidates[] = $path . $template;

		if ( $root ) {
			$candidates[] = $template;
		}
	}

	/**
	 * Filters the theme paths checked for a template override, in order.
	 *
	 * @param string[] $candidates Paths relative to the theme folder.
	 * @param string[] $templates  Requested template names, most specific first.
	 */
	$candidates = (array) apply_filters( 'shapelms_theme_template_candidates', array_values( array_unique( $candidates ) ), $templates );

	return $candidates ? (string) locate_template( $candidates ) : '';
}

/**
 * Loads an overridable template.
 *
 * Looks in theme/shapelms/{$template} first (the folder is filterable with
 * shapelms_template_path), then in the plugin templates folder.
 *
 * @param string $template Template path relative to the templates folder (e.g. "course/single.php").
 * @param array  $args     Variables made available to the template.
 * @param bool   $output   Whether to echo (true) or return (false) the template.
 * @return string
 */
function shapelms_get_template( $template, $args = array(), $output = true ) {
	$located = shapelms_locate_theme_template( $template );

	if ( ! $located ) {
		$located = SHAPELMS_DIR . 'templates/' . $template;
	}

	/**
	 * Filters the located template path.
	 *
	 * @param string $located  Located template path.
	 * @param string $template Requested template.
	 * @param array  $args     Template arguments.
	 */
	$located = apply_filters( 'shapelms_locate_template', $located, $template, $args );

	if ( ! file_exists( $located ) ) {
		return '';
	}

	if ( ! $output ) {
		ob_start();
	}

	/**
	 * Fires before a template is loaded.
	 *
	 * @param string $template Requested template, e.g. "parts/course-card.php".
	 * @param string $located  Full path of the file about to load.
	 * @param array  $args     Template arguments.
	 */
	do_action( 'shapelms_before_template_part', $template, $located, $args );

	load_template( $located, false, $args );

	/**
	 * Fires after a template is loaded.
	 *
	 * @param string $template Requested template, e.g. "parts/course-card.php".
	 * @param string $located  Full path of the file that loaded.
	 * @param array  $args     Template arguments.
	 */
	do_action( 'shapelms_after_template_part', $template, $located, $args );

	if ( ! $output ) {
		return (string) ob_get_clean();
	}

	return '';
}

/**
 * Formats a duration in seconds for display.
 *
 * @param int $seconds Duration in seconds.
 * @return string
 */
function shapelms_format_duration( $seconds ) {
	$seconds = absint( $seconds );
	$hours   = (int) floor( $seconds / 3600 );
	$minutes = (int) floor( ( $seconds % 3600 ) / 60 );

	if ( $hours > 0 ) {
		/* translators: 1: hours, 2: minutes */
		return sprintf( __( '%1$dh %2$dm', 'shapelms' ), $hours, $minutes );
	}

	/* translators: %d: minutes */
	return sprintf( __( '%dm', 'shapelms' ), $minutes );
}

/**
 * Formats a price for display using the plugin currency settings.
 *
 * @param float $amount Amount.
 * @return string
 */
function shapelms_format_price( $amount ) {
	return \ShapeLMS\Services\CurrencyService::format( (float) $amount );
}

/**
 * Sanitizes quiz text that is shown as plain text (answer options, accepted answers,
 * student answers). Unlike sanitize_text_field() it keeps "<" and ">", so a quiz can
 * ask about literal markup like "<h1>". The value is always escaped on output.
 *
 * @param mixed $value      Raw value.
 * @param int   $max_length Maximum length in characters.
 * @return string
 */
function shapelms_sanitize_plain_text( $value, $max_length = 1000 ) {
	$value = wp_check_invalid_utf8( (string) $value, true );
	$value = (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $value );
	$value = trim( (string) preg_replace( '/ {2,}/', ' ', $value ) );

	return mb_substr( $value, 0, max( 1, (int) $max_length ) );
}

/**
 * REST sanitize_callback for nested plain-text input (quiz answers, payment confirm data).
 *
 * Strings go through shapelms_sanitize_plain_text(), so a literal "<h1>" answer stays as typed;
 * it is escaped on output. Numbers and booleans are kept, anything else is dropped. Keys must
 * be plain identifiers (letters, digits, "_" and "-"), other keys are dropped.
 *
 * @param mixed $value Raw value.
 * @return mixed
 */
function shapelms_rest_sanitize_plain_deep( $value ) {
	if ( is_array( $value ) ) {
		$clean = array();
		foreach ( $value as $key => $item ) {
			if ( is_int( $key ) || 1 === preg_match( '/^[A-Za-z0-9_-]+$/', $key ) ) {
				$clean[ $key ] = shapelms_rest_sanitize_plain_deep( $item );
			}
		}
		return $clean;
	}

	if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
		return $value;
	}

	return is_string( $value ) ? shapelms_sanitize_plain_text( $value ) : null;
}

/**
 * REST sanitize_callback for a flat map of text fields (billing details).
 *
 * @param mixed $value Raw value.
 * @return array<string, string>
 */
function shapelms_rest_sanitize_text_map( $value ) {
	$clean = array();

	if ( is_array( $value ) ) {
		foreach ( $value as $key => $item ) {
			if ( is_scalar( $item ) ) {
				$clean[ sanitize_key( (string) $key ) ] = sanitize_text_field( (string) $item );
			}
		}
	}

	return $clean;
}

/**
 * REST sanitize_callback for a map of URLs (instructor social links).
 *
 * @param mixed $value Raw value.
 * @return array<string, string>
 */
function shapelms_rest_sanitize_url_map( $value ) {
	$clean = array();

	if ( is_array( $value ) ) {
		foreach ( $value as $key => $item ) {
			if ( is_string( $item ) ) {
				$clean[ sanitize_key( (string) $key ) ] = esc_url_raw( $item );
			}
		}
	}

	return $clean;
}

/**
 * Embed HTML for a lesson's video (YouTube, Vimeo, self-hosted or raw embed), or empty.
 *
 * @param int  $lesson_id Lesson id.
 * @param bool $autoplay  Autoplay (YouTube/Vimeo only, used for preview modals).
 * @return string
 */
function shapelms_lesson_video_html( $lesson_id, $autoplay = false ) {
	$source = (string) get_post_meta( $lesson_id, '_shapelms_video_source', true );
	$url    = (string) get_post_meta( $lesson_id, '_shapelms_video_url', true );
	$embed  = (string) get_post_meta( $lesson_id, '_shapelms_video_embed', true );
	$html   = '';

	switch ( $source ) {
		case 'youtube':
		case 'vimeo':
			$html = $url ? \ShapeLMS\Frontend\VideoEmbed::html( $url, get_the_title( $lesson_id ), $autoplay ) : '';
			break;

		case 'html5':
			if ( $url ) {
				$html = wp_video_shortcode(
					array(
						'src'     => $url,
						'preload' => 'metadata',
					)
				);
			}
			break;

		case 'embed':
			$html = \ShapeLMS\Content\Meta::sanitize_embed( $embed );
			break;
	}

	/**
	 * Filters the lesson video HTML.
	 *
	 * @param string $html      Embed HTML.
	 * @param int    $lesson_id Lesson id.
	 * @param string $source    Video source.
	 */
	return (string) apply_filters( 'shapelms_lesson_video_html', $html, (int) $lesson_id, $source );
}

/**
 * Whether a lesson has a playable video.
 *
 * @param int $lesson_id Lesson id.
 * @return bool
 */
function shapelms_lesson_has_video( $lesson_id ) {
	$source = (string) get_post_meta( $lesson_id, '_shapelms_video_source', true );

	if ( ! $source || 'none' === $source ) {
		return false;
	}

	return 'embed' === $source ? '' !== (string) get_post_meta( $lesson_id, '_shapelms_video_embed', true ) : '' !== (string) get_post_meta( $lesson_id, '_shapelms_video_url', true );
}

/**
 * URL of the front-end Sign in page (falls back to wp-login.php when the page is missing).
 *
 * @param string $redirect Where to go after logging in.
 * @return string
 */
function shapelms_login_url( $redirect = '' ) {
	$page_id = \ShapeLMS\Core\Pages::get_id( 'login' );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return wp_login_url( $redirect );
	}

	$url = (string) get_permalink( $page_id );

	return $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
}

/**
 * URL of the front-end Sign up page (falls back to wp-login.php?action=register).
 *
 * @param string $redirect Where to go after signing up.
 * @return string
 */
function shapelms_register_url( $redirect = '' ) {
	$page_id = \ShapeLMS\Core\Pages::get_id( 'register' );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return wp_registration_url();
	}

	$url = (string) get_permalink( $page_id );

	return $redirect ? add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url ) : $url;
}

/**
 * URL of the front-end lost-password step (on the Sign in page).
 *
 * @return string
 */
function shapelms_lostpassword_url() {
	$page_id = \ShapeLMS\Core\Pages::get_id( 'login' );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return wp_lostpassword_url();
	}

	return add_query_arg( 'step', 'lost', (string) get_permalink( $page_id ) );
}
