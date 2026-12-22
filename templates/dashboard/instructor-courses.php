<?php
/**
 * Dashboard: instructor courses.
 *
 * @var array $args { user }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_user_id = (int) $args['user']->ID;
$shapelms_labels  = array(
	'publish' => __( 'Published', 'shapelms' ),
	'draft'   => __( 'Draft', 'shapelms' ),
	'pending' => __( 'Pending review', 'shapelms' ),
	'future'  => __( 'Scheduled', 'shapelms' ),
	'private' => __( 'Private', 'shapelms' ),
	'trash'   => __( 'Trash', 'shapelms' ),
);

// Every course the user teaches, trash included, so each tab can show its count.
$shapelms_all_ids = \ShapeLMS\Services\InstructorService::course_ids( $shapelms_user_id, array_keys( $shapelms_labels ) );
_prime_post_caches( $shapelms_all_ids, false, false );

$shapelms_counts_by_status = array_fill_keys( array_keys( $shapelms_labels ), 0 );
$shapelms_status_of        = array();
foreach ( $shapelms_all_ids as $shapelms_id ) {
	$shapelms_status = (string) get_post_status( $shapelms_id );
	if ( isset( $shapelms_counts_by_status[ $shapelms_status ] ) ) {
		++$shapelms_counts_by_status[ $shapelms_status ];
		$shapelms_status_of[ $shapelms_id ] = $shapelms_status;
	}
}

// "All" follows the WordPress list screen: everything except the trash.
$shapelms_filters  = array( 'all' => __( 'All', 'shapelms' ) ) + $shapelms_labels;
$shapelms_totals   = array( 'all' => array_sum( $shapelms_counts_by_status ) - $shapelms_counts_by_status['trash'] ) + $shapelms_counts_by_status;
$shapelms_filter   = shapelms_query_key( 'status' );
$shapelms_filter   = isset( $shapelms_filters[ $shapelms_filter ] ) ? $shapelms_filter : 'all';
$shapelms_in_trash = 'trash' === $shapelms_filter;

$shapelms_ids = array();
foreach ( $shapelms_status_of as $shapelms_id => $shapelms_status ) {
	if ( 'all' === $shapelms_filter ? 'trash' !== $shapelms_status : $shapelms_filter === $shapelms_status ) {
		$shapelms_ids[] = (int) $shapelms_id;
	}
}

// Statuses the user may set. Without the publish right the REST update would turn
// publish/private into pending, so those choices are not offered at all.
$shapelms_can_publish = current_user_can( \ShapeLMS\Core\Capabilities::MANAGE ) || shapelms_get_setting( 'instructor', 'can_publish', false );
$shapelms_targets     = $shapelms_can_publish
	? array(
		'publish' => __( 'Published', 'shapelms' ),
		'draft'   => __( 'Draft', 'shapelms' ),
		'pending' => __( 'Pending review', 'shapelms' ),
		'private' => __( 'Private', 'shapelms' ),
	)
	: array(
		'draft'   => __( 'Draft', 'shapelms' ),
		'pending' => __( 'Submit for review', 'shapelms' ),
	);

$shapelms_courses = shapelms()->get( \ShapeLMS\Services\CourseService::class );
$shapelms_counts  = shapelms()->get( \ShapeLMS\Database\EnrollmentRepository::class )->counts_for_courses( $shapelms_ids );
$shapelms_base    = \ShapeLMS\Frontend\Dashboard::url( 'instructor-courses' );

$shapelms_rows = array();
foreach ( $shapelms_ids as $shapelms_id ) {
	$shapelms_course = $shapelms_courses->to_array( $shapelms_id, false );
	if ( ! $shapelms_course ) {
		continue;
	}
	$shapelms_restore = '';
	if ( 'trash' === $shapelms_course['status'] ) {
		// Back to the status it had before the trash; the REST update turns publish into
		// pending for instructors who may not publish.
		$shapelms_restore = (string) get_post_meta( $shapelms_id, '_wp_trash_meta_status', true );
		$shapelms_restore = in_array( $shapelms_restore, array( 'draft', 'pending', 'publish', 'private' ), true ) ? $shapelms_restore : 'draft';
	}
	$shapelms_rows[] = array(
		'course'     => $shapelms_course,
		'can_edit'   => current_user_can( 'edit_post', $shapelms_id ),
		'can_delete' => current_user_can( 'delete_post', $shapelms_id ),
		'restore'    => $shapelms_restore,
		'thumb'      => (string) get_the_post_thumbnail_url( $shapelms_id, 'thumbnail' ),
		'modified'   => (int) get_post_timestamp( $shapelms_id, 'modified' ),
	);
}

$shapelms_bulk = false;
foreach ( $shapelms_rows as $shapelms_row ) {
	if ( $shapelms_in_trash ? $shapelms_row['can_delete'] : ( $shapelms_row['can_edit'] || $shapelms_row['can_delete'] ) ) {
		$shapelms_bulk = true;
		break;
	}
}
?>
<div class="shapelms-courses-admin" data-shapelms-bulk>
	<div class="shapelms-dashboard__head">
		<div>
			<h2><?php esc_html_e( 'My courses', 'shapelms' ); ?></h2>
			<p class="shapelms-dashboard__sub"><?php esc_html_e( 'Manage, publish and organise the courses you teach.', 'shapelms' ); ?></p>
		</div>
		<a class="shapelms-btn shapelms-btn--primary" href="<?php echo esc_url( (string) apply_filters( 'shapelms_new_course_url', admin_url( 'post-new.php?post_type=' . \ShapeLMS\Content\PostTypes::COURSE ) ) ); ?>">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
			<?php esc_html_e( 'Create course', 'shapelms' ); ?>
		</a>
	</div>

	<?php if ( $shapelms_all_ids ) : ?>
		<div class="shapelms-courses-admin__toolbar">
			<nav class="shapelms-segments" aria-label="<?php esc_attr_e( 'Filter courses by status', 'shapelms' ); ?>">
				<?php foreach ( $shapelms_filters as $shapelms_key => $shapelms_label ) : ?>
					<?php
					// Empty tabs stay out of the way, except "All" and the one in use.
					if ( 'all' !== $shapelms_key && $shapelms_key !== $shapelms_filter && 0 === $shapelms_totals[ $shapelms_key ] ) {
						continue;
					}
					?>
					<a class="shapelms-segments__item<?php echo $shapelms_key === $shapelms_filter ? ' is-active' : ''; ?>" href="<?php echo esc_url( 'all' === $shapelms_key ? $shapelms_base : add_query_arg( 'status', $shapelms_key, $shapelms_base ) ); ?>"<?php echo $shapelms_key === $shapelms_filter ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $shapelms_label ); ?>
						<span class="shapelms-segments__count"><?php echo esc_html( number_format_i18n( $shapelms_totals[ $shapelms_key ] ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php if ( count( $shapelms_rows ) > 1 ) : ?>
				<label class="shapelms-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search courses', 'shapelms' ); ?></span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
					<input type="search" placeholder="<?php esc_attr_e( 'Search courses…', 'shapelms' ); ?>" data-shapelms-table-search autocomplete="off">
				</label>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $shapelms_rows ) : ?>
		<div class="shapelms-table-wrap">
			<?php if ( $shapelms_bulk ) : ?>
				<div class="shapelms-bulk__bar" data-shapelms-bulk-bar hidden>
					<strong class="shapelms-bulk__count" data-shapelms-bulk-count data-one="<?php esc_attr_e( '1 course selected', 'shapelms' ); ?>" data-many="<?php /* translators: %d: number of selected courses */ esc_attr_e( '%d courses selected', 'shapelms' ); ?>" aria-live="polite"></strong>
					<div class="shapelms-bulk__actions">
						<?php if ( $shapelms_in_trash ) : ?>
							<button type="button" class="shapelms-chip-btn" data-shapelms-bulk-run data-need="delete" data-item-body="restore">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
								<?php esc_html_e( 'Restore', 'shapelms' ); ?>
							</button>
						<?php else : ?>
							<div class="shapelms-menu" data-shapelms-menu>
								<button type="button" class="shapelms-chip-btn" aria-haspopup="menu" aria-expanded="false" data-shapelms-menu-toggle>
									<?php esc_html_e( 'Change status', 'shapelms' ); ?>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
								</button>
								<div class="shapelms-menu__list" role="menu" hidden>
									<?php foreach ( $shapelms_targets as $shapelms_key => $shapelms_label ) : ?>
										<button type="button" role="menuitem" class="shapelms-menu__item" data-shapelms-bulk-run data-need="edit" data-body="<?php echo esc_attr( (string) wp_json_encode( array( 'status' => $shapelms_key ) ) ); ?>">
											<span class="shapelms-dot shapelms-dot--<?php echo esc_attr( $shapelms_key ); ?>" aria-hidden="true"></span>
											<?php echo esc_html( $shapelms_label ); ?>
										</button>
									<?php endforeach; ?>
								</div>
							</div>
							<button type="button" class="shapelms-chip-btn shapelms-chip-btn--danger" data-shapelms-bulk-run data-need="delete" data-method="DELETE" data-confirm-one="<?php esc_attr_e( 'Move the selected course to the trash? Students keep their records and you can restore it later.', 'shapelms' ); ?>" data-confirm-many="<?php /* translators: %d: number of selected courses */ esc_attr_e( 'Move %d courses to the trash? Students keep their records and you can restore them later.', 'shapelms' ); ?>">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
								<?php esc_html_e( 'Move to trash', 'shapelms' ); ?>
							</button>
						<?php endif; ?>
						<button type="button" class="shapelms-bulk__clear" data-shapelms-bulk-clear><?php esc_html_e( 'Clear', 'shapelms' ); ?></button>
					</div>
				</div>
			<?php endif; ?>

			<table class="shapelms-table shapelms-courses-table">
				<thead>
					<tr>
						<?php if ( $shapelms_bulk ) : ?>
							<th class="shapelms-table__check"><input type="checkbox" class="shapelms-check" data-shapelms-bulk-all aria-label="<?php esc_attr_e( 'Select all courses', 'shapelms' ); ?>"></th>
						<?php endif; ?>
						<th><?php esc_html_e( 'Course', 'shapelms' ); ?></th>
						<th><?php esc_html_e( 'Status', 'shapelms' ); ?></th>
						<th class="shapelms-table__num"><?php esc_html_e( 'Students', 'shapelms' ); ?></th>
						<th class="shapelms-table__num shapelms-hide-sm"><?php esc_html_e( 'Rating', 'shapelms' ); ?></th>
						<th class="shapelms-table__actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'shapelms' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $shapelms_rows as $shapelms_row ) : ?>
						<?php
						$shapelms_course     = $shapelms_row['course'];
						$shapelms_id         = (int) $shapelms_course['id'];
						$shapelms_status     = $shapelms_course['status'];
						$shapelms_title      = '' !== $shapelms_course['title'] ? $shapelms_course['title'] : __( '(no title)', 'shapelms' );
						$shapelms_restore    = (string) wp_json_encode( array( 'status' => $shapelms_row['restore'] ) );
						$shapelms_label      = isset( $shapelms_labels[ $shapelms_status ] ) ? $shapelms_labels[ $shapelms_status ] : $shapelms_status;
						$shapelms_is_live    = in_array( $shapelms_status, array( 'publish', 'private' ), true );
						$shapelms_selectable = $shapelms_in_trash ? $shapelms_row['can_delete'] : ( $shapelms_row['can_edit'] || $shapelms_row['can_delete'] );
						$shapelms_lessons    = (int) $shapelms_course['lessons'];
						$shapelms_meta       = array(
							/* translators: %s: number of lessons */
							sprintf( _n( '%s lesson', '%s lessons', $shapelms_lessons, 'shapelms' ), number_format_i18n( $shapelms_lessons ) ),
							wp_strip_all_tags( html_entity_decode( (string) $shapelms_course['price_html'], ENT_QUOTES, get_bloginfo( 'charset' ) ) ),
							/* translators: %s: time since the last change, e.g. "3 days" */
							sprintf( __( 'Updated %s ago', 'shapelms' ), human_time_diff( $shapelms_row['modified'] ) ),
						);
						?>
						<tr data-search="<?php echo esc_attr( wp_strip_all_tags( $shapelms_title ) ); ?>">
							<?php if ( $shapelms_bulk ) : ?>
								<td class="shapelms-table__check">
									<?php if ( $shapelms_selectable ) : ?>
										<input type="checkbox" class="shapelms-check" data-shapelms-bulk-item="<?php echo esc_attr( 'courses/' . $shapelms_id ); ?>" data-title="<?php echo esc_attr( $shapelms_title ); ?>" data-can-edit="<?php echo $shapelms_row['can_edit'] ? '1' : '0'; ?>" data-can-delete="<?php echo $shapelms_row['can_delete'] ? '1' : '0'; ?>" data-restore="<?php echo esc_attr( $shapelms_restore ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: course title */ __( 'Select %s', 'shapelms' ), $shapelms_title ) ); ?>">
									<?php endif; ?>
								</td>
							<?php endif; ?>
							<td>
								<div class="shapelms-course-cell">
									<?php if ( $shapelms_row['thumb'] ) : ?>
										<img class="shapelms-course-cell__thumb" src="<?php echo esc_url( $shapelms_row['thumb'] ); ?>" alt="" loading="lazy" width="56" height="40">
									<?php else : ?>
										<span class="shapelms-course-cell__thumb shapelms-course-cell__thumb--empty" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $shapelms_title, 0, 1 ) ) ); ?></span>
									<?php endif; ?>
									<div class="shapelms-course-cell__body">
										<?php if ( $shapelms_row['can_edit'] && 'trash' !== $shapelms_status ) : ?>
											<a class="shapelms-course-cell__title" href="<?php echo esc_url( (string) get_edit_post_link( $shapelms_id, 'raw' ) ); ?>"><?php echo esc_html( $shapelms_title ); ?></a>
										<?php else : ?>
											<span class="shapelms-course-cell__title"><?php echo esc_html( $shapelms_title ); ?></span>
										<?php endif; ?>
										<span class="shapelms-course-cell__meta"><?php echo esc_html( implode( ' · ', $shapelms_meta ) ); ?></span>
									</div>
								</div>
							</td>
							<td>
								<?php if ( $shapelms_row['can_edit'] && 'trash' !== $shapelms_status ) : ?>
									<div class="shapelms-menu" data-shapelms-menu>
										<button type="button" class="shapelms-status shapelms-status--<?php echo esc_attr( $shapelms_status ); ?> is-interactive" aria-haspopup="menu" aria-expanded="false" data-shapelms-menu-toggle aria-label="<?php echo esc_attr( sprintf( /* translators: %s: current status */ __( 'Status: %s. Change status', 'shapelms' ), $shapelms_label ) ); ?>">
											<span class="shapelms-dot shapelms-dot--<?php echo esc_attr( $shapelms_status ); ?>" aria-hidden="true"></span>
											<?php echo esc_html( $shapelms_label ); ?>
											<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
										</button>
										<div class="shapelms-menu__list" role="menu" hidden>
											<span class="shapelms-menu__label"><?php esc_html_e( 'Change status', 'shapelms' ); ?></span>
											<?php foreach ( $shapelms_targets as $shapelms_key => $shapelms_target ) : ?>
												<?php if ( $shapelms_key === $shapelms_status ) : ?>
													<span role="menuitem" aria-disabled="true" class="shapelms-menu__item is-current">
														<span class="shapelms-dot shapelms-dot--<?php echo esc_attr( $shapelms_key ); ?>" aria-hidden="true"></span>
														<?php echo esc_html( $shapelms_target ); ?>
														<svg class="shapelms-menu__check" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>
													</span>
												<?php else : ?>
													<button type="button" role="menuitem" class="shapelms-menu__item" data-shapelms-action="<?php echo esc_attr( 'courses/' . $shapelms_id ); ?>" data-body="<?php echo esc_attr( (string) wp_json_encode( array( 'status' => $shapelms_key ) ) ); ?>" data-reload="1">
														<span class="shapelms-dot shapelms-dot--<?php echo esc_attr( $shapelms_key ); ?>" aria-hidden="true"></span>
														<?php echo esc_html( $shapelms_target ); ?>
													</button>
												<?php endif; ?>
											<?php endforeach; ?>
										</div>
									</div>
								<?php else : ?>
									<span class="shapelms-status shapelms-status--<?php echo esc_attr( $shapelms_status ); ?>">
										<span class="shapelms-dot shapelms-dot--<?php echo esc_attr( $shapelms_status ); ?>" aria-hidden="true"></span>
										<?php echo esc_html( $shapelms_label ); ?>
									</span>
								<?php endif; ?>
							</td>
							<td class="shapelms-table__num"><?php echo esc_html( number_format_i18n( isset( $shapelms_counts[ $shapelms_id ] ) ? $shapelms_counts[ $shapelms_id ] : 0 ) ); ?></td>
							<td class="shapelms-table__num shapelms-hide-sm">
								<?php if ( $shapelms_course['rating']['count'] ) : ?>
									<span class="shapelms-rating-mini"><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg><?php echo esc_html( number_format_i18n( $shapelms_course['rating']['average'], 1 ) ); ?></span>
								<?php else : ?>
									<span class="shapelms-muted">&mdash;</span>
								<?php endif; ?>
							</td>
							<td class="shapelms-table__actions">
								<?php if ( 'trash' === $shapelms_status ) : ?>
									<?php if ( $shapelms_row['can_delete'] ) : ?>
										<button type="button" class="shapelms-chip-btn" data-shapelms-action="<?php echo esc_attr( 'courses/' . $shapelms_id ); ?>" data-body="<?php echo esc_attr( $shapelms_restore ); ?>" data-reload="1"><?php esc_html_e( 'Restore', 'shapelms' ); ?></button>
									<?php endif; ?>
								<?php else : ?>
									<div class="shapelms-row-actions">
										<?php if ( $shapelms_row['can_edit'] ) : ?>
											<a class="shapelms-chip-btn" href="<?php echo esc_url( (string) get_edit_post_link( $shapelms_id, 'raw' ) ); ?>"><?php esc_html_e( 'Edit', 'shapelms' ); ?></a>
										<?php endif; ?>
										<div class="shapelms-menu" data-shapelms-menu>
											<button type="button" class="shapelms-icon-btn" aria-haspopup="menu" aria-expanded="false" data-shapelms-menu-toggle aria-label="<?php echo esc_attr( sprintf( /* translators: %s: course title */ __( 'More actions for %s', 'shapelms' ), $shapelms_title ) ); ?>">
												<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
											</button>
											<div class="shapelms-menu__list" role="menu" hidden>
												<a role="menuitem" class="shapelms-menu__item" href="<?php echo esc_url( $shapelms_is_live ? $shapelms_course['url'] : (string) get_preview_post_link( $shapelms_id ) ); ?>">
													<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
													<?php echo esc_html( $shapelms_is_live ? __( 'View course', 'shapelms' ) : __( 'Preview', 'shapelms' ) ); ?>
												</a>
												<?php if ( $shapelms_row['can_delete'] ) : ?>
													<span class="shapelms-menu__sep" role="separator"></span>
													<button type="button" role="menuitem" class="shapelms-menu__item shapelms-menu__item--danger" data-shapelms-action="<?php echo esc_attr( 'courses/' . $shapelms_id ); ?>" data-method="DELETE" data-reload="1" data-confirm="<?php esc_attr_e( 'Move this course to the trash? Students keep their records and you can restore it later.', 'shapelms' ); ?>">
														<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
														<?php esc_html_e( 'Move to trash', 'shapelms' ); ?>
													</button>
												<?php endif; ?>
											</div>
										</div>
									</div>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr class="shapelms-table__nomatch" data-shapelms-table-empty hidden>
						<td colspan="<?php echo $shapelms_bulk ? '6' : '5'; ?>"><?php esc_html_e( 'No courses match your search.', 'shapelms' ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>
	<?php elseif ( $shapelms_all_ids ) : ?>
		<div class="shapelms-empty"><p><?php esc_html_e( 'No courses with this status.', 'shapelms' ); ?></p></div>
	<?php else : ?>
		<div class="shapelms-empty"><p><?php esc_html_e( "You haven't created a course yet.", 'shapelms' ); ?></p></div>
	<?php endif; ?>
</div>
