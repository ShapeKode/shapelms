<?php
/**
 * Quiz player: image matching question (give each picture its label).
 *
 * The player reads the answer from the fields marked data-shapelms-answer-field, as the
 * wrapper's data-shapelms-answer says: single (value of the checked field), multiple (values of
 * the checked fields), text (value of the first field), list (every field's value, in order) or
 * map (data-key => value of each filled field). Keep those attributes and the field values.
 *
 * Override: theme/shapelms/quiz/questions/image-matching.php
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
$shapelms_current  = is_array( $shapelms_answer ) ? $shapelms_answer : array();
?>
<div class="shapelms-question__answer shapelms-image-matching" data-shapelms-answer="map">
	<?php foreach ( array_values( (array) ( $shapelms_data['prompts'] ?? array() ) ) as $shapelms_i => $shapelms_prompt ) : ?>
		<?php
		$shapelms_key = (string) $shapelms_prompt['id'];
		$shapelms_id  = 'shapelms-match-' . (int) $shapelms_question['id'] . '-' . $shapelms_i;
		?>
		<div class="shapelms-image-matching__row">
			<label class="shapelms-image-matching__prompt" for="<?php echo esc_attr( $shapelms_id ); ?>">
				<?php if ( ! empty( $shapelms_prompt['image'] ) ) : ?>
					<img src="<?php echo esc_url( (string) $shapelms_prompt['image'] ); ?>" alt="<?php echo esc_attr( (string) ( $shapelms_prompt['text'] ?? '' ) ); ?>" loading="lazy">
				<?php endif; ?>
			</label>
			<select class="shapelms-input" id="<?php echo esc_attr( $shapelms_id ); ?>" data-key="<?php echo esc_attr( $shapelms_key ); ?>" data-shapelms-answer-field>
				<option value=""><?php esc_html_e( 'Choose a label…', 'shapelms' ); ?></option>
				<?php foreach ( (array) ( $shapelms_data['choices'] ?? array() ) as $shapelms_choice ) : ?>
					<option value="<?php echo esc_attr( (string) $shapelms_choice ); ?>"<?php selected( isset( $shapelms_current[ $shapelms_key ] ) && (string) $shapelms_current[ $shapelms_key ] === (string) $shapelms_choice ); ?>><?php echo esc_html( (string) $shapelms_choice ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	<?php endforeach; ?>
</div>
