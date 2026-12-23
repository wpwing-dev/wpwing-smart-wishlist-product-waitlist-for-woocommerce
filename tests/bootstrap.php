<?php
require_once __DIR__ . '/../src/vendor/autoload.php';
require_once __DIR__ . '/../vendor/autoload.php';

defined( 'ABSPATH' ) || define( 'ABSPATH', '/' );
defined( 'WPWING_WL_VERSION' ) || define( 'WPWING_WL_VERSION', '0.0.0-test' );
defined( 'WPWING_WL_MIN_WC' ) || define( 'WPWING_WL_MIN_WC', '9.0' );
defined( 'WPWING_WL_FILE' ) || define( 'WPWING_WL_FILE', __DIR__ . '/../src/wpwing-smart-wishlist-product-waitlist-for-woocommerce.php' );
defined( 'WPWING_WL_PATH' ) || define( 'WPWING_WL_PATH', __DIR__ . '/../src/' );
defined( 'WPWING_WL_URL' ) || define( 'WPWING_WL_URL', 'http://localhost/' );
defined( 'WPWING_WL_SLUG' ) || define( 'WPWING_WL_SLUG', 'wpwing-smart-wishlist-product-waitlist-for-woocommerce' );
defined( 'MINUTE_IN_SECONDS' ) || define( 'MINUTE_IN_SECONDS', 60 );
defined( 'HOUR_IN_SECONDS' ) || define( 'HOUR_IN_SECONDS', 3600 );
defined( 'DAY_IN_SECONDS' ) || define( 'DAY_IN_SECONDS', 86400 );
defined( 'EP_ROOT' ) || define( 'EP_ROOT', 1 );
defined( 'EP_PAGES' ) || define( 'EP_PAGES', 4096 );

if ( ! function_exists( 'absint' ) ) {
	function absint( $maybeint ) {
		return abs( (int) $maybeint );
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $transient ) {
		global $wpwing_test_transients;
		return $wpwing_test_transients[ $transient ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $transient, $value, $expiration = 0 ) {
		global $wpwing_test_transients;
		if ( ! is_array( $wpwing_test_transients ) ) {
			$wpwing_test_transients = array();
		}
		$wpwing_test_transients[ $transient ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $transient ) {
		global $wpwing_test_transients;
		if ( is_array( $wpwing_test_transients ) ) {
			unset( $wpwing_test_transients[ $transient ] );
		}
		return true;
	}
}

if ( ! function_exists( 'add_rewrite_endpoint' ) ) {
	function add_rewrite_endpoint( $name, $places ) {
		global $wpwing_test_endpoints;
		if ( ! is_array( $wpwing_test_endpoints ) ) {
			$wpwing_test_endpoints = array();
		}
		$wpwing_test_endpoints[ $name ] = $places;
	}
}

if ( ! function_exists( 'is_account_page' ) ) {
	function is_account_page() {
		global $wpwing_test_is_account_page;
		return (bool) $wpwing_test_is_account_page;
	}
}

if ( ! function_exists( 'rest_sanitize_boolean' ) ) {
	function rest_sanitize_boolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_string( $value ) ) {
			$lowered = strtolower( trim( $value ) );
			if ( in_array( $lowered, array( 'true', '1' ), true ) ) {
				return true;
			}
			if ( in_array( $lowered, array( 'false', '0' ), true ) ) {
				return false;
			}
		}
		return (bool) $value;
	}
}


if ( ! function_exists( 'as_has_scheduled_action' ) ) {
	function as_has_scheduled_action( $hook, $args = array(), $group = '' ) {
		return false;
	}
}

if ( ! function_exists( 'as_schedule_single_action' ) ) {
	function as_schedule_single_action( $timestamp, $hook, $args = array(), $group = '', $unique = false, $priority = 10 ) {
		global $wpwing_test_as_scheduled_actions;
		if ( ! is_array( $wpwing_test_as_scheduled_actions ) ) {
			$wpwing_test_as_scheduled_actions = array();
		}
		$wpwing_test_as_scheduled_actions[] = array(
			'timestamp' => $timestamp,
			'hook'      => $hook,
			'args'      => $args,
			'group'     => $group,
		);
		return 1;
	}
}

if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
	function as_unschedule_all_actions( $hook = '', $args = array(), $group = '' ) {
		return 0;
	}
}

if ( ! class_exists( 'ActionScheduler_Store' ) ) {
	class ActionScheduler_Store {
		const STATUS_PENDING = 'pending';
		const STATUS_RUNNING = 'in-progress';
		const STATUS_FAILED  = 'failed';
	}
}

if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
	function as_get_scheduled_actions( $args = array() ) {
		global $wpwing_test_as_get_actions;
		return is_array( $wpwing_test_as_get_actions ) ? $wpwing_test_as_get_actions : array();
	}
}

if ( ! function_exists( 'wc_setcookie' ) ) {
	function wc_setcookie( $name, $value, $expire = 0, $secure = false, $httponly = false ) {
		return true;
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		global $wpwing_test_options;
		if ( ! is_array( $wpwing_test_options ) ) {
			$wpwing_test_options = array();
		}
		return array_key_exists( $name, $wpwing_test_options ) ? $wpwing_test_options[ $name ] : $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value ) {
		global $wpwing_test_options;
		if ( ! is_array( $wpwing_test_options ) ) {
			$wpwing_test_options = array();
		}
		$wpwing_test_options[ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( $name, $value, $deprecated = '', $autoload = 'no' ) {
		global $wpwing_test_options;
		if ( ! is_array( $wpwing_test_options ) ) {
			$wpwing_test_options = array();
		}
		if ( ! array_key_exists( $name, $wpwing_test_options ) ) {
			$wpwing_test_options[ $name ] = $value;
		}
		return true;
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return filter_var( (string) $email, FILTER_SANITIZE_EMAIL );
	}
}

if ( ! class_exists( 'WC_Product' ) ) {
	class WC_Product {
		protected int $id;
		protected int $parent_id;
		protected string $type;
		protected bool $in_stock;
		protected bool $managing_stock;
		protected ?int $stock_quantity;

		public function __construct(
			int $id = 1,
			string $type = 'simple',
			bool $in_stock = true,
			int $parent_id = 0,
			bool $managing_stock = false,
			?int $stock_quantity = null
		) {
			$this->id             = $id;
			$this->type           = $type;
			$this->in_stock       = $in_stock;
			$this->parent_id      = $parent_id;
			$this->managing_stock = $managing_stock;
			$this->stock_quantity = $stock_quantity;
		}

		public function get_id(): int {
			return $this->id;
		}

		public function get_parent_id(): int {
			return $this->parent_id;
		}

		public function is_type( string $type ): bool {
			return $this->type === $type;
		}

		public function is_in_stock(): bool {
			return $this->in_stock;
		}

		public function managing_stock(): bool {
			return $this->managing_stock;
		}

		public function get_stock_quantity(): ?int {
			return $this->stock_quantity;
		}
	}
}

if ( ! function_exists( 'wc_get_product' ) ) {
	function wc_get_product( $product_id ) {
		return new class {
			public function get_name() {
				return 'Test Product';
			}
			public function get_permalink() {
				return 'https://example.test/product/test';
			}
			public function get_price_html() {
				return '$19.99';
			}
			public function get_image( $size = 'woocommerce_thumbnail' ) {
				return '';
			}
			public function is_in_stock() {
				return true;
			}
			public function managing_stock() {
				return false;
			}
			public function get_stock_quantity() {
				return 10;
			}
		};
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( $to, $subject, $message, $headers = '', $attachments = array() ) {
		return true;
	}
}

if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( ...$args ) {
		if ( is_array( $args[0] ) ) {
			$base = $args[1] ?? '';
			return $base . '?' . http_build_query( $args[0] );
		}
		return '';
	}
}

if ( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability ) {
		global $wpwing_test_current_user_can;
		if ( null === $wpwing_test_current_user_can ) {
			return true;
		}
		return (bool) $wpwing_test_current_user_can;
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return $url;
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return $url;
	}
}

if ( ! function_exists( 'current_time' ) ) {
	function current_time( $type ) {
		return date( 'Y-m-d H:i:s' );
	}
}

if ( ! function_exists( 'wc_get_template' ) ) {
	function wc_get_template( $template_name, $args = array() ) {
		echo 'Restock email content';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return false !== filter_var( (string) $email, FILTER_VALIDATE_EMAIL );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $data ) {
		return strip_tags( (string) $data, '<p><a><br><strong><em><ul><ol><li><h1><h2><h3><h4><h5><h6>' );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) { // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) { // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
		return esc_html( $text );
	}
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( $file ) {
		return basename( dirname( (string) $file ) ) . '/' . basename( (string) $file );
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '' ) {
		global $wpwing_test_bloginfo;
		if ( ! is_array( $wpwing_test_bloginfo ) ) {
			$wpwing_test_bloginfo = array();
		}
		return $wpwing_test_bloginfo[ $show ] ?? '';
	}
}

if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		global $wpwing_test_current_user_id;
		return (bool) $wpwing_test_current_user_id;
	}
}

if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id() {
		global $wpwing_test_current_user_id;
		return (int) $wpwing_test_current_user_id;
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'do_action' ) ) {
	function do_action( ...$args ) {
		global $wpwing_test_actions;
		if ( ! is_array( $wpwing_test_actions ) ) {
			$wpwing_test_actions = array();
		}
		$wpwing_test_actions[] = $args;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		return true;
	}
}

if ( ! function_exists( 'remove_action' ) ) {
	function remove_action( $tag, $callback, $priority = 10 ) {
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		return true;
	}
}

if ( ! function_exists( 'remove_filter' ) ) {
	function remove_filter( $tag, $callback, $priority = 10 ) {
		return true;
	}
}

if ( ! function_exists( 'get_user_by' ) ) {
	function get_user_by( $field, $value ) {
		global $wpwing_test_users;
		if ( ! is_array( $wpwing_test_users ) ) {
			return false;
		}
		if ( 'email' === $field && isset( $wpwing_test_users[ $value ] ) ) {
			return $wpwing_test_users[ $value ];
		}
		return false;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook_name, $value, ...$args ) {
		global $wpwing_test_filters;
		if ( isset( $wpwing_test_filters[ $hook_name ] ) && is_callable( $wpwing_test_filters[ $hook_name ] ) ) {
			return call_user_func( $wpwing_test_filters[ $hook_name ], $value, ...$args );
		}
		return $value;
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		protected string $message;
		public function __construct( string $code = '', string $message = '', $data = '' ) {
			$this->message = $message;
		}
		public function get_error_message(): string {
			return $this->message;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'wp_remote_post' ) ) {
	function wp_remote_post( $url, $args = array() ) {
		global $wpwing_test_remote_post_response, $wpwing_test_remote_post_calls;
		if ( ! is_array( $wpwing_test_remote_post_calls ) ) {
			$wpwing_test_remote_post_calls = array();
		}
		$wpwing_test_remote_post_calls[] = array(
			'url'  => $url,
			'args' => $args,
		);
		return $wpwing_test_remote_post_response ?? array( 'body' => '' );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( $response ) {
		if ( is_array( $response ) && isset( $response['body'] ) ) {
			return $response['body'];
		}
		return '';
	}
}

/**
 * Minimal $wpdb double. Doesn't parse SQL — prepare() just returns the query
 * unchanged and get_results()/delete() return whatever the test configured,
 * so tests can exercise the PHP-side data shaping around these calls without
 * a real database.
 */
class FakeWpdb {
	public string $prefix = 'wp_';
	public string $posts = 'wp_posts';
	public array $results = array();
	public $var_return = '1';
	public $delete_return = 0;
	public array $deleted_calls = array();
	public array $updated_calls = array();
	public array $inserted_calls = array();
	public array $prepared_calls = array();
	public int $get_results_count = 0;

	public function prepare( $query, ...$args ) {
		$this->prepared_calls[] = array(
			'query' => $query,
			'args'  => $args,
		);
		return $query;
	}

	public function query( $query ) {
		return 1;
	}

	public function get_results( $query ) {
		++$this->get_results_count;
		return $this->results;
	}

	public function get_var( $query = null, $x = 0, $y = 0 ) {
		return $this->var_return;
	}

	public function update( $table, $data, $where, $format = null, $where_format = null ) {
		$this->updated_calls[] = array(
			'table' => $table,
			'data'  => $data,
			'where' => $where,
		);
		return 1;
	}

	public function insert( $table, $data, $format = null ) {
		$this->inserted_calls[] = array(
			'table' => $table,
			'data'  => $data,
		);
		return 1;
	}

	public function delete( $table, $where, $format = null ) {
		$this->deleted_calls[] = array(
			'table' => $table,
			'where' => $where,
		);
		return $this->delete_return;
	}
}
