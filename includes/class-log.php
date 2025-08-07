<?php
/**
 * CinetPay RCP Gateway Logging
 *
 * Handle Data Logs.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Class for Logs
 *
 * Handle Data Logs.
 *
 * @version  1.0.0
 * @package  CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 */
class Log {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'download_payment_logs' ) );
		add_action( 'init', array( $this, 'register_cron' ) );
		add_action( 'cinetpay_payment_rcp_data_log_cron', array( $this, 'delete_old_payment_logs' ) );
	}

	/**
	 * Add Settings Page
	 */
	public function add_settings_page() {
		$parent_slug = 'rcp-members';

		add_submenu_page(
			$parent_slug,
			__( 'CinetPay Logs', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
			__( 'CinetPay Logs', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
			'manage_options',
			'cinetpay-payment-rcp-logs',
			array( $this, 'render_logs_page' )
		);
	}

	/**
	 * Logs Page Callback
	 */
	public function render_logs_page() {
		include CINETPAY_PAYMENT_RCP_PATH . '/includes/admin-page/logs-page.php';
	}

	/**
	 * Register cron
	 */
	public function register_cron() {
		if ( ! wp_next_scheduled( 'cinetpay_payment_rcp_data_log_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'cinetpay_payment_rcp_data_log_cron' );
		}
	}

	/**
	 * Delete old payment logs
	 */
	public function delete_old_payment_logs() {
		global $wpdb;

		$minus_one_month = gmdate( 'Y-m-d H:i:s', strtotime( '-1 month', time() ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}cinetpay_rcp_logs WHERE date_created < %s", $minus_one_month ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Get payment logs
	 *
	 * @return array|null
	 */
	public static function get_payment_logs() {
		global $wpdb;

		return $wpdb->get_results( "SELECT * FROM `{$wpdb->prefix}cinetpay_rcp_logs` ORDER BY date_created ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Get payment logs
	 *
	 * @param  int $payment_id Payment ID.
	 * @return array|null
	 */
	public static function get_payment_log_by_payment_id( $payment_id ) {
		global $wpdb;

		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cinetpay_rcp_logs WHERE payment_id = %s ORDER BY date_created ASC", $payment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Insert payment log
	 *
	 * @param  string $notes  Notes.
	 * @param  string $type  Type.
	 * @param  string $payment_id  Type.
	 * @return false|int
	 */
	public static function insert_payment_log( $notes, $type, $payment_id ) {
		global $wpdb;

		return $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->prefix . 'cinetpay_rcp_logs',
			array(
				'date_created' => current_time( 'mysql', true ),
				'note'         => wp_json_encode( $notes ),
				'type'         => $type,
				'payment_id'   => $payment_id,
			),
			array( '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Get HTML for Payment Logs
	 *
	 * @return string
	 */
	public static function get_logs_html() {

		$payment_logs = self::get_payment_logs();

		$log_html = 'CinetPay Payment Log Creation Time: ' . gmdate( 'd-m-Y H:i:s', time() ) . "\nTimezone is UTC/GMT\n\n";

		foreach ( $payment_logs as $single_log ) {
			$log_html .= __( 'Date: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= gmdate( 'd-m-Y H:i:s', strtotime( $single_log->date_created ) );
			$log_html .= "\n";
			$log_html .= __( 'Type: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= strtoupper( $single_log->type );
			$log_html .= "\n";
			$log_html .= __( 'Payment ID: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= $single_log->payment_id;
			$log_html .= "\n";
			$log_html .= "----START----\n";
			$log_html .= $single_log->note;
			$log_html .= "\n----END----";
			$log_html .= "\n\n";
			$log_html .= '--------------------------------------';
			$log_html .= "\n\n";
		}

		$log_html .= "\n\nCinetPay Payment Log END";

		return $log_html;
	}

	/**
	 * Get HTML for Payment Logs
	 *
	 * @param  int $payment_id Payment ID.
	 * @return string|false
	 */
	public static function get_logs_html_by_payment_id( $payment_id ) {
		$payment_logs = self::get_payment_log_by_payment_id( $payment_id );

		if ( null === $payment_logs ) {
			return false;
		}

		$log_html = "CinetPay Payment Log START \n\n\n\n";

		foreach ( $payment_logs as $single_log ) {
			$log_html .= __( 'Date: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= gmdate( 'd-m-Y H:i:s', strtotime( $single_log->date_created ) );
			$log_html .= "\n";

			$log_html .= __( 'Type: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= strtoupper( $single_log->type );
			$log_html .= "\n";
			$log_html .= __( 'Payment ID: ', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			$log_html .= $single_log->payment_id;
			$log_html .= "\n";
			$log_html .= "----START----\n";
			$log_html .= $single_log->note;
			$log_html .= "\n----END----";
			$log_html .= "\n\n";
			$log_html .= '--------------------------------------';
			$log_html .= "\n\n";
		}

		$log_html .= "\n\nCinetPay Payment Log END";

		return $log_html;
	}

	/**
	 * Function to download payment logs
	 */
	public function download_payment_logs() {
		if ( ! is_admin() ) {
			return;
		}

		if ( ! empty( $_GET ) && isset( $_GET['page'] ) && ( 'cinetpay-payment-rcp-logs' === $_GET['page'] ) && isset( $_GET['cinetpay-rcp-download'] ) ) {

			if ( ! isset( $_GET['_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_nonce'] ) ), 'cinetpay_payment_rcp_log_nonce' ) ) {
				die( esc_html__( 'Nonce Invalid, Please try again!', 'cinetpay-payment-gateway-for-restrict-content-pro' ) );
			}

			$this->create_and_download_file_with_wp_filesystem();
			die();
		}

		if ( ! empty( $_GET ) && isset( $_GET['page'] ) && ( 'cinetpay-payment-rcp-logs' === $_GET['page'] ) && isset( $_GET['cinetpay-rcp-delete'] ) ) {

			if ( ! isset( $_GET['_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_nonce'] ) ), 'cinetpay_payment_rcp_log_nonce' ) ) {
				die( esc_html__( 'Nonce Invalid, Please try again!', 'cinetpay-payment-gateway-for-restrict-content-pro' ) );
			}

			global $wpdb;
			$wpdb->query( "DELETE FROM {$wpdb->prefix}cinetpay_rcp_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			wp_safe_redirect( admin_url( 'admin.php?page=cinetpay-payment-rcp-logs&logs-deleted=true' ) );
			exit;

		}
	}

	/**
	 * Create Temporary Log File for Download.
	 */
	private function create_and_download_file_with_wp_filesystem() {

		// Initialize the WP_Filesystem.
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		global $wp_filesystem;

		// Initialize the WP_Filesystem.
		$creds = request_filesystem_credentials( site_url() );

		// Check if the credentials are valid and the filesystem is available.
		if ( ! WP_Filesystem( $creds ) ) {
			die( esc_html__( 'Could not initialize filesystem.', 'cinetpay-payment-gateway-for-restrict-content-pro' ) );
		}

		// Specify the file name.
		$file      = 'cinetpay-payment-rcp-logs-' . time() . '.txt';
		$file_path = wp_upload_dir()['basedir'] . '/' . $file;

		// Write content to the file.
		$file_content = self::get_logs_html();
		if ( ! $wp_filesystem->put_contents( $file_path, $file_content, FS_CHMOD_FILE ) ) {
			die( esc_html__( 'Unable to write to file!', 'cinetpay-payment-gateway-for-restrict-content-pro' ) );
		}

		// Set the headers for file download.
		header( 'Content-Description: File Transfer' );
		header( 'Content-Disposition: attachment; filename=' . basename( $file_path ) );
		header( 'Expires: 0' );
		header( 'Cache-Control: must-revalidate' );
		header( 'Pragma: public' );
		header( 'Content-Length: ' . $wp_filesystem->size( $file_path ) );
		header( 'Content-Type: text/plain' );

		// Read the file and output its content.
		echo esc_textarea( $wp_filesystem->get_contents( $file_path ) );

		// Delete the file after download.
		$wp_filesystem->delete( $file_path );
	}
}

new Log(); 