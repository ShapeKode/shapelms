<?php
/**
 * Quiz player: one question in the answer review under a result.
 *
 * Answers are written by shapelms_quiz_answer(): plain text for the built-in types, the
 * shapelms_quiz_answer_text filter for add-on types, or the type's JS format() as a fallback.
 *
 * Override: theme/shapelms/quiz/result/review-item.php
 *
 * @var array $args {
 *     question: review data (id, type, title, data, answer, correct?, is_correct, points,
 *               max_points, feedback?, explanation),
 *     index:    position in the attempt, from 0,
 *     result:   the whole result
 * }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_question = isset( $args['question'] ) ? (array) $args['question'] : array();
$shapelms_index    = isset( $args['index'] ) ? (int) $args['index'] : 0;
$shapelms_correct  = array_key_exists( 'is_correct', $shapelms_question ) ? $shapelms_question['is_correct'] : false;
$shapelms_state    = null === $shapelms_correct ? 'pending' : ( $shapelms_correct ? 'correct' : 'incorrect' );
?>
<div class="shapelms-review__item is-<?php echo esc_attr( $shapelms_state ); ?>" data-question-id="<?php echo esc_attr( (string) (int) ( $shapelms_question['id'] ?? 0 ) ); ?>">
	<h3><?php echo esc_html( ( $shapelms_index + 1 ) . '. ' . (string) ( $shapelms_question['title'] ?? '' ) ); ?></h3>

	<p class="shapelms-muted">
		<?php
		/* translators: %s: the student's answer */
		$shapelms_parts = explode( '%s', __( 'Your answer: %s', 'shapelms' ), 2 );
		echo esc_html( $shapelms_parts[0] );
		shapelms_quiz_answer( $shapelms_question, $shapelms_question['answer'] ?? null );
		echo esc_html( $shapelms_parts[1] ?? '' );
		?>
	</p>

	<?php if ( ! empty( $shapelms_question['correct'] ) ) : ?>
		<p>
			<?php
			/* translators: %s: the correct answer */
			$shapelms_parts = explode( '%s', __( 'Correct answer: %s', 'shapelms' ), 2 );
			echo esc_html( $shapelms_parts[0] );
			shapelms_quiz_answer( $shapelms_question, $shapelms_question['correct'] );
			echo esc_html( $shapelms_parts[1] ?? '' );
			?>
		</p>
	<?php endif; ?>

	<p class="shapelms-review__points">
		<?php
		if ( 'pending' === $shapelms_state ) {
			esc_html_e( 'Waiting for review', 'shapelms' );
		} else {
			echo esc_html( sprintf( /* translators: 1: points earned, 2: maximum points */ __( '%1$s / %2$s points', 'shapelms' ), shapelms_quiz_number( $shapelms_question['points'] ?? 0 ), shapelms_quiz_number( $shapelms_question['max_points'] ?? 0 ) ) );
		}
		?>
	</p>

	<?php if ( ! empty( $shapelms_question['feedback'] ) ) : ?>
		<div class="shapelms-review__feedback"><strong><?php esc_html_e( 'Feedback: ', 'shapelms' ); ?></strong><span><?php echo esc_html( (string) $shapelms_question['feedback'] ); ?></span></div>
	<?php endif; ?>

	<?php if ( ! empty( $shapelms_question['explanation'] ) ) : ?>
		<div class="shapelms-review__explanation shapelms-prose"><?php echo wp_kses_post( (string) $shapelms_question['explanation'] ); ?></div>
	<?php endif; ?>
</div>
