<?php
/**
 * Dashboard: instructor announcements, with a fold-away composer, course filter and search.
 *
 * @var array $args { user }
 *
 * @package ShapeLMS
 * @version 1.0.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Frontend\Dashboard;

$shapelms_user_id = (int) $args['user']->ID;
$shapelms_ids     = \ShapeLMS\Services\InstructorService::course_ids( $shapelms_user_id );
$shapelms_base    = Dashboard::url( 'announcements' );
$shapelms_per     = 10;
$shapelms_all     = \ShapeLMS\Modules\Announcements\Module::query(
	$shapelms_user_id,
	array(
		'course_ids' => $shapelms_ids,
		'per_page'   => 1,
	)
)['total'];

$shapelms_filters = Dashboard::list_filters(
	array(
		'q'         => 'text',
		'course_id' => 'int',
	)
);

$shapelms_courses = array();
foreach ( $shapelms_ids as $shapelms_id ) {
	$shapelms_courses[ $shapelms_id ] = get_the_title( $shapelms_id );
}
asort( $shapelms_courses, SORT_NATURAL | SORT_FLAG_CASE );

if ( ! isset( $shapelms_courses[ $shapelms_filters['course_id'] ] ) ) {
	$shapelms_filters['course_id'] = 0;
}

$shapelms_result = \ShapeLMS\Modules\Announcements\Module::query(
	$shapelms_user_id,
	array(
		'course_ids' => $shapelms_filters['course_id'] ? array( $shapelms_filters['course_id'] ) : $shapelms_ids,
		'search'     => $shapelms_filters['q'],
		'page'       => $shapelms_filters['paged'],
		'per_page'   => $shapelms_per,
	)
);
$shapelms_items  = $shapelms_result['items'];
$shapelms_total  = $shapelms_result['total'];
$shapelms_page   = $shapelms_result['page'];
$shapelms_keep   = Dashboard::list_keep( $shapelms_filters );
?>
<div class="shapelms-dashboard__head">
	<div>
		<h2><?php esc_html_e( 'Announcements', 'shapelms' ); ?></h2>
		<p class="shapelms-dashboard__sub"><?php esc_html_e( 'Share news and updates with the students of your courses.', 'shapelms' ); ?></p>
	</div>
</div>

<?php if ( $shapelms_ids ) : ?>
	<details class="shapelms-box shapelms-composer"<?php echo $shapelms_all ? '' : ' open'; ?>>
		<summary class="shapelms-composer__toggle">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
			<?php esc_html_e( 'New announcement', 'shapelms' ); ?>
		</summary>
		<form data-shapelms-form="announcements" data-reload="1" data-success="<?php esc_attr_e( 'Announcement posted.', 'shapelms' ); ?>">
			<div class="shapelms-field">
				<label for="shapelms-ann-course"><?php esc_html_e( 'Course', 'shapelms' ); ?></label>
				<select id="shapelms-ann-course" class="shapelms-select" name="course_id" required>
					<?php foreach ( $shapelms_courses as $shapelms_id => $shapelms_title ) : ?>
						<option value="<?php echo esc_attr( (string) $shapelms_id ); ?>" <?php selected( $shapelms_filters['course_id'], $shapelms_id ); ?>><?php echo esc_html( $shapelms_title ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="shapelms-field">
				<label for="shapelms-ann-title"><?php esc_html_e( 'Title', 'shapelms' ); ?></label>
				<input id="shapelms-ann-title" class="shapelms-input" type="text" name="title" required maxlength="200">
			</div>
			<div class="shapelms-field">
				<label for="shapelms-ann-content"><?php esc_html_e( 'Message', 'shapelms' ); ?></label>
				<textarea id="shapelms-ann-content" class="shapelms-textarea" name="content" required maxlength="5000"></textarea>
			</div>
			<div class="shapelms-field">
				<label><input type="checkbox" name="notify" value="1" checked> <?php esc_html_e( 'Email enrolled students', 'shapelms' ); ?></label>
			</div>
			<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Post announcement', 'shapelms' ); ?></button>
			<p data-shapelms-form-message aria-live="polite"></p>
		</form>
	</details>
<?php endif; ?>

<?php if ( ! $shapelms_all ) : ?>
	<div class="shapelms-empty"><p><?php esc_html_e( 'No announcements yet.', 'shapelms' ); ?></p></div>
	<?php
	return;
endif;

if ( $shapelms_all > 3 || $shapelms_keep ) {
	shapelms_get_template(
		'dashboard/parts/list-filters.php',
		array(
			'base'    => $shapelms_base,
			'values'  => $shapelms_filters,
			'search'  => array(
				'label'       => __( 'Search announcements', 'shapelms' ),
				'placeholder' => __( 'Search announcements…', 'shapelms' ),
			),
			'selects' => array(
				array(
					'param'   => 'course_id',
					'label'   => __( 'Course', 'shapelms' ),
					'all'     => __( 'All courses', 'shapelms' ),
					'options' => $shapelms_courses,
				),
			),
		)
	);
}
?>

<?php if ( $shapelms_items ) : ?>
	<?php foreach ( $shapelms_items as $shapelms_item ) : ?>
		<?php $shapelms_edit_id = 'shapelms-ann-edit-' . (int) $shapelms_item['id']; ?>
		<article class="shapelms-box shapelms-announcement">
			<div class="shapelms-announcement__view">
				<div class="shapelms-dashboard__head">
					<h3 class="shapelms-announcement__title"><?php echo esc_html( $shapelms_item['title'] ); ?></h3>
					<div class="shapelms-announcement__actions">
						<button type="button" class="shapelms-link" aria-expanded="false" aria-controls="<?php echo esc_attr( $shapelms_edit_id ); ?>" data-shapelms-edit-toggle data-shapelms-edit-open><?php esc_html_e( 'Edit', 'shapelms' ); ?></button>
						<button type="button" class="shapelms-link shapelms-link--danger" data-shapelms-action="announcements/<?php echo esc_attr( (string) $shapelms_item['id'] ); ?>" data-method="DELETE" data-remove=".shapelms-announcement" data-confirm="<?php esc_attr_e( 'Delete this announcement?', 'shapelms' ); ?>"><?php esc_html_e( 'Delete', 'shapelms' ); ?></button>
					</div>
				</div>
				<p class="shapelms-muted">
					<?php
					echo esc_html(
						$shapelms_item['edited']
							/* translators: 1: course, 2: date */
							? sprintf( __( '%1$s · %2$s · edited', 'shapelms' ), $shapelms_item['course_title'], $shapelms_item['date'] )
							: $shapelms_item['course_title'] . ' · ' . $shapelms_item['date']
					);
					?>
				</p>
				<div class="shapelms-prose"><?php echo wp_kses_post( $shapelms_item['content'] ); ?></div>
			</div>

			<form class="shapelms-announcement__edit" id="<?php echo esc_attr( $shapelms_edit_id ); ?>" hidden data-shapelms-form="announcements/admin/<?php echo esc_attr( (string) $shapelms_item['id'] ); ?>" data-method="PUT" data-reload="1" data-success="<?php esc_attr_e( 'Announcement updated.', 'shapelms' ); ?>">
				<p class="shapelms-announcement__edit-title"><?php esc_html_e( 'Edit announcement', 'shapelms' ); ?></p>
				<div class="shapelms-field">
					<label for="<?php echo esc_attr( $shapelms_edit_id . '-course' ); ?>"><?php esc_html_e( 'Course', 'shapelms' ); ?></label>
					<select id="<?php echo esc_attr( $shapelms_edit_id . '-course' ); ?>" class="shapelms-select" name="course_id" required>
						<?php foreach ( $shapelms_courses as $shapelms_id => $shapelms_title ) : ?>
							<option value="<?php echo esc_attr( (string) $shapelms_id ); ?>" <?php selected( (int) $shapelms_item['course_id'], $shapelms_id ); ?>><?php echo esc_html( $shapelms_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="shapelms-field">
					<label for="<?php echo esc_attr( $shapelms_edit_id . '-title' ); ?>"><?php esc_html_e( 'Title', 'shapelms' ); ?></label>
					<input id="<?php echo esc_attr( $shapelms_edit_id . '-title' ); ?>" class="shapelms-input" type="text" name="title" required maxlength="200" value="<?php echo esc_attr( $shapelms_item['title'] ); ?>">
				</div>
				<div class="shapelms-field">
					<label for="<?php echo esc_attr( $shapelms_edit_id . '-content' ); ?>"><?php esc_html_e( 'Message', 'shapelms' ); ?></label>
					<textarea id="<?php echo esc_attr( $shapelms_edit_id . '-content' ); ?>" class="shapelms-textarea" name="content" required maxlength="5000"><?php echo esc_textarea( (string) get_post_field( 'post_content', (int) $shapelms_item['id'] ) ); ?></textarea>
				</div>
				<p class="shapelms-muted shapelms-announcement__edit-note"><?php esc_html_e( 'Students are not emailed again when you save changes.', 'shapelms' ); ?></p>
				<div class="shapelms-announcement__edit-actions">
					<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Save changes', 'shapelms' ); ?></button>
					<button type="button" class="shapelms-btn shapelms-btn--secondary" data-shapelms-edit-toggle><?php esc_html_e( 'Cancel', 'shapelms' ); ?></button>
				</div>
				<p data-shapelms-form-message aria-live="polite"></p>
			</form>
		</article>
	<?php endforeach; ?>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_total, $shapelms_per, $shapelms_page ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No announcements match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
