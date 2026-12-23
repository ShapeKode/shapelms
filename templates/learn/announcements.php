<?php
/**
 * Learning page: announcements button in the top bar and the side panel it opens.
 *
 * Items posted after the student last opened the panel are marked new. More pages load
 * from shapelms/v1/announcements/feed.
 *
 * Override: theme/shapelms/learn/announcements.php
 *
 * @var array $args { course_id, items, total, pages, unread, seen_at }
 *
 * @package ShapeLMS
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_unread  = (int) $args['unread'];
$shapelms_seen_at = (int) $args['seen_at'];
$shapelms_label   = $shapelms_unread
	/* translators: %d: number of new announcements */
	? sprintf( _n( 'Announcements, %d new', 'Announcements, %d new', $shapelms_unread, 'shapelms' ), $shapelms_unread )
	: __( 'Announcements', 'shapelms' );
?>
<button type="button" class="shapelms-learn__news" aria-haspopup="dialog" aria-controls="shapelms-news" aria-label="<?php echo esc_attr( $shapelms_label ); ?>" data-shapelms-news-open data-course-id="<?php echo esc_attr( (string) (int) $args['course_id'] ); ?>" data-user-id="<?php echo esc_attr( (string) get_current_user_id() ); ?>"<?php echo $shapelms_unread ? ' data-unread="1"' : ''; ?>>
	<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>
	<?php if ( $shapelms_unread ) : ?>
		<span class="shapelms-learn__news-count" aria-hidden="true"><?php echo esc_html( $shapelms_unread > 9 ? '9+' : (string) $shapelms_unread ); ?></span>
	<?php endif; ?>
</button>

<dialog class="shapelms-news" id="shapelms-news" aria-labelledby="shapelms-news-title">
	<div class="shapelms-news__head">
		<div>
			<h2 class="shapelms-news__title" id="shapelms-news-title"><?php esc_html_e( 'Course announcements', 'shapelms' ); ?></h2>
			<p class="shapelms-news__sub">
				<?php
				/* translators: %d: number of announcements */
				echo esc_html( sprintf( _n( '%d announcement from your instructors', '%d announcements from your instructors', (int) $args['total'], 'shapelms' ), (int) $args['total'] ) );
				?>
			</p>
		</div>
		<button type="button" class="shapelms-news__close" data-shapelms-news-close>
			<span class="screen-reader-text"><?php esc_html_e( 'Close', 'shapelms' ); ?></span>
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
		</button>
	</div>

	<ol class="shapelms-news__list" data-shapelms-news-list data-seen-at="<?php echo esc_attr( (string) $shapelms_seen_at ); ?>" data-page="1" data-pages="<?php echo esc_attr( (string) (int) $args['pages'] ); ?>">
		<?php foreach ( $args['items'] as $shapelms_item ) : ?>
			<?php $shapelms_new = $shapelms_item['time'] > $shapelms_seen_at && get_current_user_id() !== $shapelms_item['author_id']; ?>
			<li class="shapelms-news__item<?php echo $shapelms_new ? ' is-new' : ''; ?>">
				<p class="shapelms-news__meta">
					<?php if ( $shapelms_new ) : ?>
						<span class="shapelms-news__new"><?php esc_html_e( 'New', 'shapelms' ); ?></span>
					<?php endif; ?>
					<?php
					echo esc_html(
						$shapelms_item['edited']
							/* translators: 1: author, 2: date */
							? sprintf( __( '%1$s · %2$s · edited', 'shapelms' ), $shapelms_item['author'], $shapelms_item['date'] )
							/* translators: 1: author, 2: date */
							: sprintf( __( '%1$s · %2$s', 'shapelms' ), $shapelms_item['author'], $shapelms_item['date'] )
					);
					?>
				</p>
				<h3 class="shapelms-news__item-title"><?php echo esc_html( $shapelms_item['title'] ); ?></h3>
				<div class="shapelms-prose"><?php echo wp_kses_post( $shapelms_item['content'] ); ?></div>
			</li>
		<?php endforeach; ?>
	</ol>

	<?php if ( (int) $args['pages'] > 1 ) : ?>
		<div class="shapelms-news__more">
			<button type="button" class="shapelms-btn shapelms-btn--secondary" data-shapelms-news-more><?php esc_html_e( 'Show older', 'shapelms' ); ?></button>
			<p data-shapelms-news-message aria-live="polite"></p>
		</div>
	<?php endif; ?>
</dialog>
