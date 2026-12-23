<?php
/**
 * Quiz player: short answer question (one text field).
 *
 * The player reads the answer from the fields marked data-shapelms-answer-field, as the
 * wrapper's data-shapelms-answer says: single (value of the checked field), multiple (values of
 * the checked fields), text (value of the first field), list (every field's value, in order) or
 * map (data-key => value of each filled field). Keep those attributes and the field values.
 *
 * Override: theme/shapelms/quiz/questions/short-answer.php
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
$shapelms_max      = ! empty( $shapelms_data['max_length'] ) ? (int) $shapelms_data['max_length'] : 200;
?>
<div class="shapelms-question__answer" data-shapelms-answer="text">
	<input type="text" class="shapelms-input" name="<?php echo esc_attr( $shapelms_name ); ?>" maxlength="<?php echo esc_attr( (string) $shapelms_max ); ?>" value="<?php echo esc_attr( is_scalar( $shapelms_answer ) ? (string) $shapelms_answer : '' ); ?>" data-shapelms-answer-field>
</div>
