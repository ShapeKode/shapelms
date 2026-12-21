<?php
/**
 * Course archive: the course grid.
 *
 * Override: theme/shapelms/archive/courses.php
 *
 * @var array $args { context: layout, columns, found, from, to, active }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = isset( $args['context'] ) ? (array) $args['context'] : shapelms_archive_context();
?>
<div class="shapelms-grid">
	<?php
	while ( have_posts() ) :
		the_post();
		shapelms_get_template( 'parts/course-card.php', array( 'course_id' => get_the_ID() ) );
	endwhile;
	?>
</div>
