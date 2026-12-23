<?php
/**
 * Quiz player: image choice question (pick the right picture or pictures).
 *
 * The player reads the answer from the fields marked data-shapelms-answer-field, as the
 * wrapper's data-shapelms-answer says: single (value of the checked field), multiple (values of
 * the checked fields), text (value of the first field), list (every field's value, in order) or
 * map (data-key => value of each filled field). Keep those attributes and the field values.
 *
 * Override: theme/shapelms/quiz/questions/image-choice.php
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
$shapelms_multi    = ! empty( $shapelms_data['multiple'] );
$shapelms_chosen   = array_map( 'strval', is_array( $shapelms_answer ) ? $shapelms_answer : ( is_scalar( $shapelms_answer ) ? array( $shapelms_answer ) : array() ) );
?>
<div class="shapelms-question__answer shapelms-image-choice" data-shapelms-answer="<?php echo esc_attr( $shapelms_multi ? 'multiple' : 'single' ); ?>">
	<?php foreach ( array_values( (array) ( $shapelms_data['options'] ?? array() ) ) as $shapelms_i => $shapelms_option ) : ?>
		<?php $shapelms_caption = '' !== (string) ( $shapelms_option['text'] ?? '' ) ? (string) $shapelms_option['text'] : sprintf( /* translators: %d: image number */ __( 'Image %d', 'shapelms' ), $shapelms_i + 1 ); ?>
		<label class="shapelms-image-card">
			<input type="<?php echo esc_attr( $shapelms_multi ? 'checkbox' : 'radio' ); ?>" name="<?php echo esc_attr( $shapelms_name ); ?>" value="<?php echo esc_attr( (string) $shapelms_option['id'] ); ?>" data-shapelms-answer-field<?php checked( in_array( (string) $shapelms_option['id'], $shapelms_chosen, true ) ); ?>>
			<?php if ( ! empty( $shapelms_option['image'] ) ) : ?>
				<img src="<?php echo esc_url( (string) $shapelms_option['image'] ); ?>" alt="<?php echo esc_attr( $shapelms_caption ); ?>" loading="lazy">
			<?php endif; ?>
			<span class="shapelms-image-card__caption"><?php echo esc_html( $shapelms_caption ); ?></span>
		</label>
	<?php endforeach; ?>
	<?php if ( $shapelms_multi ) : ?>
		<p class="shapelms-image-choice__hint shapelms-muted"><?php esc_html_e( 'Select all that apply.', 'shapelms' ); ?></p>
	<?php endif; ?>
</div>
