<?php
/**
 * Dashboard: stats, segment tabs and filter bar shared by the dashboard lists.
 *
 * Every part is optional. The form sends GET to the list URL, so a filtered list can be bookmarked
 * and shared, and works without JavaScript (selects submit on change when JavaScript is on).
 *
 * @var array $args {
 *     @type string $base     List URL (a dashboard tab URL).
 *     @type array  $values   Current values, from Dashboard::list_filters().
 *     @type array  $defaults Param => default value that stays out of the URL (e.g. 'sort' => 'newest').
 *     @type array  $stats    List of [ label, value ] cards.
 *     @type array  $segments { param, label, items: key => [ label, count ], hide_empty }. Key '' is "all".
 *     @type array  $search   { placeholder, label } for the 'q' param.
 *     @type array  $selects  List of { param, label, all, options: value => label, depends }.
 *                            'depends' names a select whose change clears this one.
 *     @type bool   $dates    Whether to show the from / to date fields.
 *     @type array  $sort     Sort options: value => label (param 'sort').
 * }
 *
 * @package ShapeLMS
 * @version 1.0.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ShapeLMS\Frontend\Dashboard;

$shapelms_base     = $args['base'];
$shapelms_values   = $args['values'];
$shapelms_defaults = isset( $args['defaults'] ) ? (array) $args['defaults'] : array();
$shapelms_segments = ! empty( $args['segments'] ) ? $args['segments'] : null;
$shapelms_selects  = ! empty( $args['selects'] ) ? $args['selects'] : array();
$shapelms_sort     = ! empty( $args['sort'] ) ? $args['sort'] : array();
$shapelms_seg_key  = $shapelms_segments ? $shapelms_segments['param'] : '';
$shapelms_keep     = Dashboard::list_keep( $shapelms_values, $shapelms_defaults );

// Everything except the segment, so a segment tab keeps the rest of the search.
$shapelms_keep_rest = $shapelms_keep;
unset( $shapelms_keep_rest[ $shapelms_seg_key ] );

// The form sends GET to the dashboard page, so the page's own query args travel as hidden fields.
$shapelms_action = strtok( $shapelms_base, '?' );
$shapelms_hidden = array();
wp_parse_str( (string) wp_parse_url( $shapelms_base, PHP_URL_QUERY ), $shapelms_hidden );

$shapelms_has_form = ! empty( $args['search'] ) || $shapelms_selects || ! empty( $args['dates'] ) || $shapelms_sort;
?>
<?php if ( ! empty( $args['stats'] ) ) : ?>
	<div class="shapelms-stats shapelms-list-stats">
		<?php foreach ( $args['stats'] as $shapelms_stat ) : ?>
			<div class="shapelms-stat"><span><?php echo esc_html( $shapelms_stat[0] ); ?></span><strong><?php echo esc_html( (string) $shapelms_stat[1] ); ?></strong></div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( $shapelms_segments ) : ?>
	<nav class="shapelms-segments shapelms-list-segments" aria-label="<?php echo esc_attr( $shapelms_segments['label'] ); ?>">
		<?php foreach ( $shapelms_segments['items'] as $shapelms_key => $shapelms_item ) : ?>
			<?php
			$shapelms_key    = (string) $shapelms_key;
			$shapelms_active = $shapelms_key === (string) $shapelms_values[ $shapelms_seg_key ];
			if ( ! empty( $shapelms_segments['hide_empty'] ) && '' !== $shapelms_key && ! $shapelms_active && 0 === (int) $shapelms_item[1] ) {
				continue;
			}
			$shapelms_url = add_query_arg( array_merge( $shapelms_keep_rest, '' === $shapelms_key ? array() : array( $shapelms_seg_key => $shapelms_key ) ), $shapelms_base );
			?>
			<a class="shapelms-segments__item<?php echo $shapelms_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $shapelms_url ); ?>"<?php echo $shapelms_active ? ' aria-current="page"' : ''; ?>>
				<?php echo esc_html( $shapelms_item[0] ); ?>
				<?php if ( null !== $shapelms_item[1] ) : ?>
					<span class="shapelms-segments__count"><?php echo esc_html( number_format_i18n( (int) $shapelms_item[1] ) ); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
<?php endif; ?>

<?php if ( $shapelms_has_form ) : ?>
	<form class="shapelms-attempt-filters shapelms-list-filters" method="get" action="<?php echo esc_url( $shapelms_action ); ?>" role="search" data-shapelms-list-filters>
		<?php foreach ( $shapelms_hidden as $shapelms_name => $shapelms_value ) : ?>
			<?php if ( is_string( $shapelms_value ) ) : ?>
				<input type="hidden" name="<?php echo esc_attr( (string) $shapelms_name ); ?>" value="<?php echo esc_attr( $shapelms_value ); ?>">
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $shapelms_seg_key && isset( $shapelms_keep[ $shapelms_seg_key ] ) ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $shapelms_seg_key ); ?>" value="<?php echo esc_attr( $shapelms_keep[ $shapelms_seg_key ] ); ?>">
		<?php endif; ?>

		<?php if ( ! empty( $args['search'] ) ) : ?>
			<label class="shapelms-attempt-filters__field shapelms-attempt-filters__field--search">
				<span class="screen-reader-text"><?php echo esc_html( $args['search']['label'] ); ?></span>
				<input class="shapelms-input" type="search" name="q" value="<?php echo esc_attr( (string) $shapelms_values['q'] ); ?>" placeholder="<?php echo esc_attr( $args['search']['placeholder'] ); ?>">
			</label>
		<?php endif; ?>

		<?php foreach ( $shapelms_selects as $shapelms_select ) : ?>
			<?php
			// A select with a single choice and nothing chosen adds nothing.
			if ( count( $shapelms_select['options'] ) < 2 && empty( $shapelms_values[ $shapelms_select['param'] ] ) ) {
				continue;
			}
			?>
			<label class="shapelms-attempt-filters__field">
				<span class="screen-reader-text"><?php echo esc_html( $shapelms_select['label'] ); ?></span>
				<select class="shapelms-input" name="<?php echo esc_attr( $shapelms_select['param'] ); ?>" data-shapelms-autosubmit<?php echo ! empty( $shapelms_select['depends'] ) ? ' data-shapelms-depends="' . esc_attr( $shapelms_select['depends'] ) . '"' : ''; ?>>
					<option value=""><?php echo esc_html( $shapelms_select['all'] ); ?></option>
					<?php foreach ( $shapelms_select['options'] as $shapelms_value => $shapelms_label ) : ?>
						<option value="<?php echo esc_attr( (string) $shapelms_value ); ?>" <?php selected( (string) $shapelms_values[ $shapelms_select['param'] ], (string) $shapelms_value ); ?>><?php echo esc_html( $shapelms_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>

		<?php if ( ! empty( $args['dates'] ) ) : ?>
			<fieldset class="shapelms-attempt-filters__dates">
				<legend class="screen-reader-text"><?php esc_html_e( 'Date range', 'shapelms' ); ?></legend>
				<input class="shapelms-input" type="date" name="from" value="<?php echo esc_attr( (string) $shapelms_values['from'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'From date', 'shapelms' ); ?>">
				<span aria-hidden="true">–</span>
				<input class="shapelms-input" type="date" name="to" value="<?php echo esc_attr( (string) $shapelms_values['to'] ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'To date', 'shapelms' ); ?>">
			</fieldset>
		<?php endif; ?>

		<?php if ( $shapelms_sort ) : ?>
			<label class="shapelms-attempt-filters__field">
				<span class="screen-reader-text"><?php esc_html_e( 'Sort by', 'shapelms' ); ?></span>
				<select class="shapelms-input" name="sort" data-shapelms-autosubmit>
					<?php foreach ( $shapelms_sort as $shapelms_key => $shapelms_label ) : ?>
						<option value="<?php echo esc_attr( $shapelms_key ); ?>" <?php selected( (string) $shapelms_values['sort'], $shapelms_key ); ?>><?php echo esc_html( $shapelms_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>

		<div class="shapelms-attempt-filters__actions">
			<?php if ( ! empty( $args['search'] ) || ! empty( $args['dates'] ) ) : ?>
				<button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Apply', 'shapelms' ); ?></button>
			<?php else : ?>
				<noscript><button type="submit" class="shapelms-btn shapelms-btn--primary"><?php esc_html_e( 'Apply', 'shapelms' ); ?></button></noscript>
			<?php endif; ?>
			<?php if ( $shapelms_keep ) : ?>
				<a class="shapelms-attempt-filters__clear" href="<?php echo esc_url( $shapelms_base ); ?>"><?php esc_html_e( 'Clear all', 'shapelms' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
<?php endif; ?>
