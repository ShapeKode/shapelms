<?php
/**
 * Learn page: link to the next item, or back to the course after the last one.
 *
 * Override: theme/shapelms/learn/next.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context   = isset( $args['context'] ) ? (array) $args['context'] : shapelms_learn_context();
$shapelms_next      = $shapelms_context['neighbors']['next'];
$shapelms_lock_msgs = $shapelms_context['lock_messages'];
?>
<?php if ( $shapelms_context['next_locked'] ) : ?>
	<a class="shapelms-btn shapelms-btn--secondary is-disabled" href="<?php echo esc_url( (string) get_permalink( $shapelms_next ) ); ?>" aria-disabled="true" data-shapelms-next-locked title="<?php echo esc_attr( $shapelms_lock_msgs[ (int) $shapelms_next ] ?? __( 'Complete this lesson to continue', 'shapelms' ) ); ?>"><?php esc_html_e( 'Next', 'shapelms' ); ?> &rarr;</a>
<?php elseif ( $shapelms_next ) : ?>
	<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( (string) get_permalink( $shapelms_next ) ); ?>"><?php esc_html_e( 'Next', 'shapelms' ); ?> &rarr;</a>
<?php else : ?>
	<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( (string) get_permalink( $shapelms_context['course_id'] ) ); ?>"><?php esc_html_e( 'Back to course', 'shapelms' ); ?></a>
<?php endif; ?>
