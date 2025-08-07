<?php
/**
 * Example CinetPay Notification Handler
 *
 * This file demonstrates how to handle CinetPay payment notifications.
 * You can use this as a reference for implementing your own notification handling.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Example notification handler for CinetPay
 * 
 * This function demonstrates how to process CinetPay payment notifications
 * and update your database accordingly.
 */
function cinetpay_example_notification_handler() {
	// Check if this is a CinetPay notification
	if ( ! isset( $_POST['cpm_trans_id'] ) || ! isset( $_POST['cpm_site_id'] ) ) {
		wp_die( 'Invalid request', 'Error', array( 'response' => 403 ) );
	}

	// Get notification data
	$notification_data = $_POST;
	
	// Log the notification for debugging
	error_log( 'CinetPay Notification: ' . print_r( $notification_data, true ) );

	// Verify the notification is from CinetPay
	// You should implement proper verification here
	$is_valid = verify_cinetpay_notification( $notification_data );
	
	if ( ! $is_valid ) {
		wp_die( 'Invalid notification', 'Error', array( 'response' => 403 ) );
	}

	// Process the payment status
	$transaction_id = $notification_data['cpm_trans_id'];
	$payment_status = $notification_data['cpm_code'];
	$payment_message = $notification_data['cpm_message'] ?? '';
	$amount = $notification_data['cpm_amount'] ?? 0;
	$currency = $notification_data['cpm_currency'] ?? '';

	// Check if payment was successful
	if ( '00' === $payment_status ) {
		// Payment successful
		process_successful_payment( $transaction_id, $amount, $currency, $notification_data );
		echo 'Felicitation, votre paiement a été effectué avec succès';
	} else {
		// Payment failed
		process_failed_payment( $transaction_id, $payment_message, $notification_data );
		echo 'Echec, votre paiement a échoué pour cause : ' . $payment_message;
	}

	wp_die();
}

/**
 * Verify that the notification is from CinetPay
 * 
 * @param array $notification_data The notification data
 * @return bool True if valid, false otherwise
 */
function verify_cinetpay_notification( $notification_data ) {
	// Get your secret key from WordPress options
	$rcp_options = get_option( 'rcp_settings' );
	$is_sandbox = rcp_is_sandbox();
	
	if ( $is_sandbox ) {
		$secret_key = $rcp_options['cinetpay_sandbox_secret_key'] ?? '';
	} else {
		$secret_key = $rcp_options['cinetpay_live_secret_key'] ?? '';
	}

	// Verify HMAC signature if provided
	if ( isset( $notification_data['signature'] ) ) {
		$data_to_verify = implode( '', $notification_data );
		$expected_signature = hash_hmac( 'SHA256', $data_to_verify, $secret_key );
		
		return hash_equals( $expected_signature, $notification_data['signature'] );
	}

	// For additional security, you can also verify the site ID
	$site_id = $notification_data['cpm_site_id'] ?? '';
	$expected_site_id = $is_sandbox ? 
		$rcp_options['cinetpay_sandbox_site_id'] : 
		$rcp_options['cinetpay_live_site_id'];

	return $site_id === $expected_site_id;
}

/**
 * Process successful payment
 * 
 * @param string $transaction_id The transaction ID
 * @param float  $amount The payment amount
 * @param string $currency The payment currency
 * @param array  $notification_data The full notification data
 */
function process_successful_payment( $transaction_id, $amount, $currency, $notification_data ) {
	// Find the payment record
	$rcp_payments = new \RCP_Payments();
	$order = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

	if ( ! $order ) {
		error_log( 'CinetPay: Order not found for transaction ' . $transaction_id );
		return;
	}

	// Verify the amount matches
	if ( $order->amount != $amount ) {
		error_log( 'CinetPay: Amount mismatch for transaction ' . $transaction_id );
		return;
	}

	// Update payment status
	global $rcp_payments_db;
	$rcp_payments_db->update( $order->id, array( 'status' => 'complete' ) );

	// Activate the membership
	$member = new \RCP_Member( $order->user_id );
	$gateways = new \RCP_Payment_Gateways();
	$gateway = $gateways->get_gateway( 'cinetpay' );

	do_action( 'rcp_gateway_payment_processed', $member, $order->id, new $gateway['class']() );

	// Log the successful payment
	error_log( 'CinetPay: Payment successful for transaction ' . $transaction_id );
}

/**
 * Process failed payment
 * 
 * @param string $transaction_id The transaction ID
 * @param string $message The failure message
 * @param array  $notification_data The full notification data
 */
function process_failed_payment( $transaction_id, $message, $notification_data ) {
	// Find the payment record
	$rcp_payments = new \RCP_Payments();
	$order = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

	if ( $order ) {
		// Update payment status to failed
		global $rcp_payments_db;
		$rcp_payments_db->update( $order->id, array( 'status' => 'failed' ) );
	}

	// Log the failed payment
	error_log( 'CinetPay: Payment failed for transaction ' . $transaction_id . ' - ' . $message );
}

// Hook the notification handler
add_action( 'wp_ajax_cinetpay_notification', 'cinetpay_example_notification_handler' );
add_action( 'wp_ajax_nopriv_cinetpay_notification', 'cinetpay_example_notification_handler' ); 