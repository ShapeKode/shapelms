<?php
/**
 * Announcements list.
 *
 * @var array $args { items, title (empty hides the heading), show_course }
 *
 * @package ShapeLMS
 * @version 1.0.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_items       = isset( $args['items'] ) ? $args['items'] : array();
$shapelms_title       = isset( $args['title'] ) ? (string) $args['title'] : __( 'Announcements', 'shapelms' );
$shapelms_show_course = ! empty( $args['show_course'] );

if ( ! $shapelms_items ) {
	return;
}
?>
<section class="shapelms-box shapelms-announcements" id="announcements">
	<?php if ( '' !== $shapelms_title ) : ?>
		<h2 class="shapelms-box__title"><?php echo esc_html( $shapelms_title ); ?></h2>
	<?php endif; ?>
	<?php foreach ( $shapelms_items as $shapelms_item ) : ?>
		<article class="shapelms-announcement">
			<h3 class="shapelms-announcement__title"><?php echo esc_html( $shapelms_item['title'] ); ?></h3>
			<p class="shapelms-muted">
				<?php if ( $shapelms_show_course && ! empty( $shapelms_item['course_id'] ) ) : ?>
					<a class="shapelms-announcement__course" href="<?php echo esc_url( get_permalink( $shapelms_item['course_id'] ) ); ?>"><?php echo esc_html( $shapelms_item['course_title'] ); ?></a> ·
				<?php endif; ?>
				<?php echo esc_html( sprintf( /* translators: 1: author, 2: date */ __( '%1$s · %2$s', 'shapelms' ), $shapelms_item['author'], $shapelms_item['date'] ) ); ?>
			</p>
			<div class="shapelms-prose"><?php echo wp_kses_post( $shapelms_item['content'] ); ?></div>
		</article>
	<?php endforeach; ?>
</section>
