<?php
/**
 * Base repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin, prepared-statement-only data access for one custom table.
 *
 * Every query is one literal string passed straight to $wpdb->prepare(): table and column
 * names are bound with %i, values with %s/%d, and the only dynamic part is the number of
 * placeholders (implode + array_fill + count). No SQL is ever built from strings.
 */
abstract class Repository {

	/**
	 * Short table name (without prefix).
	 *
	 * @var string
	 */
	protected $table = '';

	/**
	 * Column formats for insert/update ( column => %d|%s|%f ).
	 *
	 * @var array<string, string>
	 */
	protected $formats = array();

	/**
	 * Columns that may be used in where/order clauses.
	 *
	 * @var string[]
	 */
	protected $columns = array();

	/**
	 * Returns the full table name.
	 *
	 * @return string
	 */
	public function table() {
		return shapelms_table( $this->table );
	}

	/**
	 * Finds a row by id.
	 *
	 * @param int $id Row id.
	 * @return object|null
	 */
	public function find( $id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->table(), (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
	}

	/**
	 * Finds the first row matching the conditions.
	 *
	 * @param array<string, mixed> $where Column => value (see where()).
	 * @return object|null
	 */
	public function find_by( array $where ) {
		$rows = $this->where( $where, array( 'limit' => 1 ) );

		return $rows ? $rows[0] : null;
	}

	/**
	 * Returns rows matching the conditions.
	 *
	 * @param array<string, mixed> $where Column => value. An array value becomes IN (...), null becomes IS NULL.
	 * @param array<string, mixed> $args  { orderby, order, limit, offset }. Without orderby rows come in id order.
	 * @return object[]
	 */
	public function where( array $where, array $args = array() ) {
		global $wpdb;

		$query = $this->conditions( $where );

		if ( null === $query ) {
			return array();
		}

		$orderby = ( ! empty( $args['orderby'] ) && in_array( $args['orderby'], $this->columns, true ) ) ? (string) $args['orderby'] : 'id';
		$order   = isset( $args['order'] ) ? strtoupper( (string) $args['order'] ) : ( empty( $args['orderby'] ) ? 'ASC' : 'DESC' );
		$limit   = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : PHP_INT_MAX;
		$offset  = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$values  = array_merge( array( $this->table() ), $query['values'], array( $orderby, $limit, $offset ) );

		if ( 'ASC' === $order ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE 1=1'
					. implode( '', array_fill( 0, count( $query['lists'] ), ' AND %i IN (' . implode( ', ', array_fill( 0, count( $query['width'] ), '%s' ) ) . ')' ) )
					. implode( '', array_fill( 0, count( $query['nulls'] ), ' AND %i IS NULL' ) )
					. ' ORDER BY %i ASC LIMIT %d OFFSET %d',
					$values
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE 1=1'
					. implode( '', array_fill( 0, count( $query['lists'] ), ' AND %i IN (' . implode( ', ', array_fill( 0, count( $query['width'] ), '%s' ) ) . ')' ) )
					. implode( '', array_fill( 0, count( $query['nulls'] ), ' AND %i IS NULL' ) )
					. ' ORDER BY %i DESC LIMIT %d OFFSET %d',
					$values
				)
			);
		}

		return (array) $rows;
	}

	/**
	 * Counts rows matching the conditions.
	 *
	 * @param array<string, mixed> $where Column => value (see where()).
	 * @return int
	 */
	public function count( array $where = array() ) {
		global $wpdb;

		$query = $this->conditions( $where );

		if ( null === $query ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE 1=1'
				. implode( '', array_fill( 0, count( $query['lists'] ), ' AND %i IN (' . implode( ', ', array_fill( 0, count( $query['width'] ), '%s' ) ) . ')' ) )
				. implode( '', array_fill( 0, count( $query['nulls'] ), ' AND %i IS NULL' ) ),
				array_merge( array( $this->table() ), $query['values'] )
			)
		);
	}

	/**
	 * Inserts a row.
	 *
	 * @param array<string, mixed> $data Column => value.
	 * @return int Inserted id, 0 on failure.
	 */
	public function insert( array $data ) {
		global $wpdb;

		$data = $this->only_known( $data );

		$result = $wpdb->insert( $this->table(), $data, $this->formats_for( $data ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return $result ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Updates rows by id.
	 *
	 * @param int                  $id   Row id.
	 * @param array<string, mixed> $data Column => value.
	 * @return bool
	 */
	public function update( $id, array $data ) {
		global $wpdb;

		$data = $this->only_known( $data );

		if ( empty( $data ) ) {
			return false;
		}

		$result = $wpdb->update( $this->table(), $data, array( 'id' => (int) $id ), $this->formats_for( $data ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return false !== $result;
	}

	/**
	 * Deletes a row by id.
	 *
	 * @param int $id Row id.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;

		return (bool) $wpdb->delete( $this->table(), array( 'id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Deletes rows matching the conditions.
	 *
	 * Refuses to run without at least one valid condition, so a bad or empty filter can never
	 * empty the table.
	 *
	 * @param array<string, mixed> $where Column => value (see where()).
	 * @return int Rows deleted.
	 */
	public function delete_where( array $where ) {
		global $wpdb;

		$query = $this->conditions( $where );

		if ( null === $query || ( ! $query['lists'] && ! $query['nulls'] ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE 1=1'
				. implode( '', array_fill( 0, count( $query['lists'] ), ' AND %i IN (' . implode( ', ', array_fill( 0, count( $query['width'] ), '%s' ) ) . ')' ) )
				. implode( '', array_fill( 0, count( $query['nulls'] ), ' AND %i IS NULL' ) ),
				array_merge( array( $this->table() ), $query['values'] )
			)
		);
	}

	/**
	 * Turns column => value conditions into prepare() replacements.
	 *
	 * Every non-null condition becomes "column IN (...)" (a single value is a one-item list),
	 * every null one becomes "column IS NULL". All lists are padded to the same length by
	 * repeating their last value, so the query has one fixed shape and only the number of
	 * placeholders changes.
	 *
	 * Returns null when nothing can match (an empty list) or when the conditions are invalid
	 * (unknown column, non-scalar value). Invalid input never widens the query.
	 *
	 * @param array<string, mixed> $where Column => value.
	 * @return array{lists: string[], width: int[], nulls: string[], values: array<int, mixed>}|null
	 */
	protected function conditions( array $where ) {
		$lists = array();
		$nulls = array();

		foreach ( $where as $column => $value ) {
			if ( ! in_array( $column, $this->columns, true ) ) {
				_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Unknown column "%s".', $column ) ), '1.0.0' );
				return null;
			}

			if ( null === $value ) {
				$nulls[] = $column;
				continue;
			}

			$list = is_array( $value ) ? array_values( $value ) : array( $value );

			if ( ! $list ) {
				return null;
			}

			foreach ( $list as $index => $item ) {
				if ( ! is_scalar( $item ) ) {
					_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Invalid value for column "%s".', $column ) ), '1.0.0' );
					return null;
				}
				$list[ $index ] = is_bool( $item ) ? (int) $item : $item;
			}

			$lists[ $column ] = $list;
		}

		$width  = $lists ? max( array_map( 'count', $lists ) ) : 0;
		$values = array();

		foreach ( $lists as $column => $list ) {
			$values[] = $column;
			$values   = array_merge( $values, array_pad( $list, $width, end( $list ) ) );
		}

		foreach ( $nulls as $column ) {
			$values[] = $column;
		}

		return array(
			'lists'  => array_keys( $lists ),
			'width'  => array_fill( 0, $width, 0 ),
			'nulls'  => $nulls,
			'values' => $values,
		);
	}

	/**
	 * Keeps only known columns.
	 *
	 * @param array<string, mixed> $data Data.
	 * @return array<string, mixed>
	 */
	protected function only_known( array $data ) {
		return array_intersect_key( $data, array_flip( $this->columns ) );
	}

	/**
	 * Returns the formats for the given data in order.
	 *
	 * @param array<string, mixed> $data Data.
	 * @return string[]
	 */
	protected function formats_for( array $data ) {
		$formats = array();

		foreach ( $data as $column => $value ) {
			if ( null === $value ) {
				$formats[] = '%s';
				continue;
			}
			$formats[] = isset( $this->formats[ $column ] ) ? $this->formats[ $column ] : '%s';
		}

		return $formats;
	}
}
