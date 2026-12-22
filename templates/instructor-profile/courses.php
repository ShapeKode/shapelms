<?php
/**
 * Instructor profile: course grid and pagination.
 *
 * Override: theme/shapelms/instructor-profile/courses.php
 *
 * @var array $args { context: user, profile, stats, courses, paged, member_since }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = (array) $args['context'];
$shapelms_courses = $shapelms_context['courses'];
$shapelms_name    = $shapelms_context['profile']['name'];
?>
<section class="shapelms-iprofile__section shapelms-iprofile__courses" id="courses">
	<h2 class="shapelms-iprofile__title">
		<?php
		/* translators: %s: instructor name */
		echo esc_html( sprintf( __( 'Courses by %s', 'shapelms' ), $shapelms_name ) );
		?>
	</h2>

	<?php if ( $shapelms_courses instanceof \WP_Query && $shapelms_courses->have_posts() ) : ?>
		<div class="shapelms-grid">
			<?php foreach ( $shapelms_courses->posts as $shapelms_course ) : ?>
				<?php shapelms_get_template( 'parts/course-card.php', array( 'course_id' => (int) $shapelms_course->ID ) ); ?>
			<?php endforeach; ?>
		</div>

		<?php if ( $shapelms_courses->max_num_pages > 1 ) : ?>
			<nav class="shapelms-pagination" aria-label="<?php esc_attr_e( 'Courses pages', 'shapelms' ); ?>">
				<div class="nav-links">
					<?php
					echo wp_kses_post(
						(string) paginate_links(
							array(
								'base'      => add_query_arg( 'courses_page', '%#%' ) . '#courses',
								'format'    => '',
								'current'   => (int) $shapelms_context['paged'],
								'total'     => (int) $shapelms_courses->max_num_pages,
								'prev_text' => '&larr; ' . esc_html__( 'Previous', 'shapelms' ),
								'next_text' => esc_html__( 'Next', 'shapelms' ) . ' &rarr;',
							)
						)
					);
					?>
				</div>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="shapelms-empty">
			<p><?php esc_html_e( 'No published courses yet.', 'shapelms' ); ?></p>
		</div>
	<?php endif; ?>
</section>
