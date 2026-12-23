<?php
/**
 * Video embed helper.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds privacy-friendly iframes for YouTube and Vimeo without a network call; falls back to oEmbed.
 */
class VideoEmbed {

	/**
	 * YouTube video id from any common URL form.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function youtube_id( $url ) {
		$patterns = array(
			'#youtu\.be/([A-Za-z0-9_-]{6,})#',
			'#youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)([A-Za-z0-9_-]{6,})#',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $url, $match ) ) {
				return $match[1];
			}
		}

		return '';
	}

	/**
	 * Vimeo video id.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function vimeo_id( $url ) {
		if ( preg_match( '#vimeo\.com/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)#', $url, $match ) ) {
			return $match[1];
		}

		return '';
	}

	/**
	 * Whether the URL points straight at a video file (self-hosted or on a CDN).
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_file( $url ) {
		$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
		$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

		return '' !== $ext && in_array( $ext, wp_get_video_extensions(), true );
	}

	/**
	 * Where a video URL plays: youtube, vimeo, file or oembed (any other provider WordPress knows).
	 *
	 * @param string $url URL.
	 * @return string Empty for an empty URL.
	 */
	public static function provider( $url ) {
		if ( '' === trim( (string) $url ) ) {
			return '';
		}
		if ( self::youtube_id( $url ) ) {
			return 'youtube';
		}
		if ( self::vimeo_id( $url ) ) {
			return 'vimeo';
		}

		return self::is_file( $url ) ? 'file' : 'oembed';
	}

	/**
	 * Thumbnail image URL the video's host publishes, or empty when there is none.
	 *
	 * @param string $url Video URL.
	 * @return string
	 */
	public static function thumbnail_url( $url ) {
		$youtube = self::youtube_id( $url );
		if ( $youtube ) {
			// Not every video has the full-size frame; the high-quality one always exists.
			$max  = 'https://i.ytimg.com/vi/' . rawurlencode( $youtube ) . '/maxresdefault.jpg';
			$head = wp_safe_remote_head( $max, array( 'timeout' => 8 ) );

			return 200 === (int) wp_remote_retrieve_response_code( $head ) ? $max : 'https://i.ytimg.com/vi/' . rawurlencode( $youtube ) . '/hqdefault.jpg';
		}

		if ( self::is_file( $url ) ) {
			return '';
		}

		// Registered providers only: discovery would fetch any page the URL points at.
		$data = _wp_oembed_get_object()->get_data(
			$url,
			array(
				'width'    => 1280,
				'discover' => false,
			)
		);

		return is_object( $data ) && ! empty( $data->thumbnail_url ) ? esc_url_raw( (string) $data->thumbnail_url ) : '';
	}

	/**
	 * Player for a video file.
	 *
	 * @param string $url      File URL.
	 * @param string $poster   Cover image URL.
	 * @param bool   $autoplay Start playing at once.
	 * @return string
	 */
	public static function file_player( $url, $poster = '', $autoplay = false ) {
		return sprintf(
			'<video src="%s"%s controls playsinline preload="metadata"%s></video>',
			esc_url( $url ),
			$poster ? ' poster="' . esc_url( $poster ) . '"' : '',
			$autoplay ? ' autoplay' : ''
		);
	}

	/**
	 * Iframe HTML for a YouTube or Vimeo URL, or empty when the URL is not recognised.
	 *
	 * @param string $url      URL.
	 * @param string $title    Accessible title.
	 * @param bool   $autoplay Start playing as soon as the player loads (for modals opened by a click).
	 * @return string
	 */
	public static function iframe( $url, $title = '', $autoplay = false ) {
		$src = '';

		$youtube = self::youtube_id( $url );
		if ( $youtube ) {
			$src = 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $youtube ) . '?rel=0&modestbranding=1' . ( $autoplay ? '&autoplay=1' : '' );
		}

		$vimeo = self::vimeo_id( $url );
		if ( ! $src && $vimeo ) {
			$src = 'https://player.vimeo.com/video/' . rawurlencode( $vimeo ) . '?dnt=1' . ( $autoplay ? '&autoplay=1' : '' );
		}

		if ( ! $src ) {
			return '';
		}

		return sprintf(
			'<iframe src="%s" title="%s" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_url( $src ),
			esc_attr( $title ? $title : __( 'Video', 'shapelms' ) )
		);
	}

	/**
	 * Tags and attributes a video player may use: our iframes, wp_video_shortcode() output
	 * and provider oEmbed markup. Used with wp_kses() when the player HTML is printed.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html() {
		$common = array(
			'class' => true,
			'id'    => true,
			'style' => true,
		);

		$allowed = array(
			'iframe' => array_merge(
				$common,
				array(
					'src'             => true,
					'width'           => true,
					'height'          => true,
					'title'           => true,
					'allow'           => true,
					'allowfullscreen' => true,
					'frameborder'     => true,
					'loading'         => true,
					'referrerpolicy'  => true,
					'sandbox'         => true,
					'name'            => true,
				)
			),
			'video'  => array_merge(
				$common,
				array(
					'src'         => true,
					'width'       => true,
					'height'      => true,
					'poster'      => true,
					'preload'     => true,
					'controls'    => true,
					'autoplay'    => true,
					'loop'        => true,
					'muted'       => true,
					'playsinline' => true,
				)
			),
			'source' => array(
				'src'  => true,
				'type' => true,
			),
			'track'  => array(
				'src'     => true,
				'kind'    => true,
				'srclang' => true,
				'label'   => true,
				'default' => true,
			),
			'div'    => $common,
			'span'   => $common,
			'p'      => $common,
			'a'      => array_merge(
				$common,
				array(
					'href'   => true,
					'target' => true,
					'rel'    => true,
					'title'  => true,
				)
			),
			'img'    => array_merge(
				$common,
				array(
					'src'    => true,
					'alt'    => true,
					'width'  => true,
					'height' => true,
				)
			),
		);

		/**
		 * Filters the HTML allowed in printed video players.
		 *
		 * @param array $allowed wp_kses() allowed tags.
		 */
		return (array) apply_filters( 'shapelms_video_allowed_html', $allowed );
	}

	/**
	 * Best-effort embed HTML: direct iframe for YouTube/Vimeo, a player for video files, otherwise oEmbed.
	 *
	 * @param string $url      URL.
	 * @param string $title    Accessible title.
	 * @param bool   $autoplay Autoplay (YouTube, Vimeo and files).
	 * @param string $poster   Cover image for video files.
	 * @return string
	 */
	public static function html( $url, $title = '', $autoplay = false, $poster = '' ) {
		$iframe = self::iframe( $url, $title, $autoplay );

		if ( $iframe ) {
			return $iframe;
		}

		if ( self::is_file( $url ) ) {
			return self::file_player( $url, $poster, $autoplay );
		}

		// Cache the provider lookup so the server does not call the provider on every page view.
		$cache_key = 'shapelms_oembed_' . md5( $url );
		$oembed    = get_transient( $cache_key );

		if ( false === $oembed ) {
			$oembed = (string) wp_oembed_get( $url );
			set_transient( $cache_key, $oembed, $oembed ? DAY_IN_SECONDS : HOUR_IN_SECONDS );
		}

		return (string) $oembed;
	}
}
