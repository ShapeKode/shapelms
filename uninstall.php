<?php
/**
 * Uninstall ShapeLMS.
 *
 * Removes plugin data only when the "Delete all data on uninstall" setting is enabled on a site.
 * On multisite every site is processed.
 *
 * @package ShapeLMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Removes all ShapeLMS data from the current site.
 *
 * @return void
 */
function shapelms_uninstall_site() {
	global $wpdb;

	$settings = get_option( 'shapelms_settings', array() );

	if ( empty( $settings['general']['delete_data_on_uninstall'] ) ) {
		return;
	}

	// Custom tables.
	foreach ( array( 'enrollments', 'progress', 'quiz_attempts', 'attempt_answers', 'orders', 'order_items', 'coupons', 'activity_log' ) as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own tables on uninstall.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'shapelms_' . $table ) );
	}

	// Pages created by the setup wizard.
	$pages = get_option( 'shapelms_pages', array() );
	foreach ( (array) $pages as $page_id ) {
		if ( $page_id && 'page' === get_post_type( (int) $page_id ) ) {
			wp_delete_post( (int) $page_id, true );
		}
	}

	// Posts (courses, topics, lessons, quizzes, questions, announcements) and their meta.
	$post_ids = get_posts(
		array(
			'post_type'     => array( 'shapelms_course', 'shapelms_topic', 'shapelms_lesson', 'shapelms_quiz', 'shapelms_question', 'shapelms_announce' ),
			// 'any' would skip trashed posts and auto-drafts.
			'post_status'   => array_keys( get_post_stati() ),
			'numberposts'   => -1,
			'fields'        => 'ids',
			'no_found_rows' => true,
		)
	);

	foreach ( $post_ids as $post_id ) {
		wp_delete_post( (int) $post_id, true );
	}

	// Reviews and Q&A (stored as comments).
	$comment_ids = get_comments(
		array(
			'type__in' => array( 'shapelms_review', 'shapelms_qa' ),
			'status'   => 'all',
			'fields'   => 'ids',
		)
	);

	foreach ( (array) $comment_ids as $comment_id ) {
		wp_delete_comment( (int) $comment_id, true );
	}

	// Taxonomy terms.
	foreach ( array( 'shapelms_course_category', 'shapelms_course_tag' ) as $taxonomy ) {
		// The plugin is not loaded during uninstall, so wp_delete_term() would refuse an unknown taxonomy.
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy(
				$taxonomy,
				array(),
				array(
					'public'  => false,
					'rewrite' => false,
				)
			);
		}
		$term_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT term_id FROM %i WHERE taxonomy = %s', $wpdb->term_taxonomy, $taxonomy ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $term_ids as $term_id ) {
			wp_delete_term( (int) $term_id, $taxonomy );
		}
	}

	// Meta left on other objects (WooCommerce products linked to courses).
	delete_post_meta_by_key( '_shapelms_course_id' );

	// Options.
	foreach ( array( 'shapelms_settings', 'shapelms_modules', 'shapelms_db_version', 'shapelms_version', 'shapelms_pages', 'shapelms_setup_complete', 'shapelms_theme_css_version', 'shapelms_paypal_webhook_id', 'shapelms_caps_version', 'shapelms_rewrite_version', 'shapelms_woo_products_backfilled', 'shapelms_old_slugs', 'shapelms_protected_dir', 'shapelms_protected_backfilled' ) as $option ) {
		delete_option( $option );
	}

	// Cache generations (one option per cache group, see ShapeLMS\Core\Cache).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API deletes options by prefix.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'shapelms_cache_gen_' ) . '%' ) );

	// Transients.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API deletes transients by prefix.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_shapelms_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_shapelms_' ) . '%'
		)
	);

	// User meta.
	foreach ( array( 'shapelms_wishlist', 'shapelms_cart', 'shapelms_billing', 'shapelms_bio', 'shapelms_headline', 'shapelms_social', 'shapelms_phone', 'shapelms_avatar', 'shapelms_cover', 'shapelms_instructor_status' ) as $meta_key ) {
		delete_metadata( 'user', 0, $meta_key, '', true );
	}

	// Roles and capabilities. Users whose only role was a ShapeLMS role get the site's default role,
	// so nobody is left without a role.
	$shapelms_default_role = (string) get_option( 'default_role', 'subscriber' );
	$shapelms_role_users   = get_users(
		array(
			'role__in' => array( 'shapelms_instructor', 'shapelms_student' ),
			'fields'   => 'all',
		)
	);
	foreach ( $shapelms_role_users as $shapelms_user ) {
		$shapelms_user->remove_role( 'shapelms_instructor' );
		$shapelms_user->remove_role( 'shapelms_student' );
		if ( empty( $shapelms_user->roles ) ) {
			$shapelms_user->set_role( $shapelms_default_role );
		}
	}
	remove_role( 'shapelms_instructor' );
	remove_role( 'shapelms_student' );

	$admin_role = get_role( 'administrator' );
	if ( $admin_role ) {
		foreach ( array( 'manage_shapelms', 'edit_shapelms_courses', 'delete_shapelms_courses', 'edit_published_shapelms_courses', 'delete_published_shapelms_courses', 'edit_others_shapelms_courses', 'delete_others_shapelms_courses', 'publish_shapelms_courses', 'read_private_shapelms_courses', 'edit_private_shapelms_courses', 'delete_private_shapelms_courses' ) as $cap ) {
			$admin_role->remove_cap( $cap );
		}
	}

	// Generated stylesheet.
	$uploads = wp_upload_dir();
	$css_dir = trailingslashit( $uploads['basedir'] ) . 'shapelms';

	if ( is_dir( $css_dir ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;
		if ( $wp_filesystem ) {
			$wp_filesystem->delete( $css_dir, true );
		}
	}

	// Scheduled events (WP-Cron and Action Scheduler).
	wp_unschedule_hook( 'shapelms_send_queued_email' );
	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		as_unschedule_all_actions( '', array(), 'shapelms' );
	}
}

if ( is_multisite() ) {
	$shapelms_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $shapelms_site_ids as $shapelms_site_id ) {
		switch_to_blog( (int) $shapelms_site_id );
		shapelms_uninstall_site();
		restore_current_blog();
	}
} else {
	shapelms_uninstall_site();
}
