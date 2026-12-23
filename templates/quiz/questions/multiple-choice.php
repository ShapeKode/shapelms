<?php
/**
 * Quiz player: multiple choice question (checkboxes, several answers).
 *
 * The player reads the answer from the fields marked data-shapelms-answer-field, as the
 * wrapper's data-shapelms-answer says: single (value of the checked field), multiple (values of
 * the checked fields), text (value of the first field), list (every field's value, in order) or
 * map (data-key => value of each filled field). Keep those attributes and the field values.
 *
 * Override: theme/shapelms/quiz/questions/multiple-choice.php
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
$shapelms_chosen   = array_map( 'strval', is_array( $shapelms_answer ) ? $shapelms_answer : array() );
?>
<div class="shapelms-question__answer" data-shapelms-answer="multiple">
	<?php foreach ( (array) ( $shapelms_data['options'] ?? array() ) as $shapelms_option ) : ?>
		<label class="shapelms-option">
			<input type="checkbox" name="<?php echo esc_attr( $shapelms_name ); ?>" value="<?php echo esc_attr( (string) $shapelms_option['id'] ); ?>" data-shapelms-answer-field<?php checked( in_array( (string) $shapelms_option['id'], $shapelms_chosen, true ) ); ?>>
			<span class="shapelms-option__text"><?php echo esc_html( (string) ( $shapelms_option['text'] ?? '' ) ); ?></span>
			<?php if ( ! empty( $shapelms_option['image'] ) ) : ?>
				<img src="<?php echo esc_url( (string) $shapelms_option['image'] ); ?>" alt="" class="shapelms-option__image">
			<?php endif; ?>
		</label>
	<?php endforeach; ?>
</div>
