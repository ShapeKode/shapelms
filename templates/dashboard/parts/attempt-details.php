<?php
/**
 * Dashboard (instructor): read-only review of one quiz attempt with every answer.
 *
 * Access is checked by QuizService::result() (the student, a course instructor or a manager).
 *
 * @var array $args { attempt_id, back }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_data = shapelms()->get( \ShapeLMS\Services\QuizService::class )->result( get_current_user_id(), (int) $args['attempt_id'] );
?>
<p class="shapelms-attempt-details__back"><a href="<?php echo esc_url( $args['back'] ); ?>">&larr; <?php esc_html_e( 'All quiz attempts', 'shapelms' ); ?></a></p>
<?php
if ( is_wp_error( $shapelms_data ) || 'in_progress' === $shapelms_data['status'] ) {
	echo '<div class="shapelms-empty"><p>' . esc_html__( 'Attempt not found.', 'shapelms' ) . '</p></div>';
	return;
}

$shapelms_student = get_userdata( (int) $shapelms_data['user_id'] );
$shapelms_pending = 'pending_review' === $shapelms_data['status'];
$shapelms_row     = (object) $shapelms_data;
$shapelms_time    = \ShapeLMS\Frontend\Dashboard::attempt_duration( $shapelms_row );

/**
 * Plain-text form of a stored answer (escape on output).
 *
 * @param array $question Review item from QuizService::result().
 * @param mixed $value    Answer or correct answer.
 * @return string
 */
$shapelms_text = static function ( array $question, $value ) {
	if ( null === $value || '' === $value || array() === $value ) {
		return __( '(no answer)', 'shapelms' );
	}

	$labels = array();
	$data   = (array) $question['data'];
	foreach ( array_merge( (array) ( $data['options'] ?? array() ), (array) ( $data['prompts'] ?? array() ) ) as $shapelms_option ) {
		if ( is_array( $shapelms_option ) && isset( $shapelms_option['id'] ) ) {
			$labels[ (string) $shapelms_option['id'] ] = (string) ( $shapelms_option['text'] ?? '' );
		}
	}

	$label = static function ( $id, $index ) use ( $labels ) {
		$id = is_scalar( $id ) ? (string) $id : '';
		if ( isset( $labels[ $id ] ) ) {
			/* translators: %d: image number */
			return '' !== $labels[ $id ] ? $labels[ $id ] : sprintf( __( 'Image %d', 'shapelms' ), $index + 1 );
		}
		return $id;
	};

	if ( is_array( $value ) && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
		// Matching: prompt id => chosen text.
		$pairs = array();
		$i     = 0;
		foreach ( $value as $prompt => $choice ) {
			$pairs[] = $label( $prompt, $i++ ) . ' → ' . ( is_scalar( $choice ) ? (string) $choice : '' );
		}
		$text = implode( '; ', $pairs );
	} elseif ( is_array( $value ) ) {
		$names = array();
		foreach ( array_values( $value ) as $i => $item ) {
			$names[] = $label( $item, $i );
		}
		$text = implode( 'fill_blank' === $question['type'] ? ' | ' : ', ', $names );
	} else {
		$text = $label( $value, 0 );
	}

	/**
	 * Filters the plain-text form of an answer on the dashboard attempt review.
	 *
	 * @param string $text     Text.
	 * @param mixed  $value    Stored answer or correct answer.
	 * @param array  $question Review item.
	 */
	return (string) apply_filters( 'shapelms_answer_text', $text, $value, $question );
};
?>
<header class="shapelms-attempt-details">
	<div>
		<h2><?php echo esc_html( get_the_title( (int) $shapelms_data['quiz_id'] ) ); ?></h2>
		<p class="shapelms-muted">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: student, 2: course, 3: attempt number */
					__( '%1$s · %2$s · Attempt %3$d', 'shapelms' ),
					$shapelms_student ? $shapelms_student->display_name : __( 'Deleted user', 'shapelms' ),
					get_the_title( (int) $shapelms_data['course_id'] ),
					(int) $shapelms_data['attempt_number']
				)
			);
			?>
		</p>
		<?php if ( $shapelms_data['finished_at'] ) : ?>
			<p class="shapelms-muted">
				<?php
				$shapelms_ts = strtotime( $shapelms_data['finished_at'] . ' UTC' );
				echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $shapelms_ts ) );
				if ( '' !== $shapelms_time ) {
					/* translators: %s: time taken */
					echo esc_html( ' · ' . sprintf( __( 'took %s', 'shapelms' ), $shapelms_time ) );
				}
				?>
			</p>
		<?php endif; ?>
	</div>
	<div class="shapelms-attempt-details__score">
		<?php if ( $shapelms_pending ) : ?>
			<strong>–</strong>
			<span class="shapelms-tag shapelms-tag--warning"><?php esc_html_e( 'Waiting for review', 'shapelms' ); ?></span>
		<?php else : ?>
			<strong><?php echo esc_html( sprintf( /* translators: %s: percentage */ __( '%s%%', 'shapelms' ), number_format_i18n( (float) $shapelms_data['percentage'], 1 ) ) ); ?></strong>
			<span class="shapelms-muted"><?php echo esc_html( sprintf( /* translators: 1: points, 2: maximum, 3: pass mark */ __( '%1$s / %2$s points · pass mark %3$d%%', 'shapelms' ), number_format_i18n( (float) $shapelms_data['score'], 1 ), number_format_i18n( (float) $shapelms_data['max_score'], 1 ), (int) $shapelms_data['settings']['pass_mark'] ) ); ?></span>
			<span class="shapelms-tag <?php echo $shapelms_data['passed'] ? 'shapelms-tag--success' : 'shapelms-tag--danger'; ?>"><?php echo $shapelms_data['passed'] ? esc_html__( 'Passed', 'shapelms' ) : esc_html__( 'Failed', 'shapelms' ); ?></span>
		<?php endif; ?>
	</div>
</header>

<?php if ( ! empty( $shapelms_data['questions'] ) ) : ?>
	<?php
	$shapelms_counts = array(
		'correct'   => 0,
		'incorrect' => 0,
		'pending'   => 0,
	);
	foreach ( $shapelms_data['questions'] as $shapelms_q ) {
		$shapelms_counts[ null === $shapelms_q['is_correct'] ? 'pending' : ( $shapelms_q['is_correct'] ? 'correct' : 'incorrect' ) ] += 1;
	}
	?>
	<p class="shapelms-attempt-details__summary">
		<span class="shapelms-tag shapelms-tag--success"><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d correct', '%d correct', $shapelms_counts['correct'], 'shapelms' ), $shapelms_counts['correct'] ) ); ?></span>
		<span class="shapelms-tag shapelms-tag--danger"><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d wrong', '%d wrong', $shapelms_counts['incorrect'], 'shapelms' ), $shapelms_counts['incorrect'] ) ); ?></span>
		<?php if ( $shapelms_counts['pending'] ) : ?>
			<span class="shapelms-tag shapelms-tag--warning"><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d to review', '%d to review', $shapelms_counts['pending'], 'shapelms' ), $shapelms_counts['pending'] ) ); ?></span>
		<?php endif; ?>
	</p>

	<ol class="shapelms-review shapelms-attempt-details__list">
		<?php foreach ( $shapelms_data['questions'] as $shapelms_q ) : ?>
			<li class="shapelms-review__item is-<?php echo esc_attr( null === $shapelms_q['is_correct'] ? 'pending' : ( $shapelms_q['is_correct'] ? 'correct' : 'incorrect' ) ); ?>">
				<h3><?php echo esc_html( $shapelms_q['title'] ); ?></h3>
				<p class="shapelms-muted"><?php echo esc_html( sprintf( /* translators: %s: answer */ __( 'Student answer: %s', 'shapelms' ), $shapelms_text( $shapelms_q, $shapelms_q['answer'] ) ) ); ?></p>
				<?php if ( array_key_exists( 'correct', $shapelms_q ) && null !== $shapelms_q['correct'] && array() !== $shapelms_q['correct'] && '' !== $shapelms_q['correct'] ) : ?>
					<p><?php echo esc_html( sprintf( /* translators: %s: answer */ __( 'Correct answer: %s', 'shapelms' ), $shapelms_text( $shapelms_q, $shapelms_q['correct'] ) ) ); ?></p>
				<?php endif; ?>
				<p class="shapelms-review__points">
					<?php
					echo null === $shapelms_q['is_correct']
						? esc_html__( 'Waiting for review', 'shapelms' )
						: esc_html( sprintf( /* translators: 1: points, 2: maximum */ __( '%1$s / %2$s points', 'shapelms' ), number_format_i18n( (float) $shapelms_q['points'], 1 ), number_format_i18n( (float) $shapelms_q['max_points'], 1 ) ) );
					?>
				</p>
				<?php if ( ! empty( $shapelms_q['feedback'] ) ) : ?>
					<div class="shapelms-review__feedback"><strong><?php esc_html_e( 'Feedback:', 'shapelms' ); ?></strong> <?php echo esc_html( (string) $shapelms_q['feedback'] ); ?></div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
<?php endif; ?>
