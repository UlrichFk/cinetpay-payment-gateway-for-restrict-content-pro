<?php
/**
 * CinetPay RCP Payment Gateway
 *
 * Register Payment Gateway.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Class for Payment Gateway
 *
 * Register Payment Gateway for RCP Plugin.
 *
 * @version  1.0.0
 * @package  CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 */
class Payment_Gateway extends \RCP_Payment_Gateway {

	/**
	 * Array of features the gateway supports, including:
	 *      one-time (one time payments)
	 *      recurring (recurring payments)
	 *      fees (setup fees)
	 *      trial (free trials)
	 *
	 * @var array
	 * @access public
	 */
	public $supports = array();

	/**
	 * The customer's email address
	 *
	 * @var string
	 * @access public
	 */
	public $email;

	/**
	 * The customer's user account ID
	 *
	 * @var int
	 * @access public
	 */
	public $user_id;

	/**
	 * The customer's username
	 *
	 * @var string
	 * @access public
	 */
	public $user_name;

	/**
	 * The selected currency code (i.e. "USD")
	 *
	 * @var string
	 * @access public
	 */
	public $currency;

	/**
	 * Recurring subscription amount
	 * This excludes any one-time fees or one-time discounts.
	 *
	 * @var int|float
	 */
	public $amount;

	/**
	 * Initial payment amount
	 * This is the amount to be billed for the first payment, including
	 * any one-time setup fees or one-time discounts.
	 *
	 * @var int|float
	 * @access public
	 */
	public $initial_amount;

	/**
	 * Total discounts applied to the payment
	 *
	 * @var int|float
	 * @access public
	 */
	public $discount;

	/**
	 * Subscription duration
	 *
	 * @var int
	 * @access public
	 */
	public $length;

	/**
	 * Subscription unit: day, month, or year
	 *
	 * @var string
	 * @access public
	 */
	public $length_unit;

	/**
	 * Signup fees to apply to the first payment
	 * (This number is included in $initial_amount)
	 *
	 * @var int|float
	 * @access public
	 */
	public $signup_fee;

	/**
	 * Subscription key
	 *
	 * @var string
	 * @access public
	 */
	public $subscription_key;

	/**
	 * Subscription ID number the customer is signing up for
	 *
	 * @var int
	 * @access public
	 */
	public $subscription_id;

	/**
	 * Name of the subscription the customer is signing up for
	 *
	 * @var string
	 * @access public
	 */
	public $subscription_name;

	/**
	 * Whether or not this registration is for a recurring subscription
	 *
	 * @var bool
	 * @access public
	 */
	public $auto_renew;

	/**
	 * URL to redirect the customer to after a successful registration
	 *
	 * @var string
	 * @access public
	 */
	public $return_url;

	/**
	 * Whether or not the site is in sandbox mode
	 *
	 * @var bool
	 * @access public
	 */
	public $test_mode;

	/**
	 * Array of all subscription data that's been passed to the gateway
	 *
	 * @var array
	 * @access public
	 */
	public $subscription_data;

	/**
	 * Webhook event ID (for example: the Stripe event ID)
	 * This may not always be populated
	 *
	 * @var string
	 * @access public
	 */
	public $webhook_event_id;

	/**
	 * Payment object for this transaction. Going into the gateway it's been
	 * create with the status 'pending' and will need to be updated after
	 * a successful payment.
	 *
	 * @var object
	 * @access public
	 */
	public $payment;

	/**
	 * Customer object for this user.
	 *
	 * @var \RCP_Customer
	 * @access public
	 */
	public $customer;

	/**
	 * Membership object for this payment.
	 *
	 * @var \RCP_Membership
	 * @access public
	 */
	public $membership;

	/**
	 * Start date of the subscription in MySQL format. It starts today by default (empty string).
	 *
	 * @var string
	 * @access public
	 */
	public $subscription_start_date;

	/**
	 * Used for saving an error message that occurs during registration.
	 *
	 * @var string
	 * @access public
	 */
	public $error_message;

	/**
	 * Site ID.
	 *
	 * @var string
	 * @access private
	 */
	private string $site_id;

	/**
	 * API Key.
	 *
	 * @var string
	 * @access private
	 */
	private string $api_key;

	/**
	 * Secret Key.
	 *
	 * @var string
	 * @access private
	 */
	private string $secret_key;

	/**
	 * RCP_Payment_Gateway constructor.
	 *
	 * @param  array $subscription_data  Subscription data passed from rcp_process_registration().
	 *
	 * @access public
	 * @return void
	 */
	public function __construct( $subscription_data = array() ) {
		parent::__construct();
		$this->test_mode = rcp_is_sandbox();
		$this->init();

		if ( ! empty( $subscription_data ) ) {

			global $rcp_payments_db; // Variable from third-party plugin.

			$this->email             = $subscription_data['user_email'];
			$this->user_id           = $subscription_data['user_id'];
			$this->user_name         = $subscription_data['user_name'];
			$this->currency          = $subscription_data['currency'];
			$this->amount            = round( $subscription_data['recurring_price'], 2 );
			$this->initial_amount    = round( $subscription_data['initial_price'], 2 );
			$this->discount          = $subscription_data['discount'];
			$this->discount_code     = $subscription_data['discount_code'];
			$this->length            = $subscription_data['length'];
			$this->length_unit       = $subscription_data['length_unit'];
			$this->signup_fee        = $this->supports( 'fees' ) ? $subscription_data['fee'] : 0;
			$this->subscription_key  = $subscription_data['key'];
			$this->subscription_id   = $subscription_data['subscription_id'];
			$this->subscription_name = $subscription_data['subscription_name'];
			$this->auto_renew        = $this->supports( 'recurring' ) ? $subscription_data['auto_renew'] : false;

			$this->return_url              = $subscription_data['return_url'];
			$this->subscription_data       = $subscription_data;
			$this->payment                 = $rcp_payments_db->get_payment( $subscription_data['payment_id'] );
			$this->customer                = $subscription_data['customer'];
			$this->membership              = rcp_get_membership( $subscription_data['membership_id'] );
			$this->subscription_start_date = $subscription_data['subscription_start_date'];

			if ( $this->is_trial() ) {
				// Do nothing.
			}

			rcp_log(
				sprintf(
					'Registration for user #%d sent to gateway. Level ID: %d; Initial Amount: %.2f; Recurring Amount: %.2f; Auto Renew: %s; Trial: %s; Subscription Start: %s; Membership ID: %d',
					$this->user_id,
					$this->subscription_id,
					$this->initial_amount,
					$this->amount,
					$this->auto_renew,
					$this->is_trial(),
					$this->subscription_start_date,
					$this->membership->get_id()
				)
			);

		}
	}

	/**
	 * Initialize the gateway configuration
	 *
	 * This is used to populate the $supports property, setup any API keys, and set the API endpoint.
	 *
	 * @access public
	 * @return void
	 */
	public function init() {
		global $rcp_options;

		$this->supports[] = 'one-time';
		$this->supports[] = 'recurring'; // Add support for recurring to show the gateway
		$this->supports[] = 'fees';
		$this->supports[] = 'trial';

		if ( $this->test_mode ) {
			$this->site_id    = isset( $rcp_options['cinetpay_sandbox_site_id'] ) ? sanitize_text_field( $rcp_options['cinetpay_sandbox_site_id'] ) : '';
			$this->api_key    = isset( $rcp_options['cinetpay_sandbox_api_key'] ) ? sanitize_text_field( $rcp_options['cinetpay_sandbox_api_key'] ) : '';
			$this->secret_key = isset( $rcp_options['cinetpay_sandbox_secret_key'] ) ? sanitize_text_field( $rcp_options['cinetpay_sandbox_secret_key'] ) : '';
		} else {
			$this->site_id    = isset( $rcp_options['cinetpay_live_site_id'] ) ? sanitize_text_field( $rcp_options['cinetpay_live_site_id'] ) : '';
			$this->api_key    = isset( $rcp_options['cinetpay_live_api_key'] ) ? sanitize_text_field( $rcp_options['cinetpay_live_api_key'] ) : '';
			$this->secret_key = isset( $rcp_options['cinetpay_live_secret_key'] ) ? sanitize_text_field( $rcp_options['cinetpay_live_secret_key'] ) : '';
		}
	}

	/**
	 * Process signup via ajax
	 *
	 * Optionally, payment can be processed (in whole or in part) via ajax.
	 *
	 * If successful, return `true` or an array of field keys/values to add to the registration form as hidden fields.
	 *
	 * If failure, return `WP_Error`.
	 *
	 * @return true|array|\WP_Error
	 * @since 3.2
	 */
	public function process_ajax_signup() {
		return false;
	}

	/**
	 * Check if the gateway is properly configured
	 *
	 * @return bool
	 */
	public function is_configured(): bool {
		return ! empty( $this->site_id ) && ! empty( $this->api_key ) && ! empty( $this->secret_key );
	}

	/**
	 * Process registration
	 *
	 * This is where you process the actual payment. If non-recurring, you'll want to use
	 * the $this->initial_amount value. If recurring, you'll want to use $this->initial_amount
	 * for the first payment and $this->amount for the recurring amount.
	 *
	 * After a successful payment, redirect to $this->return_url.
	 *
	 * @access public
	 * @return void
	 */
	public function process_signup() {
		// Check if the gateway is properly configured
		if ( ! $this->is_configured() ) {
			$this->error_message = __( 'CinetPay is not properly configured. Please contact the administrator.', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			return;
		}

		/**
		 * @var \RCP_Payments $rcp_payments_db
		 */
		global $rcp_payments_db; // Variable from third-party plugin.

		$member = new \RCP_Member( $this->user_id );

		/**
		 * Subscription activation is handled when the pending payment is manually updated to "Complete".
		 *
		 * @see rcp_complete_registration()
		 */

		$transaction_id = $this->generate_transaction_id();

		// Update payment record with transaction ID.
		$rcp_payments_db->update(
			$this->payment->id,
			array(
				'transaction_id' => $transaction_id,
			)
		);

		do_action( 'rcp_process_manual_signup', $member, $this->payment->id, $this ); // Third-Party Plugin Action.

		// Generate CinetPay payment URL directly
		$redirect_url = $this->generate_cinetpay_payment_url( $transaction_id );
		
		// Log the result for debugging
		\CinetPay_Payment_RCP\Log::insert_payment_log( 
			array( 
				'redirect_url' => $redirect_url ? 'success' : 'failed',
				'redirect_url_value' => $redirect_url,
				'transaction_id' => $transaction_id,
				'payment_id' => $this->payment->id
			), 
			'redirect-attempt', 
			$this->payment->id 
		);
		
		if ( $redirect_url ) {
			// Use JavaScript redirect instead of wp_safe_redirect for better compatibility
			?>
			<!DOCTYPE html>
			<html>
			<head>
				<meta charset="UTF-8">
				<title><?php esc_attr_e( 'Redirection vers CinetPay...', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></title>
				<style>
					body { font-family: Arial, sans-serif; text-align: center; padding: 50px; background: #f9f9f9; }
					.loader { border: 4px solid #f3f3f3; border-top: 4px solid #1bc3ef; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 20px auto; }
					@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
					.message { color: #666; margin: 20px 0; }
				</style>
			</head>
			<body>
				<div class="loader"></div>
				<div class="message">
					<h2><?php esc_attr_e( 'Redirection vers CinetPay...', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></h2>
					<p><?php esc_attr_e( 'Vous allez être redirigé vers la plateforme de paiement sécurisée CinetPay.', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					<p><?php esc_attr_e( 'Si la redirection ne se fait pas automatiquement,', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?> 
						<a href="<?php echo esc_url( $redirect_url ); ?>"><?php esc_attr_e( 'cliquez ici', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></a>.</p>
				</div>
				<script>
					// Immediate redirect to CinetPay
					window.location.href = '<?php echo esc_js( $redirect_url ); ?>';
				</script>
			</body>
			</html>
			<?php
			exit;
		}

		// Fallback to thank you page if payment URL generation fails
		$fallback_url = add_query_arg(
			array(
				'cinetpay-payment'     => $this->payment->id,
				'cinetpay-transaction' => $transaction_id,
				'nonce'                => wp_create_nonce( 'cinetpay-payment-rcp-nonce' ),
			),
			$this->return_url
		);

		wp_safe_redirect( esc_url_raw( $fallback_url ) );
		exit;
	}

	/**
	 * Activate or renew the membership. If the membership has been billed `0` times then it is activated for the
	 * first time. Otherwise, it is renewed.
	 *
	 * @param  bool   $recurring  Whether or not it's a recurring subscription.
	 * @param  string $status  Status to set the member to, usually 'active'.
	 *
	 * @access public
	 * @return void
	 */
	public function renew_member( $recurring = false, $status = 'active' ) {
		if ( 0 == $this->membership->get_times_billed() ) {
			$this->membership->activate();
		} else {
			$this->membership->renew( $recurring, $status );
		}
	}

	/**
	 * Generate a unique transaction ID.
	 *
	 * @return string
	 */
	public function generate_transaction_id(): string {
		return 'CP_' . date( 'YmdHis' ) . '_' . uniqid();
	}

	/**
	 * Generate CinetPay payment URL
	 *
	 * @param string $transaction_id Transaction ID.
	 * @return string|false
	 */
	private function generate_cinetpay_payment_url( $transaction_id ) {
		global $rcp_options;

		// Log that the method is called
		\CinetPay_Payment_RCP\Log::insert_payment_log( 
			array( 
				'method_called' => true,
				'transaction_id' => $transaction_id,
				'payment_id' => $this->payment->id
			), 
			'generate-url-start', 
			$this->payment->id 
		);

		if ( $this->test_mode ) {
			$cinetpay_site_id    = $rcp_options['cinetpay_sandbox_site_id'];
			$cinetpay_api_key    = $rcp_options['cinetpay_sandbox_api_key'];
			$cinetpay_secret_key = $rcp_options['cinetpay_sandbox_secret_key'];
		} else {
			$cinetpay_site_id    = $rcp_options['cinetpay_live_site_id'];
			$cinetpay_api_key    = $rcp_options['cinetpay_live_api_key'];
			$cinetpay_secret_key = $rcp_options['cinetpay_live_secret_key'];
		}

		// Check if credentials are configured
		if ( empty( $cinetpay_site_id ) || empty( $cinetpay_api_key ) || empty( $cinetpay_secret_key ) ) {
			\CinetPay_Payment_RCP\Log::insert_payment_log( 
				array( 
					'error' => 'Missing credentials',
					'site_id_empty' => empty( $cinetpay_site_id ),
					'api_key_empty' => empty( $cinetpay_api_key ),
					'secret_key_empty' => empty( $cinetpay_secret_key ),
					'test_mode' => $this->test_mode
				), 
				'credentials-error', 
				$this->payment->id 
			);
			return false;
		}

		$cinetpay_sdk = new \CinetPay_Payment_RCP\RegularPayment( $cinetpay_site_id, $cinetpay_api_key, $cinetpay_secret_key, $this->test_mode, CINETPAY_PAYMENT_SALES_CHANNEL );

		// Get user data
		$user = get_userdata( $this->user_id );
		$customer_name = $user ? $user->display_name : $this->user_name;
		$customer_email = $user ? $user->user_email : '';

		// Prepare payment data
		$payment_data = array(
			'transaction_id'   => $transaction_id,
			'amount'           => $this->initial_amount,
			'currency'         => $this->currency,
			'description'      => sprintf(
				/* translators: 1$: Website Name, 2$: Order ID. */
				__( '%1$s - Paiement pour commande %2$s', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
				get_bloginfo( 'name' ),
				$this->payment->id
			),
			'customer_name'    => $customer_name,
			'customer_surname' => $customer_name,
			'notify_url'       => admin_url( 'admin-ajax.php?action=cinetpay_notification' ),
			'return_url'       => add_query_arg(
				array(
					'cinetpay-thanks' => $transaction_id,
					'nonce'           => wp_create_nonce( 'cinetpay-payment-rcp-nonce' ),
				),
				// Use the RCP redirect page if configured, otherwise use the return_url from subscription data
				! empty( $rcp_options['redirect'] ) ? get_permalink( $rcp_options['redirect'] ) : $this->return_url
			),
			'channels'         => isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : 'ALL',
			'lang'             => isset( $rcp_options['cinetpay_language'] ) ? $rcp_options['cinetpay_language'] : 'fr',
			'metadata'         => $this->payment->id,
		);

		// Add customer email if available
		if ( ! empty( $customer_email ) ) {
			$payment_data['customer_email'] = $customer_email;
		}

		try {
			$result = $cinetpay_sdk->generate_payment_link( $payment_data );
			
			// Log the payment request
			\CinetPay_Payment_RCP\Log::insert_payment_log( $payment_data, 'payment-request', $this->payment->id );

			// Log the raw response from CinetPay with more details
			\CinetPay_Payment_RCP\Log::insert_payment_log( 
				array( 
					'raw_response' => $result,
					'result_type' => gettype( $result ),
					'result_keys' => is_object( $result ) ? array_keys( (array) $result ) : ( is_array( $result ) ? array_keys( $result ) : 'not object or array' ),
					'result_json' => wp_json_encode( $result )
				), 
				'cinetpay-raw-response', 
				$this->payment->id 
			);

			// According to CinetPay API documentation, the payment URL should be in result->data->payment_url
			if ( isset( $result->data->payment_url ) ) {
				$payment_url = $result->data->payment_url;
				\CinetPay_Payment_RCP\Log::insert_payment_log( 
					array( 'success' => true, 'payment_url' => $payment_url ), 
					'payment-url-generated', 
					$this->payment->id 
				);
				return $payment_url;
			} else {
				\CinetPay_Payment_RCP\Log::insert_payment_log( 
					array( 
						'error' => 'No payment URL found in response', 
						'result' => $result,
						'result_type' => gettype( $result ),
						'result_keys' => is_object( $result ) ? array_keys( (array) $result ) : ( is_array( $result ) ? array_keys( $result ) : 'not object or array' ),
						'result_json' => wp_json_encode( $result )
					), 
					'payment-url-missing', 
					$this->payment->id 
				);
			}
		} catch ( \Exception $e ) {
			$error = $cinetpay_sdk->get_error_data();
			\CinetPay_Payment_RCP\Log::insert_payment_log( 
				array( 'error' => $error, 'exception' => $e->getMessage() ), 
				'cinetpay-error', 
				$this->payment->id 
			);
		}

		return false;
	}
} 