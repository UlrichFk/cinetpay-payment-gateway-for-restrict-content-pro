<?php
/**
 * Plugin Name: CinetPay Payment Gateway For Restrict Content Pro
 * Description: CinetPay Payment Gateway For Restrict Content Pro
 * Version: 1.0.0
 * Author: cinetpay
 * Author URI: https://cinetpay.com
 * Text Domain: cinetpay-payment-gateway-for-restrict-content-pro
 * Domain Path: /i18n/languages/
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CINETPAY_PAYMENT_RCP_PATH' ) ) {
	define( 'CINETPAY_PAYMENT_RCP_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'CINETPAY_PAYMENT_RCP_ASSETS_URL' ) ) {
	define( 'CINETPAY_PAYMENT_RCP_ASSETS_URL', plugin_dir_url( __FILE__ ) . 'assets' );
}

if ( ! defined( 'CINETPAY_PAYMENT_RCP_QA' ) ) {
	define( 'CINETPAY_PAYMENT_RCP_QA', false );
}

if ( ! defined( 'CINETPAY_PAYMENT_SALES_CHANNEL' ) ) {
	define( 'CINETPAY_PAYMENT_SALES_CHANNEL', 'WordPress RCP' );
}

add_action(
	'plugins_loaded',
	function () {

		if ( ! is_plugin_active( 'restrict-content-pro/restrict-content-pro.php' ) ) {
			add_action( 'admin_notices', 'cinetpay_payment_rcp_plugin_deactivated_notice' );
			return;
		}

		include_once 'cinetpay-sdk/init.php';
		include_once 'includes/class-payment-gateway.php';
		include_once 'includes/class-register-gateway.php';
		include_once 'includes/class-process-payment.php';
		include_once 'includes/class-log.php';
	}
);

if ( ! function_exists( 'cinetpay_payment_rcp_plugin_activation' ) ) {
	/**
	 * Create Database Tables on Plugin activation.
	 */
	function cinetpay_payment_rcp_plugin_activation(): void {
		global $wpdb;

		$table_name = $wpdb->prefix . 'cinetpay_rcp_logs';

		if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}cinetpay_rcp_logs';" ) !== $table_name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			include_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$collate = '';

			if ( $wpdb->has_cap( 'collation' ) ) {
				$collate = $wpdb->get_charset_collate();
			}

			dbDelta(
				"CREATE TABLE {$wpdb->prefix}cinetpay_rcp_logs (
                    id bigint(20) NOT NULL AUTO_INCREMENT,
                    date_created timestamp default now(), 
                    note TEXT,
                    type VARCHAR(20),
                    payment_id VARCHAR(20),
                    PRIMARY KEY (id)
                ) {$collate};",
			);
		}

		register_uninstall_hook( __FILE__, 'cinetpay_payment_rcp_plugin_uninstall' );
	}
}
register_activation_hook( __FILE__, 'cinetpay_payment_rcp_plugin_activation' );

if ( ! function_exists( 'cinetpay_payment_rcp_plugin_uninstall' ) ) {
	/**
	 * Delete Database Tables on uninstall.
	 */
	function cinetpay_payment_rcp_plugin_uninstall(): void {
		global $wpdb;

		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cinetpay_rcp_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	}
}


if ( ! function_exists( 'cinetpay_payment_rcp_plugin_deactivated_notice' ) ) {
	/**
	 * Admin Notice if RCP plugin is not active.
	 */
	function cinetpay_payment_rcp_plugin_deactivated_notice(): void {
		?>
		<div class="notice notice-warning is-dismissible">
			<p><?php esc_attr_e( 'The CinetPay Payment Gateway for Restrict Content Pro has been deactivated because the Restrict Content Pro plugin is inactive', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
		</div>
		<?php
	}
} 