<?php
/**
 * Admin demand analytics UI: dashboard widget, product list columns, and product edit metabox.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Admin;

use WPWing\WishlistWaitlist\Core\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Renders demand analytics across the WordPress Dashboard, Products list, and Product edit screen.
 */
class AdminDemandAnalytics {

	/**
	 * Batch-primed wishlist counts keyed by product ID for the current Products list page.
	 *
	 * @var array<int, int>
	 */
	private array $wishlist_counts = array();

	/**
	 * Batch-primed active waitlist counts keyed by product ID for the current Products list page.
	 *
	 * @var array<int, int>
	 */
	private array $waitlist_counts = array();

	/**
	 * Hook into WordPress admin and cache invalidation actions.
	 */
	public function register(): void {
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_demand_metabox' ) );

		add_filter( 'manage_edit-product_columns', array( $this, 'add_product_columns' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_product_column' ), 10, 2 );
		add_filter( 'manage_edit-product_sortable_columns', array( $this, 'register_sortable_columns' ) );
		add_filter( 'posts_clauses', array( $this, 'sort_products_by_demand' ), 10, 2 );
		add_filter( 'the_posts', array( $this, 'prime_product_list_counts' ), 10, 2 );

		add_action( 'wpwing_wl_wishlist_item_added', array( $this, 'on_wishlist_item_changed' ), 10, 2 );
		add_action( 'wpwing_wl_wishlist_item_removed', array( $this, 'on_wishlist_item_changed' ), 10, 2 );
		add_action( 'wpwing_wl_wishlist_cleared', array( $this, 'on_wishlist_cleared' ) );
		add_action( 'wpwing_wl_after_process_restock_queue', array( $this, 'on_restock_processed' ), 10, 1 );
	}

	/**
	 * Invalidate demand cache when a product is added to or removed from a wishlist.
	 *
	 * @param int|null $user_id    User ID or null for guest.
	 * @param int      $product_id Product ID.
	 */
	public function on_wishlist_item_changed( $user_id, int $product_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		DemandAnalytics::invalidate_cache( $product_id );
	}

	/**
	 * Invalidate global dashboard demand cache when a wishlist is cleared.
	 */
	public function on_wishlist_cleared(): void {
		DemandAnalytics::invalidate_cache();
	}

	/**
	 * Invalidate demand cache after restock notifications are processed for a product.
	 *
	 * @param int $product_id Product ID.
	 */
	public function on_restock_processed( int $product_id ): void {
		DemandAnalytics::invalidate_cache( $product_id );
	}

	/**
	 * Register the ranked demand widget on the WordPress Dashboard.
	 */
	public function register_dashboard_widget(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'wpwing_wl_demand_analytics_widget',
			__( 'WPWing Wishlist & Waitlist Demand', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render the ranked WordPress Dashboard widget with selectable 7 / 30 / 90 day window.
	 */
	public function render_dashboard_widget(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Read-only dashboard filter gated by manage_woocommerce above.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_days = isset( $_GET['wpwing_demand_days'] ) ? absint( $_GET['wpwing_demand_days'] ) : DemandAnalytics::DEFAULT_WINDOW;
		$days     = DemandAnalytics::normalize_window( $raw_days );

		$top_wishlisted = DemandAnalytics::get_top_wishlisted( $days, DemandAnalytics::DEFAULT_LIMIT );
		$top_waitlisted = DemandAnalytics::get_top_waitlisted( $days, DemandAnalytics::DEFAULT_LIMIT );
		?>
		<div class="wpwing-wl-demand-widget">
			<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
				<span style="color:#646970;font-size:12px;">
					<?php echo esc_html( DemandAnalytics::get_window_label( $days ) ); ?>
				</span>
				<span class="wpwing-wl-demand-windows" style="display:inline-flex;gap:6px;font-size:12px;">
					<?php foreach ( DemandAnalytics::ALLOWED_WINDOWS as $window ) : ?>
						<?php
						$window_url = add_query_arg( 'wpwing_demand_days', $window, admin_url( 'index.php' ) );
						$is_active  = ( $window === $days );
						?>
						<a
							href="<?php echo esc_url( $window_url ); ?>"
							<?php echo $is_active ? 'aria-current="page" style="font-weight:600;text-decoration:none;color:#1d2327;"' : ''; ?>
						>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of days */
									__( '%d days', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
									$window
								)
							);
							?>
						</a>
					<?php endforeach; ?>
				</span>
			</div>

			<h4 style="margin:0 0 6px;font-size:13px;">
				<?php esc_html_e( 'Most Wished Products', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
			</h4>
			<?php $this->render_ranked_list( $top_wishlisted, 'wishlist' ); ?>

			<h4 style="margin:14px 0 6px;font-size:13px;">
				<?php esc_html_e( 'Highest Demand Waitlist Products', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
			</h4>
			<?php $this->render_ranked_list( $top_waitlisted, 'waitlist' ); ?>

			<p style="margin:12px 0 0;padding-top:8px;border-top:1px solid #dcdcde;display:flex;justify-content:space-between;font-size:12px;">
				<a href="<?php echo esc_url( DemandAnalytics::get_wishlist_filter_url( 0 ) ); ?>">
					<?php esc_html_e( 'View Wishlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( DemandAnalytics::get_waitlist_filter_url( 0, 'active' ) ); ?>">
					<?php esc_html_e( 'View Active Waitlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Render a ranked product list table inside the dashboard widget.
	 *
	 * @param array<int, array{product_id: int, count: int}> $items Ranked items.
	 * @param string                                         $type  List type ('wishlist' or 'waitlist').
	 */
	private function render_ranked_list( array $items, string $type ): void {
		if ( empty( $items ) ) {
			$empty_text = 'waitlist' === $type
				? __( 'No active waitlist signups in this period.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' )
				: __( 'No wishlist saves in this period.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
			echo '<p style="margin:0 0 8px;color:#646970;">' . esc_html( $empty_text ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped" style="margin-bottom:4px;">
			<tbody>
				<?php foreach ( $items as $item ) : ?>
					<?php
					$product_id = $item['product_id'];
					$count      = $item['count'];
					$product    = wc_get_product( $product_id );
					$title      = $product ? $product->get_name() : sprintf( '#%d', $product_id );
					$edit_url   = get_edit_post_link( $product_id );
					$filter_url = 'waitlist' === $type
						? DemandAnalytics::get_waitlist_filter_url( $product_id, 'active' )
						: DemandAnalytics::get_wishlist_filter_url( $product_id );
					?>
					<tr>
						<td>
							<?php if ( $edit_url ) : ?>
								<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $title ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $title ); ?>
							<?php endif; ?>
							<?php if ( 'waitlist' === $type && $product && ! $product->is_in_stock() ) : ?>
								<span style="display:inline-block;margin-left:4px;padding:1px 5px;border-radius:3px;background:#fcf0f1;color:#8a2424;font-size:11px;">
									<?php esc_html_e( 'Out of stock', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
								</span>
							<?php endif; ?>
						</td>
						<td style="text-align:right;white-space:nowrap;width:70px;">
							<a href="<?php echo esc_url( $filter_url ); ?>" style="font-weight:600;">
								<?php echo esc_html( DemandAnalytics::format_count( $count ) ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Add Wishlist and Waitlist count columns to the WooCommerce Products list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function add_product_columns( array $columns ): array {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $columns;
		}

		$new_columns = array();
		$inserted    = false;

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'is_in_stock' === $key ) {
				$new_columns['wpwing_wishlist_count'] = __( 'Wishlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
				$new_columns['wpwing_waitlist_count'] = __( 'Waitlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
				$inserted                             = true;
			}
		}

		if ( ! $inserted ) {
			$new_columns['wpwing_wishlist_count'] = __( 'Wishlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
			$new_columns['wpwing_waitlist_count'] = __( 'Waitlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
		}

		return $new_columns;
	}

	/**
	 * Register Wishlist and Waitlist columns as sortable on the Products list screen.
	 *
	 * @param array<string, string> $columns Sortable columns.
	 * @return array<string, string>
	 */
	public function register_sortable_columns( array $columns ): array {
		$columns['wpwing_wishlist_count'] = 'wpwing_wishlist_count';
		$columns['wpwing_waitlist_count'] = 'wpwing_waitlist_count';
		return $columns;
	}

	/**
	 * Batch-fetch wishlist and active waitlist counts for all products displayed on the current admin page.
	 *
	 * @param array<int, \WP_Post> $posts Posts returned by WP_Query.
	 * @param \WP_Query            $query Query instance.
	 * @return array<int, \WP_Post>
	 */
	public function prime_product_list_counts( array $posts, \WP_Query $query ): array {
		if ( ! is_admin() || ! $query->is_main_query() || ! current_user_can( 'manage_woocommerce' ) ) {
			return $posts;
		}

		if ( 'product' !== $query->get( 'post_type' ) || empty( $posts ) ) {
			return $posts;
		}

		$product_ids = array();
		foreach ( $posts as $post ) {
			if ( $post->ID > 0 ) {
				$product_ids[] = (int) $post->ID;
			}
		}

		if ( ! empty( $product_ids ) ) {
			$this->wishlist_counts = DemandAnalytics::get_batch_wishlist_counts( $product_ids );
			$this->waitlist_counts = DemandAnalytics::get_batch_active_waitlist_counts( $product_ids );
		}

		return $posts;
	}

	/**
	 * Render the Wishlist and Waitlist column cells on the WooCommerce Products list table.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product post ID.
	 */
	public function render_product_column( string $column, int $post_id ): void {
		if ( 'wpwing_wishlist_count' !== $column && 'wpwing_waitlist_count' !== $column ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( 'wpwing_wishlist_count' === $column ) {
			if ( ! array_key_exists( $post_id, $this->wishlist_counts ) ) {
				$batch                             = DemandAnalytics::get_batch_wishlist_counts( array( $post_id ) );
				$this->wishlist_counts[ $post_id ] = $batch[ $post_id ] ?? 0;
			}
			$count = $this->wishlist_counts[ $post_id ];
			$url   = DemandAnalytics::get_wishlist_filter_url( $post_id );
		} else {
			if ( ! array_key_exists( $post_id, $this->waitlist_counts ) ) {
				$batch                             = DemandAnalytics::get_batch_active_waitlist_counts( array( $post_id ) );
				$this->waitlist_counts[ $post_id ] = $batch[ $post_id ] ?? 0;
			}
			$count = $this->waitlist_counts[ $post_id ];
			$url   = DemandAnalytics::get_waitlist_filter_url( $post_id, 'active' );
		}

		if ( $count > 0 ) {
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( DemandAnalytics::format_count( $count ) ) . '</a>';
		} else {
			echo '<span class="na">-</span>';
		}
	}

	/**
	 * Sort the WooCommerce Products list query in SQL when ordered by Wishlist or Waitlist count.
	 *
	 * @param array<string, string> $clauses SQL query clauses.
	 * @param \WP_Query             $query   Query instance.
	 * @return array<string, string>
	 */
	public function sort_products_by_demand( array $clauses, \WP_Query $query ): array {
		if ( ! is_admin() || ! $query->is_main_query() || ! current_user_can( 'manage_woocommerce' ) ) {
			return $clauses;
		}

		if ( 'product' !== $query->get( 'post_type' ) ) {
			return $clauses;
		}

		$orderby = (string) $query->get( 'orderby' );
		if ( 'wpwing_wishlist_count' !== $orderby && 'wpwing_waitlist_count' !== $orderby ) {
			return $clauses;
		}

		global $wpdb;
		$order = 'ASC' === strtoupper( (string) $query->get( 'order' ) ) ? 'ASC' : 'DESC';

		if ( 'wpwing_wishlist_count' === $orderby ) {
			$table = Database::wishlists();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$join               = $wpdb->prepare(
				' LEFT JOIN ( SELECT product_id, COUNT(*) AS wpwing_wl_cnt FROM %i GROUP BY product_id ) AS wpwing_wl_agg ON %i.ID = wpwing_wl_agg.product_id',
				$table,
				$wpdb->posts
			);
			$clauses['join']   .= $join;
			$clauses['orderby'] = "COALESCE(wpwing_wl_agg.wpwing_wl_cnt, 0) {$order}, {$wpdb->posts}.ID DESC";
		} else {
			$table = Database::waitlists();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$join               = $wpdb->prepare(
				" LEFT JOIN ( SELECT product_id, COUNT(*) AS wpwing_wt_cnt FROM %i WHERE status = 'active' GROUP BY product_id ) AS wpwing_wt_agg ON %i.ID = wpwing_wt_agg.product_id",
				$table,
				$wpdb->posts
			);
			$clauses['join']   .= $join;
			$clauses['orderby'] = "COALESCE(wpwing_wt_agg.wpwing_wt_cnt, 0) {$order}, {$wpdb->posts}.ID DESC";
		}

		return $clauses;
	}

	/**
	 * Register the Demand metabox on the WooCommerce Product edit screen.
	 */
	public function register_demand_metabox(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		add_meta_box(
			'wpwing_wl_product_demand',
			__( 'Wishlist & Waitlist Demand', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'render_demand_metabox' ),
			'product',
			'side',
			'default'
		);
	}

	/**
	 * Render the Demand metabox on the single product edit screen.
	 *
	 * @param \WP_Post $post Current product post object.
	 */
	public function render_demand_metabox( \WP_Post $post ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$product_id   = (int) $post->ID;
		$demand       = DemandAnalytics::get_product_demand( $product_id );
		$wishlist_url = DemandAnalytics::get_wishlist_filter_url( $product_id );
		$waitlist_url = DemandAnalytics::get_waitlist_filter_url( $product_id );
		?>
		<div class="wpwing-wl-demand-metabox">
			<ul style="margin:0 0 12px;padding:0;list-style:none;">
				<li style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f0f0f1;">
					<span><?php esc_html_e( 'Wishlist saves', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?></span>
					<strong><?php echo esc_html( DemandAnalytics::format_count( $demand['wishlist_count'] ) ); ?></strong>
				</li>
				<li style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid #f0f0f1;">
					<span><?php esc_html_e( 'Active waitlist subscribers', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?></span>
					<strong><?php echo esc_html( DemandAnalytics::format_count( $demand['waitlist_active'] ) ); ?></strong>
				</li>
				<li style="display:flex;justify-content:space-between;padding:4px 0;">
					<span><?php esc_html_e( 'Notified subscribers', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?></span>
					<strong><?php echo esc_html( DemandAnalytics::format_count( $demand['waitlist_notified'] ) ); ?></strong>
				</li>
			</ul>
			<p style="margin:0;display:flex;flex-direction:column;gap:6px;">
				<a class="button button-secondary" style="text-align:center;" href="<?php echo esc_url( $waitlist_url ); ?>">
					<?php esc_html_e( 'View Waitlist Entries', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
				</a>
				<a class="button button-secondary" style="text-align:center;" href="<?php echo esc_url( $wishlist_url ); ?>">
					<?php esc_html_e( 'View Wishlist Entries', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
