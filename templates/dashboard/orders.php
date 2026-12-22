<?php
/**
 * Dashboard: purchases, with status tabs, search, date range and sorting.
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

$shapelms_service = shapelms()->get( \ShapeLMS\Services\OrderService::class );
$shapelms_repo    = shapelms()->get( \ShapeLMS\Database\OrderRepository::class );
$shapelms_base    = Dashboard::url( 'orders' );
$shapelms_per     = 15;

// A learner has few orders, so they are read once and filtered here (at most 500).
$shapelms_rows = array();
for ( $shapelms_p = 1; $shapelms_p <= 5; $shapelms_p++ ) {
	$shapelms_batch = $shapelms_repo->paginate(
		array(
			'user_id'  => (int) $args['user']->ID,
			'per_page' => 100,
			'page'     => $shapelms_p,
		)
	);
	$shapelms_rows  = array_merge( $shapelms_rows, $shapelms_batch['items'] );
	if ( count( $shapelms_batch['items'] ) < 100 ) {
		break;
	}
}

$shapelms_labels = array(
	'pending'   => __( 'Pending', 'shapelms' ),
	'on-hold'   => __( 'Waiting for payment', 'shapelms' ),
	'completed' => __( 'Paid', 'shapelms' ),
	'refunded'  => __( 'Refunded', 'shapelms' ),
	'cancelled' => __( 'Cancelled', 'shapelms' ),
	'failed'    => __( 'Failed', 'shapelms' ),
);
$shapelms_tones  = array(
	'completed' => 'success',
	'on-hold'   => 'warning',
	'pending'   => 'warning',
	'failed'    => 'danger',
	'refunded'  => 'muted',
	'cancelled' => 'muted',
);

// Tabs group the statuses the way a learner thinks about them.
$shapelms_groups = array(
	'paid'     => array( 'completed' ),
	'unpaid'   => array( 'pending', 'on-hold', 'failed' ),
	'refunded' => array( 'refunded', 'cancelled' ),
);

$shapelms_filters = Dashboard::list_filters(
	array(
		'status' => array( '', 'paid', 'unpaid', 'refunded' ),
		'q'      => 'text',
		'from'   => 'date',
		'to'     => 'date',
		'sort'   => array( 'newest', 'oldest', 'total_desc', 'total_asc' ),
	)
);

$shapelms_orders = array();
$shapelms_counts = array_fill_keys( array( '', 'paid', 'unpaid', 'refunded' ), 0 );
$shapelms_spent  = 0.0;

foreach ( $shapelms_rows as $shapelms_row ) {
	$shapelms_order = $shapelms_service->to_array( $shapelms_row );
	$shapelms_group = '';
	foreach ( $shapelms_groups as $shapelms_key => $shapelms_statuses ) {
		if ( in_array( $shapelms_order['status'], $shapelms_statuses, true ) ) {
			$shapelms_group = $shapelms_key;
		}
	}

	++$shapelms_counts[''];
	if ( '' !== $shapelms_group ) {
		++$shapelms_counts[ $shapelms_group ];
	}
	if ( 'completed' === $shapelms_order['status'] ) {
		$shapelms_spent += $shapelms_order['total'] - $shapelms_order['refunded'];
	}

	if ( '' !== $shapelms_filters['status'] && $shapelms_group !== $shapelms_filters['status'] ) {
		continue;
	}
	if ( ! Dashboard::in_range( $shapelms_order['created_at'], $shapelms_filters['from'], $shapelms_filters['to'] ) ) {
		continue;
	}
	$shapelms_number = ltrim( $shapelms_filters['q'], '#' );
	if ( '' !== $shapelms_filters['q'] && ! ( ctype_digit( $shapelms_number ) && (string) $shapelms_order['id'] === $shapelms_number ) && ! Dashboard::matches( $shapelms_filters['q'], implode( ' ', wp_list_pluck( $shapelms_order['items'], 'title' ) ) ) ) {
		continue;
	}

	$shapelms_orders[] = array(
		'row'   => $shapelms_row,
		'order' => $shapelms_order,
	);
}

if ( 'oldest' === $shapelms_filters['sort'] ) {
	$shapelms_orders = array_reverse( $shapelms_orders );
} elseif ( 'newest' !== $shapelms_filters['sort'] ) {
	$shapelms_dir = 'total_desc' === $shapelms_filters['sort'] ? -1 : 1;
	usort(
		$shapelms_orders,
		static function ( $a, $b ) use ( $shapelms_dir ) {
			return $shapelms_dir * ( $a['order']['total'] <=> $b['order']['total'] );
		}
	);
}

$shapelms_total  = count( $shapelms_orders );
$shapelms_page   = $shapelms_filters['paged'];
$shapelms_orders = Dashboard::list_page( $shapelms_orders, $shapelms_page, $shapelms_per );
$shapelms_keep   = Dashboard::list_keep( $shapelms_filters, array( 'sort' => 'newest' ) );
?>
<h2><?php esc_html_e( 'Purchases', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_rows ) : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No purchases yet.', 'shapelms' ); ?></p>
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
		'defaults' => array( 'sort' => 'newest' ),
		'stats'    => array(
			array( __( 'Orders', 'shapelms' ), number_format_i18n( $shapelms_counts[''] ) ),
			array( __( 'Total spent', 'shapelms' ), wp_strip_all_tags( html_entity_decode( shapelms_format_price( $shapelms_spent ), ENT_QUOTES, get_bloginfo( 'charset' ) ) ) ),
			array( __( 'Waiting for payment', 'shapelms' ), number_format_i18n( $shapelms_counts['unpaid'] ) ),
		),
		'segments' => array(
			'param'      => 'status',
			'label'      => __( 'Filter purchases by status', 'shapelms' ),
			'hide_empty' => true,
			'items'      => array(
				''         => array( __( 'All', 'shapelms' ), $shapelms_counts[''] ),
				'paid'     => array( __( 'Paid', 'shapelms' ), $shapelms_counts['paid'] ),
				'unpaid'   => array( __( 'Not paid', 'shapelms' ), $shapelms_counts['unpaid'] ),
				'refunded' => array( __( 'Refunded or cancelled', 'shapelms' ), $shapelms_counts['refunded'] ),
			),
		),
		'search'   => array(
			'label'       => __( 'Search purchases', 'shapelms' ),
			'placeholder' => __( 'Order number or course…', 'shapelms' ),
		),
		'dates'    => true,
		'sort'     => array(
			'newest'     => __( 'Newest first', 'shapelms' ),
			'oldest'     => __( 'Oldest first', 'shapelms' ),
			'total_desc' => __( 'Highest total', 'shapelms' ),
			'total_asc'  => __( 'Lowest total', 'shapelms' ),
		),
	)
);
?>

<?php if ( $shapelms_orders ) : ?>
	<div class="shapelms-table-wrap">
		<table class="shapelms-table shapelms-orders-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Order', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Courses', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Total', 'shapelms' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'shapelms' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shapelms' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $shapelms_orders as $shapelms_entry ) : ?>
					<?php
					$shapelms_order  = $shapelms_entry['order'];
					$shapelms_status = $shapelms_order['status'];
					$shapelms_tone   = isset( $shapelms_tones[ $shapelms_status ] ) ? $shapelms_tones[ $shapelms_status ] : 'muted';
					?>
					<tr>
						<td>
							<strong>#<?php echo esc_html( (string) $shapelms_order['id'] ); ?></strong>
							<small class="shapelms-muted"><?php echo esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $shapelms_order['created_at'] . ' UTC' ) ) ); ?></small>
						</td>
						<td class="shapelms-orders-table__courses">
							<?php foreach ( $shapelms_order['items'] as $shapelms_line ) : ?>
								<a href="<?php echo esc_url( $shapelms_line['url'] ); ?>"><?php echo esc_html( $shapelms_line['title'] ); ?></a>
							<?php endforeach; ?>
						</td>
						<td class="shapelms-orders-table__total">
							<?php echo esc_html( wp_strip_all_tags( html_entity_decode( $shapelms_order['total_html'], ENT_QUOTES, get_bloginfo( 'charset' ) ) ) ); ?>
							<?php if ( $shapelms_order['refunded'] > 0 && 'completed' === $shapelms_status ) : ?>
								<small class="shapelms-muted"><?php echo esc_html( sprintf( /* translators: %s: refunded amount */ __( '%s refunded', 'shapelms' ), wp_strip_all_tags( html_entity_decode( $shapelms_order['refunded_html'], ENT_QUOTES, get_bloginfo( 'charset' ) ) ) ) ); ?></small>
							<?php endif; ?>
						</td>
						<td><span class="shapelms-tag shapelms-tag--<?php echo esc_attr( $shapelms_tone ); ?>"><?php echo esc_html( isset( $shapelms_labels[ $shapelms_status ] ) ? $shapelms_labels[ $shapelms_status ] : $shapelms_status ); ?></span></td>
						<td class="shapelms-attempt__actions">
							<?php if ( in_array( $shapelms_status, array( 'pending', 'failed' ), true ) ) : ?>
								<a class="shapelms-btn shapelms-btn--primary shapelms-btn--sm" href="<?php echo esc_url( add_query_arg( 'course', implode( ',', wp_list_pluck( $shapelms_order['items'], 'course_id' ) ), \ShapeLMS\Core\Pages::get_url( 'checkout' ) ) ); ?>"><?php esc_html_e( 'Pay now', 'shapelms' ); ?></a>
							<?php else : ?>
								<a class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm" href="<?php echo esc_url( \ShapeLMS\Modules\Checkout\Module::order_url( $shapelms_entry['row'] ) ); ?>"><?php esc_html_e( 'View', 'shapelms' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_total, $shapelms_per, $shapelms_page ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No purchases match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
