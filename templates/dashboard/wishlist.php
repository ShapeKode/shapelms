<?php
/**
 * Dashboard: wishlist, with search and sorting once the list grows.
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

$shapelms_ids = array_values(
	array_filter(
		\ShapeLMS\Modules\Wishlist\Module::ids( (int) $args['user']->ID ),
		static function ( $id ) {
			return 'publish' === get_post_status( $id );
		}
	)
);
shapelms()->get( \ShapeLMS\Services\CourseService::class )->prime_cards( $shapelms_ids );

$shapelms_base    = Dashboard::url( 'wishlist' );
$shapelms_per     = 12;
$shapelms_filters = Dashboard::list_filters(
	array(
		'q'    => 'text',
		'sort' => array( 'newest', 'oldest', 'title' ),
	)
);

$shapelms_list = array_filter(
	$shapelms_ids,
	static function ( $id ) use ( $shapelms_filters ) {
		return Dashboard::matches( $shapelms_filters['q'], get_the_title( $id ), get_the_excerpt( $id ) );
	}
);

// The wishlist keeps the order courses were saved in, oldest first.
if ( 'newest' === $shapelms_filters['sort'] ) {
	$shapelms_list = array_reverse( $shapelms_list );
} elseif ( 'title' === $shapelms_filters['sort'] ) {
	usort(
		$shapelms_list,
		static function ( $a, $b ) {
			return strnatcasecmp( get_the_title( $a ), get_the_title( $b ) );
		}
	);
}

$shapelms_total = count( $shapelms_list );
$shapelms_page  = $shapelms_filters['paged'];
$shapelms_list  = Dashboard::list_page( $shapelms_list, $shapelms_page, $shapelms_per );
$shapelms_keep  = Dashboard::list_keep( $shapelms_filters, array( 'sort' => 'newest' ) );
?>
<h2><?php esc_html_e( 'Wishlist', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_ids ) : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'Your wishlist is empty. Save courses you like to find them here later.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( (string) get_post_type_archive_link( \ShapeLMS\Content\PostTypes::COURSE ) ); ?>"><?php esc_html_e( 'Browse courses', 'shapelms' ); ?></a>
	</div>
	<?php
	return;
endif;

if ( count( $shapelms_ids ) > 4 || $shapelms_keep ) {
	shapelms_get_template(
		'dashboard/parts/list-filters.php',
		array(
			'base'     => $shapelms_base,
			'values'   => $shapelms_filters,
			'defaults' => array( 'sort' => 'newest' ),
			'search'   => array(
				'label'       => __( 'Search wishlist', 'shapelms' ),
				'placeholder' => __( 'Search saved courses…', 'shapelms' ),
			),
			'sort'     => array(
				'newest' => __( 'Recently saved', 'shapelms' ),
				'oldest' => __( 'First saved', 'shapelms' ),
				'title'  => __( 'Title (A–Z)', 'shapelms' ),
			),
		)
	);
}
?>

<?php if ( $shapelms_list ) : ?>
	<div class="shapelms-grid shapelms-grid--2">
		<?php foreach ( $shapelms_list as $shapelms_id ) : ?>
			<?php shapelms_get_template( 'parts/course-card.php', array( 'course_id' => $shapelms_id ) ); ?>
		<?php endforeach; ?>
	</div>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_total, $shapelms_per, $shapelms_page ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No saved courses match your search.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
