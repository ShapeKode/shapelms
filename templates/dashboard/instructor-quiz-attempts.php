<?php
/**
 * Dashboard (instructor): quiz attempts in the instructor's courses, with filters.
 *
 * Site managers see every course. With ShapeLMS Pro's quiz reviews the Review link opens its
 * grading screen; otherwise it opens a read-only answer review here.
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
use ShapeLMS\Services\InstructorService;

$shapelms_tab     = 'instructor-quiz-attempts';
$shapelms_user_id = (int) $args['user']->ID;
$shapelms_attempt = shapelms_query_int( 'attempt' );

if ( $shapelms_attempt ) {
	shapelms_get_template(
		'dashboard/parts/attempt-details.php',
		array(
			'attempt_id' => $shapelms_attempt,
			'back'       => Dashboard::url( $shapelms_tab ),
		)
	);
	return;
}

$shapelms_repo  = shapelms()->get( \ShapeLMS\Database\AttemptRepository::class );
$shapelms_scope = current_user_can( 'manage_shapelms' )
	? array( 'all' => true )
	: array( 'course_ids' => InstructorService::course_ids( $shapelms_user_id ) );
$shapelms_per   = 20;

$shapelms_filters = Dashboard::attempt_filters();
$shapelms_choices = $shapelms_repo->dashboard_choices( array_merge( $shapelms_scope, array( 'course_id' => $shapelms_filters['course_id'] ) ) );
$shapelms_filters = Dashboard::attempt_filters( $shapelms_choices['quizzes'] );

// A course id typed into the URL that is not one of the instructor's courses matches nothing.
if ( $shapelms_filters['course_id'] && ! in_array( $shapelms_filters['course_id'], $shapelms_choices['courses'], true ) ) {
	$shapelms_filters['course_id'] = 0;
}

$shapelms_query = array_merge(
	$shapelms_scope,
	array(
		'course_id'     => $shapelms_filters['course_id'],
		'quiz_id'       => $shapelms_filters['quiz_id'],
		'result'        => $shapelms_filters['result'],
		'from'          => $shapelms_filters['from'],
		'to'            => $shapelms_filters['to'],
		'search'        => $shapelms_filters['q'],
		'search_people' => true,
		'sort'          => $shapelms_filters['sort'],
		'page'          => $shapelms_filters['page'],
		'per_page'      => $shapelms_per,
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

// ShapeLMS Pro grades attempts in its own Quiz reviews tab.
$shapelms_grading = isset( Dashboard::tabs()['instructor']['quiz-reviews'] );
?>
<h2><?php esc_html_e( 'Quiz attempts', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_choices['courses'] && ! $shapelms_choices['quizzes'] ) : ?>
	<div class="shapelms-empty"><p><?php esc_html_e( 'No student has finished a quiz in your courses yet.', 'shapelms' ); ?></p></div>
	<?php
	return;
endif;

shapelms_get_template(
	'dashboard/parts/attempt-filters.php',
	array(
		'tab'     => $shapelms_tab,
		'filters' => $shapelms_filters,
		'stats'   => $shapelms_stats,
		'choices' => $shapelms_choices,
		'people'  => true,
	)
);
?>

<?php if ( $shapelms_list['items'] ) : ?>
	<div class="shapelms-table-wrap">
		<table class="shapelms-table shapelms-attempts-table has-people">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Student', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Quiz', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Result', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Date', 'shapelms' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shapelms' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $shapelms_list['items'] as $shapelms_row ) : ?>
					<?php
					$shapelms_pending = 'pending_review' === $shapelms_row->status;
					shapelms_get_template(
						'dashboard/parts/attempt-row.php',
						array(
							'row'    => $shapelms_row,
							'people' => true,
							'review' => add_query_arg( 'attempt', (int) $shapelms_row->id, Dashboard::url( $shapelms_grading ? 'quiz-reviews' : $shapelms_tab ) ),
							'label'  => $shapelms_grading && $shapelms_pending ? __( 'Grade', 'shapelms' ) : __( 'Review', 'shapelms' ),
						)
					);
					?>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php echo wp_kses_post( Dashboard::attempt_pagination( $shapelms_tab, $shapelms_filters, $shapelms_list['total'], $shapelms_per ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No attempts match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( Dashboard::url( $shapelms_tab ) ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
