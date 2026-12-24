<?php
/**
 * Open Graph and X (Twitter) card tags for course pages.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

use ShapeLMS\Content\PostTypes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints social sharing tags in the head of a single course page, unless an SEO plugin does it.
 */
class OpenGraph {

	/**
	 * Prints the tags (wp_head).
	 *
	 * @return void
	 */
	public static function print_tags() {
		if ( ! is_singular( PostTypes::COURSE ) || ! self::enabled() ) {
			return;
		}

		foreach ( self::tags( get_queried_object_id() ) as $property => $content ) {
			if ( '' === (string) $content ) {
				continue;
			}

			$attribute = 0 === strpos( $property, 'twitter:' ) ? 'name' : 'property';

			if ( 'og:image' === $property || 'twitter:image' === $property || 'og:url' === $property ) {
				printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attribute ), esc_attr( $property ), esc_url( (string) $content ) );
			} else {
				printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attribute ), esc_attr( $property ), esc_attr( (string) $content ) );
			}
		}
	}

	/**
	 * Tags for a course: property => content.
	 *
	 * @param int $course_id Course id.
	 * @return array<string, string>
	 */
	public static function tags( $course_id ) {
		$post = get_post( $course_id );

		if ( ! $post ) {
			return array();
		}

		$protected   = post_password_required( $post );
		$description = $protected ? '' : ( '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content );
		$description = wp_html_excerpt( trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $description ) ) ) ) ), 200, '…' );
		$image       = $protected ? '' : (string) get_the_post_thumbnail_url( $post, 'large' );

		$tags = array(
			'og:type'             => 'website',
			'og:site_name'        => wp_strip_all_tags( get_bloginfo( 'name' ) ),
			'og:title'            => wp_strip_all_tags( get_the_title( $post ) ),
			'og:description'      => $description,
			'og:url'              => (string) get_permalink( $post ),
			'og:image'            => $image,
			'twitter:card'        => $image ? 'summary_large_image' : 'summary',
			'twitter:title'       => wp_strip_all_tags( get_the_title( $post ) ),
			'twitter:description' => $description,
			'twitter:image'       => $image,
		);

		/**
		 * Filters the Open Graph and X (Twitter) tags of a course page.
		 *
		 * @param array<string, string> $tags      Property => content; empty values are skipped.
		 * @param int                   $course_id Course id.
		 */
		return (array) apply_filters( 'shapelms_course_open_graph_tags', $tags, (int) $course_id );
	}

	/**
	 * Whether ShapeLMS prints the tags: the setting is on and no known SEO plugin prints its own.
	 *
	 * @return bool
	 */
	private static function enabled() {
		if ( ! shapelms_get_setting( 'course', 'open_graph', true ) ) {
			return false;
		}

		$seo_plugin = defined( 'WPSEO_VERSION' )
			|| class_exists( 'RankMath', false )
			|| defined( 'AIOSEO_VERSION' )
			|| defined( 'SEOPRESS_VERSION' )
			|| defined( 'SLIM_SEO_VER' )
			|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
			|| false !== has_action( 'wp_head', 'jetpack_og_tags' );

		/**
		 * Filters whether ShapeLMS prints Open Graph tags on course pages.
		 *
		 * @param bool $enabled Default: true unless an SEO plugin that prints its own tags is active.
		 */
		return (bool) apply_filters( 'shapelms_print_open_graph', ! $seo_plugin );
	}
}
