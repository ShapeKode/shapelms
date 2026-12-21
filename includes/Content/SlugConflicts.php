<?php
/**
 * Finds other post types and taxonomies that use ShapeLMS's URL bases.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Core\Capabilities;

/**
 * Two plugins that register the same rewrite base answer the same URLs: the rules of the one
 * registered last replace or shadow the other's, so ShapeLMS pages show the other plugin's
 * content or a 404 (Tutor LMS and Academy LMS both use "courses", "course-category" and
 * "course-tag"). Neither of those plugins warns about it; ShapeLMS does, and lets the admin
 * move its own bases in Settings → General.
 */
class SlugConflicts {

	/**
	 * Course post types of the LMS plugins people run next to ShapeLMS, to name them in the notice.
	 *
	 * @var array<string, string>
	 */
	const KNOWN = array(
		'courses'         => 'Tutor LMS',
		'academy_courses' => 'Academy LMS',
		'lp_course'       => 'LearnPress',
		'sfwd-courses'    => 'LearnDash',
		'llms_course'     => 'LifterLMS',
		'stm-courses'     => 'MasterStudy LMS',
	);

	/**
	 * Hooks the admin notice.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	/**
	 * The URL bases ShapeLMS uses, keyed by their setting in the general section.
	 *
	 * @return array<string, string>
	 */
	public static function bases() {
		return array(
			'course_slug'   => PostTypes::course_slug(),
			'category_slug' => Taxonomies::category_slug(),
			'tag_slug'      => Taxonomies::tag_slug(),
		);
	}

	/**
	 * Conflicts per setting: the names of whatever else uses that base. Call after init, once
	 * every plugin has registered its post types and taxonomies.
	 *
	 * @return array<string, string[]>
	 */
	public static function find() {
		$bases     = self::bases();
		$conflicts = array();

		// The three bases must differ from each other too.
		$labels = self::labels();
		foreach ( $bases as $key => $slug ) {
			foreach ( $bases as $other => $other_slug ) {
				if ( $other !== $key && $other_slug === $slug ) {
					$conflicts[ $key ][] = sprintf(
						/* translators: %s: name of another ShapeLMS setting, e.g. "Course tag URL slug". */
						__( 'ShapeLMS setting “%s”', 'shapelms' ),
						$labels[ $other ]
					);
				}
			}
		}

		foreach ( get_post_types( array(), 'objects' ) as $name => $object ) {
			if ( self::is_ours( $name ) || ( ! $object->publicly_queryable && ! $object->public ) ) {
				continue;
			}

			$used = array();
			if ( is_array( $object->rewrite ) && ! empty( $object->rewrite['slug'] ) ) {
				$used[] = self::first_segment( $object->rewrite['slug'] );
			}
			if ( is_string( $object->has_archive ) && '' !== $object->has_archive ) {
				$used[] = self::first_segment( $object->has_archive );
			} elseif ( true === $object->has_archive && is_array( $object->rewrite ) && ! empty( $object->rewrite['slug'] ) ) {
				$used[] = self::first_segment( $object->rewrite['slug'] );
			}

			foreach ( $bases as $key => $slug ) {
				if ( in_array( $slug, $used, true ) ) {
					$conflicts[ $key ][] = self::owner( $name, (string) $object->labels->name );
				}
			}
		}

		foreach ( get_taxonomies( array(), 'objects' ) as $name => $object ) {
			if ( self::is_ours( $name ) || ! is_array( $object->rewrite ) || empty( $object->rewrite['slug'] ) ) {
				continue;
			}
			if ( ! $object->publicly_queryable && ! $object->public ) {
				continue;
			}

			$used = self::first_segment( $object->rewrite['slug'] );

			foreach ( $bases as $key => $slug ) {
				if ( $slug !== $used ) {
					continue;
				}

				$post_type = isset( $object->object_type[0] ) ? (string) $object->object_type[0] : '';

				if ( isset( self::KNOWN[ $post_type ] ) ) {
					$conflicts[ $key ][] = sprintf(
						/* translators: 1: plugin name, e.g. "Tutor LMS", 2: taxonomy label. */
						__( '%1$s (%2$s)', 'shapelms' ),
						self::KNOWN[ $post_type ],
						$object->labels->name
					);
				} else {
					$conflicts[ $key ][] = self::owner( $name, (string) $object->labels->name );
				}
			}
		}

		foreach ( $conflicts as $key => $owners ) {
			$conflicts[ $key ] = array_values( array_unique( $owners ) );
		}

		return $conflicts;
	}

	/**
	 * Adds the conflict to the description of each affected field, for the Settings screen.
	 *
	 * @param array<string, mixed> $schema Settings schema.
	 * @return array<string, mixed>
	 */
	public static function annotate_schema( array $schema ) {
		foreach ( self::find() as $key => $owners ) {
			if ( ! isset( $schema['general']['fields'][ $key ] ) ) {
				continue;
			}

			$field   = $schema['general']['fields'][ $key ];
			$warning = sprintf(
				/* translators: %s: comma-separated list of plugins or post types. */
				__( '⚠ Also used by %s. Both answer the same URLs, so some ShapeLMS pages show the other content or a 404. Choose another slug.', 'shapelms' ),
				implode( ', ', $owners )
			);
			$field['description'] = trim( ( isset( $field['description'] ) ? $field['description'] . ' ' : '' ) . $warning );

			$schema['general']['fields'][ $key ] = $field;
		}

		return $schema;
	}

	/**
	 * Admin notice for managers while a base is shared.
	 *
	 * @return void
	 */
	public function notice() {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}

		$conflicts = self::find();

		if ( ! $conflicts ) {
			return;
		}

		$bases  = self::bases();
		$labels = self::labels();
		$items  = array();

		foreach ( $conflicts as $key => $owners ) {
			$items[] = sprintf(
				/* translators: 1: setting label, 2: slug, 3: comma-separated list of plugins. */
				__( '%1$s “%2$s” is also used by %3$s.', 'shapelms' ),
				$labels[ $key ],
				$bases[ $key ],
				implode( ', ', $owners )
			);
		}

		$url = admin_url( 'admin.php?page=shapelms-settings' );

		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p><ul class="ul-disc"><li>%3$s</li></ul><p><a href="%4$s">%5$s</a></p></div>',
			esc_html__( 'ShapeLMS: some course URLs are also used by another plugin or setting.', 'shapelms' ),
			esc_html__( 'The plugin registered last takes these URLs, so ShapeLMS course, archive, category or tag pages can show the other plugin’s content or a 404.', 'shapelms' ),
			implode( '</li><li>', array_map( 'esc_html', $items ) ),
			esc_url( $url ),
			esc_html__( 'Change the slugs in ShapeLMS Settings → General', 'shapelms' )
		);
	}

	/**
	 * Setting labels, for messages.
	 *
	 * @return array<string, string>
	 */
	private static function labels() {
		return array(
			'course_slug'   => __( 'Course URL slug', 'shapelms' ),
			'category_slug' => __( 'Course category URL slug', 'shapelms' ),
			'tag_slug'      => __( 'Course tag URL slug', 'shapelms' ),
		);
	}

	/**
	 * Whether a post type or taxonomy belongs to ShapeLMS or one of its add-ons (Pro live
	 * lessons, assignments…): those nest under the course slug on purpose.
	 *
	 * @param string $name Post type or taxonomy name.
	 * @return bool
	 */
	private static function is_ours( $name ) {
		return 0 === strpos( $name, 'shapelms_' );
	}

	/**
	 * Names the owner of a post type or taxonomy.
	 *
	 * @param string $name  Post type or taxonomy name.
	 * @param string $label Its plural label.
	 * @return string
	 */
	private static function owner( $name, $label ) {
		if ( isset( self::KNOWN[ $name ] ) ) {
			return self::KNOWN[ $name ];
		}

		/* translators: 1: post type or taxonomy label, 2: its name. */
		return sprintf( __( '“%1$s” (%2$s)', 'shapelms' ), $label, $name );
	}

	/**
	 * First path segment of a rewrite slug: "courses/%course%/lessons" → "courses".
	 *
	 * @param string $slug Rewrite slug.
	 * @return string
	 */
	private static function first_segment( $slug ) {
		$parts = explode( '/', trim( $slug, '/' ) );

		return $parts[0];
	}
}
