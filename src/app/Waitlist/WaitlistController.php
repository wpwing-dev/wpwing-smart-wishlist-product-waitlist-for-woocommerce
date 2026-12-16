<?php
/**
 * Waitlist business logic — signup, restock detection, and notification dispatch.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Waitlist;

use WPWing\WishlistWaitlist\Core\Database;
use WPWing\WishlistWaitlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Waitlist business logic — signup, restock detection, and notification dispatch.
 */
class WaitlistController {

	/**
	 * Emails sent per Action Scheduler job; next batch is chained if more remain.
	 */
	const BATCH_SIZE = 50;

	/**
	 * Maximum number of delayed retries after the initial email attempt.
	 */
	const MAX_EMAIL_RETRIES = 3;

	/**
	 * Delay between failed email attempts.
	 */
	const EMAIL_RETRY_DELAY = 15 * MINUTE_IN_SECONDS;

	/**
	 * Per-IP signup attempts permitted per hour. Prevents an attacker from
	 * spam-signing-up a victim's product to flood the waitlists table.
	 */
	const IP_LIMIT_PER_HOUR = 30;

	/**
	 * Per-email signup attempts permitted per hour, across all products.
	 */
	const EMAIL_LIMIT_PER_HOUR = 5;

	/**
	 * Hook into WordPress and WooCommerce.
	 */
	public function register(): void {
		add_action( 'woocommerce_product_set_stock', array( $this, 'on_stock_changed' ) );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'on_stock_changed' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'on_stock_status_changed' ), 10, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'on_stock_status_changed' ), 10, 3 );
		add_action( 'wpwing_wl_process_restock_queue', array( $this, 'process_restock_queue' ), 10, 4 );
		add_action( 'wpwing_wl_retry_restock_email', array( $this, 'retry_restock_email' ), 10, 2 );
		add_action( 'wp_ajax_wpwing_wl_join_waitlist', array( $this, 'ajax_join_waitlist' ) );
		add_action( 'wp_ajax_nopriv_wpwing_wl_join_waitlist', array( $this, 'ajax_join_waitlist' ) );
		add_action( 'wp_ajax_wpwing_wl_leave_waitlist', array( $this, 'ajax_leave_waitlist' ) );
		add_action( 'wp_ajax_nopriv_wpwing_wl_leave_waitlist', array( $this, 'ajax_leave_waitlist' ) );
	}

	/**
	 * When a product's stock quantity changes, schedule a restock job if stock
	 * has just become available.
	 *
	 * @param \WC_Product $product The product whose stock changed.
	 */
	public function on_stock_changed( \WC_Product $product ): void {
		do_action( 'wpwing_wl_product_stock_changed', $product );

		if ( ! $product->is_in_stock() || ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		$is_variation = $product->is_type( 'variation' );
		$product_id   = $is_variation ? $product->get_parent_id() : $product->get_id();
		$variation_id = $is_variation ? $product->get_id() : 0;

		$quota = 0;
		if ( Settings::is_fair_sending_enabled() && $product->managing_stock() ) {
			$stock_qty = $product->get_stock_quantity();
			if ( null !== $stock_qty && $stock_qty > 0 ) {
				$quota = (int) $stock_qty;
			}
		}

		$args = array( $product_id, $variation_id, 0, $quota );

		if (
			as_has_scheduled_action( 'wpwing_wl_process_restock_queue', $args, 'wpwing-wl-queue' ) ||
			as_has_scheduled_action( 'wpwing_wl_process_restock_queue', array( $product_id, $variation_id, 0 ), 'wpwing-wl-queue' )
		) {
			return;
		}

		as_schedule_single_action( time(), 'wpwing_wl_process_restock_queue', $args, 'wpwing-wl-queue' );
	}

	/**
	 * Handle stock status changes when "Manage stock" is disabled.
	 *
	 * @param int              $product_id   Product or variation ID.
	 * @param string           $stock_status New stock status.
	 * @param \WC_Product|null $product     Optional product object passed by WooCommerce.
	 */
	public function on_stock_status_changed( int $product_id, string $stock_status, $product = null ): void {
		if ( 'instock' !== $stock_status ) {
			return;
		}

		if ( ! $product instanceof \WC_Product ) {
			$product = wc_get_product( $product_id );
		}

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$this->on_stock_changed( $product );
	}

	/**
	 * Action Scheduler callback: send one batch of restock emails and chain the
	 * next batch if more active entries remain.
	 *
	 * Pagination is keyset-based (id > last_id) rather than OFFSET so that
	 * batches stay O(BATCH_SIZE) on the index regardless of waitlist depth.
	 *
	 * @param int $product_id      Parent product ID.
	 * @param int $variation_id    Variation ID, or 0 for simple products.
	 * @param int $last_id         Highest waitlist row id processed by the previous batch (0 for first batch).
	 * @param int $remaining_quota Remaining notification quota for Fair Sending (0 = unlimited / all active).
	 */
	public function process_restock_queue( int $product_id, int $variation_id = 0, int $last_id = 0, int $remaining_quota = 0 ): void {
		global $wpdb;

		$table = Database::waitlists();

		do_action( 'wpwing_wl_before_process_restock_queue', $product_id, $variation_id );

		$batch_size         = self::BATCH_SIZE;
		$rate_limit_enabled = Settings::is_send_rate_limit_enabled();
		if ( $rate_limit_enabled ) {
			$batch_size = Settings::send_rate_limit();
		}

		$is_fair_sending = Settings::is_fair_sending_enabled() && $remaining_quota > 0;
		if ( $is_fair_sending && $batch_size > $remaining_quota ) {
			$batch_size = $remaining_quota;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$db_entries = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE product_id = %d AND variation_id = %d AND status = 'active' AND id > %d ORDER BY id ASC LIMIT %d",
				$table,
				$product_id,
				$variation_id,
				$last_id,
				$batch_size
			)
		);

		// Capture the raw DB count before the filter runs. The filter may remove entries
		// (e.g. deduplication, suppression lists), which would shrink the count below
		// batch size and falsely prevent the next batch from being chained.
		$raw_count = count( (array) $db_entries );

		// Highest id we saw in the DB result — used as the keyset cursor for the next batch.
		$next_last_id = $raw_count > 0 ? (int) end( $db_entries )->id : $last_id;
		reset( $db_entries );

		$entries = (array) apply_filters( 'wpwing_wl_restock_queue_entries', $db_entries, $product_id, $variation_id );

		foreach ( $entries as $entry ) {
			if ( $this->claim_restock_entry( $entry ) ) {
				$this->send_restock_email( $entry );
				$this->release_restock_entry( $entry );
			}
		}

		$new_remaining_quota = $is_fair_sending ? max( 0, $remaining_quota - $raw_count ) : 0;

		// Chain the next batch based on how many rows the DB returned, not how many
		// survived the filter — a filter that drops entries must not truncate processing.
		$should_chain = ( $raw_count === $batch_size );
		if ( $is_fair_sending && $new_remaining_quota <= 0 ) {
			$should_chain = false;
		}

		if ( $should_chain ) {
			$next_run_time = $rate_limit_enabled ? ( time() + 60 ) : time();
			as_schedule_single_action(
				$next_run_time,
				'wpwing_wl_process_restock_queue',
				array( $product_id, $variation_id, $next_last_id, $new_remaining_quota ),
				'wpwing-wl-queue'
			);
		}

		do_action( 'wpwing_wl_after_process_restock_queue', $product_id, $variation_id, $entries );
	}

	/**
	 * Send one restock notification email (HTML, wrapped in WC email template)
	 * and mark the entry as notified.
	 *
	 * Returns true on success, false on failure. Failures are logged but do not
	 * throw — the caller loop must continue to remaining entries rather than
	 * aborting the entire batch on a single bad address or transient SMTP error.
	 *
	 * @param object $entry       Waitlist DB row.
	 * @param int    $retry_count Number of retries already attempted.
	 * @return bool Whether the email was sent and the entry marked notified.
	 */
	private function send_restock_email( object $entry, int $retry_count = 0 ): bool {
		global $wpdb;

		$lookup_id = (int) $entry->variation_id ? (int) $entry->variation_id : (int) $entry->product_id;
		$product   = wc_get_product( $lookup_id );
		if ( ! $product ) {
			$table = Database::waitlists();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array( 'status' => 'product_deleted' ),
				array( 'id' => (int) $entry->id ),
				array( '%s' ),
				array( '%d' )
			);
			return false;
		}

		// Re-check stock at send time — the product may have gone out of stock
		// again between when the AS job was scheduled and when it actually runs.
		// Leave the entry active so it is notified on the next restock instead.
		if ( ! $product->is_in_stock() ) {
			return false;
		}

		$unsubscribe_url = add_query_arg(
			array(
				'wpwing_action' => 'unsubscribe',
				'token'         => $entry->unsubscribe_token,
			),
			home_url( '/' )
		);

		$placeholders = array(
			'product_name'    => $product->get_name(),
			'product_url'     => $product->get_permalink(),
			'unsubscribe_url' => $unsubscribe_url,
			'store_name'      => (string) get_bloginfo( 'name' ),
		);

		$subject = Settings::expand_placeholders( Settings::email_subject_template(), $placeholders );

		// Heading is not template-customisable for v1.1 — kept simple and translatable.
		$heading = sprintf(
			/* translators: %s: product name */
			__( '"%s" is back in stock', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			$product->get_name()
		);

		// Pre-escape placeholder values that will land in HTML contexts. The body
		// template itself is wp_kses_post-sanitised on save so the template author
		// can use HTML; values substituted into the template must be safe too.
		$html_placeholders = array(
			'product_name'    => esc_html( $placeholders['product_name'] ),
			'product_url'     => esc_url( $placeholders['product_url'] ),
			'unsubscribe_url' => esc_url( $placeholders['unsubscribe_url'] ),
			'store_name'      => esc_html( $placeholders['store_name'] ),
		);
		$default_message   = Settings::expand_placeholders( Settings::email_body_template(), $html_placeholders );

		$message = (string) apply_filters( 'wpwing_wl_restock_email_message', $default_message, $entry, $product );

		// Wrap in WooCommerce email header/footer for consistent store branding.
		ob_start();
		wc_get_template( 'emails/email-header.php', array( 'email_heading' => $heading ) );
		echo wp_kses_post( $message );
		wc_get_template( 'emails/email-footer.php' );
		$body = (string) ob_get_clean();

		do_action( 'wpwing_wl_before_send_restock_email', $entry, $product );

		// Per-message From/Reply-To via short-lived filters: we install them just
		// for this wp_mail() call and remove them again so we don't bleed into
		// other plugin emails (order receipts, password resets, etc.).
		$from_name  = Settings::from_name();
		$from_email = Settings::from_email();
		$reply_to   = Settings::reply_to();

		$set_from_name  = static function () use ( $from_name ) {
			return $from_name;
		};
		$set_from_email = static function () use ( $from_email ) {
			return $from_email;
		};
		add_filter( 'wp_mail_from_name', $set_from_name );
		add_filter( 'wp_mail_from', $set_from_email );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'Reply-To: ' . $reply_to,
			// RFC 8058 one-click unsubscribe — surfaces the "Unsubscribe" link in
			// Gmail/Outlook header chrome and is now a Yahoo/Gmail bulk-sender
			// requirement, which is what this plugin sends.
			'List-Unsubscribe: <' . esc_url_raw( $unsubscribe_url ) . '>',
			'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
		);

		$last_mail_error = '';
		$on_mail_failed  = static function ( $wp_error ) use ( &$last_mail_error ): void {
			if ( is_wp_error( $wp_error ) ) {
				$last_mail_error = $wp_error->get_error_message();
			}
		};
		add_action( 'wp_mail_failed', $on_mail_failed );

		$sent = wp_mail( $entry->email, $subject, $body, $headers );

		remove_action( 'wp_mail_failed', $on_mail_failed );
		remove_filter( 'wp_mail_from_name', $set_from_name );
		remove_filter( 'wp_mail_from', $set_from_email );

		$this->log_email_attempt(
			$entry,
			$sent,
			$retry_count,
			$sent ? null : ( ! empty( $last_mail_error ) ? $last_mail_error : 'wp_mail() returned false' )
		);

		if ( ! $sent ) {
			do_action( 'wpwing_wl_after_send_restock_email', $entry, $product, false );
			if ( $retry_count < self::MAX_EMAIL_RETRIES && function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action(
					time() + self::EMAIL_RETRY_DELAY,
					'wpwing_wl_retry_restock_email',
					array( (int) $entry->id, $retry_count + 1 ),
					'wpwing-wl-queue'
				);
			}

			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'WPWing Waitlist: wp_mail() failed for waitlist entry ' . (int) $entry->id );
			return false;
		}

		$table = Database::waitlists();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$table,
			array(
				'status'      => 'notified',
				'notified_at' => current_time( 'mysql' ),
			),
			array( 'id' => (int) $entry->id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		do_action( 'wpwing_wl_after_send_restock_email', $entry, $product, true );

		return true;
	}

	/**
	 * Retry a failed notification if the entry is still active.
	 *
	 * @param int $entry_id    Waitlist row ID.
	 * @param int $retry_count Number of retries already attempted.
	 */
	public function retry_restock_email( int $entry_id, int $retry_count = 1 ): void {
		global $wpdb;

		$table = Database::waitlists();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$entry = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE id = %d AND status = 'active'",
				$table,
				$entry_id
			)
		);

		if ( $entry ) {
			if ( $this->claim_restock_entry( $entry ) ) {
				$this->send_restock_email( $entry, $retry_count );
				$this->release_restock_entry( $entry );
			}
		}
	}

	/**
	 * Claim an entry for one notification worker using a connection lock.
	 *
	 * @param object $entry Waitlist DB row.
	 * @return bool Whether this worker claimed the entry.
	 */
	private function claim_restock_entry( object $entry ): bool {
		global $wpdb;

		$lock_name = 'wpwing_wl_entry_' . (int) $entry->id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$claimed = $wpdb->get_var(
			$wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_name )
		);

		return '1' === (string) $claimed;
	}

	/**
	 * Release a notification worker's connection lock.
	 *
	 * @param object $entry Waitlist DB row.
	 */
	private function release_restock_entry( object $entry ): void {
		global $wpdb;

		$lock_name = 'wpwing_wl_entry_' . (int) $entry->id;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
	}

	/**
	 * Record a notification email attempt in the email logs table.
	 *
	 * @param object      $entry       Waitlist entry object.
	 * @param bool        $sent        Whether the email was sent successfully.
	 * @param int         $retry_count Current retry count.
	 * @param string|null $error       Error message if failed.
	 */
	private function log_email_attempt( object $entry, bool $sent, int $retry_count, ?string $error = null ): void {
		global $wpdb;

		$table  = Database::email_logs();
		$data   = array(
			'waitlist_id'   => (int) $entry->id,
			'product_id'    => (int) $entry->product_id,
			'variation_id'  => isset( $entry->variation_id ) ? (int) $entry->variation_id : 0,
			'email'         => (string) $entry->email,
			'status'        => $sent ? 'sent' : 'failed',
			'retry_count'   => $retry_count,
			'error_message' => $error,
			'sent_at'       => current_time( 'mysql' ),
		);
		$format = array( '%d', '%d', '%d', '%s', '%s', '%d', '%s', '%s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert( $table, $data, $format );
	}

	/**
	 * AJAX handler — add the current user/guest to the product waitlist.
	 */
	public function ajax_join_waitlist(): void {
		check_ajax_referer( 'wpwing_wl_waitlist', 'nonce' );

		if ( ! Settings::is_waitlist_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Waitlist signups are currently disabled.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		// Honeypot: bots fill hidden fields, humans don't.
		if ( ! empty( $_POST['wpwing_hp'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Spam detected.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		// Optional bot protection (reCAPTCHA v3 / Cloudflare Turnstile).
		if ( Settings::is_captcha_enabled() ) {
			$captcha_token = isset( $_POST['captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['captcha_token'] ) ) : '';
			if ( ! $this->verify_captcha( $captcha_token ) ) {
				wp_send_json_error( array( 'message' => __( 'CAPTCHA verification failed. Please try again.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
			}
		}

		$email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		// Best-effort rate limiting via transients. Two separate counters so a
		// single abuser can't burn through both budgets with the same payload.
		if ( ! $this->check_rate_limit( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many signup attempts. Please try again in a little while.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		if ( ! $product_id || ! wc_get_product( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		// If a variation is specified, validate it exists and belongs to the parent product.
		// An invalid variation_id would produce a stuck 'active' entry that never gets notified.
		if ( $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== $product_id ) {
				wp_send_json_error( array( 'message' => __( 'Invalid product variation.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
			}
		}

		// Server-side stock check — use variation if provided, otherwise parent product.
		$stock_product = $variation_id ? wc_get_product( $variation_id ) : wc_get_product( $product_id );
		if ( $stock_product instanceof \WC_Product ) {
			$stock_status = $stock_product->get_stock_status();
			if ( ! Settings::is_waitlist_allowed_for_stock_status( $stock_status ) ) {
				$msg = 'instock' === $stock_status
					? __( 'This product is currently in stock.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' )
					: __( 'Waitlist signups are not available for this product status.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
				wp_send_json_error( array( 'message' => $msg ) );
			}
		}

		global $wpdb;
		$table = Database::waitlists();

		// The table has no unique constraint on (email, product_id, variation_id),
		// so the check-then-insert/reactivate sequence below isn't atomic on its
		// own — two near-simultaneous identical signups could both see "no
		// existing row" and both insert. An advisory lock scoped to this exact
		// combination serializes them; best-effort (same pattern as
		// claim_restock_entry() below) so signups still work even where GET_LOCK
		// is unavailable, just without the extra protection.
		$lock_name = 'wpwing_wl_join_' . md5( $email . '|' . $product_id . '|' . $variation_id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'SELECT GET_LOCK(%s, 2)', $lock_name ) );

		// Look for any existing entry for this email+product+variation regardless of
		// status. If active → reject. If unsubscribed/notified → reactivate in place
		// rather than inserting a new row, keeping the table free of duplicates.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT id, status FROM %i WHERE email = %s AND product_id = %d AND variation_id = %d',
				$table,
				$email,
				$product_id,
				$variation_id
			)
		);

		if ( $existing && 'active' === $existing->status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
			wp_send_json_error( array( 'message' => __( "You're already on the waitlist for this product.", 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		$token   = bin2hex( random_bytes( 32 ) );
		$user_id = is_user_logged_in() ? get_current_user_id() : null;

		if ( $existing ) {
			// Reactivate the existing row — avoids duplicate unsubscribed entries.
			if ( $user_id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE %i SET status = 'active', unsubscribe_token = %s, created_at = %s, notified_at = NULL, user_id = %d WHERE id = %d",
						$table,
						$token,
						current_time( 'mysql' ),
						$user_id,
						(int) $existing->id
					)
				);
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE %i SET status = 'active', unsubscribe_token = %s, created_at = %s, notified_at = NULL, user_id = NULL WHERE id = %d",
						$table,
						$token,
						current_time( 'mysql' ),
						(int) $existing->id
					)
				);
			}
		} else {
			// No prior entry — insert a fresh row.
			$data   = array(
				'product_id'        => $product_id,
				'variation_id'      => $variation_id,
				'email'             => $email,
				'status'            => 'active',
				'unsubscribe_token' => $token,
				'created_at'        => current_time( 'mysql' ),
			);
			$format = array( '%d', '%d', '%s', '%s', '%s', '%s' );

			if ( $user_id ) {
				$data['user_id'] = $user_id;
				$format[]        = '%d';
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert( $table, $data, $format );

			if ( ! $inserted ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
				wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );

		// For guest signups, set a cookie containing the unsubscribe token so
		// PHP can verify the entry is still active on page reload. If an admin
		// later deletes the row the DB lookup will fail, PHP clears the stale
		// cookie, and the form reappears — localStorage alone cannot do this
		// because it has no server-side visibility.
		if ( ! $user_id ) {
			wc_setcookie(
				'wpwing_wl_wj_' . $product_id . '_' . $variation_id,
				$token,
				time() + YEAR_IN_SECONDS,
				is_ssl(),
				true
			);
		}

		wp_send_json_success( array( 'message' => __( "You're on the waitlist! We'll email you when this product is back in stock.", 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
	}

	/**
	 * AJAX handler — remove the current user/guest from the product waitlist.
	 *
	 * Logged-in users are identified by their user_id. Guests are identified by
	 * the unsubscribe token stored in the PHP cookie set during join — the cookie
	 * is sent automatically with same-origin AJAX requests, so no token needs to
	 * be passed explicitly from JS.
	 */
	public function ajax_leave_waitlist(): void {
		check_ajax_referer( 'wpwing_wl_waitlist', 'nonce' );

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		global $wpdb;
		$table = Database::waitlists();

		if ( is_user_logged_in() ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				array( 'status' => 'unsubscribed' ),
				array(
					'user_id'      => get_current_user_id(),
					'product_id'   => $product_id,
					'variation_id' => $variation_id,
					'status'       => 'active',
				),
				array( '%s' ),
				array( '%d', '%d', '%d', '%s' )
			);
		} else {
			$cookie_key = 'wpwing_wl_wj_' . $product_id . '_' . $variation_id;
			$token      = isset( $_COOKIE[ $cookie_key ] )
				? sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_key ] ) )
				: '';

			if ( ! $token ) {
				wp_send_json_error( array( 'message' => __( "You're not on the waitlist for this product.", 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update(
				$table,
				array( 'status' => 'unsubscribed' ),
				array(
					'unsubscribe_token' => $token,
					'status'            => 'active',
				),
				array( '%s' ),
				array( '%s', '%s' )
			);

			// Expire the join cookie so the form reappears on refresh.
			wc_setcookie( $cookie_key, '', time() - HOUR_IN_SECONDS, is_ssl(), true );
		}

		if ( false === $updated ) {
			wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
		}

		wp_send_json_success( array( 'message' => __( "You've been removed from the waitlist.", 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ) );
	}

	/**
	 * Best-effort per-IP and per-email signup throttle. Uses 1-hour transients
	 * and bumps the counters before the signup work so failed validations are
	 * still counted against the budget — that's the desired behaviour against
	 * scripted abuse.
	 *
	 * Two separate transients are used because transient writes are not atomic;
	 * a tiny race here just means an attacker squeaks one extra request past
	 * the limit, which is acceptable for what this is.
	 *
	 * @param string $email Sanitised email already validated via is_email().
	 * @return bool True if the request may proceed, false if it should be rejected.
	 */
	private function check_rate_limit( string $email ): bool {
		$ip = $this->get_client_ip();

		$ip_key    = 'wpwing_wl_rl_ip_' . md5( $ip );
		$email_key = 'wpwing_wl_rl_em_' . md5( strtolower( $email ) );

		$ip_count    = (int) get_transient( $ip_key );
		$email_count = (int) get_transient( $email_key );

		if ( $ip_count >= self::IP_LIMIT_PER_HOUR || $email_count >= self::EMAIL_LIMIT_PER_HOUR ) {
			return false;
		}

		set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );
		set_transient( $email_key, $email_count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Verify CAPTCHA token against Google reCAPTCHA v3 or Cloudflare Turnstile API.
	 *
	 * @param string $token Token received from the client.
	 * @return bool True if verification succeeds, false otherwise.
	 */
	public function verify_captcha( string $token ): bool {
		if ( '' === trim( $token ) ) {
			return false;
		}

		$provider   = Settings::captcha_provider();
		$secret_key = Settings::captcha_secret_key();

		if ( 'recaptcha_v3' === $provider ) {
			$verify_url = 'https://www.google.com/recaptcha/api/siteverify';
			$response   = wp_remote_post(
				$verify_url,
				array(
					'timeout' => 10,
					'body'    => array(
						'secret'   => $secret_key,
						'response' => $token,
						'remoteip' => $this->get_client_ip(),
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return false;
			}

			$raw_body = wp_remote_retrieve_body( $response );
			$body     = json_decode( $raw_body, true );
			if ( ! is_array( $body ) || empty( $body['success'] ) ) {
				return false;
			}

			$score     = isset( $body['score'] ) ? (float) $body['score'] : 0.0;
			$min_score = (float) apply_filters( 'wpwing_wl_recaptcha_min_score', 0.5 );
			return $score >= $min_score;
		}

		if ( 'turnstile' === $provider ) {
			$verify_url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
			$response   = wp_remote_post(
				$verify_url,
				array(
					'timeout' => 10,
					'body'    => array(
						'secret'   => $secret_key,
						'response' => $token,
						'remoteip' => $this->get_client_ip(),
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				return false;
			}

			$raw_body = wp_remote_retrieve_body( $response );
			$body     = json_decode( $raw_body, true );
			return is_array( $body ) && ! empty( $body['success'] );
		}

		return true;
	}

	/**
	 * Resolve client IP from REMOTE_ADDR, with an opt-in filter for trusted reverse proxies.
	 */
	private function get_client_ip(): string {
		$ip = 'unknown';

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$raw       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			$validated = filter_var( trim( $raw ), FILTER_VALIDATE_IP );
			if ( false !== $validated ) {
				$ip = $validated;
			}
		}

		$filtered = apply_filters( 'wpwing_wl_client_ip', $ip );
		if ( is_string( $filtered ) ) {
			$validated = filter_var( trim( $filtered ), FILTER_VALIDATE_IP );
			if ( false !== $validated ) {
				return $validated;
			}
		}

		return $ip;
	}

	/**
	 * Retrieve Action Scheduler health and restock queue metrics.
	 *
	 * @return array{available: bool, pending: int, running: int, failed: int, status: string}
	 */
	public static function get_queue_health(): array {
		if ( ! function_exists( 'as_get_scheduled_actions' ) || ! class_exists( 'ActionScheduler_Store' ) ) {
			return array(
				'available' => false,
				'pending'   => 0,
				'running'   => 0,
				'failed'    => 0,
				'status'    => 'unavailable',
			);
		}

		$pending = as_get_scheduled_actions(
			array(
				'group'    => 'wpwing-wl-queue',
				'status'   => \ActionScheduler_Store::STATUS_PENDING,
				'per_page' => 100,
			)
		);
		$running = as_get_scheduled_actions(
			array(
				'group'    => 'wpwing-wl-queue',
				'status'   => \ActionScheduler_Store::STATUS_RUNNING,
				'per_page' => 100,
			)
		);
		$failed  = as_get_scheduled_actions(
			array(
				'group'    => 'wpwing-wl-queue',
				'status'   => \ActionScheduler_Store::STATUS_FAILED,
				'per_page' => 100,
			)
		);

		$pending_count = is_array( $pending ) ? count( $pending ) : 0;
		$running_count = is_array( $running ) ? count( $running ) : 0;
		$failed_count  = is_array( $failed ) ? count( $failed ) : 0;

		$status = 'idle';
		if ( $failed_count > 0 ) {
			$status = 'has_failures';
		} elseif ( $running_count > 0 ) {
			$status = 'processing';
		} elseif ( $pending_count > 0 ) {
			$status = 'queued';
		}

		return array(
			'available' => true,
			'pending'   => $pending_count,
			'running'   => $running_count,
			'failed'    => $failed_count,
			'status'    => $status,
		);
	}
}
