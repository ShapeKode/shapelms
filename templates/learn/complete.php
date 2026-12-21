<?php
/**
 * Learn page: Mark as complete button (enrolled learners, lessons only).
 *
 * Override: theme/shapelms/learn/complete.php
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
if ( ! $shapelms_context['is_lesson'] || ! $shapelms_context['enrolled'] ) {
	return;
}

$shapelms_item_id      = $shapelms_context['item_id'];
$shapelms_done         = $shapelms_context['done'];
$shapelms_can_complete = $shapelms_done ? true : shapelms()->get( \ShapeLMS\Services\ProgressService::class )->can_complete_lesson( $shapelms_context['user_id'], $shapelms_item_id );
$shapelms_blocked      = is_wp_error( $shapelms_can_complete );
?>
<button type="button" class="shapelms-btn shapelms-btn--primary<?php echo $shapelms_done ? ' is-done' : ''; ?>" data-shapelms-complete="<?php echo esc_attr( (string) $shapelms_item_id ); ?>" <?php disabled( $shapelms_done || $shapelms_blocked ); ?><?php echo $shapelms_blocked ? ' title="' . esc_attr( $shapelms_can_complete->get_error_message() ) . '"' : ''; ?>>
	<?php echo $shapelms_done ? esc_html__( 'Completed', 'shapelms' ) : esc_html__( 'Mark as complete', 'shapelms' ); ?>
</button>
