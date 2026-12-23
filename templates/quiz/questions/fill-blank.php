<?php
/**
 * Quiz player: fill in the blanks question (a text field in each blank of the sentence).
 *
 * The player reads the answer from the fields marked data-shapelms-answer-field, as the
 * wrapper's data-shapelms-answer says: single (value of the checked field), multiple (values of
 * the checked fields), text (value of the first field), list (every field's value, in order) or
 * map (data-key => value of each filled field). Keep those attributes and the field values.
 *
 * Override: theme/shapelms/quiz/questions/fill-blank.php
 *
 * @var array $args { question: player data, answer: saved answer or null, name: field name }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_question = (array) $args['question'];
$shapelms_data     = isset( $shapelms_question['data'] ) ? (array) $shapelms_question['data'] : array();
$shapelms_answer   = $args['answer'];
$shapelms_name     = (string) $args['name'];
$shapelms_parts    = (array) ( $shapelms_data['parts'] ?? array() );
$shapelms_blanks   = (int) ( $shapelms_data['blanks'] ?? 0 );
$shapelms_values   = is_array( $shapelms_answer ) ? array_values( $shapelms_answer ) : array();
?>
<div class="shapelms-question__answer shapelms-blanks" data-shapelms-answer="list">
	<?php foreach ( $shapelms_parts as $shapelms_i => $shapelms_part ) : ?>
		<span><?php echo wp_kses_post( (string) $shapelms_part ); ?></span>
		<?php if ( $shapelms_i < $shapelms_blanks ) : ?>
			<input type="text" class="shapelms-input shapelms-input--blank" name="<?php echo esc_attr( $shapelms_name . '_' . $shapelms_i ); ?>" value="<?php echo esc_attr( isset( $shapelms_values[ $shapelms_i ] ) && is_scalar( $shapelms_values[ $shapelms_i ] ) ? (string) $shapelms_values[ $shapelms_i ] : '' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: blank number */ __( 'Blank %d', 'shapelms' ), $shapelms_i + 1 ) ); ?>" data-shapelms-answer-field>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
