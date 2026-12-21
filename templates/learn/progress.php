<?php
/**
 * Learn page: course progress bar (signed-in learners only).
 *
 * Override: theme/shapelms/learn/progress.php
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
$shapelms_summary = $shapelms_context['summary'];

if ( ! $shapelms_summary ) {
	return;
}
?>
<div class="shapelms-learn__progress">
	<div class="shapelms-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $shapelms_summary['percent'] ); ?>" aria-valuemin="0" aria-valuemax="100">
		<span class="shapelms-progress__bar" data-percent="<?php echo esc_attr( (string) $shapelms_summary['percent'] ); ?>"></span>
	</div>
	<span class="shapelms-learn__progress-text" data-shapelms-progress-text><?php echo esc_html( sprintf( /* translators: %d: percent */ __( '%d%% complete', 'shapelms' ), $shapelms_summary['percent'] ) ); ?></span>
</div>
