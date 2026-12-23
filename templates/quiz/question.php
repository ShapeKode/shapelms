<?php
/**
 * Quiz player: one question card.
 *
 * The server renders it when an attempt starts; the player script then fills in the number,
 * the saved answer and the feedback. Keep these attributes, the script finds the parts by them:
 * - data-question-id on the fieldset (and the legend as its first child)
 * - data-shapelms-question-number   gets "1.", "2." …
 * - data-shapelms-question-feedback after "Check answer": is-correct / is-incorrect class,
 *   [data-shapelms-feedback-correct] or [data-shapelms-feedback-incorrect] is shown and
 *   [data-shapelms-feedback-explanation] gets the explanation
 * - data-shapelms-question-check    the "Check answer" button
 * The answer controls come from quiz/questions/{type}.php.
 *
 * Override: theme/shapelms/quiz/question.php
 *
 * @var array $args { question: player data from QuizService::question_payload() }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_question = isset( $args['question'] ) ? (array) $args['question'] : array();
$shapelms_type     = isset( $shapelms_question['type'] ) ? (string) $shapelms_question['type'] : '';
?>
<fieldset class="shapelms-question shapelms-question--<?php echo esc_attr( $shapelms_type ); ?>" data-question-id="<?php echo esc_attr( (string) (int) $shapelms_question['id'] ); ?>"><legend class="shapelms-question__title">
		<span class="shapelms-question__number" data-shapelms-question-number></span>
		<?php echo esc_html( isset( $shapelms_question['title'] ) ? (string) $shapelms_question['title'] : '' ); ?>
		<span class="shapelms-question__points"><?php echo esc_html( sprintf( /* translators: %s: points */ __( '(%s pts)', 'shapelms' ), shapelms_quiz_number( isset( $shapelms_question['points'] ) ? $shapelms_question['points'] : 0 ) ) ); ?></span>
	</legend>

	<?php if ( ! empty( $shapelms_question['description'] ) ) : ?>
		<div class="shapelms-question__description shapelms-prose"><?php echo wp_kses_post( (string) $shapelms_question['description'] ); ?></div>
	<?php endif; ?>

	<?php
	/**
	 * Fires before a question's answer controls in the quiz player.
	 *
	 * @param array $question Player data of the question.
	 */
	do_action( 'shapelms_quiz_question_before_answer', $shapelms_question );

	shapelms_quiz_question_answer( $shapelms_question );

	/**
	 * Fires after a question's answer controls in the quiz player.
	 *
	 * @param array $question Player data of the question.
	 */
	do_action( 'shapelms_quiz_question_after_answer', $shapelms_question );
	?>

	<div class="shapelms-question__feedback" aria-live="polite" data-shapelms-question-feedback>
		<strong data-shapelms-feedback-correct hidden><?php esc_html_e( 'Correct!', 'shapelms' ); ?></strong>
		<strong data-shapelms-feedback-incorrect hidden><?php esc_html_e( 'Not quite.', 'shapelms' ); ?></strong>
		<div data-shapelms-feedback-explanation></div>
	</div>

	<?php if ( ! empty( $shapelms_question['checkable'] ) ) : ?>
		<button type="button" class="shapelms-btn shapelms-btn--secondary shapelms-question__check" data-shapelms-question-check><?php esc_html_e( 'Check answer', 'shapelms' ); ?></button>
	<?php endif; ?>
</fieldset>
