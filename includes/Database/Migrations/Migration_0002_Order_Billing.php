<?php
/**
 * Adds billing details to orders.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The address and terms consent given at checkout, kept with the order as JSON.
 */
class Migration_0002_Order_Billing extends Migration {

	/**
	 * Up.
	 *
	 * @return void
	 */
	public function up() {
		global $wpdb;

		$table = shapelms_table( 'orders' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'billing' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN billing TEXT NULL AFTER billing_name', $table ) );
		}
	}

	/**
	 * Down.
	 *
	 * @return void
	 */
	public function down() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP COLUMN billing', shapelms_table( 'orders' ) ) );
	}
}
