<?php
/**
 * CinetPay SDK RegularPayment Class.
 *
 * Handle Standard Payment.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Class Regular Payment.
 *
 * Handles the integration with the CinetPay API for regular payments.
 */
class RegularPayment extends BasePayment {

	/**
	 * Payment Url.
	 *
	 * @var string
	 */
	private string $payment_url = '/payment';

	/**
	 * Check Payment Status Url.
	 *
	 * @var string
	 */
	private string $check_status_url = '/payment/check';

	/**
	 * Generate Payment Link.
	 *
	 * @param array $payment_data Payment data.
	 * @return mixed
	 * @throws \Exception Throws Exception if an error occurs.
	 */
	public function generate_payment_link( array $payment_data ): mixed {
		// Prepare payload according to CinetPay API documentation
		$payload = array(
			'apikey'              => $this->api_key,
			'site_id'             => $this->site_id,
			'transaction_id'      => $payment_data['transaction_id'],
			'amount'              => intval( $payment_data['amount'] ), // Must be integer
			'currency'            => $payment_data['currency'],
			'description'         => $payment_data['description'],
			'customer_name'       => $payment_data['customer_name'],
			'customer_surname'    => $payment_data['customer_surname'],
			'notify_url'          => $payment_data['notify_url'],
			'return_url'          => $payment_data['return_url'],
			'channels'            => $payment_data['channels'],
			'lang'                => $payment_data['lang'],
			'metadata'            => $payment_data['metadata'] ?? '',
		);

		// Add optional fields for card payments
		if ( isset( $payment_data['customer_email'] ) ) {
			$payload['customer_email'] = $payment_data['customer_email'];
		}
		if ( isset( $payment_data['customer_phone_number'] ) ) {
			$payload['customer_phone_number'] = $payment_data['customer_phone_number'];
		}
		if ( isset( $payment_data['customer_address'] ) ) {
			$payload['customer_address'] = $payment_data['customer_address'];
		}
		if ( isset( $payment_data['customer_city'] ) ) {
			$payload['customer_city'] = $payment_data['customer_city'];
		}
		if ( isset( $payment_data['customer_country'] ) ) {
			$payload['customer_country'] = $payment_data['customer_country'];
		}
		if ( isset( $payment_data['customer_state'] ) ) {
			$payload['customer_state'] = $payment_data['customer_state'];
		}
		if ( isset( $payment_data['customer_zip_code'] ) ) {
			$payload['customer_zip_code'] = $payment_data['customer_zip_code'];
		}

		// Log the payload for debugging
		\CinetPay_Payment_RCP\Log::insert_payment_log( 
			array( 'payload' => $payload, 'url' => $this->get_api_url() . $this->payment_url ), 
			'cinetpay-request', 
			$payment_data['metadata'] ?? '' 
		);

		return $this->process_request( $payload, $this->payment_url );
	}

	/**
	 * Check Payment Status.
	 *
	 * @param string $transaction_id Transaction ID.
	 * @param string $site_id Site ID.
	 * @return mixed
	 * @throws \Exception Throws Exception if an error occurs.
	 */
	public function check_payment_status( string $transaction_id, string $site_id ): mixed {
		$payload = array(
			'apikey'         => $this->api_key,
			'site_id'        => $site_id,
			'transaction_id' => $transaction_id,
		);

		return $this->process_request( $payload, $this->check_status_url );
	}

	/**
	 * Get Payment Status.
	 *
	 * @param string $transaction_id Transaction ID.
	 * @return mixed
	 * @throws \Exception Throws Exception if an error occurs.
	 */
	public function get_payment_status( string $transaction_id ): mixed {
		$payload = array(
			'apikey'         => $this->api_key,
			'site_id'        => $this->site_id,
			'transaction_id' => $transaction_id,
		);

		return $this->process_request( $payload, $this->check_status_url );
	}

	/**
	 * Process Payment Notification.
	 *
	 * @param array $notification_data Notification data from CinetPay.
	 * @return array
	 */
	public function process_notification( array $notification_data ): array {
		$result = array(
			'success' => false,
			'message' => '',
			'data'    => array(),
		);

		// Verify HMAC signature if provided
		if ( isset( $notification_data['signature'] ) ) {
			$data_to_verify = implode( '', $notification_data );
			if ( ! $this->verify_hmac_signature( $data_to_verify, $notification_data['signature'] ) ) {
				$result['message'] = 'Invalid signature';
				return $result;
			}
		}

		// Check payment status
		if ( isset( $notification_data['cpm_code'] ) && '00' === $notification_data['cpm_code'] ) {
			$result['success'] = true;
			$result['message'] = 'Payment successful';
			$result['data']    = $notification_data;
		} else {
			$result['message'] = isset( $notification_data['cpm_message'] ) ? $notification_data['cpm_message'] : 'Payment failed';
			$result['data']    = $notification_data;
		}

		return $result;
	}
} 