<?php
/**
 * Logs Page
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit; ?>
<div class="wrap">
	<h1 class="cinetpay-h1"><?php esc_attr_e( 'CinetPay Payment Logs', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></h1>
	<textarea readonly rows="22" style="width: 100%; border-radius: 0;"><?php echo esc_textarea( \CinetPay_Payment_RCP\Log::get_logs_html() ); ?></textarea>
	<br/>
	<p class="cinetpay-info">
		<?php esc_attr_e( 'If you need to send logs to CinetPay, download the logs by clicking the Download button and email it to CinetPay.', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?><br/>
		<?php esc_attr_e( 'Email the logs to CinetPay ONLY WHEN asked by a CinetPay support person, and ONLY to a cinetpay.com email address.', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
	</p>
	<br/>
	<div class="logs-action-buttons">
		<a class="button button-primary button-large" 
			target="_blank" 
			href="<?php echo esc_url( admin_url( 'admin.php?page=cinetpay-payment-rcp-logs&cinetpay-rcp-download=true&_nonce=' . wp_create_nonce( 'cinetpay_payment_rcp_log_nonce' ) ) ); ?>">
			<?php esc_attr_e( 'Download', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
		</a>
		
		<a class="button button-delete button-large" 
			target="_self"
			href="<?php echo esc_url( admin_url( 'admin.php?page=cinetpay-payment-rcp-logs&cinetpay-rcp-delete=true&_nonce=' . wp_create_nonce( 'cinetpay_payment_rcp_log_nonce' ) ) ); ?>">
			<?php esc_attr_e( 'Delete Logs', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
		</a>
	</div>
</div> 