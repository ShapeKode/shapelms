<?php
/**
 * Dashboard: one row of a quiz attempts table.
 *
 * @var array $args {
 *     @type object $row     Attempt row from AttemptRepository::dashboard_list().
 *     @type bool   $people  Show the student column (instructor view).
 *     @type string $review  Review URL; empty sends the learner to their result on the quiz page.
 *     @type string $label   Review link text.
 * }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_row     = $args['row'];
$shapelms_people  = ! empty( $args['people'] );
$shapelms_pending = 'pending_review' === $shapelms_row->status;
$shapelms_quiz    = '' !== (string) $shapelms_row->quiz_title ? (string) $shapelms_row->quiz_title : __( '(deleted quiz)', 'shapelms' );
$shapelms_time    = \ShapeLMS\Frontend\Dashboard::attempt_duration( $shapelms_row );
$shapelms_review  = ! empty( $args['review'] ) ? (string) $args['review'] : '';

if ( '' === $shapelms_review && ! $shapelms_people ) {
	$shapelms_link   = get_permalink( (int) $shapelms_row->quiz_id );
	$shapelms_review = $shapelms_link ? add_query_arg( 'shapelms_review', (int) $shapelms_row->id, $shapelms_link ) : '';
}

if ( $shapelms_pending ) {
	$shapelms_tag = array( 'shapelms-tag--warning', __( 'Waiting for review', 'shapelms' ) );
} elseif ( $shapelms_row->passed ) {
	$shapelms_tag = array( 'shapelms-tag--success', __( 'Passed', 'shapelms' ) );
} else {
	$shapelms_tag = array( 'shapelms-tag--danger', __( 'Failed', 'shapelms' ) );
}

if ( 'expired' === $shapelms_row->status ) {
	$shapelms_tag[1] .= ' · ' . __( 'time ran out', 'shapelms' );
}

$shapelms_percent = max( 0, min( 100, (float) $shapelms_row->percentage ) );
?>
<tr class="shapelms-attempt is-<?php echo esc_attr( $shapelms_pending ? 'pending' : ( $shapelms_row->passed ? 'passed' : 'failed' ) ); ?>">
	<?php if ( $shapelms_people ) : ?>
		<td class="shapelms-attempt__student" data-label="<?php esc_attr_e( 'Student', 'shapelms' ); ?>">
			<?php if ( $shapelms_row->display_name ) : ?>
				<div class="shapelms-attempt__person">
					<img src="<?php echo esc_url( get_avatar_url( (int) $shapelms_row->user_id, array( 'size' => 64 ) ) ); ?>" alt="" width="32" height="32" class="shapelms-attempt__avatar" loading="lazy">
					<span>
						<strong title="<?php echo esc_attr( $shapelms_row->user_email ); ?>"><?php echo esc_html( $shapelms_row->display_name ); ?></strong>
					</span>
				</div>
			<?php else : ?>
				<span class="shapelms-muted"><?php esc_html_e( 'Deleted user', 'shapelms' ); ?></span>
			<?php endif; ?>
		</td>
	<?php endif; ?>
	<td class="shapelms-attempt__quiz" data-label="<?php esc_attr_e( 'Quiz', 'shapelms' ); ?>">
		<strong><?php echo esc_html( $shapelms_quiz ); ?></strong>
		<small class="shapelms-muted">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: course title, 2: attempt number */
					__( '%1$s · Attempt %2$d', 'shapelms' ),
					get_the_title( (int) $shapelms_row->course_id ),
					(int) $shapelms_row->attempt_number
				)
			);
			?>
		</small>
	</td>
	<td class="shapelms-attempt__result" data-label="<?php esc_attr_e( 'Result', 'shapelms' ); ?>">
		<span class="shapelms-tag <?php echo esc_attr( $shapelms_tag[0] ); ?>"><?php echo esc_html( $shapelms_tag[1] ); ?></span>
		<?php if ( ! $shapelms_pending ) : ?>
			<span class="shapelms-attempt__score" title="<?php echo esc_attr( sprintf( /* translators: 1: points, 2: maximum points */ __( '%1$s / %2$s points', 'shapelms' ), number_format_i18n( (float) $shapelms_row->score, 1 ), number_format_i18n( (float) $shapelms_row->max_score, 1 ) ) ); ?>">
				<strong><?php echo esc_html( sprintf( /* translators: %s: percentage */ __( '%s%%', 'shapelms' ), number_format_i18n( (float) $shapelms_row->percentage, 1 ) ) ); ?></strong>
				<span class="shapelms-attempt__bar" aria-hidden="true"><span style="width: <?php echo esc_attr( (string) $shapelms_percent ); ?>%"></span></span>
			</span>
		<?php endif; ?>
	</td>
	<td class="shapelms-attempt__date" data-label="<?php esc_attr_e( 'Date', 'shapelms' ); ?>">
		<?php if ( $shapelms_row->finished_at ) : ?>
			<?php $shapelms_ts = strtotime( $shapelms_row->finished_at . ' UTC' ); ?>
			<time datetime="<?php echo esc_attr( gmdate( 'c', $shapelms_ts ) ); ?>"<?php echo '' !== $shapelms_time ? ' title="' . esc_attr( sprintf( /* translators: %s: time taken, such as "12 mins" */ __( 'Took %s', 'shapelms' ), $shapelms_time ) ) . '"' : ''; ?>><?php echo esc_html( wp_date( /* translators: compact date format of the attempts table, see https://www.php.net/manual/datetime.format.php */ __( 'M j, Y', 'shapelms' ), $shapelms_ts ) ); ?></time>
			<small class="shapelms-muted"><?php echo esc_html( wp_date( get_option( 'time_format' ), $shapelms_ts ) ); ?></small>
		<?php endif; ?>
	</td>
	<td class="shapelms-attempt__actions">
		<?php if ( '' !== $shapelms_review ) : ?>
			<a class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm" href="<?php echo esc_url( $shapelms_review ); ?>"><?php echo esc_html( ! empty( $args['label'] ) ? (string) $args['label'] : __( 'Review', 'shapelms' ) ); ?></a>
		<?php endif; ?>
	</td>
</tr>
