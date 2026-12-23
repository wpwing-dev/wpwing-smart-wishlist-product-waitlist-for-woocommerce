<?php
/**
 * Unit tests for DemandAnalytics and AdminDemandAnalytics.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Tests\Unit;

use FakeWpdb;
use PHPUnit\Framework\TestCase;
use WPWing\WishlistWaitlist\Admin\AdminDemandAnalytics;
use WPWing\WishlistWaitlist\Admin\DemandAnalytics;

class DemandAnalyticsTest extends TestCase {

	protected function setUp(): void {
		global $wpdb, $wpwing_test_transients, $wpwing_test_current_user_can;

		$wpdb                         = new FakeWpdb();
		$wpwing_test_transients       = array();
		$wpwing_test_current_user_can = true;
	}

	public function test_normalize_window_accepts_supported_values_and_defaults_to_30(): void {
		$this->assertSame( 7, DemandAnalytics::normalize_window( 7 ) );
		$this->assertSame( 30, DemandAnalytics::normalize_window( 30 ) );
		$this->assertSame( 90, DemandAnalytics::normalize_window( 90 ) );
		$this->assertSame( 30, DemandAnalytics::normalize_window( 0 ) );
		$this->assertSame( 30, DemandAnalytics::normalize_window( 14 ) );
		$this->assertSame( 30, DemandAnalytics::normalize_window( -7 ) );
	}

	public function test_cutoff_datetime_returns_valid_mysql_datetime_in_past(): void {
		$cutoff = DemandAnalytics::cutoff_datetime( 7 );
		$this->assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $cutoff );
		$this->assertLessThan( gmdate( 'Y-m-d H:i:s' ), $cutoff );
	}

	public function test_get_top_wishlisted_shapes_rows_and_uses_transient_cache(): void {
		global $wpdb;

		$wpdb->results = array(
			(object) array(
				'product_id' => '101',
				'cnt'        => '18',
			),
			(object) array(
				'product_id' => '202',
				'cnt'        => '7',
			),
		);

		$first = DemandAnalytics::get_top_wishlisted( 7, 5 );
		$this->assertSame(
			array(
				array(
					'product_id' => 101,
					'count'      => 18,
				),
				array(
					'product_id' => 202,
					'count'      => 7,
				),
			),
			$first
		);
		$this->assertSame( 1, $wpdb->get_results_count );

		// Second call should read from transient without hitting $wpdb again.
		$wpdb->results = array();
		$second        = DemandAnalytics::get_top_wishlisted( 7, 5 );
		$this->assertSame( $first, $second );
		$this->assertSame( 1, $wpdb->get_results_count );
	}

	public function test_get_top_waitlisted_filters_active_status_and_caches(): void {
		global $wpdb;

		$wpdb->results = array(
			(object) array(
				'product_id' => '55',
				'cnt'        => '12',
			),
		);

		$ranked = DemandAnalytics::get_top_waitlisted( 30, 5 );
		$this->assertSame(
			array(
				array(
					'product_id' => 55,
					'count'      => 12,
				),
			),
			$ranked
		);
		$this->assertStringContainsString( "status = 'active'", $wpdb->prepared_calls[0]['query'] );

		// Second call hits cache.
		$wpdb->results = array();
		$this->assertSame( $ranked, DemandAnalytics::get_top_waitlisted( 30, 5 ) );
		$this->assertSame( 1, $wpdb->get_results_count );
	}

	public function test_get_batch_wishlist_counts_handles_empty_and_maps_missing_ids_to_zero(): void {
		global $wpdb;

		$this->assertSame( array(), DemandAnalytics::get_batch_wishlist_counts( array() ) );
		$this->assertSame( 0, $wpdb->get_results_count );

		$wpdb->results = array(
			(object) array(
				'product_id' => '10',
				'cnt'        => '4',
			),
		);

		$counts = DemandAnalytics::get_batch_wishlist_counts( array( 10, 20, 10, 0 ) );
		$this->assertSame(
			array(
				10 => 4,
				20 => 0,
			),
			$counts
		);
		$this->assertSame( 1, $wpdb->get_results_count );
	}

	public function test_get_batch_active_waitlist_counts_queries_once_with_active_filter(): void {
		global $wpdb;

		$this->assertSame( array(), DemandAnalytics::get_batch_active_waitlist_counts( array( 0 ) ) );
		$this->assertSame( 0, $wpdb->get_results_count );

		$wpdb->results = array(
			(object) array(
				'product_id' => '33',
				'cnt'        => '9',
			),
		);

		$counts = DemandAnalytics::get_batch_active_waitlist_counts( array( 33, 44 ) );
		$this->assertSame(
			array(
				33 => 9,
				44 => 0,
			),
			$counts
		);
		$this->assertSame( 1, $wpdb->get_results_count );
		$this->assertStringContainsString( "status = 'active'", $wpdb->prepared_calls[0]['query'] );
	}

	public function test_get_product_demand_returns_breakdown_and_caches(): void {
		global $wpdb;

		$this->assertSame(
			array(
				'wishlist_count'        => 0,
				'waitlist_active'       => 0,
				'waitlist_notified'     => 0,
				'waitlist_unsubscribed' => 0,
			),
			DemandAnalytics::get_product_demand( 0 )
		);

		$wpdb->var_return = '14';
		$wpdb->results    = array(
			(object) array(
				'status' => 'active',
				'cnt'    => '6',
			),
			(object) array(
				'status' => 'notified',
				'cnt'    => '11',
			),
			(object) array(
				'status' => 'unsubscribed',
				'cnt'    => '2',
			),
		);

		$demand = DemandAnalytics::get_product_demand( 77 );
		$this->assertSame(
			array(
				'wishlist_count'        => 14,
				'waitlist_active'       => 6,
				'waitlist_notified'     => 11,
				'waitlist_unsubscribed' => 2,
			),
			$demand
		);
		$this->assertSame( 1, $wpdb->get_results_count );

		// Cached read does not re-query DB.
		$wpdb->var_return = '0';
		$wpdb->results    = array();
		$this->assertSame( $demand, DemandAnalytics::get_product_demand( 77 ) );
		$this->assertSame( 1, $wpdb->get_results_count );
	}

	public function test_invalidate_cache_clears_ranking_and_product_transients(): void {
		global $wpwing_test_transients;

		$wish_key    = DemandAnalytics::ranking_transient_key( 'wish', 30, 5 );
		$wait_key    = DemandAnalytics::ranking_transient_key( 'wait', 90, 5 );
		$product_key = DemandAnalytics::product_transient_key( 42 );

		$wpwing_test_transients[ $wish_key ]    = array();
		$wpwing_test_transients[ $wait_key ]    = array();
		$wpwing_test_transients[ $product_key ] = array( 'wishlist_count' => 5 );

		DemandAnalytics::invalidate_cache( 42 );

		$this->assertArrayNotHasKey( $wish_key, $wpwing_test_transients );
		$this->assertArrayNotHasKey( $wait_key, $wpwing_test_transients );
		$this->assertArrayNotHasKey( $product_key, $wpwing_test_transients );
	}

	public function test_formatting_and_filter_url_helpers(): void {
		$this->assertSame( '0', DemandAnalytics::format_count( 0 ) );
		$this->assertSame( '0', DemandAnalytics::format_count( -5 ) );
		$this->assertSame( '1,250', DemandAnalytics::format_count( 1250 ) );

		$this->assertSame( 'Last 7 days', DemandAnalytics::get_window_label( 7 ) );
		$this->assertSame( 'Last 30 days', DemandAnalytics::get_window_label( 999 ) );

		$this->assertSame(
			'https://example.test/wp-admin/admin.php?page=wpwing-wl-wishlist&filter_product=15',
			DemandAnalytics::get_wishlist_filter_url( 15 )
		);
		$this->assertSame(
			'https://example.test/wp-admin/admin.php?page=wpwing-wl-waitlist&filter_product=15&filter_status=active',
			DemandAnalytics::get_waitlist_filter_url( 15, 'active' )
		);
		$this->assertSame(
			'https://example.test/wp-admin/admin.php?page=wpwing-wl-waitlist&filter_product=15',
			DemandAnalytics::get_waitlist_filter_url( 15, 'invalid_status' )
		);
	}

	public function test_product_columns_inserted_after_stock_and_gated_by_capability(): void {
		global $wpwing_test_current_user_can;

		$admin   = new AdminDemandAnalytics();
		$columns = array(
			'cb'          => '<input type="checkbox" />',
			'name'        => 'Name',
			'is_in_stock' => 'Stock',
			'price'       => 'Price',
		);

		$result = $admin->add_product_columns( $columns );
		$this->assertSame(
			array( 'cb', 'name', 'is_in_stock', 'wpwing_wishlist_count', 'wpwing_waitlist_count', 'price' ),
			array_keys( $result )
		);

		$wpwing_test_current_user_can = false;
		$this->assertSame( $columns, $admin->add_product_columns( $columns ) );
	}

	public function test_register_sortable_columns_registers_both_demand_columns(): void {
		$admin    = new AdminDemandAnalytics();
		$sortable = $admin->register_sortable_columns( array( 'name' => 'title' ) );

		$this->assertSame( 'wpwing_wishlist_count', $sortable['wpwing_wishlist_count'] );
		$this->assertSame( 'wpwing_waitlist_count', $sortable['wpwing_waitlist_count'] );
	}
}
