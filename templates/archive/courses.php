<?php
/**
 * Course archive: the course grid.
 *
 * Override: theme/shapelms/archive/courses.php
 *
 * @var array $args { context: layout, columns, found, from, to, active }
 *
 * @package ShapeLMS
 * @version 1.0.3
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
		if ( \ShapeLMS\Content\PostTypes::COURSE === get_post_type() ) {
			shapelms_get_template( 'parts/course-card.php', array( 'course_id' => get_the_ID() ) );
		} else {
			/**
			 * Renders the card of an item that an add-on added to the course archive
			 * (see the shapelms_course_archive_post_types filter).
			 *
			 * @param int    $post_id   Post id.
			 * @param string $post_type Post type.
			 */
			do_action( 'shapelms_archive_item', get_the_ID(), get_post_type() );
		}
	endwhile;
	?>
</div>
