<?php
/**
 * Overview screen: what ShapeLMS (free) includes and what ShapeLMS Pro adds.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A plain PHP screen (no React bundle) with a Free vs Pro comparison table.
 */
class Overview {

	/**
	 * Submenu slug.
	 */
	const SLUG = 'shapelms-overview';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'shapelms_admin_screen_kind', array( $this, 'screen_kind' ), 10, 2 );
	}

	/**
	 * Whether ShapeLMS Pro is active.
	 *
	 * @return bool
	 */
	public static function has_pro() {
		return defined( 'SHAPELMS_PRO_VERSION' );
	}

	/**
	 * This screen is rendered in PHP, so it loads no React bundle.
	 *
	 * @param string          $kind   Screen kind.
	 * @param \WP_Screen|null $screen Current screen.
	 * @return string
	 */
	public function screen_kind( $kind, $screen ) {
		return $this->is_screen( $screen ) ? '' : $kind;
	}

	/**
	 * Loads the screen's stylesheet.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->is_screen( get_current_screen() ) ) {
			return;
		}

		wp_enqueue_style( 'shapelms-admin-overview', SHAPELMS_URL . 'assets/css/admin-overview.css', array(), SHAPELMS_VERSION );
	}

	/**
	 * Whether a screen is this one.
	 *
	 * @param \WP_Screen|null $screen Screen.
	 * @return bool
	 */
	private function is_screen( $screen ) {
		return $screen && false !== strpos( (string) $screen->id, self::SLUG );
	}

	/**
	 * Comparison rows, grouped. Each row: [ feature, in free, in Pro ].
	 *
	 * @return array<int, array{title: string, rows: array<int, array{0: string, 1: bool, 2: bool}>}>
	 */
	public static function groups() {
		$groups = array(
			array(
				'title' => __( 'Course building', 'shapelms' ),
				'rows'  => array(
					array( __( 'Drag-and-drop course builder with topics, lessons and quizzes', 'shapelms' ), true, true ),
					array( __( 'Video lessons (YouTube, Vimeo, self-hosted, embed), attachments and free previews', 'shapelms' ), true, true ),
					array( __( 'Course level, duration, requirements, outcomes and intro video', 'shapelms' ), true, true ),
					array( __( 'Course categories and tags', 'shapelms' ), true, true ),
					array( __( 'Gutenberg blocks and Elementor widgets', 'shapelms' ), true, true ),
					array( __( 'Assignments with file uploads and rubric grading', 'shapelms' ), false, true ),
					array( __( 'Content drip: release lessons on a date or days after enrollment', 'shapelms' ), false, true ),
					array( __( 'Live lessons with Zoom and Google Meet', 'shapelms' ), false, true ),
				),
			),
			array(
				'title' => __( 'Quizzes', 'shapelms' ),
				'rows'  => array(
					array( __( 'Single choice, multiple choice, true/false, short answer and fill-in-the-blank', 'shapelms' ), true, true ),
					array( __( 'Image choice and image matching questions', 'shapelms' ), true, true ),
					array( __( 'Time limits, attempt limits, pass marks and random order', 'shapelms' ), true, true ),
					array( __( 'Server-side grading', 'shapelms' ), true, true ),
					array( __( 'Essay, matching, ordering, hotspot, drag-and-drop, audio/video and math (LaTeX) questions', 'shapelms' ), false, true ),
					array( __( 'Per-question timers and minimum time on lessons', 'shapelms' ), false, true ),
					array( __( 'Manual grading and re-grading with feedback', 'shapelms' ), false, true ),
					array( __( 'Question bank with random question pools and CSV import/export', 'shapelms' ), false, true ),
				),
			),
			array(
				'title' => __( 'Students', 'shapelms' ),
				'rows'  => array(
					array( __( 'Enrollment, progress tracking and resume where you left off', 'shapelms' ), true, true ),
					array( __( 'Sequential learning and prerequisite courses', 'shapelms' ), true, true ),
					array( __( 'Front-end sign in, sign up and password reset pages', 'shapelms' ), true, true ),
					array( __( 'Student dashboard, wishlist, reviews, lesson Q&A and announcements', 'shapelms' ), true, true ),
					array( __( 'Course access duration (for example 6 months or 1 year)', 'shapelms' ), false, true ),
					array( __( 'Certificates with a drag-and-drop designer and public verification', 'shapelms' ), false, true ),
					array( __( 'Weighted gradebook with letter grades', 'shapelms' ), false, true ),
				),
			),
			array(
				'title' => __( 'Instructors', 'shapelms' ),
				'rows'  => array(
					array( __( 'Instructor registration with admin approval', 'shapelms' ), true, true ),
					array( __( 'Instructor dashboard and multiple instructors per course', 'shapelms' ), true, true ),
					array( __( 'Instructor earnings, commission rules and withdrawals', 'shapelms' ), false, true ),
					array( __( 'Course teams with co-author permissions and revenue split', 'shapelms' ), false, true ),
					array( __( 'Front-end course builder', 'shapelms' ), false, true ),
				),
			),
			array(
				'title' => __( 'Selling', 'shapelms' ),
				'rows'  => array(
					array( __( 'Free and paid courses', 'shapelms' ), true, true ),
					array( __( 'Built-in checkout: Stripe, PayPal, cash on delivery and bank transfer', 'shapelms' ), true, true ),
					array( __( 'WooCommerce integration', 'shapelms' ), true, true ),
					array( __( 'Course bundles', 'shapelms' ), false, true ),
					array( __( 'Membership plans and auto-renewing subscriptions', 'shapelms' ), false, true ),
				),
			),
			array(
				'title' => __( 'Reports and tools', 'shapelms' ),
				'rows'  => array(
					array( __( 'Reports: enrollments, completions and revenue', 'shapelms' ), true, true ),
					array( __( 'Email notifications with editable templates', 'shapelms' ), true, true ),
					array( __( 'REST API, WP-CLI, course import/export and sample courses', 'shapelms' ), true, true ),
					array( __( 'GDPR export and erasure, translation-ready and RTL-ready', 'shapelms' ), true, true ),
					array( __( 'Course reports: drop-off by lesson, hardest questions, revenue over time and CSV export', 'shapelms' ), false, true ),
				),
			),
		);

		/**
		 * Filters the Free vs Pro comparison on the Overview screen.
		 *
		 * @param array $groups Groups of [ feature, in free, in Pro ] rows.
		 */
		return apply_filters( 'shapelms_overview_groups', $groups );
	}

	/**
	 * Renders the screen.
	 *
	 * @return void
	 */
	public function render() {
		$has_pro = self::has_pro();
		?>
		<div class="wrap shapelms-overview">
			<hr class="wp-header-end">

			<div class="shapelms-overview__hero">
				<div>
					<h1><?php esc_html_e( 'ShapeLMS Free vs Pro', 'shapelms' ); ?></h1>
					<p>
						<?php
						if ( $has_pro ) {
							esc_html_e( 'ShapeLMS Pro is active. Every feature below is available on your site.', 'shapelms' );
						} else {
							esc_html_e( 'Everything you need to run an online school is free. ShapeLMS Pro adds advanced quizzes, certificates, memberships, bundles, live lessons and more.', 'shapelms' );
						}
						?>
					</p>
				</div>
				<?php if ( $has_pro ) : ?>
					<span class="shapelms-overview__badge"><?php esc_html_e( 'Pro active', 'shapelms' ); ?></span>
				<?php else : ?>
					<a class="button button-primary button-hero" href="<?php echo esc_url( Menu::PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get ShapeLMS Pro', 'shapelms' ); ?></a>
				<?php endif; ?>
			</div>

			<table class="shapelms-overview__table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Feature', 'shapelms' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Free', 'shapelms' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Pro', 'shapelms' ); ?></th>
					</tr>
				</thead>
				<?php foreach ( self::pro_first( self::groups() ) as $group ) : ?>
					<tbody>
						<tr class="shapelms-overview__group">
							<th scope="colgroup" colspan="3"><?php echo esc_html( $group['title'] ); ?></th>
						</tr>
						<?php foreach ( $group['rows'] as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row[0] ); ?></td>
								<td><?php self::icon( ! empty( $row[1] ) ); ?></td>
								<td><?php self::icon( ! empty( $row[2] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				<?php endforeach; ?>
			</table>

			<?php if ( ! $has_pro ) : ?>
				<div class="shapelms-overview__cta">
					<p><?php esc_html_e( 'Ready for more? Upgrade to ShapeLMS Pro and unlock every feature.', 'shapelms' ); ?></p>
					<a class="button button-primary" href="<?php echo esc_url( Menu::PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get ShapeLMS Pro', 'shapelms' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Moves every Pro-only row into one "ShapeLMS Pro" section at the top, so the red
	 * crosses sit together. Rows keep their order; sections left empty are dropped.
	 *
	 * @param array<int, array{title: string, rows: array}> $groups Groups.
	 * @return array<int, array{title: string, rows: array}>
	 */
	private static function pro_first( $groups ) {
		$pro  = array();
		$rest = array();

		foreach ( (array) $groups as $group ) {
			$free = array();

			foreach ( (array) $group['rows'] as $row ) {
				if ( empty( $row[1] ) ) {
					$pro[] = $row;
				} else {
					$free[] = $row;
				}
			}

			if ( $free ) {
				$rest[] = array(
					'title' => $group['title'],
					'rows'  => $free,
				);
			}
		}

		if ( ! $pro ) {
			return $rest;
		}

		return array_merge(
			array(
				array(
					'title' => __( 'ShapeLMS Pro', 'shapelms' ),
					'rows'  => $pro,
				),
			),
			$rest
		);
	}

	/**
	 * Prints a green check or a red cross.
	 *
	 * @param bool $yes Included.
	 * @return void
	 */
	private static function icon( $yes ) {
		if ( $yes ) {
			echo '<span class="shapelms-overview__icon is-yes" role="img" aria-label="' . esc_attr__( 'Included', 'shapelms' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12.5l4 4 8-9" /></svg></span>';
			return;
		}

		echo '<span class="shapelms-overview__icon is-no" role="img" aria-label="' . esc_attr__( 'Not included', 'shapelms' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 8l8 8M16 8l-8 8" /></svg></span>';
	}
}
