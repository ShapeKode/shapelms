<?php
/**
 * Dashboard: instructor Q&A inbox, with reply tabs, course filter, search and sorting.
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

$shapelms_ids     = \ShapeLMS\Services\InstructorService::course_ids( (int) $args['user']->ID );
$shapelms_base    = Dashboard::url( 'qa' );
$shapelms_threads = array();
$shapelms_courses = array();

$shapelms_filters = Dashboard::list_filters(
	array(
		'status'    => array( '', 'waiting', 'answered' ),
		'q'         => 'text',
		'course_id' => 'int',
		'sort'      => array( 'newest', 'oldest' ),
	)
);

foreach ( $shapelms_ids as $shapelms_course_id ) {
	foreach ( \ShapeLMS\Modules\QA\Module::threads( $shapelms_course_id ) as $shapelms_thread ) {
		$shapelms_last                           = end( $shapelms_thread['answers'] );
		$shapelms_thread['course_id']            = $shapelms_course_id;
		$shapelms_thread['course_title']         = get_the_title( $shapelms_course_id );
		$shapelms_thread['waiting']              = ! $shapelms_last || ! $shapelms_last['is_instructor'];
		$shapelms_threads[]                      = $shapelms_thread;
		$shapelms_courses[ $shapelms_course_id ] = $shapelms_thread['course_title'];
	}
}
asort( $shapelms_courses, SORT_NATURAL | SORT_FLAG_CASE );

if ( ! isset( $shapelms_courses[ $shapelms_filters['course_id'] ] ) ) {
	$shapelms_filters['course_id'] = 0;
}

// Tab counts follow the course and search filters, so each tab says what it would show.
$shapelms_counts  = array(
	''         => 0,
	'waiting'  => 0,
	'answered' => 0,
);
$shapelms_matched = array();
foreach ( $shapelms_threads as $shapelms_thread ) {
	if ( $shapelms_filters['course_id'] && $shapelms_thread['course_id'] !== $shapelms_filters['course_id'] ) {
		continue;
	}
	$shapelms_answers = implode( ' ', wp_list_pluck( $shapelms_thread['answers'], 'content' ) );
	if ( ! Dashboard::matches( $shapelms_filters['q'], $shapelms_thread['content'], $shapelms_thread['name'], $shapelms_thread['item_title'], $shapelms_answers ) ) {
		continue;
	}
	$shapelms_state = $shapelms_thread['waiting'] ? 'waiting' : 'answered';
	++$shapelms_counts[''];
	++$shapelms_counts[ $shapelms_state ];
	if ( '' === $shapelms_filters['status'] || $shapelms_state === $shapelms_filters['status'] ) {
		$shapelms_matched[] = $shapelms_thread;
	}
}

usort(
	$shapelms_matched,
	'oldest' === $shapelms_filters['sort']
		? static function ( $a, $b ) {
			return $a['id'] <=> $b['id'];
		}
		: static function ( $a, $b ) {
			return $b['id'] <=> $a['id'];
		}
);

/**
 * Filters how many questions the instructor inbox shows per page.
 *
 * @param int $per_page Questions per page.
 */
$shapelms_per     = max( 1, (int) apply_filters( 'shapelms_dashboard_qa_per_page', 20 ) );
$shapelms_total   = count( $shapelms_matched );
$shapelms_page    = $shapelms_filters['paged'];
$shapelms_matched = Dashboard::list_page( $shapelms_matched, $shapelms_page, $shapelms_per );
$shapelms_keep    = Dashboard::list_keep( $shapelms_filters, array( 'sort' => 'newest' ) );
?>
<h2><?php esc_html_e( 'Questions from students', 'shapelms' ); ?></h2>

<?php if ( ! $shapelms_threads ) : ?>
	<div class="shapelms-empty"><p><?php esc_html_e( 'No questions yet. Questions students ask in your lessons will show up here.', 'shapelms' ); ?></p></div>
	<?php
	return;
endif;

shapelms_get_template(
	'dashboard/parts/list-filters.php',
	array(
		'base'     => $shapelms_base,
		'values'   => $shapelms_filters,
		'defaults' => array( 'sort' => 'newest' ),
		'segments' => array(
			'param' => 'status',
			'label' => __( 'Filter questions', 'shapelms' ),
			'items' => array(
				''         => array( __( 'All', 'shapelms' ), $shapelms_counts[''] ),
				'waiting'  => array( __( 'Needs reply', 'shapelms' ), $shapelms_counts['waiting'] ),
				'answered' => array( __( 'Answered', 'shapelms' ), $shapelms_counts['answered'] ),
			),
		),
		'search'   => array(
			'label'       => __( 'Search questions', 'shapelms' ),
			'placeholder' => __( 'Question, student or lesson…', 'shapelms' ),
		),
		'selects'  => array(
			array(
				'param'   => 'course_id',
				'label'   => __( 'Course', 'shapelms' ),
				'all'     => __( 'All courses', 'shapelms' ),
				'options' => $shapelms_courses,
			),
		),
		'sort'     => array(
			'newest' => __( 'Newest first', 'shapelms' ),
			'oldest' => __( 'Oldest first', 'shapelms' ),
		),
	)
);
?>

<?php if ( $shapelms_matched ) : ?>
	<div class="shapelms-qa__list">
		<?php foreach ( $shapelms_matched as $shapelms_thread ) : ?>
			<?php $shapelms_field = 'shapelms-qa-answer-' . $shapelms_thread['id']; ?>
			<article class="shapelms-qa__item<?php echo $shapelms_thread['waiting'] ? ' is-unanswered' : ''; ?>">
				<div class="shapelms-qa__head">
					<img src="<?php echo esc_url( $shapelms_thread['avatar'] ); ?>" alt="" width="36" height="36" loading="lazy">
					<div>
						<span class="shapelms-qa__name"><?php echo esc_html( $shapelms_thread['name'] ); ?></span>
						<div class="shapelms-qa__date">
							<?php echo esc_html( $shapelms_thread['date'] ); ?> ·
							<?php echo esc_html( $shapelms_thread['course_title'] ); ?>
							<?php if ( $shapelms_thread['item_title'] ) : ?>
								· <a href="<?php echo esc_url( $shapelms_thread['item_url'] . '#qa' ); ?>"><?php echo esc_html( $shapelms_thread['item_title'] ); ?></a>
							<?php endif; ?>
						</div>
					</div>
					<?php if ( ! $shapelms_thread['answers'] ) : ?>
						<span class="shapelms-tag shapelms-tag--warning"><?php esc_html_e( 'Unanswered', 'shapelms' ); ?></span>
					<?php elseif ( $shapelms_thread['waiting'] ) : ?>
						<span class="shapelms-tag shapelms-tag--warning"><?php esc_html_e( 'New reply', 'shapelms' ); ?></span>
					<?php else : ?>
						<span class="shapelms-tag shapelms-tag--success"><?php esc_html_e( 'Answered', 'shapelms' ); ?></span>
					<?php endif; ?>
				</div>
				<p><?php echo esc_html( $shapelms_thread['content'] ); ?></p>

				<div class="shapelms-qa__answers">
					<?php foreach ( $shapelms_thread['answers'] as $shapelms_answer ) : ?>
						<div class="shapelms-qa__answer<?php echo $shapelms_answer['is_instructor'] ? ' is-instructor' : ''; ?>">
							<span class="shapelms-qa__name"><?php echo esc_html( $shapelms_answer['name'] ); ?></span>
							<span class="shapelms-qa__date"><?php echo esc_html( $shapelms_answer['date'] ); ?></span>
							<p><?php echo esc_html( $shapelms_answer['content'] ); ?></p>
						</div>
					<?php endforeach; ?>
					<details class="shapelms-qa__reply">
						<summary class="shapelms-btn shapelms-btn--secondary shapelms-btn--sm"><?php echo $shapelms_thread['answers'] ? esc_html__( 'Reply', 'shapelms' ) : esc_html__( 'Answer', 'shapelms' ); ?></summary>
						<form data-shapelms-form="qa" data-reload="1">
							<input type="hidden" name="course_id" value="<?php echo esc_attr( (string) $shapelms_thread['course_id'] ); ?>">
							<input type="hidden" name="parent" value="<?php echo esc_attr( (string) $shapelms_thread['id'] ); ?>">
							<div class="shapelms-field">
								<label class="screen-reader-text" for="<?php echo esc_attr( $shapelms_field ); ?>"><?php esc_html_e( 'Your answer', 'shapelms' ); ?></label>
								<textarea id="<?php echo esc_attr( $shapelms_field ); ?>" class="shapelms-textarea" name="content" rows="3" required maxlength="3000" placeholder="<?php esc_attr_e( 'Write an answer…', 'shapelms' ); ?>"></textarea>
							</div>
							<button type="submit" class="shapelms-btn shapelms-btn--primary shapelms-btn--sm"><?php esc_html_e( 'Post answer', 'shapelms' ); ?></button>
							<p data-shapelms-form-message aria-live="polite"></p>
						</form>
					</details>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<?php echo wp_kses_post( Dashboard::list_pagination( $shapelms_base, $shapelms_keep, $shapelms_total, $shapelms_per, $shapelms_page ) ); ?>
<?php else : ?>
	<div class="shapelms-empty">
		<p><?php esc_html_e( 'No questions match these filters.', 'shapelms' ); ?></p>
		<a class="shapelms-btn shapelms-btn--secondary" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear filters', 'shapelms' ); ?></a>
	</div>
<?php endif; ?>
