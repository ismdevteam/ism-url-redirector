<?php
/**
 * Plugin Name:       ISM URL Redirector
 * Plugin URI:        https://github.com/ismdevteam/ism-url-redirector
 * Description:       Override any site URL and force-redirect it before WordPress/WooCommerce routing. Bootstrap-powered admin UI, configuration stored as CSV inside the plugin folder.
 * Version:           1.0.14
 * Author:            @ismdevteam
 * Author URI:        https://github.com/ismdevteam
 * License:           GPLv3
 * Text Domain:       ism-url-redirector
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ISM_URL_Redirector {

	const VERSION = '1.0.14';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', [ $this, 'register_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_post_ism_urlr_save', [ $this, 'handle_save' ] );
		add_action( 'admin_post_ism_urlr_delete', [ $this, 'handle_delete' ] );
		add_action( 'admin_post_ism_urlr_toggle', [ $this, 'handle_toggle' ] );
		add_action( 'admin_post_ism_urlr_bulk', [ $this, 'handle_bulk' ] );
		add_action( 'admin_post_ism_urlr_restore', [ $this, 'handle_restore' ] );
		add_action( 'wp_ajax_ism_urlr_save_access', [ $this, 'handle_save_access' ] );
		add_action( 'init', [ $this, 'maybe_redirect' ], 1 );
		register_activation_hook( __FILE__, [ $this, 'activate' ] );
	}

	/* ------------------------------------------------------------------ *
	 *  Storage (CSV inside plugin folder, one item per line):
	 *  enabled,path,target[,expires]
	 *  Example: 1,/?p=1,https://example.com/landing
	 *  expires: "Y-m-d H:i" local time, empty = infinite (never expires).
	 * ------------------------------------------------------------------ */

	public static function csv_path() {
		return plugin_dir_path( __FILE__ ) . 'data' . DIRECTORY_SEPARATOR . 'redirects.csv';
	}

	public static function read_items() {
		$items = [];
		$file  = self::csv_path();
		if ( ! file_exists( $file ) ) {
			return $items;
		}
		foreach ( file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
			$row = str_getcsv( $line, ',', '"', '\\' );
			if ( count( $row ) < 3 ) {
				continue;
			}
			$items[] = [
				'enabled' => '1' === $row[0] ? 1 : 0,
				'path'    => $row[1],
				'target'  => $row[2],
				'expires' => isset( $row[3] ) ? trim( (string) $row[3] ) : '',
			];
		}

		// Auto-disable expired items (persisted once, so tabs/counts stay correct).
		$changed = false;
		foreach ( $items as &$item ) {
			if ( $item['enabled'] && self::is_expired( $item ) ) {
				$item['enabled'] = 0;
				$changed         = true;
			}
		}
		unset( $item );
		if ( $changed ) {
			self::write_items( $items );
		}

		return $items;
	}

	public static function is_expired( $item ) {
		if ( empty( $item['expires'] ) ) {
			return false; // infinite by default
		}
		$ts = strtotime( $item['expires'] );
		return $ts && $ts <= time();
	}

	public static function normalize_expires( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		foreach ( [ 'd.m.Y H:i', 'Y-m-d H:i', 'Y-m-d H:i:s', 'd.m.Y H:i:s' ] as $fmt ) {
			$dt = DateTime::createFromFormat( $fmt, $raw );
			if ( $dt instanceof DateTime ) {
				return $dt->format( 'Y-m-d H:i' );
			}
		}
		return '';
	}

	public static function write_items( $items ) {
		$file = self::csv_path();
		$fh   = fopen( $file, 'w' );
		if ( ! $fh ) {
			return false;
		}
		flock( $fh, LOCK_EX );
		foreach ( $items as $item ) {
			fputcsv( $fh, [ $item['enabled'] ? '1' : '0', $item['path'], $item['target'], isset( $item['expires'] ) ? $item['expires'] : '' ] );
		}
		flock( $fh, LOCK_UN );
		fclose( $fh );
		return true;
	}

	/* ------------------------------------------------------------------ *
	 *  Front-end: force redirect before WP/Woo routing
	 * ------------------------------------------------------------------ */

	public function maybe_redirect() {
		if ( is_admin() || defined( 'DOING_AJAX' ) || defined( 'DOING_CRON' ) || defined( 'XMLRPC_REQUEST' ) ) {
			return;
		}
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$request_path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
		$request_path = '/' . ltrim( (string) $request_path, '/' );
		$normalized   = rtrim( $request_path, '/' );
		if ( '' === $normalized ) {
			$normalized = '/';
		}

		foreach ( self::read_items() as $item ) {
			if ( ! $item['enabled'] || self::is_expired( $item ) ) {
				continue;
			}
			$item_path = parse_url( $item['path'], PHP_URL_PATH ); // accept full URLs too
			$item_path = '/' . ltrim( (string) $item_path, '/' );
			$item_path = rtrim( $item_path, '/' );
			if ( '' === $item_path ) {
				$item_path = '/';
			}
			if ( 0 === strcasecmp( $normalized, $item_path ) ) {
				wp_redirect( $item['target'], 302 );
				exit;
			}
		}
	}

	/* ------------------------------------------------------------------ *
	 *  Admin UI
	 * ------------------------------------------------------------------ */

	public function activate() {
		$data_dir = plugin_dir_path( __FILE__ ) . 'data';
		if ( ! is_dir( $data_dir ) ) {
			wp_mkdir_p( $data_dir );
		}
		if ( ! file_exists( self::csv_path() ) ) {
			self::write_items( [] );
		}
	}

	public function register_admin_menu() {
		if ( ! current_user_can( 'manage_options' ) ) {
			// Read-only users only get the menu when they are assigned AND there is
			// at least one enabled item to show them.
			if ( ! self::can_view() || ! self::has_enabled_items() ) {
				return;
			}
		}
		add_menu_page(
			__( 'URL Redirector', 'ism-url-redirector' ),
			__( 'URL Redirector', 'ism-url-redirector' ),
			'edit_products', // read-only users are picked from edit_products holders; real access check happens in render_admin_page()
			'ism-url-redirector',
			[ $this, 'render_admin_page' ],
			'dashicons-randomize',
			80
		);
	}

	/* ------------------------------------------------------------------ *
	 *  Access: admins (manage_options) get the full UI; users assigned on
	 *  the Settings tab get a read-only view of the same page.
	 * ------------------------------------------------------------------ */

	public static function readonly_users() {
		return array_values( array_unique( array_map( 'intval', (array) get_option( 'ism_urlr_readonly_users', [] ) ) ) );
	}

	public static function can_view() {
		return current_user_can( 'manage_options' )
			|| in_array( get_current_user_id(), self::readonly_users(), true );
	}

	public static function has_enabled_items() {
		foreach ( self::read_items() as $item ) {
			if ( ! empty( $item['enabled'] ) ) {
				return true;
			}
		}
		return false;
	}

	public function handle_save_access() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => 'Forbidden' ], 403 );
		}
		check_ajax_referer( 'ism_urlr_access', 'nonce' );

		$ids = isset( $_POST['users'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['users'] ) ) : [];
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		update_option( 'ism_urlr_readonly_users', $ids, false );

		wp_send_json_success( [ 'count' => count( $ids ) ] );
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'ism-url-redirector' ) ) {
			return;
		}
		wp_enqueue_style(
			'ism-urlr-bootstrap',
			plugin_dir_url( __FILE__ ) . 'assets/css/bootstrap.min.css',
			[],
			self::VERSION
		);
		wp_enqueue_script(
			'ism-urlr-bootstrap',
			plugin_dir_url( __FILE__ ) . 'assets/js/bootstrap.bundle.min.js',
			[],
			self::VERSION,
			true
		);
		// Embedded datetime scheduler (jQuery datetimepicker). Loaded in the head so
		// the inline page script can initialize it immediately.
		wp_enqueue_style(
			'ism-urlr-datetimepicker',
			plugin_dir_url( __FILE__ ) . 'assets/css/jquery.datetimepicker.css',
			[],
			self::VERSION
		);
		wp_enqueue_script(
			'ism-urlr-datetimepicker',
			plugin_dir_url( __FILE__ ) . 'assets/js/jquery.datetimepicker.full.min.js',
			[ 'jquery' ],
			self::VERSION
		);
	}

	private function back( $args = [] ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=ism-url-redirector' ) ) );
		exit;
	}

	private function normalize_path( $raw ) {
		$raw = trim( (string) $raw );
		if ( '' === $raw ) {
			return '';
		}
		if ( preg_match( '#^https?://#i', $raw ) ) {
			$parts = parse_url( $raw );
			$path  = isset( $parts['path'] ) ? $parts['path'] : '/';
			if ( ! empty( $parts['query'] ) ) {
				$path .= '?' . $parts['query'];
			}
			return $path;
		}
		return '/' . ltrim( $raw, '/' );
	}

	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ism_urlr_save' );

		$index  = isset( $_POST['item_index'] ) && '' !== $_POST['item_index'] ? (int) $_POST['item_index'] : null;
		$raw    = isset( $_POST['override_url'] ) ? sanitize_text_field( wp_unslash( $_POST['override_url'] ) ) : '';
		$target = isset( $_POST['target_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['target_url'] ) ) ) : '';
		if ( '' !== $target && 0 !== strpos( $target, '/' ) ) {
			$target = esc_url_raw( $target ); // full URL required unless it is a site path
		}

		$path = $this->normalize_path( $raw );
		if ( '' === $path || '' === $target ) {
			$this->back( [ 'ism_urlr_notice' => 'error' ] );
		}

		$items   = self::read_items();
		$warning = 0;

		// Warn if the override URL carries a foreign domain.
		if ( preg_match( '#^https?://#i', $raw ) ) {
			$host = parse_url( $raw, PHP_URL_HOST );
			if ( $host && strcasecmp( $host, wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
				$warning = 1;
			}
		}

		foreach ( $items as $i => $existing ) {
			if ( $i !== $index && 0 === strcasecmp( rtrim( $existing['path'], '/' ), rtrim( $path, '/' ) ) ) {
				$this->back( [ 'ism_urlr_notice' => 'duplicate' ] );
			}
		}

		$item = [ 'enabled' => 1, 'path' => $path, 'target' => $target, 'expires' => self::normalize_expires( $_POST['expires'] ?? '' ) ];
		if ( null !== $index && isset( $items[ $index ] ) ) {
			$item['enabled'] = $items[ $index ]['enabled']; // keep switch state on edit
			$items[ $index ] = $item;
		} else {
			$items[] = $item;
		}

		self::write_items( $items );
		$this->back( [ 'ism_urlr_notice' => 'saved', 'ism_urlr_warn' => $warning ] );
	}

	public function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ism_urlr_delete' );
		$index = (int) ( $_POST['index'] ?? $_GET['index'] ?? -1 );
		$items = self::read_items();
		if ( isset( $items[ $index ] ) ) {
			unset( $items[ $index ] );
			self::write_items( array_values( $items ) );
		}
		$this->back( [ 'ism_urlr_notice' => 'deleted' ] );
	}

	public function handle_toggle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ism_urlr_toggle' );
		$index = (int) ( $_POST['index'] ?? $_GET['index'] ?? -1 );
		$items = self::read_items();
		if ( isset( $items[ $index ] ) ) {
			$items[ $index ]['enabled'] = $items[ $index ]['enabled'] ? 0 : 1;
			self::write_items( $items );
		}
		$this->back( [] );
	}

	public function handle_bulk() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ism_urlr_bulk' );

		$op      = isset( $_POST['bulk_op'] ) ? sanitize_key( $_POST['bulk_op'] ) : '';
		$indexes = isset( $_POST['sel'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['sel'] ) ) : [];
		$items   = self::read_items();
		$changed = 0;

		if ( 'delete' === $op ) {
			$indexes = array_filter( $indexes, function ( $i ) use ( $items ) { return isset( $items[ $i ] ); } );
			rsort( $indexes );
			foreach ( $indexes as $i ) {
				unset( $items[ $i ] );
				$changed++;
			}
			$items = array_values( $items );
		} elseif ( 'enable' === $op || 'disable' === $op ) {
			$state = 'enable' === $op ? 1 : 0;
			foreach ( $indexes as $i ) {
				if ( isset( $items[ $i ] ) && $items[ $i ]['enabled'] !== $state ) {
					$items[ $i ]['enabled'] = $state;
					$changed++;
				}
			}
		} elseif ( 'expire' === $op ) {
			$expires = self::normalize_expires( $_POST['expires'] ?? '' );
			foreach ( $indexes as $i ) {
				if ( isset( $items[ $i ] ) && ( $items[ $i ]['expires'] ?? '' ) !== $expires ) {
					$items[ $i ]['expires'] = $expires; // expired dates get auto-disabled on next read
					$changed++;
				}
			}
		} else {
			$this->back( [ 'ism_urlr_notice' => 'error' ] );
		}

		if ( $changed ) {
			self::write_items( $items );
		}
		$this->back( [ 'ism_urlr_notice' => 'bulk', 'ism_urlr_count' => $changed ] );
	}

	public function handle_restore() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( 'ism_urlr_restore' );

		$json  = isset( $_POST['items_json'] ) ? wp_unslash( $_POST['items_json'] ) : '';
		$decoded = json_decode( (string) $json, true );
		if ( ! is_array( $decoded ) ) {
			$this->back( [ 'ism_urlr_notice' => 'error' ] );
		}

		$items = [];
		foreach ( $decoded as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['path'], $row['target'] ) ) {
				continue;
			}
			$path   = trim( (string) $row['path'] );
			$target = trim( (string) $row['target'] );
			if ( '' === $path || '' === $target ) {
				continue;
			}
			$items[] = [
				'enabled' => ! empty( $row['enabled'] ) ? 1 : 0,
				'path'    => $path,
				'target'  => $target,
				'expires' => self::normalize_expires( $row['expires'] ?? '' ),
			];
		}

		self::write_items( $items );
		$this->back( [ 'ism_urlr_notice' => 'restored' ] );
	}

	public function render_admin_page() {
		if ( ! self::can_view() ) {
			wp_die( 'Forbidden' );
		}
		if ( ! current_user_can( 'manage_options' ) && ! self::has_enabled_items() ) {
			wp_die( 'Forbidden' ); // read-only users have nothing to see when no enabled items exist
		}
		require_once plugin_dir_path( __FILE__ ) . 'includes/admin-page.php';
	}
}

ISM_URL_Redirector::instance();
