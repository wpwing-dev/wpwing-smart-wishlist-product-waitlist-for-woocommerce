<?php
/**
 * Admin demand analytics query, caching, and formatting helpers.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Admin;

use WPWing\WishlistWaitlist\Core\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Provides indexed, cached demand analytics queries for admin screens.
 */
class DemandAnalytics {

	/**
	 * Supported time windows in days.
	 *
	 * @var int[]
	 */
	public const ALLOWED_WINDOWS = array( 7, 30, 90 );

	/**
	 * Default dashboard ranking window in days.
	 */
	public const DEFAULT_WINDOW = 30;

	/**
	 * Default number of ranked products per dashboard list.
	 */
	public const DEFAULT_LIMIT = 5;

	/**
	 * Short transient TTL for demand aggregates.
	 */
	public const CACHE_TTL = 5 * MINUTE_IN_SECONDS;

	/**
	 * Normalize a requested day window to one of the supported values.
	 *
	 * @param int $days Requested window in days.
	 */
	public static function normalize_window( int $days ): int {
		return in_array( $days, self::ALLOWED_WINDOWS, true ) ? $days : self::DEFAULT_WINDOW;
	}

	/**
	 * Compute the local MySQL datetime cutoff for a day window.
	 *
	 * Matches created_at values stored via current_time( 'mysql' ).
	 *
	 * @param int $days Number of days to look back.
	 */
	public static function cutoff_datetime( int $days ): string {
		$days      = self::normalize_window( $days );
		$now_mysql = (string) current_time( 'mysql' );
		$now_ts    = strtotime( $now_mysql . ' UTC' );
		if ( false === $now_ts ) {
			$now_ts = time();
		}

		return gmdate( 'Y-m-d H:i:s', $now_ts - ( $days * DAY_IN_SECONDS ) );
	}

	/**
	 * Get the top wishlisted products within a day window.
	 *
	 * @param int $days  Window in days (7, 30, or 90).
	 * @param int $limit Maximum rows to return (1-50).
	 * @return array<int, array{product_id: int, count: int}>
	 */
	public static function get_top_wishlisted( int $days = self::DEFAULT_WINDOW, int $limit = self::DEFAULT_LIMIT ): array {
		$days  = self::normalize_window( $days );
		$limit = max( 1, min( 50, $limit ) );
		$key   = self::ranking_transient_key( 'wish', $days, $limit );

		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$table  = Database::wishlists();
		$cutoff = self::cutoff_datetime( $days );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT product_id, COUNT(*) AS cnt FROM %i WHERE created_at >= %s GROUP BY product_id ORDER BY cnt DESC, product_id ASC LIMIT %d',
				$table,
				$cutoff,
				$limit
			)
		);

		$ranked = self::format_ranked_rows( (array) $rows );
		set_transient( $key, $ranked, self::CACHE_TTL );

		return $ranked;
	}

	/**
	 * Get the top active waitlisted products within a day window.
	 *
	 * @param int $days  Window in days (7, 30, or 90).
	 * @param int $limit Maximum rows to return (1-50).
	 * @return array<int, array{product_id: int, count: int}>
	 */
	public static function get_top_waitlisted( int $days = self::DEFAULT_WINDOW, int $limit = self::DEFAULT_LIMIT ): array {
		$days  = self::normalize_window( $days );
		$limit = max( 1, min( 50, $limit ) );
		$key   = self::ranking_transient_key( 'wait', $days, $limit );

		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$table  = Database::waitlists();
		$cutoff = self::cutoff_datetime( $days );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id, COUNT(*) AS cnt FROM %i WHERE status = 'active' AND created_at >= %s GROUP BY product_id ORDER BY cnt DESC, product_id ASC LIMIT %d",
				$table,
				$cutoff,
				$limit
			)
		);

		$ranked = self::format_ranked_rows( (array) $rows );
		set_transient( $key, $ranked, self::CACHE_TTL );

		return $ranked;
	}

	/**
	 * Batch-fetch all-time wishlist save counts for a list of product IDs in one query.
	 *
	 * @param int[] $product_ids Product IDs to query.
	 * @return array<int, int> Map of product_id => count.
	 */
	public static function get_batch_wishlist_counts( array $product_ids ): array {
		$ids = self::sanitize_product_ids( $product_ids );
		if ( empty( $ids ) ) {
			return array();
		}

		global $wpdb;
		$table        = Database::wishlists();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id, COUNT(*) AS cnt FROM %i WHERE product_id IN ({$placeholders}) GROUP BY product_id",
				array_merge( array( $table ), $ids )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery

		return self::map_batch_counts( $ids, (array) $rows );
	}

	/**
	 * Batch-fetch active waitlist subscriber counts for a list of product IDs in one query.
	 *
	 * @param int[] $product_ids Product IDs to query.
	 * @return array<int, int> Map of product_id => active count.
	 */
	public static function get_batch_active_waitlist_counts( array $product_ids ): array {
		$ids = self::sanitize_product_ids( $product_ids );
		if ( empty( $ids ) ) {
			return array();
		}

		global $wpdb;
		$table        = Database::waitlists();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT product_id, COUNT(*) AS cnt FROM %i WHERE product_id IN ({$placeholders}) AND status = 'active' GROUP BY product_id",
				array_merge( array( $table ), $ids )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery

		return self::map_batch_counts( $ids, (array) $rows );
	}

	/**
	 * Get full demand breakdown for a single product (used by the Product Edit metabox).
	 *
	 * @param int $product_id Product ID.
	 * @return array{wishlist_count: int, waitlist_active: int, waitlist_notified: int, waitlist_unsubscribed: int}
	 */
	public static function get_product_demand( int $product_id ): array {
		$empty = array(
			'wishlist_count'        => 0,
			'waitlist_active'       => 0,
			'waitlist_notified'     => 0,
			'waitlist_unsubscribed' => 0,
		);

		if ( $product_id <= 0 ) {
			return $empty;
		}

		$key    = self::product_transient_key( $product_id );
		$cached = get_transient( $key );
		if ( is_array( $cached ) && isset( $cached['wishlist_count'], $cached['waitlist_active'], $cached['waitlist_notified'], $cached['waitlist_unsubscribed'] ) ) {
			return array(
				'wishlist_count'        => (int) $cached['wishlist_count'],
				'waitlist_active'       => (int) $cached['waitlist_active'],
				'waitlist_notified'     => (int) $cached['waitlist_notified'],
				'waitlist_unsubscribed' => (int) $cached['waitlist_unsubscribed'],
			);
		}

		global $wpdb;
		$wishlists_table = Database::wishlists();
		$waitlists_table = Database::waitlists();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wishlist_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE product_id = %d',
				$wishlists_table,
				$product_id
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$status_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT status, COUNT(*) AS cnt FROM %i WHERE product_id = %d GROUP BY status',
				$waitlists_table,
				$product_id
			)
		);

		$demand                   = $empty;
		$demand['wishlist_count'] = $wishlist_count;

		foreach ( (array) $status_rows as $row ) {
			$status = isset( $row->status ) ? (string) $row->status : '';
			$cnt    = isset( $row->cnt ) ? (int) $row->cnt : 0;
			if ( 'active' === $status ) {
				$demand['waitlist_active'] = $cnt;
			} elseif ( 'notified' === $status ) {
				$demand['waitlist_notified'] = $cnt;
			} elseif ( 'unsubscribed' === $status ) {
				$demand['waitlist_unsubscribed'] = $cnt;
			}
		}

		set_transient( $key, $demand, self::CACHE_TTL );

		return $demand;
	}

	/**
	 * Invalidate cached demand analytics transients.
	 *
	 * @param int $product_id Optional product ID whose per-product cache should also be cleared.
	 */
	public static function invalidate_cache( int $product_id = 0 ): void {
		foreach ( self::ALLOWED_WINDOWS as $days ) {
			delete_transient( self::ranking_transient_key( 'wish', $days, self::DEFAULT_LIMIT ) );
			delete_transient( self::ranking_transient_key( 'wait', $days, self::DEFAULT_LIMIT ) );
		}

		if ( $product_id > 0 ) {
			delete_transient( self::product_transient_key( $product_id ) );
		}
	}

	/**
	 * Format a non-negative integer count for admin display.
	 *
	 * @param int $count Raw count.
	 */
	public static function format_count( int $count ): string {
		$count = max( 0, $count );
		if ( function_exists( 'number_format_i18n' ) ) {
			return number_format_i18n( $count );
		}

		return number_format( $count );
	}

	/**
	 * Return a human-readable label for a supported day window.
	 *
	 * @param int $days Window in days.
	 */
	public static function get_window_label( int $days ): string {
		$days = self::normalize_window( $days );
		return sprintf(
			/* translators: %d: number of days in the analytics window */
			__( 'Last %d days', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			$days
		);
	}

	/**
	 * Build an admin URL to the Wishlist screen filtered by product ID.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function get_wishlist_filter_url( int $product_id ): string {
		$args = array( 'page' => 'wpwing-wl-wishlist' );
		if ( $product_id > 0 ) {
			$args['filter_product'] = $product_id;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Build an admin URL to the Waitlist screen filtered by product ID and optional status.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $status     Optional status filter ('active', 'notified', 'unsubscribed').
	 */
	public static function get_waitlist_filter_url( int $product_id, string $status = '' ): string {
		$args = array( 'page' => 'wpwing-wl-waitlist' );
		if ( $product_id > 0 ) {
			$args['filter_product'] = $product_id;
		}
		if ( in_array( $status, array( 'active', 'notified', 'unsubscribed' ), true ) ) {
			$args['filter_status'] = $status;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Build the transient key for a ranked list query.
	 *
	 * @param string $type  Metric type ('wish' or 'wait').
	 * @param int    $days  Window in days.
	 * @param int    $limit Row limit.
	 */
	public static function ranking_transient_key( string $type, int $days, int $limit ): string {
		return 'wpwing_wl_demand_' . $type . '_' . $days . '_' . $limit;
	}

	/**
	 * Build the transient key for a single product demand breakdown.
	 *
	 * @param int $product_id Product ID.
	 */
	public static function product_transient_key( int $product_id ): string {
		return 'wpwing_wl_demand_product_' . $product_id;
	}

	/**
	 * Deduplicate and sanitize an array of product IDs.
	 *
	 * @param int[] $product_ids Raw product IDs.
	 * @return int[]
	 */
	private static function sanitize_product_ids( array $product_ids ): array {
		return array_values( array_unique( array_filter( array_map( 'absint', $product_ids ) ) ) );
	}

	/**
	 * Shape raw SQL aggregate rows into ranked product entries.
	 *
	 * @param array<int, object> $rows Raw rows with product_id and cnt properties.
	 * @return array<int, array{product_id: int, count: int}>
	 */
	private static function format_ranked_rows( array $rows ): array {
		$ranked = array();
		foreach ( $rows as $row ) {
			$pid = isset( $row->product_id ) ? (int) $row->product_id : 0;
			$cnt = isset( $row->cnt ) ? (int) $row->cnt : 0;
			if ( $pid > 0 ) {
				$ranked[] = array(
					'product_id' => $pid,
					'count'      => $cnt,
				);
			}
		}

		return $ranked;
	}

	/**
	 * Map raw SQL aggregate rows back onto every requested product ID.
	 *
	 * @param int[]              $ids  Sanitized requested product IDs.
	 * @param array<int, object> $rows Raw rows with product_id and cnt properties.
	 * @return array<int, int>
	 */
	private static function map_batch_counts( array $ids, array $rows ): array {
		$queried = array();
		foreach ( $rows as $row ) {
			if ( isset( $row->product_id ) ) {
				$queried[ (int) $row->product_id ] = isset( $row->cnt ) ? (int) $row->cnt : 0;
			}
		}

		$counts = array();
		foreach ( $ids as $id ) {
			$counts[ $id ] = $queried[ $id ] ?? 0;
		}

		return $counts;
	}
}
