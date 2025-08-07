<?php
/**
 * CinetPay SDK BasePayment Class
 *
 * Handles the integration with the CinetPay API.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Class BasePayment.
 *
 * Handles the integration with the CinetPay API.
 */
abstract class BasePayment {

	/**
	 * Site ID.
	 *
	 * @var string
	 */
	protected string $site_id;

	/**
	 * API Key.
	 *
	 * @var string
	 */
	protected string $api_key;

	/**
	 * Secret Key.
	 *
	 * @var string
	 */
	protected string $secret_key;

	/**
	 * Is Sandbox Mode.
	 *
	 * @var bool
	 */
	protected bool $is_sandbox;

	/**
	 * API Url.
	 *
	 * @var string
	 */
	protected string $api_url;

	/**
	 * Sales Channel.
	 *
	 * @var string
	 */
	protected string $sales_channel;

	/**
	 * Error Data.
	 *
	 * @var array
	 */
	protected array $error_data = array();

	/**
	 * Constructor to initialize API keys and sandbox mode.
	 *
	 * @param  string $site_id     The site ID.
	 * @param  string $api_key     The API key.
	 * @param  string $secret_key  The secret key.
	 * @param  bool   $is_sandbox  Flag indicating if sandbox mode is enabled.
	 * @param  string $sales_channel  Optional sales channel identifier.
	 */
	public function __construct( string $site_id, string $api_key, string $secret_key, bool $is_sandbox = false, string $sales_channel = '' ) {
		$this->site_id       = sanitize_text_field( $site_id );
		$this->api_key       = sanitize_text_field( $api_key );
		$this->secret_key    = sanitize_text_field( $secret_key );
		$this->is_sandbox    = (bool) $is_sandbox;
		$this->sales_channel = sanitize_text_field( $sales_channel );
		$this->set_api_url();
	}

	/**
	 * Sets the payment URL based on the environment (sandbox or production).
	 */
	protected function set_api_url(): void {
		// CinetPay uses the same API URL for both sandbox and production
		// The difference is handled by the credentials (sandbox vs live)
		$this->api_url = 'https://api-checkout.cinetpay.com/v2';
	}

	/**
	 * Gets the current API URL.
	 *
	 * @return string The API URL.
	 */
	protected function get_api_url(): string {
		return $this->api_url;
	}

	/**
	 * Generate HMAC signature for data verification.
	 *
	 * @param  string $data  The data to sign.
	 * @return string  The generated signature.
	 */
	protected function generate_hmac_signature( string $data ): string {
		return hash_hmac( 'SHA256', $data, $this->secret_key );
	}

	/**
	 * Verify HMAC signature.
	 *
	 * @param  string $data       The data that was signed.
	 * @param  string $signature  The signature to verify.
	 * @return bool  True if signature is valid, false otherwise.
	 */
	protected function verify_hmac_signature( string $data, string $signature ): bool {
		$expected_signature = $this->generate_hmac_signature( $data );
		return hash_equals( $expected_signature, $signature );
	}

	/**
	 * Retrieves the last error data.
	 *
	 * @return array Error details (message, code, etc.)
	 */
	public function get_error_data(): array {
		return $this->error_data;
	}

	/**
	 * Process the request and handle errors.
	 *
	 * @param  array  $payload  The request payload.
	 * @param  string $url      The request URL.
	 * @return mixed  The response body.
	 * @throws \Exception Throws Exception if an error occurs.
	 */
	protected function process_request( array $payload, string $url ): mixed {
		$args = array(
			'method'    => 'POST',
			'timeout'   => 60,
			'sslverify' => true,
			'headers'   => array(
				'Accept'                  => 'application/json',
				'Content-Type'            => 'application/json',
				'CinetPay_Sales_Channel' => sanitize_text_field( $this->sales_channel ),
				'CinetPay_Sales_Channel_Ref' => isset( $_SERVER['HTTP_HOST'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '',
			),
			'body'      => wp_json_encode( $payload ),
		);

		// Perform the remote request.
		$request = wp_remote_post( esc_url_raw( $this->get_api_url() . $url ), $args );

		// Check if the request resulted in an error.
		if ( is_wp_error( $request ) ) {
			$error_message    = sanitize_text_field( $request->get_error_message() );
			$this->error_data = array(
				'error'   => 'Request Error',
				'message' => $error_message,
			);
			throw new \Exception( 'Request error: WP Error' );
		}

		// Check for non-200 response.
		$response_code = wp_remote_retrieve_response_code( $request );
		if ( 200 !== $response_code ) {
			$response_body    = wp_remote_retrieve_body( $request );
			$this->error_data = array(
				'error'   => 'Non-200 Response',
				'code'    => (int) $response_code,
				'message' => sanitize_text_field( $response_body ),
			);
			throw new \Exception( 'Request failed with non 200 response code' );
		}

		// Retrieve and decode the response body.
		$response_body = wp_remote_retrieve_body( $request );
		$response_obj  = json_decode( $response_body );
		
		// Check if JSON decoding failed.
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			$this->error_data = array(
				'error'   => 'JSON Decode Error',
				'message' => json_last_error_msg(),
			);
			throw new \Exception( 'Failed to decode JSON response' );
		}

		// Check the response according to CinetPay API documentation
		// According to docs, successful response should have code 201 and data.payment_url
		if ( isset( $response_obj->code ) && '201' === $response_obj->code ) {
			// Check if we have the payment URL in the response
			if ( isset( $response_obj->data->payment_url ) ) {
				return $response_obj;
			} else {
				$this->error_data = array(
					'error'    => 'Missing Payment URL',
					'code'     => $response_obj->code,
					'message'  => 'Response successful but no payment URL found',
					'response' => sanitize_text_field( $response_body ),
				);
				throw new \Exception( 'CinetPay Payment failed: No payment URL in response' );
			}
		} else {
			$error_message    = isset( $response_obj->message ) ? $response_obj->message : ( isset( $response_obj->description ) ? $response_obj->description : 'Unknown error' );
			$this->error_data = array(
				'error'    => 'API Error',
				'code'     => isset( $response_obj->code ) ? $response_obj->code : null,
				'message'  => $error_message,
				'response' => sanitize_text_field( $response_body ),
			);
			throw new \Exception( 'CinetPay Payment failed, API Error: ' . $error_message );
		}
	}

	/**
	 * Method to convert object to an array using array_map.
	 *
	 * @param  mixed $param_object  Param Object or Array.
	 * @return array
	 */
	public function object_to_array( $param_object ): array {
		return $this->convert( $param_object );
	}

	/**
	 * Private method for recursive conversion using array_map.
	 *
	 * @param  mixed $param_object  Param Object or Array.
	 * @return mixed
	 */
	private function convert( $param_object ) {
		// Check if the input is an object.
		if ( is_object( $param_object ) ) {
			// Convert the object to an array by casting.
			$param_object = (array) $param_object;
		}

		// If the input is an array, use array_map for recursive processing.
		if ( is_array( $param_object ) ) {
			return array_map( array( $this, 'convert' ), $param_object );
		}

		// If it's neither an object nor an array, return the value itself.
		return $param_object;
	}

	/**
	 * Generate a unique transaction ID.
	 *
	 * @return string
	 */
	public static function generate_transaction_id(): string {
		return 'CP_' . date( 'YmdHis' ) . '_' . uniqid();
	}
} 