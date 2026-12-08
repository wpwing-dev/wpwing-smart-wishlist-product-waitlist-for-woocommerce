<?php
/**
 * Registers the shared WPWing top-level admin menu.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the shared WPWing top-level admin menu.
 *
 * The top-level `wpwing` menu slug is intentionally shared across all WPWing
 * plugins. The guard below ensures only the first plugin to load registers it;
 * every subsequent WPWing plugin skips `add_menu_page` and just attaches its
 * own submenu to the existing parent.
 */
class AdminMenu {

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'redirect_parent_menu' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_doc_link' ), 10, 2 );
	}

	/**
	 * Redirect the bare WPWing parent menu page to the Settings submenu.
	 *
	 * The page callback fires after WordPress has already output the admin
	 * header, so a redirect there would fail with "headers already sent".
	 * admin_init fires early enough for wp_safe_redirect() to work correctly.
	 */
	public function redirect_parent_menu(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'wpwing' === $_GET['page'] ) {
			wp_safe_redirect( admin_url( 'admin.php?page=wpwing-wl-settings' ) );
			exit;
		}
	}

	/**
	 * Append User Manual and Developer Docs links to this plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Existing meta links for the plugin row.
	 * @param string   $file  Plugin basename being rendered.
	 * @return string[]
	 */
	public function add_doc_link( array $links, string $file ): array {
		if ( plugin_basename( WPWING_WL_FILE ) !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( 'https://wpwing.com/docs/smart-wishlist-product-waitlist/' ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__( 'User Manual', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' )
			. '</a>';
		$links[] = '<a href="' . esc_url( 'https://wpwing.com/docs/smart-wishlist-product-waitlist/developer/' ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__( 'Developer Docs', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' )
			. '</a>';
		return $links;
	}

	/**
	 * Register the top-level WPWing menu if no other WPWing plugin has done so.
	 */
	public function register_menu(): void {
		if ( '' !== menu_page_url( 'wpwing', false ) ) {
			return;
		}

		add_menu_page(
			__( 'WPWing', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			__( 'WPWing', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			'manage_woocommerce',
			'wpwing',
			'__return_null',
			'dashicons-heart',
			58
		);
	}
}
