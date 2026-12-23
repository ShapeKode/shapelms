<?php
/**
 * Quiz player: the student's previous attempts, under the quiz intro.
 *
 * Keep data-shapelms-quiz-review="{attempt id}" on the Review buttons: the player script opens
 * that attempt's result when one is clicked.
 *
 * Override: theme/shapelms/quiz/history.php
 *
 * @var array $args { rows: finished attempts (id, attempt_number, percentage, status, passed, finished_at) }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_rows = isset( $args['rows'] ) ? (array) $args['rows'] : array();

if ( ! $shapelms_rows ) {
	return;
}
?>
<h3><?php esc_html_e( 'Previous attempts', 'shapelms' ); ?></h3>
<table class="shapelms-table">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Attempt', 'shapelms' ); ?></th>
			<th><?php esc_html_e( 'Score', 'shapelms' ); ?></th>
			<th><?php esc_html_e( 'Result', 'shapelms' ); ?></th>
			<th><?php esc_html_e( 'Date', 'shapelms' ); ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $shapelms_rows as $shapelms_row ) : ?>
			<?php
			$shapelms_row     = (array) $shapelms_row;
			$shapelms_pending = 'pending_review' === ( $shapelms_row['status'] ?? '' );
			$shapelms_passed  = ! empty( $shapelms_row['passed'] );
			$shapelms_time    = ! empty( $shapelms_row['finished_at'] ) ? strtotime( $shapelms_row['finished_at'] . ' UTC' ) : false;
			?>
			<tr>
				<td><?php echo esc_html( '#' . (int) ( $shapelms_row['attempt_number'] ?? 0 ) ); ?></td>
				<td><?php echo esc_html( sprintf( /* translators: %d: percent */ __( '%d%%', 'shapelms' ), (int) ( $shapelms_row['percentage'] ?? 0 ) ) ); ?></td>
				<td>
					<?php if ( $shapelms_pending ) : ?>
						<span class="shapelms-tag"><?php esc_html_e( 'Waiting for review', 'shapelms' ); ?></span>
					<?php else : ?>
						<span class="shapelms-tag <?php echo esc_attr( $shapelms_passed ? 'shapelms-tag--success' : 'shapelms-tag--danger' ); ?>"><?php echo $shapelms_passed ? esc_html__( 'Passed', 'shapelms' ) : esc_html__( 'Failed', 'shapelms' ); ?></span>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $shapelms_time ? (string) wp_date( (string) get_option( 'date_format' ), $shapelms_time ) : '' ); ?></td>
				<td><button type="button" class="shapelms-link" data-shapelms-quiz-review="<?php echo esc_attr( (string) (int) ( $shapelms_row['id'] ?? 0 ) ); ?>"><?php esc_html_e( 'Review', 'shapelms' ); ?></button></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
