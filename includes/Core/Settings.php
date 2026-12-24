<?php
/**
 * Schema-based settings.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores settings in a single option, validated against a schema modules can extend.
 */
class Settings {

	const OPTION = 'shapelms_settings';

	/**
	 * Cached settings.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $cache = null;

	/**
	 * Returns the settings schema.
	 *
	 * Each section: id => [ label, description, fields => [ key => [ label, type, default, options?, description? ] ] ].
	 * Types: text, textarea, number, checkbox, select, color, page, email, slug, secret, tax_rates.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function schema() {
		$schema = array(
			'general'    => array(
				'label'       => __( 'General', 'shapelms' ),
				'description' => __( 'Pages, course archive and data handling.', 'shapelms' ),
				'fields'      => array(
					'courses_per_page'         => array(
						'label'       => __( 'Courses per page', 'shapelms' ),
						'type'        => 'number',
						'default'     => 12,
						'min'         => 1,
						'max'         => 100,
						'description' => __( 'How many courses the course archive shows on each page on the front end.', 'shapelms' ),
					),
					'admin_per_page'           => array(
						'label'       => __( 'Pagination', 'shapelms' ),
						'type'        => 'number',
						'default'     => 20,
						'min'         => 5,
						'max'         => 100,
						'description' => __( 'Set the number of rows to be displayed per page in the admin list tables (courses, students, orders, instructors, quiz attempts).', 'shapelms' ),
					),
					'archive_layout'           => array(
						'label'       => __( 'Course archive layout', 'shapelms' ),
						'type'        => 'select',
						'default'     => 'sidebar',
						'options'     => array(
							'sidebar' => __( 'With filter sidebar (left)', 'shapelms' ),
							'top'     => __( 'No sidebar, filter bar above the courses', 'shapelms' ),
						),
						'description' => __( 'Where the search and filter controls appear on the course archive.', 'shapelms' ),
					),
					'archive_columns'          => array(
						'label'       => __( 'Courses per row', 'shapelms' ),
						'type'        => 'select',
						'default'     => '3',
						'options'     => array(
							'2' => __( '2 columns', 'shapelms' ),
							'3' => __( '3 columns', 'shapelms' ),
							'4' => __( '4 columns', 'shapelms' ),
						),
						'description' => __( 'On large screens. Smaller screens show fewer columns automatically.', 'shapelms' ),
					),
					'course_slug'              => array(
						'label'       => __( 'Course URL slug', 'shapelms' ),
						'type'        => 'slug',
						'default'     => 'courses',
						'description' => __( 'Save permalinks after changing this.', 'shapelms' ),
					),
					'category_slug'            => array(
						'label'       => __( 'Course category URL slug', 'shapelms' ),
						'type'        => 'slug',
						'default'     => 'course-category',
						'description' => __( 'First part of category page URLs, e.g. /course-category/{category}/. Change it if another plugin uses the same slug.', 'shapelms' ),
					),
					'tag_slug'                 => array(
						'label'       => __( 'Course tag URL slug', 'shapelms' ),
						'type'        => 'slug',
						'default'     => 'course-tag',
						'description' => __( 'First part of tag page URLs, e.g. /course-tag/{tag}/. Change it if another plugin uses the same slug.', 'shapelms' ),
					),
					'dashboard_page'           => array(
						'label'   => __( 'Dashboard page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'checkout_page'            => array(
						'label'   => __( 'Checkout page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'cart_page'                => array(
						'label'   => __( 'Cart page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'instructor_register_page' => array(
						'label'   => __( 'Instructor registration page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'login_page'               => array(
						'label'   => __( 'Sign in page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'register_page'            => array(
						'label'   => __( 'Sign up page', 'shapelms' ),
						'type'    => 'page',
						'default' => 0,
					),
					'student_registration'     => array(
						'label'       => __( 'Allow student registration', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Lets visitors create a student account on the Sign up page. WordPress\'s own "Anyone can register" option (Settings → General) must also be on.', 'shapelms' ),
					),
					'auth_layout'              => array(
						'label'       => __( 'Sign in / Sign up page layout', 'shapelms' ),
						'type'        => 'select',
						'default'     => 'standalone',
						'options'     => array(
							'standalone' => __( 'Standalone (site logo, form, no theme header)', 'shapelms' ),
							'theme'      => __( 'Inside the theme layout', 'shapelms' ),
						),
						'description' => __( 'Standalone gives a clean, focused page on any theme. Choose the theme layout to keep your header and footer.', 'shapelms' ),
					),
					'front_login'              => array(
						'label'       => __( 'Use the Sign in page for all login links', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Theme and WordPress login, registration and lost-password links point to the ShapeLMS pages instead of wp-login.php. Administrators can still open wp-login.php directly.', 'shapelms' ),
					),
					'delete_data_on_uninstall' => array(
						'label'       => __( 'Delete all data on uninstall', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Removes courses, enrollments, progress and orders when the plugin is deleted.', 'shapelms' ),
					),
				),
			),
			'course'     => array(
				'label'       => __( 'Courses & learning', 'shapelms' ),
				'description' => __( 'How students learn and complete courses.', 'shapelms' ),
				'fields'      => array(
					'enable_reviews'              => array(
						'label'   => __( 'Enable course reviews', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'enable_qa'                   => array(
						'label'   => __( 'Enable course Q&A', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'enable_wishlist'             => array(
						'label'   => __( 'Enable wishlist', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'autoplay_next'               => array(
						'label'   => __( 'Go to the next lesson after completing one', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'completion_requires_quizzes' => array(
						'label'   => __( 'Require passing all quizzes to complete a course', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'course_retake'               => array(
						'label'       => __( 'Allow course retake', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Students who completed a course can start it over. Their lessons and quizzes reset; earlier quiz attempts stay visible to instructors but no longer count.', 'shapelms' ),
					),
					'manual_completion'           => array(
						'label'       => __( 'Let students mark a course complete', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Adds a Complete course button to the course page, so enrolled students can finish a course before every lesson and quiz is done. Off: a course completes by itself when everything is done.', 'shapelms' ),
					),
					'course_breadcrumbs'          => array(
						'label'   => __( 'Show breadcrumbs on course pages', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'course_share'                => array(
						'label'   => __( 'Show share buttons on course pages', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'course_tags'                 => array(
						'label'   => __( 'Show tags on course pages', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'description_show_more'       => array(
						'label'       => __( 'Fold long course descriptions', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'A long description shows its first part with a Show more button.', 'shapelms' ),
					),
					'open_graph'                  => array(
						'label'       => __( 'Add social sharing tags to course pages', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Open Graph and X (Twitter) tags give shared course links a title, description and image. Skipped when an SEO plugin already adds them.', 'shapelms' ),
					),
					'sequential_learning'         => array(
						'label'       => __( 'Sequential learning', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Lock each lesson and quiz until the previous one is completed. Each course can override this in its builder settings.', 'shapelms' ),
					),
				),
			),
			'instructor' => array(
				'label'       => __( 'Instructors', 'shapelms' ),
				'description' => __( 'Instructor registration and permissions.', 'shapelms' ),
				'fields'      => array(
					'allow_registration' => array(
						'label'   => __( 'Allow instructor registration', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'require_approval'   => array(
						'label'   => __( 'Require admin approval for new instructors', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					'can_publish'        => array(
						'label'       => __( 'Instructors can publish courses without review', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'When off, instructor courses are submitted as pending for an admin to publish.', 'shapelms' ),
					),
					'can_delete'         => array(
						'label'       => __( 'Instructors can trash their courses', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Only the course author can trash a course; co-instructors never can.', 'shapelms' ),
					),
					'public_profile'     => array(
						'label'       => __( 'Public instructor profiles', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'The instructor link on courses opens a profile page with the cover photo, bio, stats and courses, in place of the theme\'s author archive.', 'shapelms' ),
					),
				),
			),
			'commerce'   => array(
				'label'       => __( 'Selling', 'shapelms' ),
				'description' => __( 'Choose how paid courses are sold.', 'shapelms' ),
				'fields'      => array(
					'engine'                 => array(
						'label'   => __( 'Commerce engine', 'shapelms' ),
						'type'    => 'select',
						'default' => 'native',
						'options' => array(
							'native'      => __( 'Native Checkout', 'shapelms' ),
							'woocommerce' => __( 'WooCommerce', 'shapelms' ),
						),
					),
					'buy_now'                => array(
						'label'       => __( 'Enable "Buy Now" button', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Allow users to purchase courses directly without adding them to the cart. When off, the course page shows "Add to cart" instead.', 'shapelms' ),
					),
					'woo_auto_complete'      => array(
						'label'       => __( 'Complete paid WooCommerce course orders automatically', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'description' => __( 'Students get access as soon as an online payment goes through. Cash on delivery, bank transfer and check orders still wait until you mark them completed.', 'shapelms' ),
					),
					'woo_redirect_courses'   => array(
						'label'       => __( 'Redirect to courses after a completed WooCommerce order', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Students go from the order received page to their courses in the dashboard. Orders that are not completed yet stay on the order received page.', 'shapelms' ),
					),
					'currency'               => array(
						'label'   => __( 'Currency', 'shapelms' ),
						'type'    => 'select',
						'default' => 'USD',
						'options' => \ShapeLMS\Services\CurrencyService::currency_options(),
					),
					'currency_position'      => array(
						'label'   => __( 'Currency symbol position', 'shapelms' ),
						'type'    => 'select',
						'default' => 'left',
						'options' => array(
							'left'        => __( 'Left ($99)', 'shapelms' ),
							'right'       => __( 'Right (99$)', 'shapelms' ),
							'left_space'  => __( 'Left with space ($ 99)', 'shapelms' ),
							'right_space' => __( 'Right with space (99 $)', 'shapelms' ),
						),
					),
					'decimals'               => array(
						'label'   => __( 'Decimals', 'shapelms' ),
						'type'    => 'number',
						'default' => 2,
						'min'     => 0,
						'max'     => 4,
					),
					'stripe_enabled'         => array(
						'label'   => __( 'Enable Stripe', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => false,
						'tab'     => 'payments',
						'gateway' => 'stripe',
						'role'    => 'enabled',
					),
					'stripe_test_mode'       => array(
						'label'       => __( 'Test mode', 'shapelms' ),
						'option'      => __( 'Test', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'tab'         => 'payments',
						'gateway'     => 'stripe',
						'role'        => 'mode',
						'description' => __( 'Use your test keys (pk_test_ / sk_test_). No real money is charged. Turn this off and paste your live keys when you are ready to sell.', 'shapelms' ),
					),
					'stripe_publishable_key' => array(
						'label'       => __( 'Publishable key', 'shapelms' ),
						'type'        => 'text',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'stripe',
						'required'    => true,
						'placeholder' => 'pk_…',
					),
					'stripe_secret_key'      => array(
						'label'       => __( 'Secret key', 'shapelms' ),
						'type'        => 'secret',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'stripe',
						'required'    => true,
						'placeholder' => 'sk_…',
					),
					'stripe_webhook_secret'  => array(
						'label'       => __( 'Webhook signing secret', 'shapelms' ),
						'type'        => 'secret',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'stripe',
						'role'        => 'webhook',
						'placeholder' => 'whsec_…',
						'description' => __( 'Paste the secret that starts with whsec_, not the URL. Stripe shows it after you add the webhook URL above.', 'shapelms' ),
					),
					'paypal_enabled'         => array(
						'label'   => __( 'Enable PayPal', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => false,
						'tab'     => 'payments',
						'gateway' => 'paypal',
						'role'    => 'enabled',
					),
					'paypal_sandbox'         => array(
						'label'       => __( 'Sandbox mode', 'shapelms' ),
						'option'      => __( 'Sandbox', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => true,
						'tab'         => 'payments',
						'gateway'     => 'paypal',
						'role'        => 'mode',
						'description' => __( 'Use the credentials of a PayPal sandbox app. Turn this off and paste your live app credentials when you are ready to sell.', 'shapelms' ),
					),
					'paypal_client_id'       => array(
						'label'    => __( 'Client ID', 'shapelms' ),
						'type'     => 'text',
						'default'  => '',
						'tab'      => 'payments',
						'gateway'  => 'paypal',
						'required' => true,
					),
					'paypal_secret'          => array(
						'label'    => __( 'Secret', 'shapelms' ),
						'type'     => 'secret',
						'default'  => '',
						'tab'      => 'payments',
						'gateway'  => 'paypal',
						'required' => true,
					),
					'paypal_webhook_id'      => array(
						'label'       => __( 'Webhook ID', 'shapelms' ),
						'type'        => 'text',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'paypal',
						'role'        => 'webhook',
						'description' => __( 'Add the webhook URL above to your PayPal app, then paste the webhook ID PayPal shows. Subscribe to Checkout order approved and Payment capture completed, pending, denied, declined, refunded and reversed. Delayed payments and refunds are only processed when this is set.', 'shapelms' ),
					),
					'bacs_enabled'           => array(
						'label'   => __( 'Enable direct bank transfer', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => false,
						'tab'     => 'payments',
						'gateway' => 'bacs',
						'role'    => 'enabled',
					),
					'bacs_title'             => array(
						'label'       => __( 'Title', 'shapelms' ),
						'type'        => 'text',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'bacs',
						'description' => __( 'The name students see at checkout. Leave empty to use "Direct bank transfer".', 'shapelms' ),
					),
					'bacs_description'       => array(
						'label'   => __( 'Description', 'shapelms' ),
						'type'    => 'textarea',
						'default' => '',
						'tab'     => 'payments',
						'gateway' => 'bacs',
					),
					'bacs_instructions'      => array(
						'label'       => __( 'Instructions', 'shapelms' ),
						'type'        => 'textarea',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'bacs',
						'description' => __( 'Shown on the order page and in the email.', 'shapelms' ),
					),
					'bacs_account_details'   => array(
						'label'       => __( 'Bank account details', 'shapelms' ),
						'type'        => 'textarea',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'bacs',
						'required'    => true,
						'description' => __( 'Bank name, account name, account number and so on. Shown on the order page and in the email.', 'shapelms' ),
					),
					'cod_enabled'            => array(
						'label'   => __( 'Enable cash on delivery', 'shapelms' ),
						'type'    => 'checkbox',
						'default' => true,
						'tab'     => 'payments',
						'gateway' => 'cod',
						'role'    => 'enabled',
					),
					'cod_title'              => array(
						'label'       => __( 'Title', 'shapelms' ),
						'type'        => 'text',
						'default'     => '',
						'tab'         => 'payments',
						'gateway'     => 'cod',
						'description' => __( 'The name students see at checkout. Leave empty to use "Cash on delivery".', 'shapelms' ),
					),
					'cod_description'        => array(
						'label'   => __( 'Description', 'shapelms' ),
						'type'    => 'textarea',
						'default' => '',
						'tab'     => 'payments',
						'gateway' => 'cod',
					),
					'terms_page'             => array(
						'label'       => __( 'Terms and conditions page', 'shapelms' ),
						'type'        => 'page',
						'default'     => 0,
						'description' => __( 'When set, students must accept this page at checkout.', 'shapelms' ),
					),
				),
				// Payment method cards on the Payments tab (display only; values live in the fields above).
				'gateways'    => array(
					'stripe' => array(
						'label'       => __( 'Stripe', 'shapelms' ),
						'description' => __( 'Cards, Apple Pay and Google Pay. Students get access as soon as the payment succeeds.', 'shapelms' ),
						'color'       => '#635bff',
						'initial'     => 'S',
						'keys_url'    => 'https://dashboard.stripe.com/apikeys',
						'keys_label'  => __( 'Get your API keys', 'shapelms' ),
						'webhook'     => 'shapelms/v1/webhooks/stripe',
						'webhook_doc' => 'https://dashboard.stripe.com/webhooks',
					),
					'paypal' => array(
						'label'       => __( 'PayPal', 'shapelms' ),
						'description' => __( 'PayPal balance, cards and Pay Later through PayPal Checkout.', 'shapelms' ),
						'color'       => '#003087',
						'initial'     => 'P',
						'keys_url'    => 'https://developer.paypal.com/dashboard/applications',
						'keys_label'  => __( 'Get your app credentials', 'shapelms' ),
						'webhook'     => 'shapelms/v1/webhooks/paypal',
						'webhook_doc' => 'https://developer.paypal.com/dashboard/applications',
					),
					'bacs'   => array(
						'label'       => __( 'Direct bank transfer', 'shapelms' ),
						'description' => __( 'Students pay into your bank account. You complete the order in Orders to give access.', 'shapelms' ),
						'color'       => '#0f766e',
						'initial'     => 'B',
						'offline'     => true,
					),
					'cod'    => array(
						'label'       => __( 'Cash on delivery', 'shapelms' ),
						'description' => __( 'Students pay in person. You complete the order in Orders to give access.', 'shapelms' ),
						'color'       => '#b45309',
						'initial'     => 'C',
						'offline'     => true,
					),
				),
			),
			'tax'        => array(
				'label'       => __( 'Tax', 'shapelms' ),
				'description' => __( 'Charge tax on Native Checkout orders, by the billing country and state. WooCommerce orders use the WooCommerce tax settings.', 'shapelms' ),
				'fields'      => array(
					'enabled'            => array(
						'label'       => __( 'Charge tax', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'Students see the tax at checkout once they choose their country.', 'shapelms' ),
					),
					'prices_include_tax' => array(
						'label'       => __( 'Course prices include tax', 'shapelms' ),
						'type'        => 'checkbox',
						'default'     => false,
						'description' => __( 'On: the price you set is what students pay, and the tax is part of it. Off: the tax is added on top of the price.', 'shapelms' ),
					),
					'rates'              => array(
						'label'       => __( 'Tax rates', 'shapelms' ),
						'type'        => 'tax_rates',
						'default'     => array(),
						'countries'   => \ShapeLMS\Services\Countries::all(),
						'description' => __( 'A state rate is used before its country rate, and a country rate before the rate for all countries. Countries without a rate pay no tax.', 'shapelms' ),
					),
				),
			),
			'emails'     => array(
				'label'       => __( 'Emails', 'shapelms' ),
				'description' => __( 'Sender details and which notifications are sent.', 'shapelms' ),
				'fields'      => array(
					'from_name'   => array(
						'label'   => __( 'From name', 'shapelms' ),
						'type'    => 'text',
						'default' => get_bloginfo( 'name' ),
					),
					'from_email'  => array(
						'label'   => __( 'From email', 'shapelms' ),
						'type'    => 'email',
						'default' => get_bloginfo( 'admin_email' ),
					),
					'footer_text' => array(
						'label'   => __( 'Footer text', 'shapelms' ),
						'type'    => 'textarea',
						'default' => get_bloginfo( 'name' ),
					),
				),
			),
			'design'     => array(
				'label'       => __( 'Design', 'shapelms' ),
				'description' => __( 'Colors used by the course pages, player and dashboard.', 'shapelms' ),
				'fields'      => array(
					'primary_color' => array(
						'label'   => __( 'Primary color', 'shapelms' ),
						'type'    => 'color',
						'default' => '#3b5bdb',
					),
					'radius'        => array(
						'label'   => __( 'Corner radius (px)', 'shapelms' ),
						'type'    => 'number',
						'default' => 8,
						'min'     => 0,
						'max'     => 32,
					),
				),
			),
		);

		/**
		 * Filters the settings schema so modules can add sections and fields.
		 *
		 * @param array $schema Settings schema.
		 */
		return apply_filters( 'shapelms_settings_schema', $schema );
	}

	/**
	 * Returns all settings merged with defaults.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$all    = array();

		$pages = get_option( 'shapelms_pages', array() );
		$pages = is_array( $pages ) ? $pages : array();

		foreach ( self::schema() as $section_id => $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				$all[ $section_id ][ $key ] = isset( $stored[ $section_id ][ $key ] )
					? $stored[ $section_id ][ $key ]
					: $field['default'];

				// Page fields fall back to the pages created by the setup wizard.
				if ( 'page' === $field['type'] && empty( $all[ $section_id ][ $key ] ) ) {
					$page_key                   = str_replace( '_page', '', $key );
					$all[ $section_id ][ $key ] = isset( $pages[ $page_key ] ) ? (int) $pages[ $page_key ] : 0;
				}
			}
		}

		self::$cache = $all;

		return $all;
	}

	/**
	 * Rows per page for the admin list tables, kept within 5-100.
	 *
	 * @return int
	 */
	public static function admin_per_page() {
		return max( 5, min( 100, (int) self::get( 'general', 'admin_per_page', 20 ) ) );
	}

	/**
	 * Returns one setting.
	 *
	 * @param string $section Section id.
	 * @param string $key     Field key.
	 * @param mixed  $fallback Default when the field is unknown.
	 * @return mixed
	 */
	public static function get( $section, $key, $fallback = null ) {
		$all = self::all();

		return isset( $all[ $section ][ $key ] ) ? $all[ $section ][ $key ] : $fallback;
	}

	/**
	 * Returns settings safe to send to the admin app (secrets masked).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function for_client() {
		$all = self::all();

		foreach ( self::schema() as $section_id => $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				if ( 'secret' === $field['type'] && ! empty( $all[ $section_id ][ $key ] ) ) {
					$all[ $section_id ][ $key ] = '********';
				}
			}
		}

		return $all;
	}

	/**
	 * Validates and saves settings.
	 *
	 * @param array<string, mixed> $input Raw input keyed by section then field.
	 * @return array<string, array<string, mixed>> Saved settings.
	 */
	public static function save( array $input ) {
		$current = self::all();
		$clean   = $current;

		foreach ( self::schema() as $section_id => $section ) {
			if ( ! isset( $input[ $section_id ] ) || ! is_array( $input[ $section_id ] ) ) {
				continue;
			}

			foreach ( $section['fields'] as $key => $field ) {
				if ( ! array_key_exists( $key, $input[ $section_id ] ) ) {
					continue;
				}

				$value = $input[ $section_id ][ $key ];

				if ( 'secret' === $field['type'] && '********' === $value ) {
					continue;
				}

				$clean[ $section_id ][ $key ] = self::sanitize_field( $field, $value );
			}
		}

		/**
		 * Filters settings before they are saved.
		 *
		 * @param array $clean Sanitized settings.
		 * @param array $input Raw input.
		 */
		$clean = apply_filters( 'shapelms_save_settings', $clean, $input );

		update_option( self::OPTION, $clean );
		self::$cache = null;

		return self::all();
	}

	/**
	 * Sanitizes a value against its field definition.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Raw value.
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $value ) {
		switch ( $field['type'] ) {
			case 'checkbox':
				return rest_sanitize_boolean( $value );

			case 'page':
				// Only an existing page that is not in the trash; anything else unsets the field.
				$page_id = absint( $value );
				return $page_id && 'page' === get_post_type( $page_id ) && 'trash' !== get_post_status( $page_id ) ? $page_id : 0;

			case 'slug':
				$slug = sanitize_title( (string) $value );
				return '' !== $slug ? $slug : $field['default'];

			case 'number':
				$number = is_numeric( $value ) ? $value + 0 : $field['default'];

				if ( ! is_finite( (float) $number ) ) {
					$number = $field['default'];
				}

				if ( isset( $field['min'] ) ) {
					$number = max( $field['min'], $number );
				}

				if ( isset( $field['max'] ) ) {
					$number = min( $field['max'], $number );
				}

				return $number;

			case 'select':
				$value = sanitize_text_field( (string) $value );
				return isset( $field['options'][ $value ] ) ? $value : $field['default'];

			case 'color':
				$color = sanitize_hex_color( (string) $value );
				return $color ? $color : $field['default'];

			case 'email':
				return sanitize_email( (string) $value );

			case 'tax_rates':
				return \ShapeLMS\Services\TaxService::sanitize_rates( $value );

			case 'textarea':
				return sanitize_textarea_field( (string) $value );

			case 'secret':
			case 'text':
			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Clears the cache (for tests).
	 *
	 * @return void
	 */
	public static function flush() {
		self::$cache = null;
	}
}
