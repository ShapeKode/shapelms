<?php
/**
 * Adds order trash and partial refund tracking.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds trashed_at and refunded_amount to orders.
 *
 * Column trashed_at: orders moved to the trash keep their status and can be restored.
 * refunded_amount: money given back so far, so a partial refund can be told apart from a full one.
 */
class Migration_0003_Order_Trash_Refunds extends Migration {

	/**
	 * Up.
	 *
	 * @return void
	 */
	public function up() {
		global $wpdb;

		$table = shapelms_table( 'orders' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'refunded_amount' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN refunded_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER total', $table ) );
			// Orders refunded before this column existed were refunded in full.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off data fix on a custom table.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET refunded_amount = total WHERE status = %s', $table, 'refunded' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, 'trashed_at' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN trashed_at DATETIME NULL DEFAULT NULL AFTER refunded_at, ADD KEY trashed_at (trashed_at)', $table ) );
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
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP KEY trashed_at, DROP COLUMN trashed_at, DROP COLUMN refunded_amount', shapelms_table( 'orders' ) ) );
	}
}
