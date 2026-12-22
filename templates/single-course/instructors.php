<?php
/**
 * Single course: instructor bios.
 *
 * Override: theme/shapelms/single-course/instructors.php
 *
 * @var array $args { course_id, course }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_course = isset( $args['course'] ) ? (array) $args['course'] : array();

if ( empty( $shapelms_course['instructors'] ) ) {
	return;
}
?>
<section class="shapelms-box shapelms-course__instructor-box">
	<h2 class="shapelms-box__title"><?php echo esc_html( _n( 'Instructor', 'Instructors', count( array_filter( $shapelms_course['instructors'] ) ), 'shapelms' ) ); ?></h2>
	<?php foreach ( $shapelms_course['instructors'] as $shapelms_instructor ) : ?>
		<?php
		if ( ! $shapelms_instructor ) {
			continue;
		}
		?>
		<div class="shapelms-instructor">
			<img class="shapelms-instructor__avatar" src="<?php echo esc_url( $shapelms_instructor['avatar'] ); ?>" alt="" width="72" height="72" loading="lazy">
			<div class="shapelms-instructor__body">
				<h3 class="shapelms-instructor__name"><a href="<?php echo esc_url( $shapelms_instructor['url'] ); ?>"><?php echo esc_html( $shapelms_instructor['name'] ); ?></a></h3>
				<?php if ( ! empty( $shapelms_instructor['headline'] ) ) : ?>
					<p class="shapelms-instructor__headline"><?php echo esc_html( $shapelms_instructor['headline'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $shapelms_instructor['bio'] ) ) : ?>
					<div class="shapelms-instructor__bio shapelms-prose"><?php echo wp_kses_post( wpautop( $shapelms_instructor['bio'] ) ); ?></div>
				<?php else : ?>
					<p class="shapelms-muted"><?php echo esc_html( sprintf( /* translators: %s: instructor name */ __( 'See all courses by %s.', 'shapelms' ), $shapelms_instructor['name'] ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $shapelms_instructor['social'] ) ) : ?>
					<ul class="shapelms-instructor__social">
						<?php
						$shapelms_networks = \ShapeLMS\Services\InstructorService::social_networks();
						foreach ( $shapelms_instructor['social'] as $shapelms_network => $shapelms_link ) :
							?>
							<li><a href="<?php echo esc_url( $shapelms_link ); ?>" target="_blank" rel="noopener nofollow me"><?php echo esc_html( isset( $shapelms_networks[ $shapelms_network ] ) ? $shapelms_networks[ $shapelms_network ] : $shapelms_network ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>
