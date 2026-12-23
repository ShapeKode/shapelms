<?php
/**
 * Dashboard: instructor students, with summary, status tabs, search, course, date and sorting.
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

$shapelms_ids  = \ShapeLMS\Services\InstructorService::course_ids( (int) $args['user']->ID );
$shapelms_base = Dashboard::url( 'instructor-students' );
$shapelms_per  = 25;

$shapelms_filters = Dashboard::list_filters(
	array(
		'status'    => array( '', 'active', 'completed', 'cancelled' ),
		'q'         => 'text',
		'course_id' => 'int',
		'from'      => 'date',
		'to'        => 'date',
		'sort'      => array( 'newest', 'oldest', 'activity', 'progress_desc', 'progress_asc', 'name' ),
	)
);

// A course the user does not teach could only match nothing.
if ( ! in_array( $shapelms_filters['course_id'], $shapelms_ids, true ) ) {
	$shapelms_filters['course_id'] = 0;
}

$shapelms_repo  = shapelms()->get( \ShapeLMS\Database\EnrollmentRepository::class );
$shapelms_sorts = array(
	'newest'        => array( 'started_at', 'DESC' ),
	'oldest'        => array( 'started_at', 'ASC' ),
	'activity'      => array( 'activity', 'DESC' ),
	'progress_desc' => array( 'progress', 'DESC' ),
	'progress_asc'  => array( 'progress', 'ASC' ),
	'name'          => array( 'name', 'ASC' ),
);
$shapelms_query = array(
	'course_ids' => $shapelms_filters['course_id'] ? array( $shapelms_filters['course_id'] ) : $shapelms_ids,
	'search'     => $shapelms_filters['q'],
	'from'       => $shapelms_filters['from'],
	'to'         => $shapelms_filters['to'],
);

$shapelms_statuses = array(
	''          => 'active,completed',
	'active'    => 'active',
	'completed' => 'completed',
	'cancelled' => 'cancelled',
);
$shapelms_counts   = array();
$shapelms_list     = array(
	'items' => array(),
	'total' => 0,
);
$shapelms_summary  = $shapelms_repo->summary( $shapelms_query['course_ids'] );

if ( $shapelms_ids ) {
	// One query for every status tab.
	$shapelms_by_status = $shapelms_repo->status_counts( $shapelms_query );
	foreach ( $shapelms_statuses as $shapelms_key => $shapelms_status ) {
		$shapelms_counts[ $shapelms_key ] = 0;
		foreach ( explode( ',', $shapelms_status ) as $shapelms_one ) {
			$shapelms_counts[ $shapelms_key ] += isset( $shapelms_by_status[ $shapelms_one ] ) ? (int) $shapelms_by_status[ $shapelms_one ] : 0;
		}
	}

	$shapelms_args = array_merge(
		$shapelms_query,
		array(
			'status'   => $shapelms_statuses[ $shapelms_filters['status'] ],
			'orderby'  => $shapelms_sorts[ $shapelms_filters['sort'] ][0],
			'order'    => $shapelms_sorts[ $shapelms_filters['sort'] ][1],
			'per_page' => $shapelms_per,
		)
	);

	$shapelms_pages            = max( 1, (int) ceil( $shapelms_counts[ $shapelms_filters['status'] ] / $shapelms_per ) );
	$shapelms_filters['paged'] = min( $shapelms_filters['paged'], $shapelms_pages );
	$shapelms_list             = $shapelms_repo->paginate( array_merge( $shapelms_args, array( 'page' => $shapelms_filters['paged'] ) ) );
}

$shapelms_courses = array();
foreach ( $shapelms_ids as $shapelms_id ) {
	$shapelms_courses[ $shapelms_id ] = get_the_title( $shapelms_id );
}
asort( $shapelms_courses, SORT_NATURAL | SORT_FLAG_CASE );

$shapelms_keep = Dashboard::list_keep( $shapelms_filters, array( 'sort' => 'newest' ) );
$shapelms_date = (string) get_option( 'date_format' );
?>
<h2><?php esc_html_e( 'Students', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_summary['enrollments'] && ! $shapelms_keep && empty( $shapelms_counts['cancelled'] ) ) : ?>
	<div class="shapelms-empty"><p><?php esc_html_e( 'No students yet. They will show up here as soon as someone enrolls in one of your courses.', 'shapelms' ); ?></p></div>
	<?php
	return;
endif;

shapelms_get_template(
	'dashboard/parts/list-filters.php',
	array(
		'base'     => $shapelms_base,
		'values'   => $shapelms_filters,
		'defaults' => array( 'sort' => 'newest' ),
		'stats'    => array(
			array( __( 'Students', 'shapelms' ), number_format_i18n( $shapelms_summary['students'] ) ),
			array( __( 'Enrollments', 'shapelms' ), number_format_i18n( $shapelms_summary['enrollments'] ) ),
			/* translators: %s: percentage */
			array( __( 'Completion rate', 'shapelms' ), $shapelms_summary['enrollments'] ? sprintf( __( '%s%%', 'shapelms' ), number_format_i18n( 100 * $shapelms_summary['completed'] / $shapelms_summary['enrollments'], 1 ) ) : '–' ),
			/* translators: %s: percentage */
			array( __( 'Average progress', 'shapelms' ), null === $shapelms_summary['average'] ? '–' : sprintf( __( '%s%%', 'shapelms' ), number_format_i18n( $shapelms_summary['average'], 1 ) ) ),
		),
		'segments' => array(
			'param'      => 'status',
			'label'      => __( 'Filter students by progress', 'shapelms' ),
			'hide_empty' => true,
			'items'      => array(
				''          => array( __( 'All', 'shapelms' ), $shapelms_counts[''] ?? 0 ),
				'active'    => array( __( 'In progress', 'shapelms' ), $shapelms_counts['active'] ?? 0 ),
				'completed' => array( __( 'Completed', 'shapelms' ), $shapelms_counts['completed'] ?? 0 ),
				'cancelled' => array( __( 'Cancelled', 'shapelms' ), $shapelms_counts['cancelled'] ?? 0 ),
			),
		),
		'search'   => array(
			'label'       => __( 'Search students', 'shapelms' ),
			'placeholder' => __( 'Name, username or email…', 'shapelms' ),
		),
		'selects'  => array(
			array(
				'param'   => 'course_id',
				'label'   => __( 'Course', 'shapelms' ),
				'all'     => __( 'All courses', 'shapelms' ),
				'options' => $shapelms_courses,
			),
		),
		'dates'    => true,
		'sort'     => array(
			'newest'        => __( 'Newest enrollments', 'shapelms' ),
			'oldest'        => __( 'Oldest enrollments', 'shapelms' ),
			'activity'      => __( 'Recently active', 'shapelms' ),
			'progress_desc' => __( 'Most progress', 'shapelms' ),
			'progress_asc'  => __( 'Least progress', 'shapelms' ),
			'name'          => __( 'Name (A–Z)', 'shapelms' ),
		),
	)
);
?>

<?php if ( $shapelms_list['items'] ) : ?>
	<div class="shapelms-table-wrap">
		<table class="shapelms-table shapelms-attempts-table shapelms-students-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Student', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Course', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Progress', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Enrolled', 'shapelms' ); ?></th>
					<th scope="col" class="shapelms-hide-sm"><?php esc_html_e( 'Last active', 'shapelms' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $shapelms_list['items'] as $shapelms_row ) : ?>
					<?php
					$shapelms_done     = 'completed' === $shapelms_row->status;
					$shapelms_percent  = $shapelms_done ? 100 : (int) $shapelms_row->progress;
					$shapelms_activity = $shapelms_row->last_activity_at ? (int) strtotime( $shapelms_row->last_activity_at . ' UTC' ) : 0;
					?>
					<tr class="shapelms-attempt<?php echo $shapelms_done ? ' is-passed' : ''; ?>">
						<td>
							<span class="shapelms-attempt__person">
								<img class="shapelms-attempt__avatar" src="<?php echo esc_url( get_avatar_url( (int) $shapelms_row->user_id, array( 'size' => 64 ) ) ); ?>" alt="" width="32" height="32" loading="lazy">
								<span>
									<strong><?php echo esc_html( $shapelms_row->display_name ); ?></strong>
									<small class="shapelms-muted"><?php echo esc_html( $shapelms_row->user_email ); ?></small>
								</span>
							</span>
						</td>
						<td><a href="<?php echo esc_url( (string) get_permalink( (int) $shapelms_row->course_id ) ); ?>"><?php echo esc_html( get_the_title( (int) $shapelms_row->course_id ) ); ?></a></td>
						<td>
							<?php if ( $shapelms_done ) : ?>
								<span class="shapelms-tag shapelms-tag--success"><?php esc_html_e( 'Completed', 'shapelms' ); ?></span>
							<?php elseif ( 'cancelled' === $shapelms_row->status ) : ?>
								<span class="shapelms-tag shapelms-tag--muted"><?php esc_html_e( 'Cancelled', 'shapelms' ); ?></span>
							<?php else : ?>
								<span class="shapelms-attempt__score"><?php echo esc_html( $shapelms_percent . '%' ); ?></span>
								<span class="shapelms-progress shapelms-students-table__progress" aria-hidden="true"><span class="shapelms-progress__bar" data-percent="<?php echo esc_attr( (string) $shapelms_percent ); ?>"></span></span>
							<?php endif; ?>
						</td>
						<td class="shapelms-attempt__date"><?php echo esc_html( (string) wp_date( $shapelms_date, (int) strtotime( $shapelms_row->started_at . ' UTC' ) ) ); ?></td>
						<td class="shapelms-attempt__date shapelms-hide-sm">
							<?php if ( $shapelms_activity ) : ?>
								<time datetime="<?php echo esc_attr( gmdate( 'c', $shapelms_activity ) ); ?>" title="<?php echo esc_attr( (string) wp_date( $shapelms_date, $shapelms_activity ) ); ?>">
									<?php echo esc_html( sprintf( /* translators: %s: time span, e.g. "3 days" */ __( '%s ago', 'shapelms' ), human_time_diff( $shapelms_activity ) ) ); ?>
								</time>
							<?php else : ?>
								<span class="shapelms-muted">&mdash;</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_list['total'], $shapelms_per, $shapelms_filters['paged'] ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No students match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
