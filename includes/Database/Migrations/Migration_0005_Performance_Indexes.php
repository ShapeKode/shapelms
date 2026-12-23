<?php
/**
 * Indexes for large sites.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds covering indexes for the queries that slowed down in a 100,000-student load test:
 *
 * - enrollments (course_id, status, expires_at): student counts per course (course cards,
 *   reports, seat checks) read the index only instead of every row of a course.
 * - enrollments (status, started_at): the Students list filtered by status, newest first.
 * - progress (course_id, item_id, status): per-lesson drop-off and completion reports of a course.
 * - activity_log (event, created_at, course_id): daily charts filtered by course.
 */
class Migration_0005_Performance_Indexes extends Migration {

	/**
	 * Indexes: table => name => columns.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function indexes() {
		return array(
			'enrollments'  => array(
				'course_status_expires' => 'course_id, status, expires_at',
				'status_started'        => 'status, started_at',
			),
			'progress'     => array(
				'course_item_status' => 'course_id, item_id, status',
			),
			'activity_log' => array(
				'event_created_course' => 'event, created_at, course_id',
			),
		);
	}

	/**
	 * Up.
	 *
	 * @return void
	 */
	public function up() {
		global $wpdb;

		foreach ( $this->indexes() as $table => $indexes ) {
			$name = shapelms_table( $table );

			foreach ( $indexes as $index => $columns ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $name, $index ) ) ) {
					continue;
				}

				$list = implode( ', ', array_fill( 0, count( explode( ',', $columns ) ), '%i' ) );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- schema change on a custom table; $list only holds %i placeholders.
				$wpdb->query( $wpdb->prepare( "ALTER TABLE %i ADD KEY %i ({$list})", array_merge( array( $name, $index ), array_map( 'trim', explode( ',', $columns ) ) ) ) );
			}
		}
	}

	/**
	 * Down.
	 *
	 * @return void
	 */
	public function down() {
		global $wpdb;

		foreach ( $this->indexes() as $table => $indexes ) {
			$name = shapelms_table( $table );

			foreach ( array_keys( $indexes ) as $index ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check on a custom table.
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $name, $index ) ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema change on a custom table.
					$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP KEY %i', $name, $index ) );
				}
			}
		}
	}
}
