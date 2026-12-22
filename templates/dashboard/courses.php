<?php
/**
 * Dashboard: my learning, with progress tabs, search and sorting.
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

$shapelms_user_id  = (int) $args['user']->ID;
$shapelms_all      = shapelms()->get( \ShapeLMS\Services\EnrollmentService::class )->for_user( $shapelms_user_id, 'all' );
$shapelms_progress = shapelms()->get( \ShapeLMS\Services\ProgressService::class );
$shapelms_base     = Dashboard::url( 'courses' );
$shapelms_per      = 10;

// 'all' and 'active' are the values older links used.
$shapelms_filters = Dashboard::list_filters(
	array(
		'status' => array( '', 'all', 'active', 'not-started', 'completed' ),
		'q'      => 'text',
		'sort'   => array( 'recent', 'enrolled', 'title', 'progress_desc', 'progress_asc' ),
	)
);
if ( 'all' === $shapelms_filters['status'] ) {
	$shapelms_filters['status'] = '';
}

$shapelms_state = static function ( $item ) {
	if ( 'completed' === $item['enrollment']['status'] ) {
		return 'completed';
	}

	return (int) $item['enrollment']['progress'] > 0 ? 'active' : 'not-started';
};

$shapelms_counts = array(
	''            => count( $shapelms_all ),
	'active'      => 0,
	'not-started' => 0,
	'completed'   => 0,
);
foreach ( $shapelms_all as $shapelms_item ) {
	++$shapelms_counts[ $shapelms_state( $shapelms_item ) ];
}

$shapelms_items = array_filter(
	$shapelms_all,
	static function ( $item ) use ( $shapelms_filters, $shapelms_state ) {
		if ( '' !== $shapelms_filters['status'] && $shapelms_state( $item ) !== $shapelms_filters['status'] ) {
			return false;
		}

		$teacher = ! empty( $item['course']['instructors'][0]['name'] ) ? $item['course']['instructors'][0]['name'] : '';

		return Dashboard::matches( $shapelms_filters['q'], $item['course']['title'], $teacher );
	}
);

// 'recent' keeps the service order (last activity first).
$shapelms_sorters = array(
	'enrolled'      => static function ( $a, $b ) {
		return strcmp( (string) $b['enrollment']['started_at'], (string) $a['enrollment']['started_at'] );
	},
	'title'         => static function ( $a, $b ) {
		return strnatcasecmp( $a['course']['title'], $b['course']['title'] );
	},
	'progress_desc' => static function ( $a, $b ) {
		return (int) $b['enrollment']['progress'] <=> (int) $a['enrollment']['progress'];
	},
	'progress_asc'  => static function ( $a, $b ) {
		return (int) $a['enrollment']['progress'] <=> (int) $b['enrollment']['progress'];
	},
);
if ( isset( $shapelms_sorters[ $shapelms_filters['sort'] ] ) ) {
	usort( $shapelms_items, $shapelms_sorters[ $shapelms_filters['sort'] ] );
}

$shapelms_total = count( $shapelms_items );
$shapelms_page  = $shapelms_filters['paged'];
$shapelms_items = Dashboard::list_page( $shapelms_items, $shapelms_page, $shapelms_per );
$shapelms_keep  = Dashboard::list_keep( $shapelms_filters, array( 'sort' => 'recent' ) );
?>
<h2><?php esc_html_e( 'My learning', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_all ) : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( "You haven't enrolled in any course yet.", 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( (string) get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE ) ); ?>"><?php esc_html_e( 'Browse courses', 'shapelms' ); ?></a>
	</div>
	<?php
	return;
endif;

shapelms_get_template(
	'dashboard/parts/list-filters.php',
	array(
		'base'     => $shapelms_base,
		'values'   => $shapelms_filters,
		'defaults' => array( 'sort' => 'recent' ),
		'segments' => array(
			'param'      => 'status',
			'label'      => __( 'Filter courses by progress', 'shapelms' ),
			'hide_empty' => true,
			'items'      => array(
				''            => array( __( 'All', 'shapelms' ), $shapelms_counts[''] ),
				'active'      => array( __( 'In progress', 'shapelms' ), $shapelms_counts['active'] ),
				'not-started' => array( __( 'Not started', 'shapelms' ), $shapelms_counts['not-started'] ),
				'completed'   => array( __( 'Completed', 'shapelms' ), $shapelms_counts['completed'] ),
			),
		),
		'search'   => count( $shapelms_all ) > 3 || '' !== $shapelms_filters['q'] ? array(
			'label'       => __( 'Search my courses', 'shapelms' ),
			'placeholder' => __( 'Course or instructor…', 'shapelms' ),
		) : array(),
		'sort'     => count( $shapelms_all ) > 1 ? array(
			'recent'        => __( 'Recently studied', 'shapelms' ),
			'enrolled'      => __( 'Recently enrolled', 'shapelms' ),
			'title'         => __( 'Title (A–Z)', 'shapelms' ),
			'progress_desc' => __( 'Most progress', 'shapelms' ),
			'progress_asc'  => __( 'Least progress', 'shapelms' ),
		) : array(),
	)
);
?>

<?php if ( $shapelms_items ) : ?>
	<?php foreach ( $shapelms_items as $shapelms_item ) : ?>
		<?php
		shapelms_get_template(
			'dashboard/parts/enrolled-card.php',
			array(
				'item'   => $shapelms_item,
				'resume' => $shapelms_progress->resume_item( $shapelms_user_id, (int) $shapelms_item['course']['id'] ),
			)
		);
		?>
	<?php endforeach; ?>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_total, $shapelms_per, $shapelms_page ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No courses match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
