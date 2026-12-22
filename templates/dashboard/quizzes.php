<?php
/**
 * Dashboard: the learner's quiz attempts, with result, course, quiz, date and text filters.
 *
 * @var array $args { user }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Frontend\Dashboard;

$shapelms_repo  = shapelms()->get( \ShapeLMS\Database\AttemptRepository::class );
$shapelms_scope = array( 'user_id' => (int) $args['user']->ID );
$shapelms_per   = 20;

$shapelms_filters = Dashboard::attempt_filters();
$shapelms_choices = $shapelms_repo->dashboard_choices( array_merge( $shapelms_scope, array( 'course_id' => $shapelms_filters['course_id'] ) ) );
$shapelms_filters = Dashboard::attempt_filters( $shapelms_choices['quizzes'] );

$shapelms_query = array_merge(
	$shapelms_scope,
	array(
		'course_id' => $shapelms_filters['course_id'],
		'quiz_id'   => $shapelms_filters['quiz_id'],
		'result'    => $shapelms_filters['result'],
		'from'      => $shapelms_filters['from'],
		'to'        => $shapelms_filters['to'],
		'search'    => $shapelms_filters['q'],
		'sort'      => $shapelms_filters['sort'],
		'page'      => $shapelms_filters['page'],
		'per_page'  => $shapelms_per,
	)
);
$shapelms_stats = $shapelms_repo->dashboard_stats( $shapelms_query );
$shapelms_list  = $shapelms_repo->dashboard_list( $shapelms_query );

// A page past the end (an old link after filtering) shows the last page instead of nothing.
if ( ! $shapelms_list['items'] && $shapelms_list['total'] ) {
	$shapelms_filters['page'] = (int) ceil( $shapelms_list['total'] / $shapelms_per );
	$shapelms_query['page']   = $shapelms_filters['page'];
	$shapelms_list            = $shapelms_repo->dashboard_list( $shapelms_query );
}
?>
<h2><?php esc_html_e( 'Quiz attempts', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_choices['courses'] && ! $shapelms_choices['quizzes'] ) : ?>
	<div class="shapelms-empty"><p><?php esc_html_e( 'No quiz attempts yet.', 'shapelms' ); ?></p></div>
	<?php
	return;
endif;

shapelms_get_template(
	'dashboard/parts/attempt-filters.php',
	array(
		'tab'     => 'quizzes',
		'filters' => $shapelms_filters,
		'stats'   => $shapelms_stats,
		'choices' => $shapelms_choices,
		'people'  => false,
	)
);
?>

<?php if ( $shapelms_list['items'] ) : ?>
	<div class="shapelms-table-wrap">
		<table class="shapelms-table shapelms-attempts-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Quiz', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Result', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Date', 'shapelms' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shapelms' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $shapelms_list['items'] as $shapelms_row ) : ?>
					<?php shapelms_get_template( 'dashboard/parts/attempt-row.php', array( 'row' => $shapelms_row ) ); ?>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php echo wp_kses_post( Dashboard::attempt_pagination( 'quizzes', $shapelms_filters, $shapelms_list['total'], $shapelms_per ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No attempts match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( Dashboard::url( 'quizzes' ) ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
