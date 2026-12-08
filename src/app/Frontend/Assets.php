<?php
/**
 * Enqueues frontend CSS/JS and injects the shared JS config object.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Frontend;

use WPWing\WishlistWaitlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues frontend CSS/JS and injects the shared JS config object.
 */
class Assets {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue assets only on pages that need them.
	 */
	public function enqueue(): void {
		if ( ! $this->should_enqueue() ) {
			return;
		}

		wp_enqueue_style(
			'wpwing-wl-public',
			WPWING_WL_URL . 'assets/css/wpwing-public.css',
			array(),
			WPWING_WL_VERSION
		);

		wp_enqueue_script(
			'wpwing-wl-waitlist',
			WPWING_WL_URL . 'assets/js/wpwing-waitlist.js',
			array( 'jquery' ),
			WPWING_WL_VERSION,
			true
		);

		wp_enqueue_script(
			'wpwing-wl-wishlist',
			WPWING_WL_URL . 'assets/js/wpwing-wishlist.js',
			array( 'jquery' ),
			WPWING_WL_VERSION,
			true
		);

		$captcha_config = array(
			'enabled'  => false,
			'provider' => 'none',
			'siteKey'  => '',
		);

		if ( Settings::is_waitlist_enabled() && Settings::is_captcha_enabled() ) {
			$provider = Settings::captcha_provider();
			$site_key = Settings::captcha_site_key();

			$captcha_config = array(
				'enabled'  => true,
				'provider' => $provider,
				'siteKey'  => $site_key,
			);

			if ( 'recaptcha_v3' === $provider ) {
				wp_enqueue_script(
					'wpwing-wl-recaptcha',
					'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $site_key ),
					array(),
					WPWING_WL_VERSION,
					true
				);
			} elseif ( 'turnstile' === $provider ) {
				wp_enqueue_script(
					'wpwing-wl-turnstile',
					'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit',
					array(),
					WPWING_WL_VERSION,
					true
				);
			}
		}

		wp_localize_script(
			'wpwing-wl-waitlist',
			'wpwingWl',
			array(
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'waitlistNonce'        => wp_create_nonce( 'wpwing_wl_waitlist' ),
				'wishlistNonce'        => wp_create_nonce( 'wpwing_wl_wishlist' ),
				'emptyWishlist'        => __( 'Your wishlist is empty.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'emptyWaitlist'        => __( "You're not on the waitlist for any products.", 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'networkError'         => __( 'An error occurred. Please try again.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'captcha'              => $captcha_config,
				'allowedStockStatuses' => Settings::waitlist_stock_status(),
				'formPreset'           => Settings::waitlist_form_preset(),
				'confirmClearWishlist' => __( 'Are you sure you want to clear your wishlist?', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'addAllToCart'         => __( 'Add all to cart', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'addSelectedToCart'    => __( 'Add selected to cart', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'addingToCart'         => __( 'Adding to cart…', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'clearingWishlist'     => __( 'Clearing wishlist…', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'currencySymbol'       => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$',
				'showProductCount'     => Settings::show_product_wishlist_count(),
				'countThreshold'       => Settings::wishlist_count_threshold(),
				/* translators: %d: number of shoppers who added product to wishlist */
				'savedBySingular'      => __( 'saved by %d shopper', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				/* translators: %d: number of shoppers who added product to wishlist */
				'savedByPlural'        => __( 'saved by %d shoppers', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'wishlistBtnAdd'       => Settings::wishlist_btn_add(),
				'wishlistIconEmpty'    => Settings::wishlist_icon_symbol( Settings::wishlist_icon_shape(), false ),
			)
		);
	}

	/**
	 * Returns true on any WooCommerce page (product, shop, categories, archives),
	 * on My Account pages, and on pages containing either shortcode.
	 */
	private function should_enqueue(): bool {
		return ( function_exists( 'is_woocommerce' ) && \is_woocommerce() )
			|| ( function_exists( 'is_account_page' ) && \is_account_page() )
			|| $this->is_shortcode_page();
	}

	/**
	 * Returns true when the current page's content contains [wpwing_wishlist] or [wpwing_waitlist].
	 *
	 * Note: has_shortcode() scans post_content, so it won't detect the shortcode when
	 * a page builder or Full Site Editor stores it outside post_content. In that case
	 * the store owner should enqueue the assets manually via wp_enqueue_scripts.
	 */
	private function is_shortcode_page(): bool {
		global $post;
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		return \has_shortcode( $post->post_content, 'wpwing_wishlist' )
			|| \has_shortcode( $post->post_content, 'wpwing_waitlist' );
	}
}
