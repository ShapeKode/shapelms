<?php
/**
 * Learning page (lesson or quiz) with curriculum sidebar.
 *
 * Every part of the page is a hooked section (see includes/template-functions.php): to change
 * one, override its file in theme/shapelms/learn/ or move it with remove_action / add_action.
 *
 *     shapelms_learn_bar      sidebar toggle 10, course link 20, progress 30, dashboard link 40
 *     shapelms_learn_sidebar  curriculum 10
 *     shapelms_learn_content  locked notice 5, title 10, lesson / quiz / add-on item 20
 *     shapelms_learn_footer   previous 10, mark as complete 20, next 30
 *
 * Override: theme/shapelms/learn.php
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

the_post();

$shapelms_context = shapelms_learn_context();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'shapelms-learn-body' ); ?>>
<?php wp_body_open(); ?>

<?php
$shapelms_data_values = \ShapeLMS\Frontend\Frontend::data_values(
	array(
		'course-id' => (string) $shapelms_context['course_id'],
		'item-id'   => (string) $shapelms_context['item_id'],
		'item-type' => $shapelms_context['item_type'],
		'next-url'  => $shapelms_context['neighbors']['next'] ? (string) get_permalink( $shapelms_context['neighbors']['next'] ) : '',
		'autoplay'  => $shapelms_context['autoplay'] ? '1' : '0',
	)
);
?>
<div class="shapelms-learn" id="shapelms-learn" <?php \ShapeLMS\Frontend\Frontend::print_data_attributes( $shapelms_data_values ); ?>>
	<header class="shapelms-learn__bar">
		<?php
		/**
		 * Top bar of the learning page.
		 *
		 * @param array $context Learn page context, see shapelms_learn_context().
		 */
		do_action( 'shapelms_learn_bar', $shapelms_context );
		?>
	</header>

	<div class="shapelms-learn__body">
		<aside class="shapelms-learn__sidebar" id="shapelms-learn-sidebar">
			<?php
			/**
			 * Sidebar of the learning page (course content).
			 *
			 * @param array $context Learn page context.
			 */
			do_action( 'shapelms_learn_sidebar', $shapelms_context );
			?>
		</aside>

		<main class="shapelms-learn__main">
			<article class="shapelms-learn__content">
				<?php
				/**
				 * Lesson / quiz area of the learning page.
				 *
				 * @param array $context Learn page context.
				 */
				do_action( 'shapelms_learn_content', $shapelms_context );

				/**
				 * Fires at the end of the lesson / quiz content, above the Previous / Next bar.
				 *
				 * @param int $item_id   Item id.
				 * @param int $course_id Course id.
				 */
				do_action( 'shapelms_learn_content_after', $shapelms_context['item_id'], $shapelms_context['course_id'] );
				?>
			</article>

			<footer class="shapelms-learn__footer">
				<?php
				/**
				 * Previous / Next bar of the learning page.
				 *
				 * @param array $context Learn page context.
				 */
				do_action( 'shapelms_learn_footer', $shapelms_context );
				?>
			</footer>

			<?php
			/**
			 * Fires below the lesson/quiz content (Q&A hooks here).
			 *
			 * @param int $item_id   Item id.
			 * @param int $course_id Course id.
			 */
			do_action( 'shapelms_learn_after', $shapelms_context['item_id'], $shapelms_context['course_id'] );
			?>
		</main>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
