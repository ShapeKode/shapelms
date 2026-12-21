<?php
/**
 * Adds coupons and tax to native checkout orders.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the coupons table (discount codes for native checkout).
 * orders.coupon_code / tax / tax_rate / tax_inclusive: what the buyer used and paid in tax.
 * order_items.discount / tax: each line's share, so earnings per course are exact.
 */
class Migration_0004_Coupons_Tax extends Migration {

	/**
	 * Up.
	 *
	 * @return void
	 */
	public function up() {
		global $wpdb;

		$this->create_table(
			'coupons',
			'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			code VARCHAR(50) NOT NULL,
			description VARCHAR(255) NOT NULL DEFAULT \'\',
			status VARCHAR(20) NOT NULL DEFAULT \'active\',
			discount_type VARCHAR(20) NOT NULL DEFAULT \'percent\',
			amount DECIMAL(12,2) NOT NULL DEFAULT 0,
			applies_to VARCHAR(20) NOT NULL DEFAULT \'all\',
			course_ids TEXT NULL,
			category_ids TEXT NULL,
			min_purchase DECIMAL(12,2) NOT NULL DEFAULT 0,
			usage_limit INT UNSIGNED NOT NULL DEFAULT 0,
			usage_limit_per_user INT UNSIGNED NOT NULL DEFAULT 0,
			starts_at DATETIME NULL DEFAULT NULL,
			expires_at DATETIME NULL DEFAULT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY code (code),
			KEY status (status)'
		);

		$orders = shapelms_table( 'orders' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $orders, 'coupon_code' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN coupon_code VARCHAR(50) NOT NULL DEFAULT \'\' AFTER discount, ADD COLUMN tax DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER coupon_code, ADD COLUMN tax_rate DECIMAL(7,4) NOT NULL DEFAULT 0 AFTER tax, ADD COLUMN tax_inclusive TINYINT(1) NOT NULL DEFAULT 0 AFTER tax_rate, ADD KEY coupon_code (coupon_code)', $orders ) );
		}

		$items = shapelms_table( 'order_items' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $items, 'discount' ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i ADD COLUMN discount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER price, ADD COLUMN tax DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER discount', $items ) );
		}
	}

	/**
	 * Down.
	 *
	 * @return void
	 */
	public function down() {
		global $wpdb;

		$this->drop_table( 'coupons' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP KEY coupon_code, DROP COLUMN coupon_code, DROP COLUMN tax, DROP COLUMN tax_rate, DROP COLUMN tax_inclusive', shapelms_table( 'orders' ) ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
		$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP COLUMN discount, DROP COLUMN tax', shapelms_table( 'order_items' ) ) );
	}
}
