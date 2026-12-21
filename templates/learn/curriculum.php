<?php
/**
 * Learn page: course content (topics and their lessons, quizzes and other items).
 *
 * Override: theme/shapelms/learn/curriculum.php
 *
 * @var array $args { context: see shapelms_learn_context() }
 *
 * @package ShapeLMS
 * @version 1.0.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shapelms_context   = isset( $args['context'] ) ? (array) $args['context'] : shapelms_learn_context();
$shapelms_item_id   = $shapelms_context['item_id'];
$shapelms_course_id = $shapelms_context['course_id'];
$shapelms_statuses  = $shapelms_context['statuses'];
$shapelms_locked    = $shapelms_context['locked'];
$shapelms_lock_msgs = $shapelms_context['lock_messages'];
$shapelms_enrolled  = $shapelms_context['enrolled'];
$shapelms_reader    = $shapelms_context['reader'];
?>
<nav aria-label="<?php esc_attr_e( 'Course content', 'shapelms' ); ?>">
	<?php foreach ( $shapelms_context['tree'] as $shapelms_topic ) : ?>
		<?php
		$shapelms_open_topic = false;
		foreach ( $shapelms_topic['items'] as $shapelms_check ) {
			if ( (int) $shapelms_check['id'] === $shapelms_item_id ) {
				$shapelms_open_topic = true;
			}
		}
		?>
		<details class="shapelms-learn__topic" <?php echo $shapelms_open_topic ? 'open' : ''; ?>>
			<summary><?php echo esc_html( $shapelms_topic['title'] ); ?></summary>
			<ul>
				<?php foreach ( $shapelms_topic['items'] as $shapelms_item ) : ?>
					<?php
					$shapelms_item_done = isset( $shapelms_statuses[ $shapelms_item['id'] ] ) && 'completed' === $shapelms_statuses[ $shapelms_item['id'] ];
					$shapelms_item_lock = in_array( (int) $shapelms_item['id'], $shapelms_locked, true );
					$shapelms_can_open  = ! $shapelms_item_lock && ( $shapelms_enrolled || ! empty( $shapelms_item['preview'] ) || current_user_can( 'shapelms_edit_course', $shapelms_course_id ) || ( $shapelms_reader && \ShapeLMS\Services\CourseService::is_public_item( $shapelms_course_id, $shapelms_item['type'] ) ) );
					?>
					<li class="shapelms-learn__item shapelms-learn__item--<?php echo esc_attr( $shapelms_item['type'] ); ?><?php echo $shapelms_item_done ? ' is-done' : ''; ?><?php echo $shapelms_item_lock ? ' is-locked' : ''; ?><?php echo (int) $shapelms_item['id'] === $shapelms_item_id ? ' is-current' : ''; ?>" data-item-id="<?php echo esc_attr( (string) $shapelms_item['id'] ); ?>"<?php echo $shapelms_item_lock && $shapelms_enrolled ? ' data-item-url="' . esc_url( $shapelms_item['url'] ) . '"' : ''; ?>>
						<?php if ( $shapelms_can_open ) : ?>
							<a href="<?php echo esc_url( $shapelms_item['url'] ); ?>" <?php echo (int) $shapelms_item['id'] === $shapelms_item_id ? 'aria-current="page"' : ''; ?>>
								<span class="shapelms-learn__check" aria-hidden="true"></span>
								<span class="shapelms-learn__item-title"><?php echo esc_html( $shapelms_item['title'] ); ?></span>
								<?php if ( ! empty( $shapelms_item['duration'] ) ) : ?>
									<span class="shapelms-muted"><?php echo esc_html( shapelms_format_duration( $shapelms_item['duration'] ) ); ?></span>
								<?php endif; ?>
							</a>
						<?php else : ?>
							<span class="shapelms-learn__locked" title="<?php echo $shapelms_item_lock ? esc_attr( $shapelms_lock_msgs[ (int) $shapelms_item['id'] ] ?? '' ) : esc_attr__( 'Enroll to unlock', 'shapelms' ); ?>">
								<span class="shapelms-learn__lock-icon" aria-hidden="true"></span>
								<span class="shapelms-learn__item-title"><?php echo esc_html( $shapelms_item['title'] ); ?></span>
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
	<?php endforeach; ?>
</nav>
