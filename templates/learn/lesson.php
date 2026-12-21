<?php
/**
 * Learn page: lesson body (video, content and attachments).
 *
 * Override: theme/shapelms/learn/lesson.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context = isset( $args['context'] ) ? (array) $args['context'] : shapelms_learn_context();
?>
<?php shapelms_get_template( 'parts/video.php', array( 'lesson_id' => $shapelms_context['item_id'] ) ); ?>

<div class="shapelms-prose"><?php the_content(); ?></div>

<?php shapelms_get_template( 'parts/attachments.php', array( 'lesson_id' => $shapelms_context['item_id'] ) ); ?>
