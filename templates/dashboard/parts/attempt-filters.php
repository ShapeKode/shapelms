<?php
/**
 * Dashboard: stats, result tabs and filter bar of a quiz attempts list.
 *
 * @var array $args {
 *     @type string $tab      Dashboard tab id.
 *     @type array  $filters  Current values: result, course_id, quiz_id, q, from, to, sort.
 *     @type array  $stats    AttemptRepository::dashboard_stats().
 *     @type array  $choices  AttemptRepository::dashboard_choices().
 *     @type bool   $people   Whether the list holds several students (instructor view).
 * }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_filters = $args['filters'];
$shapelms_stats   = $args['stats'];
$shapelms_people  = ! empty( $args['people'] );
$shapelms_base    = \ShapeLMS\Frontend\Dashboard::url( $args['tab'] );

// Every active filter except the result, so a result tab keeps the rest of the search.
$shapelms_keep = array_filter(
	array(
		'course_id' => $shapelms_filters['course_id'] ? (string) $shapelms_filters['course_id'] : '',
		'quiz_id'   => $shapelms_filters['quiz_id'] ? (string) $shapelms_filters['quiz_id'] : '',
		'q'         => $shapelms_filters['q'],
		'from'      => $shapelms_filters['from'],
		'to'        => $shapelms_filters['to'],
		'sort'      => 'newest' !== $shapelms_filters['sort'] ? $shapelms_filters['sort'] : '',
	),
	'strlen'
);

$shapelms_results = array(
	''        => array( __( 'All', 'shapelms' ), $shapelms_stats['all'] ),
	'pass'    => array( __( 'Passed', 'shapelms' ), $shapelms_stats['pass'] ),
	'fail'    => array( __( 'Failed', 'shapelms' ), $shapelms_stats['fail'] ),
	'pending' => array( __( 'Waiting for review', 'shapelms' ), $shapelms_stats['pending'] ),
);

$shapelms_sorts = array(
	'newest'     => __( 'Newest first', 'shapelms' ),
	'oldest'     => __( 'Oldest first', 'shapelms' ),
	'score_desc' => __( 'Highest score', 'shapelms' ),
	'score_asc'  => __( 'Lowest score', 'shapelms' ),
);

// The form sends GET to the dashboard page, so the page's own query args travel as hidden fields.
$shapelms_action = strtok( $shapelms_base, '?' );
$shapelms_hidden = array();
wp_parse_str( (string) wp_parse_url( $shapelms_base, PHP_URL_QUERY ), $shapelms_hidden );

$shapelms_percent = static function ( $value ) {
	/* translators: %s: percentage */
	return null === $value ? '–' : sprintf( __( '%s%%', 'shapelms' ), number_format_i18n( (float) $value, 1 ) );
};

$shapelms_filtered = array() !== $shapelms_keep || '' !== $shapelms_filters['result'];
?>
<div class="shapelms-stats shapelms-attempt-stats">
	<div class="shapelms-stat"><span><?php esc_html_e( 'Attempts', 'shapelms' ); ?></span><strong><?php echo esc_html( number_format_i18n( $shapelms_stats['all'] ) ); ?></strong></div>
	<?php if ( $shapelms_people ) : ?>
		<div class="shapelms-stat"><span><?php esc_html_e( 'Students', 'shapelms' ); ?></span><strong><?php echo esc_html( number_format_i18n( $shapelms_stats['students'] ) ); ?></strong></div>
	<?php endif; ?>
	<div class="shapelms-stat"><span><?php esc_html_e( 'Pass rate', 'shapelms' ); ?></span><strong><?php echo esc_html( $shapelms_percent( $shapelms_stats['pass_rate'] ) ); ?></strong></div>
	<div class="shapelms-stat"><span><?php esc_html_e( 'Average score', 'shapelms' ); ?></span><strong><?php echo esc_html( $shapelms_percent( $shapelms_stats['average'] ) ); ?></strong></div>
	<?php if ( ! $shapelms_people ) : ?>
		<div class="shapelms-stat"><span><?php esc_html_e( 'Best score', 'shapelms' ); ?></span><strong><?php echo esc_html( $shapelms_percent( $shapelms_stats['best'] ) ); ?></strong></div>
	<?php endif; ?>
	<div class="shapelms-stat"><span><?php esc_html_e( 'Waiting for review', 'shapelms' ); ?></span><strong><?php echo esc_html( number_format_i18n( $shapelms_stats['pending'] ) ); ?></strong></div>
</div>

<nav class="shapelms-segments shapelms-attempt-results" aria-label="<?php esc_attr_e( 'Filter by result', 'shapelms' ); ?>">
	<?php foreach ( $shapelms_results as $shapelms_key => $shapelms_item ) : ?>
		<?php
		$shapelms_url    = add_query_arg( array_merge( $shapelms_keep, '' === $shapelms_key ? array() : array( 'result' => $shapelms_key ) ), $shapelms_base );
		$shapelms_active = $shapelms_key === $shapelms_filters['result'];
		?>
		<a class="shapelms-segments__item<?php echo $shapelms_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $shapelms_url ); ?>"<?php echo $shapelms_active ? ' aria-current="page"' : ''; ?>>
			<?php echo esc_html( $shapelms_item[0] ); ?>
			<span class="shapelms-segments__count"><?php echo esc_html( number_format_i18n( $shapelms_item[1] ) ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>

<form class="shapelms-attempt-filters" method="get" action="<?php echo esc_url( $shapelms_action ); ?>" role="search" data-shapelms-attempt-filters>
	<?php foreach ( $shapelms_hidden as $shapelms_name => $shapelms_value ) : ?>
		<?php if ( is_string( $shapelms_value ) ) : ?>
			<input type="hidden" name="<?php echo esc_attr( (string) $shapelms_name ); ?>" value="<?php echo esc_attr( $shapelms_value ); ?>">
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ( '' !== $shapelms_filters['result'] ) : ?>
		<input type="hidden" name="result" value="<?php echo esc_attr( $shapelms_filters['result'] ); ?>">
	<?php endif; ?>

	<label class="shapelms-attempt-filters__field shapelms-attempt-filters__field--search">
		<span class="screen-reader-text"><?php echo $shapelms_people ? esc_html__( 'Search by student or quiz', 'shapelms' ) : esc_html__( 'Search quizzes', 'shapelms' ); ?></span>
		<input class="shapelms-input" type="search" name="q" value="<?php echo esc_attr( $shapelms_filters['q'] ); ?>" placeholder="<?php echo $shapelms_people ? esc_attr__( 'Student name, email or quiz…', 'shapelms' ) : esc_attr__( 'Search quizzes…', 'shapelms' ); ?>">
	</label>

	<label class="shapelms-attempt-filters__field">
		<span class="screen-reader-text"><?php esc_html_e( 'Course', 'shapelms' ); ?></span>
		<select class="shapelms-input" name="course_id" data-shapelms-autosubmit>
			<option value=""><?php esc_html_e( 'All courses', 'shapelms' ); ?></option>
			<?php foreach ( $args['choices']['courses'] as $shapelms_id ) : ?>
				<option value="<?php echo esc_attr( (string) $shapelms_id ); ?>" <?php selected( $shapelms_filters['course_id'], $shapelms_id ); ?>><?php echo esc_html( get_the_title( $shapelms_id ) ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>

	<?php if ( count( $args['choices']['quizzes'] ) > 1 || $shapelms_filters['quiz_id'] ) : ?>
		<label class="shapelms-attempt-filters__field">
			<span class="screen-reader-text"><?php esc_html_e( 'Quiz', 'shapelms' ); ?></span>
			<select class="shapelms-input" name="quiz_id" data-shapelms-autosubmit>
				<option value=""><?php esc_html_e( 'All quizzes', 'shapelms' ); ?></option>
				<?php foreach ( $args['choices']['quizzes'] as $shapelms_id ) : ?>
					<option value="<?php echo esc_attr( (string) $shapelms_id ); ?>" <?php selected( $shapelms_filters['quiz_id'], $shapelms_id ); ?>><?php echo esc_html( get_the_title( $shapelms_id ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	<?php endif; ?>

	<fieldset class="shapelms-attempt-filters__dates">
		<legend class="screen-reader-text"><?php esc_html_e( 'Date range', 'shapelms' ); ?></legend>
		<label>
			<span class="screen-reader-text"><?php esc_html_e( 'From', 'shapelms' ); ?></span>
			<input class="shapelms-input" type="date" name="from" value="<?php echo esc_attr( $shapelms_filters['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'From date', 'shapelms' ); ?>">
		</label>
		<span aria-hidden="true">–</span>
		<label>
			<span class="screen-reader-text"><?php esc_html_e( 'To', 'shapelms' ); ?></span>
			<input class="shapelms-input" type="date" name="to" value="<?php echo esc_attr( $shapelms_filters['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'To date', 'shapelms' ); ?>">
		</label>
	</fieldset>

	<label class="shapelms-attempt-filters__field">
		<span class="screen-reader-text"><?php esc_html_e( 'Sort by', 'shapelms' ); ?></span>
		<select class="shapelms-input" name="sort" data-shapelms-autosubmit>
			<?php foreach ( $shapelms_sorts as $shapelms_key => $shapelms_label ) : ?>
				<option value="<?php echo esc_attr( $shapelms_key ); ?>" <?php selected( $shapelms_filters['sort'], $shapelms_key ); ?>><?php echo esc_html( $shapelms_label ); ?></option>
			<?php endforeach; ?>
		</select>
	</label>

	<div class="shapelms-attempt-filters__actions">
		<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Apply', 'shapelms' ); ?></button>
		<?php if ( $shapelms_filtered ) : ?>
			<a class="shapelms-attempt-filters__clear" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear all', 'shapelms' ); ?></a>
		<?php endif; ?>
	</div>
</form>
