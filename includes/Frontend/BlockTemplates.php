<?php
/**
 * Block templates for block themes (Site Editor).
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Content\PostTypes;
use ShapeLMS\Content\Taxonomies;

/**
 * Registers the single course, course archive and course category/tag templates, so block
 * themes show course pages with their own header and footer, and site owners can edit them
 * in Appearance → Editor → Templates. Each template holds the theme header, the Course Page
 * Content block and the theme footer.
 *
 * Needs WordPress 6.7 (register_block_template); older sites keep the PHP templates.
 */
class BlockTemplates {

	/**
	 * Template slug of the instructor profile page.
	 */
	const INSTRUCTOR_PROFILE = 'author-shapelms-instructor';

	/**
	 * Whether block templates serve course pages on this site.
	 *
	 * @return bool
	 */
	public static function active() {
		$active = function_exists( 'register_block_template' ) && wp_is_block_theme();

		/**
		 * Filters whether course pages use the ShapeLMS block templates on a block theme.
		 * Return false to keep the PHP templates (with the theme's classic header and footer).
		 *
		 * @param bool $active Whether block templates are used.
		 */
		return (bool) apply_filters( 'shapelms_use_block_templates', $active );
	}

	/**
	 * Registers the templates.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}

		foreach ( self::templates() as $slug => $template ) {
			register_block_template( 'shapelms//' . $slug, $template );
		}

		add_filter( 'search_template_hierarchy', array( __CLASS__, 'search_hierarchy' ) );
		add_filter( 'author_template_hierarchy', array( __CLASS__, 'author_hierarchy' ) );
	}

	/**
	 * The archive search box sends ?s=, which makes core pick the theme's search template.
	 * Course archive, category and tag searches keep their course templates.
	 *
	 * @param string[] $templates Template hierarchy for a search.
	 * @return string[]
	 */
	public static function search_hierarchy( $templates ) {
		$first = array();

		if ( ! self::active() ) {
			return $templates;
		}

		if ( is_tax( array( Taxonomies::CATEGORY, Taxonomies::TAG ) ) ) {
			$term = get_queried_object();

			if ( $term instanceof \WP_Term ) {
				$first[] = 'taxonomy-' . $term->taxonomy . '-' . $term->slug . '.php';
				$first[] = 'taxonomy-' . $term->taxonomy . '.php';
			}
		} elseif ( is_post_type_archive( PostTypes::COURSE ) ) {
			$first[] = 'archive-' . PostTypes::COURSE . '.php';
		}

		return $first ? array_merge( $first, (array) $templates ) : $templates;
	}

	/**
	 * Instructor profiles use their own template ahead of the theme's author templates.
	 *
	 * @param string[] $templates Template hierarchy for an author archive.
	 * @return string[]
	 */
	public static function author_hierarchy( $templates ) {
		if ( ! self::active() || ! Frontend::is_instructor_profile() ) {
			return $templates;
		}

		return array_merge( array( self::INSTRUCTOR_PROFILE . '.php' ), (array) $templates );
	}

	/**
	 * Template definitions, keyed by template slug (the core template hierarchy name).
	 *
	 * @return array<string, array{title: string, description: string, content: string}>
	 */
	private static function templates() {
		return array(
			'single-' . PostTypes::COURSE      => array(
				'title'       => __( 'Single Course', 'shapelms' ),
				'description' => __( 'Shows a single ShapeLMS course.', 'shapelms' ),
				'content'     => self::content( 'single-course' ),
			),
			'archive-' . PostTypes::COURSE     => array(
				'title'       => __( 'Course Archive', 'shapelms' ),
				'description' => __( 'Shows the ShapeLMS course catalogue.', 'shapelms' ),
				'content'     => self::content( 'archive-course' ),
			),
			'taxonomy-' . Taxonomies::CATEGORY => array(
				'title'       => __( 'Course Category', 'shapelms' ),
				'description' => __( 'Shows the courses of one ShapeLMS course category.', 'shapelms' ),
				'content'     => self::content( 'archive-course' ),
			),
			'taxonomy-' . Taxonomies::TAG      => array(
				'title'       => __( 'Course Tag', 'shapelms' ),
				'description' => __( 'Shows the courses of one ShapeLMS course tag.', 'shapelms' ),
				'content'     => self::content( 'archive-course' ),
			),
			self::INSTRUCTOR_PROFILE           => array(
				'title'       => __( 'Instructor Profile', 'shapelms' ),
				'description' => __( 'Shows the public profile and courses of a ShapeLMS instructor.', 'shapelms' ),
				'content'     => self::content( 'instructor-profile' ),
			),
		);
	}

	/**
	 * Block markup of a template: theme header, course page body, theme footer.
	 *
	 * @param string $page "single-course" or "archive-course".
	 * @return string
	 */
	private static function content( $page ) {
		$markup = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n\n"
			. '<!-- wp:shapelms/course-page {"template":"' . $page . '","align":"full"} /-->' . "\n\n"
			. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';

		/**
		 * Filters the block markup of a ShapeLMS block template.
		 *
		 * @param string $markup Block markup.
		 * @param string $page   "single-course" or "archive-course".
		 */
		return (string) apply_filters( 'shapelms_block_template_content', $markup, $page );
	}
}
