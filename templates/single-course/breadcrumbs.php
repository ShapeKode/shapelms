<?php
/**
 * Single course: breadcrumbs above the hero (Home, Courses, first category, course).
 *
 * Override: theme/shapelms/single-course/breadcrumbs.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course = isset( $args['course'] ) ? (array) $args['course'] : array();
$shapelms_crumbs = array(
	array(
		'name' => __( 'Home', 'shapelms' ),
		'url'  => home_url( '/' ),
	),
);

$shapelms_archive = get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE );
if ( $shapelms_archive ) {
	$shapelms_crumbs[] = array(
		'name' => __( 'Courses', 'shapelms' ),
		'url'  => $shapelms_archive,
	);
}

if ( ! empty( $shapelms_course['categories'][0] ) ) {
	$shapelms_crumbs[] = array(
		'name' => (string) $shapelms_course['categories'][0]['name'],
		'url'  => (string) $shapelms_course['categories'][0]['url'],
	);
}

$shapelms_crumbs[] = array(
	'name' => get_the_title(),
	'url'  => '',
);

/**
 * Filters the course page breadcrumbs.
 *
 * @param array<int, array{name: string, url: string}> $crumbs    Crumbs; the last one is the current page.
 * @param int                                           $course_id Course id.
 */
$shapelms_crumbs = (array) apply_filters( 'shapelms_course_breadcrumbs', $shapelms_crumbs, isset( $args['course_id'] ) ? (int) $args['course_id'] : 0 );

if ( count( $shapelms_crumbs ) < 2 ) {
	return;
}
?>
<nav class="shapelms-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumbs', 'shapelms' ); ?>">
	<ol itemscope itemtype="https://schema.org/BreadcrumbList">
		<?php foreach ( array_values( $shapelms_crumbs ) as $shapelms_i => $shapelms_crumb ) : ?>
			<li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
				<?php if ( ! empty( $shapelms_crumb['url'] ) ) : ?>
					<a itemprop="item" href="<?php echo esc_url( $shapelms_crumb['url'] ); ?>"><span itemprop="name"><?php echo esc_html( $shapelms_crumb['name'] ); ?></span></a>
				<?php else : ?>
					<span itemprop="name" aria-current="page"><?php echo esc_html( $shapelms_crumb['name'] ); ?></span>
				<?php endif; ?>
				<meta itemprop="position" content="<?php echo esc_attr( (string) ( $shapelms_i + 1 ) ); ?>">
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
