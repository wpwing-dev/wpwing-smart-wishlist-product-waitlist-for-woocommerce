<?php
/**
 * Settings page — merchant-facing knobs for feature toggles, email branding,
 * notification templates, and guest wishlist retention.
 *
 * @package WPWing\WishlistWaitlist
 */

namespace WPWing\WishlistWaitlist\Admin;

use WPWing\WishlistWaitlist\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Settings submenu and wires every option through the
 * WordPress Settings API so save handling, nonces, and capability checks
 * are inherited from core.
 */
class AdminSettings {

	private const OPTION_GROUP = 'wpwing_wl_settings';
	private const PAGE_SLUG    = 'wpwing-wl-settings';

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_submenu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'option_page_capability_' . self::OPTION_GROUP, array( $this, 'settings_page_capability' ) );
	}

	/**
	 * Allow Shop Managers (manage_woocommerce) to save plugin settings via options.php.
	 */
	public function settings_page_capability(): string {
		return 'manage_woocommerce';
	}

	/**
	 * Add the Settings submenu under the shared WPWing parent menu.
	 */
	public function register_submenu(): void {
		add_submenu_page(
			'wpwing',
			__( 'WPWing Settings', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			__( 'Settings', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register every setting via the Settings API. Sanitisers live on Settings
	 * so they're reused by other entry points (programmatic updates, tests).
	 */
	public function register_settings(): void {
		// Feature toggles.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'enable_wishlist' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'enable_waitlist' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_page_id' ),
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ( $value ): int {
					$id = (int) $value;
					return $id > 0 ? $id : 0;
				},
				'default'           => 0,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_page_id' ),
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ( $value ): int {
					$id = (int) $value;
					return $id > 0 ? $id : 0;
				},
				'default'           => 0,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_btn_style' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_button_style' ),
				'default'           => 'default',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_btn_position' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_button_position' ),
				'default'           => 'after_add_to_cart',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_icon_shape' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_icon_shape' ),
				'default'           => 'heart',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'enable_my_account_tab' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => true,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'show_product_wishlist_count' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_count_threshold' ),
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( Settings::class, 'sanitize_count_threshold' ),
				'default'           => 2,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'enable_fair_sending' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'enable_send_rate_limit' ),
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'send_rate_limit' ),
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( Settings::class, 'sanitize_send_rate_limit' ),
				'default'           => 30,
			)
		);
		// wizard_completed stays unregistered here: it has no field on this form, and WordPress
		// resets any registered-but-fieldless option in the group to its default on every save.

		// Wishlist button labels.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_btn_add' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'wishlist_btn_remove' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);

		// Waitlist form labels.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_form_intro' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_form_intro_variable' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_btn_submit' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_email_placeholder' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_joined_text' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_btn_leave' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);

		// Waitlist form preset and stock status rules.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_form_preset' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_form_preset' ),
				'default'           => 'default',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'waitlist_stock_status' ),
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize_stock_status' ),
				'default'           => array( 'outofstock' ),
			)
		);

		// Waitlist bot protection.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'captcha_provider' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_captcha_provider' ),
				'default'           => 'none',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'captcha_site_key' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'captcha_secret_key' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);

		// Email branding.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'from_name' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'from_email' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_optional_email' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'reply_to' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_optional_email' ),
				'default'           => '',
			)
		);

		// Notification templates.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'email_subject_template' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_text' ),
				'default'           => '',
			)
		);
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'email_body_template' ),
			array(
				'type'              => 'string',
				'sanitize_callback' => array( Settings::class, 'sanitize_template_body' ),
				'default'           => '',
			)
		);

		// Retention.
		register_setting(
			self::OPTION_GROUP,
			Settings::option_name( 'guest_retention_days' ),
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( Settings::class, 'sanitize_retention_days' ),
				'default'           => 30,
			)
		);

		add_settings_section(
			'wpwing_wl_features',
			__( 'Features', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Disable a feature to hide its frontend UI. Existing data is preserved.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'enable_wishlist',
			__( 'Enable Wishlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'enable_wishlist',
				'description' => __( 'Show the wishlist toggle button on product pages and the [wpwing_wishlist] shortcode output.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'wishlist_page_id',
			__( 'Wishlist Page', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_page_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'wishlist_page_id',
				'description' => __( 'The page that displays your customers\' saved products via the [wpwing_wishlist] shortcode. Used for the nav badge link and count shortcode.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'enable_waitlist',
			__( 'Enable Waitlist', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'enable_waitlist',
				'description' => __( 'Show the back-in-stock signup form on out-of-stock product pages.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'waitlist_page_id',
			__( 'Waitlist Page', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_page_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'waitlist_page_id',
				'description' => __( 'The page where customers can view their active waitlist entries via the [wpwing_waitlist] shortcode.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'wishlist_btn_style',
			__( 'Wishlist button style', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'wishlist_btn_style',
				'options'     => array(
					'default' => __( 'Default', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'filled'  => __( 'Filled', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'outline' => __( 'Outline', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'icon'    => __( 'Icon only', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Style used by wishlist toggle buttons across product pages and loops.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'wishlist_btn_position',
			__( 'Wishlist button position', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'wishlist_btn_position',
				'options'     => array(
					'after_add_to_cart'  => __( 'After Add to Cart', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'before_add_to_cart' => __( 'Before Add to Cart', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Where the wishlist button renders relative to Add to Cart, on both single product pages and shop/archive loop cards.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'wishlist_icon_shape',
			__( 'Wishlist icon shape', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'wishlist_icon_shape',
				'options'     => array(
					'heart'    => __( 'Heart (default)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'bookmark' => __( 'Bookmark', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'bell'     => __( 'Bell', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'star'     => __( 'Star', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Icon shape displayed on the wishlist button and nav badge.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'enable_my_account_tab',
			__( 'Enable My Account tab', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'enable_my_account_tab',
				'description' => __( 'Show a "Wishlist & Waitlist" tab in the customer WooCommerce My Account dashboard.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'show_product_wishlist_count',
			__( 'Show wishlist count on button', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'show_product_wishlist_count',
				'description' => __( 'Display social proof count (e.g. "saved by 32 shoppers") on wishlist buttons when the threshold is reached.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'wishlist_count_threshold',
			__( 'Wishlist count threshold', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_number' ),
			self::PAGE_SLUG,
			'wpwing_wl_features',
			array(
				'key'         => 'wishlist_count_threshold',
				'min'         => 1,
				'max'         => 9999,
				'description' => __( 'Minimum number of shoppers who must add a product to their wishlist before the count is displayed on its button (e.g. 2 so a count of 1 is never displayed).', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_waitlist_display',
			__( 'Waitlist — Design & Visibility', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure waitlist form layout preset and stock-status visibility rules.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'waitlist_form_preset',
			__( 'Form design preset', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_preset_select_with_preview' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_display',
			array(
				'key'         => 'waitlist_form_preset',
				'options'     => array(
					'default' => __( 'Standard (stacked layout)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'compact' => __( 'Compact (inline joined pill)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'card'    => __( 'Boxed Card (container border & background)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'popup'   => __( 'Popup Modal (modal dialog with trigger button)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Select how the waitlist capture form is presented to visitors.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_field(
			'waitlist_stock_status',
			__( 'Display on stock status', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox_list' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_display',
			array(
				'key'         => 'waitlist_stock_status',
				'options'     => array(
					'outofstock'  => __( 'Out of stock (standard)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'onbackorder' => __( 'On backorder', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'instock'     => __( 'In stock (pre-notification / future restocks)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Choose which product stock statuses display the waitlist signup form.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_waitlist_sending',
			__( 'Waitlist — Restock Sending & Throughput', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure restock notification throughput, speed limiting, and Fair Sending inventory allocation.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'enable_fair_sending',
			__( 'Fair Sending (FIFO)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_sending',
			array(
				'key'         => 'enable_fair_sending',
				'description' => __( 'When stock is limited, notify only as many subscribers as units restocked (first-come, first-served) and keep remaining subscribers on the waitlist.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_field(
			'enable_send_rate_limit',
			__( 'Email Speed Limiting', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_checkbox' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_sending',
			array(
				'key'         => 'enable_send_rate_limit',
				'description' => __( 'Throttle outgoing restock notifications into batches per minute to prevent triggering host SMTP rate limits or spam blocks.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_field(
			'send_rate_limit',
			__( 'Max emails per minute', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_number' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_sending',
			array(
				'key'         => 'send_rate_limit',
				'min'         => 1,
				'max'         => 300,
				'step'        => 1,
				'description' => __( 'Maximum restock notification emails dispatched per minute when speed limiting is enabled (default: 30).', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_wishlist_labels',
			__( 'Wishlist — Button Labels', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Leave a field blank to use the default label.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'wishlist_btn_add',
			__( '"Add to wishlist" label', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_wishlist_labels',
			array(
				'key'         => 'wishlist_btn_add',
				'placeholder' => Settings::wishlist_btn_add(),
			)
		);
		add_settings_field(
			'wishlist_btn_remove',
			__( '"Remove from wishlist" label', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_wishlist_labels',
			array(
				'key'         => 'wishlist_btn_remove',
				'placeholder' => Settings::wishlist_btn_remove(),
			)
		);

		add_settings_section(
			'wpwing_wl_waitlist_labels',
			__( 'Waitlist — Form Labels', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Leave a field blank to use the default text.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'waitlist_form_intro',
			__( 'Intro text (out of stock)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_form_intro',
				'placeholder' => Settings::waitlist_form_intro(),
			)
		);
		add_settings_field(
			'waitlist_form_intro_variable',
			__( 'Intro text (variable product)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_form_intro_variable',
				'placeholder' => Settings::waitlist_form_intro_variable(),
				'description' => __( 'Shown when a specific variation is out of stock.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'waitlist_email_placeholder',
			__( 'Email field placeholder', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_email_placeholder',
				'placeholder' => Settings::waitlist_email_placeholder(),
			)
		);
		add_settings_field(
			'waitlist_btn_submit',
			__( 'Submit button label', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_btn_submit',
				'placeholder' => Settings::waitlist_btn_submit(),
			)
		);
		add_settings_field(
			'waitlist_joined_text',
			__( '"On waitlist" confirmation text', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_joined_text',
				'placeholder' => Settings::waitlist_joined_text(),
			)
		);
		add_settings_field(
			'waitlist_btn_leave',
			__( '"Leave waitlist" button label', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_waitlist_labels',
			array(
				'key'         => 'waitlist_btn_leave',
				'placeholder' => Settings::waitlist_btn_leave(),
			)
		);

		add_settings_section(
			'wpwing_wl_bot_protection',
			__( 'Waitlist — Bot Protection', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Protect your waitlist form from automated spam signups. Honeypot and rate limiting are always active. Configure Google reCAPTCHA v3 or Cloudflare Turnstile for additional invisible bot protection.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'captcha_provider',
			__( 'Bot protection provider', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_select' ),
			self::PAGE_SLUG,
			'wpwing_wl_bot_protection',
			array(
				'key'         => 'captcha_provider',
				'options'     => array(
					'none'         => __( 'None (Honeypot & Rate Limiting only)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'recaptcha_v3' => __( 'Google reCAPTCHA v3', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
					'turnstile'    => __( 'Cloudflare Turnstile', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				),
				'description' => __( 'Select a third-party CAPTCHA provider or keep it disabled. Leaving keys empty keeps the feature inactive.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'captcha_site_key',
			__( 'Site Key', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_bot_protection',
			array(
				'key'         => 'captcha_site_key',
				'placeholder' => __( 'Enter site key', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'description' => __( 'Public site key provided by Google reCAPTCHA or Cloudflare Turnstile.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
		add_settings_field(
			'captcha_secret_key',
			__( 'Secret Key', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_bot_protection',
			array(
				'key'         => 'captcha_secret_key',
				'type'        => 'password',
				'placeholder' => __( 'Enter secret key', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'description' => __( 'Private secret key used for server-side verification. Never exposed to visitors.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_email_branding',
			__( 'Notification Email — Branding', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Leave a field blank to fall back to the WordPress site name and admin email.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'from_name',
			__( 'From name', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_email_branding',
			array(
				'key'         => 'from_name',
				'placeholder' => (string) get_bloginfo( 'name' ),
			)
		);
		add_settings_field(
			'from_email',
			__( 'From email', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_email_branding',
			array(
				'key'         => 'from_email',
				'type'        => 'email',
				'placeholder' => (string) get_option( 'admin_email' ),
			)
		);
		add_settings_field(
			'reply_to',
			__( 'Reply-To email', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_email_branding',
			array(
				'key'         => 'reply_to',
				'type'        => 'email',
				'placeholder' => (string) get_option( 'admin_email' ),
				'description' => __( 'Where customer replies should go. Defaults to the From email.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_email_template',
			__( 'Notification Email — Template', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Supported placeholders: {product_name}, {product_url}, {unsubscribe_url}, {store_name}. Leave a field blank to use the default.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'email_subject_template',
			__( 'Subject', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_text' ),
			self::PAGE_SLUG,
			'wpwing_wl_email_template',
			array(
				'key'         => 'email_subject_template',
				'placeholder' => Settings::email_subject_template(),
			)
		);
		add_settings_field(
			'email_body_template',
			__( 'Body (HTML)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_textarea' ),
			self::PAGE_SLUG,
			'wpwing_wl_email_template',
			array(
				'key'         => 'email_body_template',
				'placeholder' => Settings::email_body_template(),
				'description' => __( 'The HTML body is wrapped in your WooCommerce email header and footer.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);

		add_settings_section(
			'wpwing_wl_retention',
			__( 'Data Retention', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field(
			'guest_retention_days',
			__( 'Guest wishlist retention (days)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			array( $this, 'field_number' ),
			self::PAGE_SLUG,
			'wpwing_wl_retention',
			array(
				'key'         => 'guest_retention_days',
				'min'         => 1,
				'max'         => 3650,
				'description' => __( 'Guest wishlist rows older than this are deleted by the weekly cleanup job. Logged-in user wishlists are never auto-deleted.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
			)
		);
	}

	/**
	 * Render the settings page wrapper.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Smart Wishlist & Product Waitlist Settings', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?></h1>
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpwing-wl-setup' ) ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Run setup wizard', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?>
				</a>
			</p>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render a single checkbox field.
	 *
	 * @param array $args Field args (key, description).
	 */
	public function field_checkbox( array $args ): void {
		$key     = (string) $args['key'];
		$name    = Settings::option_name( $key );
		$default = Settings::defaults()[ $key ] ?? true;
		$value   = (bool) get_option( $name, $default );
		?>
		<label>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0" />
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, true ); ?> />
			<?php if ( ! empty( $args['description'] ) ) : ?>
				<?php echo esc_html( $args['description'] ); ?>
			<?php endif; ?>
		</label>
		<?php
	}

	/**
	 * Render a single line text/email field.
	 *
	 * @param array $args Field args (key, type, placeholder, description).
	 */
	public function field_text( array $args ): void {
		$key         = (string) $args['key'];
		$name        = Settings::option_name( $key );
		$type        = isset( $args['type'] ) ? (string) $args['type'] : 'text';
		$placeholder = isset( $args['placeholder'] ) ? (string) $args['placeholder'] : '';
		$value       = (string) get_option( $name, '' );
		?>
		<input
			type="<?php echo esc_attr( $type ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
			class="regular-text"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a multiline textarea field.
	 *
	 * @param array $args Field args (key, placeholder, description).
	 */
	public function field_textarea( array $args ): void {
		$key         = (string) $args['key'];
		$name        = Settings::option_name( $key );
		$placeholder = isset( $args['placeholder'] ) ? (string) $args['placeholder'] : '';
		$value       = (string) get_option( $name, '' );
		?>
		<textarea
			name="<?php echo esc_attr( $name ); ?>"
			rows="8"
			class="large-text code"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
		><?php echo esc_textarea( $value ); ?></textarea>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a bounded integer field.
	 *
	 * @param array $args Field args (key, min, max, description).
	 */
	public function field_number( array $args ): void {
		$key     = (string) $args['key'];
		$name    = Settings::option_name( $key );
		$min     = isset( $args['min'] ) ? (int) $args['min'] : 1;
		$max     = isset( $args['max'] ) ? (int) $args['max'] : 9999;
		$default = Settings::defaults()[ $key ] ?? $min;
		$value   = (int) get_option( $name, $default );
		?>
		<input
			type="number"
			name="<?php echo esc_attr( $name ); ?>"
			value="<?php echo esc_attr( (string) $value ); ?>"
			min="<?php echo esc_attr( (string) $min ); ?>"
			max="<?php echo esc_attr( (string) $max ); ?>"
			class="small-text"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a WordPress page-selector dropdown.
	 *
	 * @param array $args Field args (key, description).
	 */
	public function field_page_select( array $args ): void {
		$key       = (string) $args['key'];
		$name      = Settings::option_name( $key );
		$name_attr = sanitize_key( $name );
		$value     = (int) get_option( $name, 0 );

		wp_dropdown_pages(
			array(
				'name'              => esc_attr( $name_attr ),
				'id'                => esc_attr( $name_attr ),
				'selected'          => absint( $value ),
				'show_option_none'  => esc_html__( '— Select a page —', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ),
				'option_none_value' => '0',
			)
		);

		if ( $value > 0 ) {
			$page_url = get_permalink( $value );
			if ( $page_url ) {
				printf(
					' <a href="%s" target="_blank">%s</a>',
					esc_url( $page_url ),
					esc_html__( 'View page', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' )
				);
			}
		}

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Render a dropdown populated from a fixed list of options.
	 *
	 * @param array $args Field args (key, options, description).
	 */
	public function field_select( array $args ): void {
		$key     = (string) $args['key'];
		$name    = Settings::option_name( $key );
		$options = isset( $args['options'] ) ? (array) $args['options'] : array();
		$value   = (string) get_option( $name, '' );
		?>
		<select name="<?php echo esc_attr( $name ); ?>">
			<?php foreach ( $options as $option_value => $option_label ) : ?>
				<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
					<?php echo esc_html( $option_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a list of checkboxes for multiple-choice options.
	 *
	 * @param array $args Field args (key, options, description).
	 */
	public function field_checkbox_list( array $args ): void {
		$key     = (string) $args['key'];
		$name    = Settings::option_name( $key );
		$options = isset( $args['options'] ) ? (array) $args['options'] : array();
		$current = (array) get_option( $name, array( 'outofstock' ) );
		?>
		<fieldset>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="" />
			<?php foreach ( $options as $option_value => $option_label ) : ?>
				<label style="display:block;margin-bottom:6px;">
					<input
						type="checkbox"
						name="<?php echo esc_attr( $name ); ?>[]"
						value="<?php echo esc_attr( (string) $option_value ); ?>"
						<?php checked( in_array( (string) $option_value, $current, true ), true ); ?>
					/>
					<?php echo esc_html( $option_label ); ?>
				</label>
			<?php endforeach; ?>
			<?php if ( ! empty( $args['description'] ) ) : ?>
				<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
			<?php endif; ?>
		</fieldset>
		<?php
	}

	/**
	 * Render the waitlist form preset selector with interactive preview.
	 *
	 * @param array $args Field args (key, options, description).
	 */
	public function field_preset_select_with_preview( array $args ): void {
		$key     = (string) $args['key'];
		$name    = Settings::option_name( $key );
		$options = isset( $args['options'] ) ? (array) $args['options'] : array();
		$value   = Settings::waitlist_form_preset();
		?>
		<select id="wpwing-wl-preset-select" name="<?php echo esc_attr( $name ); ?>">
			<?php foreach ( $options as $option_value => $option_label ) : ?>
				<option value="<?php echo esc_attr( (string) $option_value ); ?>" <?php selected( $value, (string) $option_value ); ?>>
					<?php echo esc_html( $option_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<div id="wpwing-wl-preset-preview-wrapper" style="margin-top:15px;max-width:540px;">
			<p style="font-weight:600;margin-bottom:8px;"><?php esc_html_e( 'Live Preview:', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ); ?></p>
			<div id="wpwing-wl-preset-preview" class="wpwing-waitlist-preview" style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:18px;">
			</div>
		</div>
		<script>
		(function() {
			var select = document.getElementById('wpwing-wl-preset-select');
			var preview = document.getElementById('wpwing-wl-preset-preview');
			if (!select || !preview) return;

			function updatePreview() {
				var val = select.value;
				var html = '';
				if (val === 'popup') {
					html = '<div style="display:flex;align-items:center;gap:10px;">'
						+ '<button type="button" class="button button-primary" style="pointer-events:none;display:inline-flex;align-items:center;gap:6px;">'
						+ '<span aria-hidden="true">&#128276;</span> <?php echo esc_js( __( 'Notify Me When Available', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?>'
						+ '</button>'
						+ '<span style="color:#646970;font-size:12px;"><?php echo esc_js( __( '(Opens modal dialog on click)', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></span>'
						+ '</div>';
				} else if (val === 'compact') {
					html = '<p style="margin:0 0 10px;font-size:13px;color:#50575e;"><?php echo esc_js( __( 'Out of stock - enter your email for alerts:', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></p>'
						+ '<div style="display:inline-flex;max-width:380px;width:100%;">'
						+ '<input type="email" placeholder="<?php echo esc_js( __( 'Your email address', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?>" style="flex:1;border-top-right-radius:0;border-bottom-right-radius:0;margin:0;" disabled />'
						+ '<button type="button" class="button button-primary" style="border-top-left-radius:0;border-bottom-left-radius:0;margin:0;pointer-events:none;"><?php echo esc_js( __( 'Notify Me', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></button>'
						+ '</div>';
				} else if (val === 'card') {
					html = '<div style="background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px;padding:14px;">'
						+ '<p style="margin:0 0 8px;font-weight:600;font-size:13px;"><?php echo esc_js( __( 'Notify me when back in stock', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></p>'
						+ '<p style="margin:0 0 10px;font-size:12px;color:#646970;"><?php echo esc_js( __( 'We will email you once this item is restocked.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></p>'
						+ '<div style="display:flex;gap:8px;max-width:380px;">'
						+ '<input type="email" placeholder="<?php echo esc_js( __( 'Your email address', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?>" style="flex:1;" disabled />'
						+ '<button type="button" class="button button-primary" style="pointer-events:none;"><?php echo esc_js( __( 'Notify Me', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></button>'
						+ '</div>'
						+ '</div>';
				} else {
					html = '<p style="margin:0 0 10px;font-size:13px;color:#50575e;"><?php echo esc_js( __( 'This product is currently out of stock. Enter your email address to be notified when it becomes available.', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></p>'
						+ '<div style="display:flex;flex-direction:column;gap:8px;max-width:320px;">'
						+ '<input type="email" placeholder="<?php echo esc_js( __( 'Your email address', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?>" disabled />'
						+ '<button type="button" class="button button-primary" style="width:fit-content;pointer-events:none;"><?php echo esc_js( __( 'Notify Me', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' ) ); ?></button>'
						+ '</div>';
				}
				preview.innerHTML = html;
			}
			select.addEventListener('change', updatePreview);
			updatePreview();
		})();
		</script>
		<?php
	}
}

