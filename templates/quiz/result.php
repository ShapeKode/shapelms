<?php
/**
 * Quiz player: result of an attempt, with the answer review below it.
 *
 * The server renders it after a submit and when a past attempt is opened. Keep these
 * attributes, the player script uses them:
 * - data-shapelms-quiz-back       button back to the quiz intro
 * - data-shapelms-quiz-next-link  link to the next lesson: the script sets its href and shows it
 *                                 when the course has a next item
 * Each reviewed question comes from quiz/result/review-item.php.
 *
 * Override: theme/shapelms/quiz/result.php
 *
 * @var array $args { result: data from QuizService::result() }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_result   = isset( $args['result'] ) ? (array) $args['result'] : array();
$shapelms_settings = isset( $shapelms_result['settings'] ) ? (array) $shapelms_result['settings'] : array();
$shapelms_grade    = isset( $shapelms_result['grade'] ) ? (array) $shapelms_result['grade'] : array();
$shapelms_pending  = isset( $shapelms_result['status'] ) && 'pending_review' === $shapelms_result['status'];
$shapelms_passed   = ! empty( $shapelms_result['passed'] );
$shapelms_methods  = array(
	'highest' => __( 'your highest grade', 'shapelms' ),
	'average' => __( 'average of your attempts', 'shapelms' ),
	'first'   => __( 'your first attempt', 'shapelms' ),
	'last'    => __( 'your last attempt', 'shapelms' ),
);

/**
 * Fires before a quiz result in the quiz player.
 *
 * @param array $result Result data.
 */
do_action( 'shapelms_quiz_result_before', $shapelms_result );
?>
<?php if ( $shapelms_pending ) : ?>
	<div class="shapelms-result is-pending">
		<div class="shapelms-result__score">…</div>
		<h2><?php esc_html_e( 'Submitted. Waiting for review.', 'shapelms' ); ?></h2>
		<p class="shapelms-muted"><?php esc_html_e( 'Some answers are graded by your instructor. Your final score appears here once they are reviewed.', 'shapelms' ); ?></p>
	</div>
<?php else : ?>
	<div class="shapelms-result <?php echo esc_attr( $shapelms_passed ? 'is-passed' : 'is-failed' ); ?>">
		<div class="shapelms-result__score"><?php echo esc_html( sprintf( /* translators: %d: percent */ __( '%d%%', 'shapelms' ), (int) ( $shapelms_result['percentage'] ?? 0 ) ) ); ?></div>
		<h2><?php echo $shapelms_passed ? esc_html__( 'Congratulations, you passed!', 'shapelms' ) : esc_html__( 'You did not pass this time.', 'shapelms' ); ?></h2>
		<p class="shapelms-muted"><?php echo esc_html( sprintf( /* translators: 1: score, 2: maximum score, 3: pass mark percent */ __( 'Score: %1$s of %2$s points. Pass mark: %3$d%%.', 'shapelms' ), shapelms_quiz_number( $shapelms_result['score'] ?? 0 ), shapelms_quiz_number( $shapelms_result['max_score'] ?? 0 ), (int) ( $shapelms_settings['pass_mark'] ?? 0 ) ) ); ?></p>
	</div>
<?php endif; ?>

<?php if ( ! empty( $shapelms_result['penalty'] ) && $shapelms_result['penalty'] > 0 ) : ?>
	<p class="shapelms-result__note shapelms-muted"><?php echo esc_html( sprintf( /* translators: %s: points */ __( 'Negative marking: %s points were taken off for wrong answers.', 'shapelms' ), shapelms_quiz_number( $shapelms_result['penalty'] ) ) ); ?></p>
<?php endif; ?>

<?php if ( isset( $shapelms_grade['percentage'] ) && null !== $shapelms_grade['percentage'] && ( (int) ( $shapelms_grade['attempts'] ?? 0 ) > 1 || 'highest' !== ( $shapelms_grade['method'] ?? 'highest' ) ) ) : ?>
	<?php $shapelms_method = (string) ( $shapelms_grade['method'] ?? '' ); ?>
	<p class="shapelms-result__note"><?php echo esc_html( sprintf( /* translators: 1: grade percent, 2: how the grade is worked out, 3: passed or not passed */ __( 'Quiz grade: %1$s%% (%2$s), %3$s.', 'shapelms' ), shapelms_quiz_number( $shapelms_grade['percentage'] ), $shapelms_methods[ $shapelms_method ] ?? $shapelms_method, ! empty( $shapelms_grade['passed'] ) ? __( 'passed', 'shapelms' ) : __( 'not passed', 'shapelms' ) ) ); ?></p>
<?php endif; ?>

<?php if ( ! empty( $shapelms_result['questions'] ) ) : ?>
	<div class="shapelms-review">
		<?php
		foreach ( array_values( (array) $shapelms_result['questions'] ) as $shapelms_index => $shapelms_item ) {
			shapelms_get_template(
				'quiz/result/review-item.php',
				array(
					'question' => (array) $shapelms_item,
					'index'    => $shapelms_index,
					'result'   => $shapelms_result,
				)
			);
		}
		?>
	</div>
<?php endif; ?>

<div class="shapelms-result__actions">
	<button type="button" class="shapelms-btn shapelms-btn--secondary" data-shapelms-quiz-back><?php esc_html_e( 'Back to quiz', 'shapelms' ); ?></button>
	<a class="shapelms-btn shapelms-btn--primary" href="#" data-shapelms-quiz-next-link hidden><?php esc_html_e( 'Next lesson', 'shapelms' ); ?></a>
</div>
<?php
/**
 * Fires after a quiz result in the quiz player.
 *
 * @param array $result Result data.
 */
do_action( 'shapelms_quiz_result_after', $shapelms_result );
