<?php
/**
 * Lesson video.
 *
 * @var array $args { lesson_id }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_lesson_id = isset( $args['lesson_id'] ) ? (int) $args['lesson_id'] : get_the_ID();
$shapelms_source    = (string) get_post_meta( $shapelms_lesson_id, '_shapelms_video_source', true );
$shapelms_html      = shapelms_lesson_video_html( $shapelms_lesson_id );

if ( ! $shapelms_html ) {
	return;
}
?>
<div class="shapelms-video shapelms-video--<?php echo esc_attr( $shapelms_source ); ?>">
	<?php echo wp_kses( $shapelms_html, \ShapeLMS\Frontend\VideoEmbed::allowed_html() ); ?>
</div>
