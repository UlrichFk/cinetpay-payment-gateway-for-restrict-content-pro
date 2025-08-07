<?php
/**
 * CinetPay RCP Payment Gateway Process Payment
 *
 * Register Payment Gateway.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Class for Processing Payment
 *
 * Class to Process Payment.
 *
 * @version  1.0.0
 * @package  CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 */

class Process_Payment {

	/**
	 * CSS/JS Version
	 *
	 * @var $script_version
	 */
	public static string $script_version = '1.0.0';

	/**
	 * The Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'payment_scripts' ) );
		add_action( 'wp_ajax_cinetpay_notification', array( $this, 'handle_notification' ) );
		add_action( 'wp_ajax_nopriv_cinetpay_notification', array( $this, 'handle_notification' ) );
		
		// Integrate with RCP's existing shortcodes
		add_filter( 'rcp_thank_you_message', array( $this, 'modify_thank_you_message' ), 10, 2 );
		add_filter( 'rcp_payment_button', array( $this, 'modify_payment_button' ), 10, 2 );
		
		// Handle CinetPay payment processing
		add_action( 'wp_loaded', array( $this, 'check_for_cinetpay_redirect' ) );
		
		// Handle CinetPay thank you page
		add_action( 'wp_loaded', array( $this, 'check_for_cinetpay_thanks' ) );
	}

	/**
	 * Enqueue Payment Scripts.
	 *
	 * @return void
	 */
	public function payment_scripts(): void {
		// No external scripts needed for CinetPay as it redirects to their payment page
	}

	/**
	 * Modify RCP's thank you message for CinetPay
	 *
	 * @param string $message The thank you message.
	 * @param object $payment The payment object.
	 * @return string
	 */
	public function modify_thank_you_message( $message, $payment ) {
		// Check if this is a CinetPay payment
		if ( 'cinetpay' !== $payment->gateway ) {
			return $message;
		}

		// Check if we have a transaction ID
		if ( empty( $payment->transaction_id ) ) {
			return $message;
		}

		// Return the CinetPay payment button
		return $this->get_payment_button( $payment->transaction_id );
	}

	/**
	 * Modify RCP's payment button for CinetPay
	 *
	 * @param string $button The payment button HTML.
	 * @param object $payment The payment object.
	 * @return string
	 */
	public function modify_payment_button( $button, $payment ) {
		// Check if this is a CinetPay payment
		if ( 'cinetpay' !== $payment->gateway ) {
			return $button;
		}

		// Check if we have a transaction ID
		if ( empty( $payment->transaction_id ) ) {
			return $button;
		}

		// Return the CinetPay payment button
		return $this->get_payment_button( $payment->transaction_id );
	}

	/**
	 * Check for CinetPay redirect after registration
	 */
	public function check_for_cinetpay_redirect() {
		// Only check on the thank you page
		if ( ! isset( $_GET['cinetpay-payment'] ) || ! isset( $_GET['cinetpay-transaction'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'cinetpay-payment-rcp-nonce' ) ) {
			return;
		}

		$payment_id = intval( $_GET['cinetpay-payment'] );
		$transaction_id = sanitize_text_field( wp_unslash( $_GET['cinetpay-transaction'] ) );

		// Get the payment object
		$rcp_payments = new \RCP_Payments();
		$payment = $rcp_payments->get_payment( $payment_id );

		if ( ! $payment || 'cinetpay' !== $payment->gateway ) {
			return;
		}

		// Redirect to CinetPay payment page
		$redirect_url = $this->generate_cinetpay_payment_url( $transaction_id, $payment );
		if ( $redirect_url ) {
			wp_safe_redirect( $redirect_url );
			exit;
		}
	}

	/**
	 * Check for CinetPay thank you page
	 *
	 * @return void
	 */
	public function check_for_cinetpay_thanks() {
		// Only check if we have the cinetpay-thanks parameter
		if ( ! isset( $_GET['cinetpay-thanks'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'cinetpay-payment-rcp-nonce' ) ) {
			wp_die( __( 'Invalid security token. Please try again.', 'cinetpay-payment-gateway-for-restrict-content-pro' ), 'Error', array( 'response' => 403 ) );
		}

		$transaction_id = sanitize_text_field( wp_unslash( $_GET['cinetpay-thanks'] ) );
		
		// Log the return attempt
		self::cinetpay_log_data( array( 
			'transaction_id' => $transaction_id,
			'return_url' => $_SERVER['REQUEST_URI'] ?? '',
			'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
		), 'return-attempt', '' );

		// Find the payment record
		$rcp_payments = new \RCP_Payments();
		$order = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

		if ( ! $order ) {
			self::cinetpay_log_data( array( 
				'error' => 'Order not found on return', 
				'transaction_id' => $transaction_id 
			), 'return-error', '' );
			wp_die( __( 'Payment not found. Please contact support.', 'cinetpay-payment-gateway-for-restrict-content-pro' ), 'Error', array( 'response' => 404 ) );
		}

		// Check if payment is already completed
		if ( 'complete' === $order->status ) {
			// Payment already completed, just show success message
			add_filter( 'the_content', array( $this, 'display_cinetpay_thank_you_message' ) );
			return;
		}

		// If payment is still pending, try to check status with CinetPay
		if ( 'pending' === $order->status ) {
			// Try to check payment status with CinetPay
			$payment_status = $this->check_payment_status_with_cinetpay( $transaction_id );
			
			if ( $payment_status && '00' === $payment_status ) {
				// Payment is successful, update the order
				global $rcp_payments_db;
				$rcp_payments_db->update( $order->id, array( 'status' => 'complete' ) );

				$member = new \RCP_Member( $order->user_id );
				$gateways = new \RCP_Payment_Gateways();
				$gateway = $gateways->get_gateway( 'cinetpay' );

				do_action( 'rcp_gateway_payment_processed', $member, $order->id, new $gateway['class']() );

				self::cinetpay_log_data( array( 
					'success' => true, 
					'transaction_id' => $transaction_id,
					'payment_id' => $order->id,
					'status_checked' => true
				), 'payment-completed-on-return', $order->id );
			}
		}

		// Display the thank you message
		add_filter( 'the_content', array( $this, 'display_cinetpay_thank_you_message' ) );
	}

	/**
	 * Display CinetPay thank you message
	 *
	 * @param string $content The page content.
	 * @return string
	 */
	public function display_cinetpay_thank_you_message( $content ) {
		// Only display on the thank you page
		if ( ! isset( $_GET['cinetpay-thanks'] ) ) {
			return $content;
		}

		// Replace the content with our thank you message
		return $this->get_thank_you_message();
	}

	/**
	 * Generate CinetPay payment URL
	 *
	 * @param string $transaction_id Transaction ID.
	 * @param object $payment Payment object.
	 * @return string|false
	 */
	private function generate_cinetpay_payment_url( $transaction_id, $payment ) {
		$rcp_options = get_option( 'rcp_settings' );
		$is_sandbox = rcp_is_sandbox();

		if ( $is_sandbox ) {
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
			return false;
		}

		$cinetpay_sdk = new RegularPayment( $cinetpay_site_id, $cinetpay_api_key, $cinetpay_secret_key, $is_sandbox, CINETPAY_PAYMENT_SALES_CHANNEL );

		// Get user data
		$user = get_userdata( $payment->user_id );
		$customer_name = $user ? $user->display_name : $payment->user_name;
		$customer_email = $user ? $user->user_email : '';

		// Prepare payment data
		$payment_data = array(
			'transaction_id'   => $transaction_id,
			'amount'           => $payment->amount,
			'currency'         => rcp_get_currency(),
			'description'      => sprintf(
				/* translators: 1$: Website Name, 2$: Order ID. */
				__( '%1$s - Paiement pour commande %2$s', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
				get_bloginfo( 'name' ),
				$payment->id
			),
			'customer_name'    => $customer_name,
			'customer_surname' => $customer_name,
			'notify_url'       => admin_url( 'admin-ajax.php?action=cinetpay_notification' ),
			'return_url'       => add_query_arg(
				array(
					'cinetpay-thanks' => $transaction_id,
					'nonce'           => wp_create_nonce( 'cinetpay-payment-rcp-nonce' ),
				),
				get_permalink( $rcp_options['redirect'] )
			),
			'channels'         => isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : 'ALL',
			'lang'             => isset( $rcp_options['cinetpay_language'] ) ? $rcp_options['cinetpay_language'] : 'fr',
			'metadata'         => $payment->id,
		);

		// Add customer email if available
		if ( ! empty( $customer_email ) ) {
			$payment_data['customer_email'] = $customer_email;
		}

		try {
			$result = $cinetpay_sdk->generate_payment_link( $payment_data );
			self::cinetpay_log_data( $payment_data, 'payment-request', $payment->id );

			if ( isset( $result->data->payment_url ) ) {
				return $result->data->payment_url;
			}
		} catch ( \Exception $e ) {
			$error = $cinetpay_sdk->get_error_data();
			self::cinetpay_log_data( $error, 'cinetpay-error', $payment->id );
		}

		return false;
	}

	/**
	 * Handle CinetPay notification.
	 *
	 * @return void
	 */
	public function handle_notification(): void {
		// Check if this is a CinetPay notification
		if ( ! isset( $_POST['cpm_trans_id'] ) || ! isset( $_POST['cpm_site_id'] ) ) {
			wp_die( 'Invalid request', 'Error', array( 'response' => 403 ) );
		}

		// Get notification data
		$notification_data = $_POST;
		
		// Log the notification for debugging
		self::cinetpay_log_data( $notification_data, 'notification-received', '' );

		// Verify the notification is from CinetPay
		if ( ! $this->verify_cinetpay_request() ) {
			wp_die( 'Invalid notification', 'Error', array( 'response' => 403 ) );
		}

		// Process the payment status according to CinetPay documentation
		$transaction_id = $notification_data['cpm_trans_id'];
		$payment_status = $notification_data['cpm_code'];
		$payment_message = $notification_data['cpm_message'] ?? '';
		$amount = $notification_data['cpm_amount'] ?? 0;
		$currency = $notification_data['cpm_currency'] ?? '';
		$payment_id = $notification_data['cpm_payid'] ?? '';

		// Find the payment record
		$rcp_payments = new \RCP_Payments();
		$order = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

		if ( ! $order ) {
			self::cinetpay_log_data( array( 'error' => 'Order not found', 'transaction_id' => $transaction_id ), 'notification-error', '' );
			wp_die( 'Order not found', 'Error', array( 'response' => 404 ) );
		}

		// Verify the amount matches
		if ( $order->amount != $amount ) {
			self::cinetpay_log_data( array( 'error' => 'Amount mismatch', 'expected' => $order->amount, 'received' => $amount ), 'notification-error', $order->id );
			wp_die( 'Amount mismatch', 'Error', array( 'response' => 400 ) );
		}

		// Check if payment was successful (code 00 = success according to CinetPay docs)
		if ( '00' === $payment_status ) {
			// Payment successful
			global $rcp_payments_db;
			$rcp_payments_db->update( $order->id, array( 'status' => 'complete' ) );

			// Add CinetPay payment ID to payment meta
			if ( ! empty( $payment_id ) ) {
				rcp_add_payment_meta( $order->id, 'cinetpay_payment_id', $payment_id );
			}

			$member = new \RCP_Member( $order->user_id );
			$gateways = new \RCP_Payment_Gateways();
			$gateway = $gateways->get_gateway( 'cinetpay' );

			do_action( 'rcp_gateway_payment_processed', $member, $order->id, new $gateway['class']() );

			self::cinetpay_log_data( array( 
				'success' => true, 
				'transaction_id' => $transaction_id,
				'payment_id' => $payment_id,
				'amount' => $amount,
				'currency' => $currency
			), 'payment-success', $order->id );
			
			echo 'Felicitation, votre paiement a été effectué avec succès';
		} else {
			// Payment failed
			global $rcp_payments_db;
			$rcp_payments_db->update( $order->id, array( 'status' => 'failed' ) );

			self::cinetpay_log_data( array( 
				'success' => false, 
				'message' => $payment_message, 
				'transaction_id' => $transaction_id,
				'status_code' => $payment_status
			), 'payment-failed', $order->id );
			
			echo 'Echec, votre paiement a échoué pour cause : ' . $payment_message;
		}

		wp_die();
	}

	/**
	 * Check payment status with CinetPay.
	 *
	 * @param string $transaction_id The transaction ID.
	 * @return string|false The payment status code (e.g., '00' for success), or false on failure.
	 */
	private function check_payment_status_with_cinetpay( $transaction_id ) {
		$rcp_options = get_option( 'rcp_settings' );
		$is_sandbox = rcp_is_sandbox();

		if ( $is_sandbox ) {
			$cinetpay_site_id    = $rcp_options['cinetpay_sandbox_site_id'];
			$cinetpay_api_key    = $rcp_options['cinetpay_sandbox_api_key'];
			$cinetpay_secret_key = $rcp_options['cinetpay_sandbox_secret_key'];
		} else {
			$cinetpay_site_id    = $rcp_options['cinetpay_live_site_id'];
			$cinetpay_api_key    = $rcp_options['cinetpay_live_api_key'];
			$cinetpay_secret_key = $rcp_options['cinetpay_live_secret_key'];
		}

		if ( empty( $cinetpay_site_id ) || empty( $cinetpay_api_key ) || empty( $cinetpay_secret_key ) ) {
			self::cinetpay_log_data( array( 'error' => 'CinetPay credentials not configured for status check' ), 'status-check-error', '' );
			return false;
		}

		$cinetpay_sdk = new RegularPayment( $cinetpay_site_id, $cinetpay_api_key, $cinetpay_secret_key, $is_sandbox, CINETPAY_PAYMENT_SALES_CHANNEL );

		try {
			$result = $cinetpay_sdk->get_payment_status( $transaction_id );
			self::cinetpay_log_data( array( 'transaction_id' => $transaction_id, 'status_result' => $result ), 'status-check-success', '' );

			if ( isset( $result->data->code ) ) {
				return $result->data->code;
			}
		} catch ( \Exception $e ) {
			$error = $cinetpay_sdk->get_error_data();
			self::cinetpay_log_data( $error, 'status-check-error', '' );
		}

		return false;
	}


	/**
	 * Get thank you message after payment
	 *
	 * @return string
	 */
	private function get_thank_you_message(): string {
		$transaction_id = sanitize_text_field( wp_unslash( $_GET['cinetpay-thanks'] ) );
		
		// Find the payment record
		$rcp_payments = new \RCP_Payments();
		$order = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

		if ( ! $order ) {
			return '<div class="cinetpay-error-message">
				<h2>' . __( 'Erreur de paiement', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</h2>
				<p>' . __( 'Le paiement n\'a pas été trouvé. Veuillez contacter le support.', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</p>
			</div>';
		}

		$user = get_userdata( $order->user_id );
		$user_name = $user ? $user->display_name : $order->user_name;

		// Check payment status
		if ( 'complete' === $order->status ) {
			$message = '<div class="cinetpay-success-message">
				<h2>' . __( '🎉 Paiement réussi !', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</h2>
				<p>' . sprintf( 
					__( 'Félicitations %s ! Votre paiement a été traité avec succès.', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
					esc_html( $user_name )
				) . '</p>
				<div class="payment-details">
					<p><strong>' . __( 'Numéro de transaction :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> ' . esc_html( $transaction_id ) . '</p>
					<p><strong>' . __( 'Montant :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> ' . esc_html( $order->amount ) . ' ' . esc_html( $order->currency ) . '</p>
					<p><strong>' . __( 'Statut :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> <span class="status-success">' . __( 'Complété', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</span></p>
				</div>
				<p>' . __( 'Votre adhésion est maintenant active. Vous pouvez accéder à tout le contenu réservé aux membres.', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</p>
				<div class="cinetpay-actions">
					<a href="' . esc_url( home_url() ) . '" class="button button-primary">' . __( 'Retour à l\'accueil', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</a>
				</div>
			</div>';
		} elseif ( 'pending' === $order->status ) {
			$message = '<div class="cinetpay-pending-message">
				<h2>' . __( '⏳ Paiement en cours de traitement', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</h2>
				<p>' . sprintf( 
					__( 'Bonjour %s, votre paiement est en cours de traitement par CinetPay.', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
					esc_html( $user_name )
				) . '</p>
				<div class="payment-details">
					<p><strong>' . __( 'Numéro de transaction :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> ' . esc_html( $transaction_id ) . '</p>
					<p><strong>' . __( 'Montant :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> ' . esc_html( $order->amount ) . ' ' . esc_html( $order->currency ) . '</p>
					<p><strong>' . __( 'Statut :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> <span class="status-pending">' . __( 'En attente', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</span></p>
				</div>
				<p>' . __( 'Vous recevrez une confirmation par email une fois le paiement confirmé. Cela peut prendre quelques minutes.', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</p>
				<div class="cinetpay-actions">
					<a href="' . esc_url( home_url() ) . '" class="button button-primary">' . __( 'Retour à l\'accueil', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</a>
					<button onclick="location.reload()" class="button button-secondary">' . __( 'Actualiser la page', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</button>
				</div>
			</div>';
		} else {
			$message = '<div class="cinetpay-error-message">
				<h2>' . __( '❌ Problème avec le paiement', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</h2>
				<p>' . sprintf( 
					__( 'Bonjour %s, il y a eu un problème avec votre paiement.', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
					esc_html( $user_name )
				) . '</p>
				<div class="payment-details">
					<p><strong>' . __( 'Numéro de transaction :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> ' . esc_html( $transaction_id ) . '</p>
					<p><strong>' . __( 'Statut :', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</strong> <span class="status-failed">' . __( 'Échoué', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</span></p>
				</div>
				<p>' . __( 'Veuillez contacter le support ou réessayer le paiement.', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</p>
				<div class="cinetpay-actions">
					<a href="' . esc_url( home_url() ) . '" class="button button-primary">' . __( 'Retour à l\'accueil', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . '</a>
				</div>
			</div>';
		}

		// Add CSS styles
		$message .= '<style>
			.cinetpay-success-message, .cinetpay-pending-message, .cinetpay-error-message {
				max-width: 600px;
				margin: 2rem auto;
				padding: 2rem;
				border-radius: 8px;
				text-align: center;
			}
			.cinetpay-success-message {
				background: #d4edda;
				border: 1px solid #c3e6cb;
				color: #155724;
			}
			.cinetpay-pending-message {
				background: #fff3cd;
				border: 1px solid #ffeaa7;
				color: #856404;
			}
			.cinetpay-error-message {
				background: #f8d7da;
				border: 1px solid #f5c6cb;
				color: #721c24;
			}
			.payment-details {
				background: rgba(255,255,255,0.5);
				padding: 1rem;
				border-radius: 4px;
				margin: 1rem 0;
				text-align: left;
			}
			.status-success { color: #28a745; font-weight: bold; }
			.status-pending { color: #ffc107; font-weight: bold; }
			.status-failed { color: #dc3545; font-weight: bold; }
			.cinetpay-actions {
				margin-top: 2rem;
			}
			.cinetpay-actions .button {
				margin: 0 0.5rem;
				padding: 0.75rem 1.5rem;
				text-decoration: none;
				display: inline-block;
			}
		</style>';

		return $message;
	}

	/**
	 * Verify that the request is from CinetPay.
	 *
	 * @return bool
	 */
	private function verify_cinetpay_request(): bool {
		// Check if the request contains CinetPay specific parameters
		if ( ! isset( $_POST['cpm_trans_id'] ) || ! isset( $_POST['cpm_site_id'] ) ) {
			return false;
		}

		// Get CinetPay credentials
		$rcp_options = get_option( 'rcp_settings' );
		$is_sandbox  = rcp_is_sandbox();

		if ( $is_sandbox ) {
			$expected_site_id = $rcp_options['cinetpay_sandbox_site_id'] ?? '';
			$secret_key = $rcp_options['cinetpay_sandbox_secret_key'] ?? '';
		} else {
			$expected_site_id = $rcp_options['cinetpay_live_site_id'] ?? '';
			$secret_key = $rcp_options['cinetpay_live_secret_key'] ?? '';
		}

		// Verify site ID
		$received_site_id = $_POST['cpm_site_id'] ?? '';
		if ( $expected_site_id !== $received_site_id ) {
			return false;
		}

		// Verify HMAC signature if provided (optional but recommended)
		if ( isset( $_POST['signature'] ) && ! empty( $secret_key ) ) {
			$data_to_verify = implode( '', $_POST );
			$expected_signature = hash_hmac( 'SHA256', $data_to_verify, $secret_key );
			$received_signature = $_POST['signature'];
			
			if ( ! hash_equals( $expected_signature, $received_signature ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Get payment button for one-time payment.
	 *
	 * @param  string $transaction_id  Transaction ID.
	 * @return string
	 */
	public function get_payment_button( $transaction_id ): string {
		$rcp_options  = get_option( 'rcp_settings' );
		$rcp_payments = new \RCP_Payments();
		$order        = $rcp_payments->get_payment_by( 'transaction_id', $transaction_id );

		if ( ! $order ) {
			return __( 'Order not found', 'cinetpay-payment-gateway-for-restrict-content-pro' );
		}

		$is_sandbox = rcp_is_sandbox();

		if ( $is_sandbox ) {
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
			return __( 'CinetPay is not properly configured. Please contact the administrator.', 'cinetpay-payment-gateway-for-restrict-content-pro' );
		}

		$cinetpay_sdk = new RegularPayment( $cinetpay_site_id, $cinetpay_api_key, $cinetpay_secret_key, $is_sandbox, CINETPAY_PAYMENT_SALES_CHANNEL );

		// Get user data
		$user = get_userdata( $order->user_id );
		$customer_name = $user ? $user->display_name : $order->user_name;
		$customer_email = $user ? $user->user_email : '';

		// Prepare payment data according to CinetPay API documentation
		$payment_data = array(
			'transaction_id'   => $transaction_id,
			'amount'           => $order->amount,
			'currency'         => rcp_get_currency(),
			'description'      => sprintf(
				/* translators: 1$: Website Name, 2$: Order ID. */
				__( '%1$s - Paiement pour commande %2$s', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
				get_bloginfo( 'name' ),
				$order->id
			),
			'customer_name'    => $customer_name,
			'customer_surname' => $customer_name,
			'notify_url'       => admin_url( 'admin-ajax.php?action=cinetpay_notification' ),
			'return_url'       => add_query_arg(
				array(
					'cinetpay-thanks' => $transaction_id,
					'nonce'           => wp_create_nonce( 'cinetpay-payment-rcp-nonce' ),
				),
				get_permalink( $rcp_options['redirect'] )
			),
			'channels'         => isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : 'ALL',
			'lang'             => isset( $rcp_options['cinetpay_language'] ) ? $rcp_options['cinetpay_language'] : 'fr',
			'metadata'         => $order->id,
		);

		// Add customer email if available (required for credit card payments)
		if ( ! empty( $customer_email ) ) {
			$payment_data['customer_email'] = $customer_email;
		}

		try {
			$result = $cinetpay_sdk->generate_payment_link( $payment_data );
			self::cinetpay_log_data( $payment_data, 'payment-request', $order->id );

			if ( isset( $result->data->payment_url ) ) {
				$payment_url = $result->data->payment_url;

				ob_start();
				?>
				<div class="cinetpay-payment-container" style="text-align: center; padding: 20px; background: #f9f9f9; border-radius: 8px; margin: 20px 0;">
					<div style="margin-bottom: 20px;">
						<h3 style="color: #1bc3ef; margin-bottom: 10px;">
							<?php esc_attr_e( 'Paiement CinetPay', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
						</h3>
						<p style="font-size: 16px; margin-bottom: 15px;">
							<?php esc_attr_e( 'Vous allez être redirigé vers CinetPay pour effectuer votre paiement en toute sécurité.', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
						</p>
						<div style="background: #e8f9fd; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
							<p style="margin: 5px 0; font-weight: bold;">
								<?php esc_attr_e( 'Montant à payer:', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
								<span style="color: #1bc3ef; font-size: 18px;">
									<?php echo esc_html( $order->amount . ' ' . rcp_get_currency() ); ?>
								</span>
							</p>
							<p style="margin: 5px 0; font-size: 14px; color: #666;">
								<?php esc_attr_e( 'Moyens de paiement acceptés: Mobile Money, Cartes bancaires, Transferts', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
							</p>
						</div>
					</div>
					
					<a href="<?php echo esc_url( $payment_url ); ?>" 
					   class="button button-primary button-large" 
					   style="width: 100%; margin-top: 20px; background: #1bc3ef; border-color: #1bc3ef; font-size: 16px; padding: 15px; text-decoration: none; display: inline-block;">
						<?php
						printf(
							/* translators: 1$: Order Amount, 2$: Currency. */
							esc_attr__( 'Payer maintenant %1$s %2$s', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
							esc_attr( $order->amount ),
							esc_attr( rcp_get_currency() )
						);
						?>
					</a>
					
					<p style="margin-top: 15px; font-size: 12px; color: #666;">
						<?php esc_attr_e( 'En cliquant sur ce bouton, vous serez redirigé vers la plateforme de paiement sécurisée CinetPay.', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?>
					</p>
				</div>
				<?php
				return ob_get_clean();
			} else {
				$error = $cinetpay_sdk->get_error_data();
				self::cinetpay_log_data( $error, 'payment-link-error', $order->id );
				return __( 'Erreur lors de la génération du lien de paiement. Veuillez réessayer.', 'cinetpay-payment-gateway-for-restrict-content-pro' );
			}
		} catch ( \Exception $e ) {
			$error = $cinetpay_sdk->get_error_data();
			self::cinetpay_log_data( $error, 'cinetpay-error', $order->id );
			return __( 'Échec du paiement! Erreur: ', 'cinetpay-payment-gateway-for-restrict-content-pro' ) . $error['message'];
		}
	}

	/**
	 * Display CinetPay info using JavaScript for RCP shortcodes
	 */





	/**
	 * Log data
	 *
	 * @param  array  $data  Data to be log.
	 * @param  string $type  Type.
	 * @param  string $payment_id  Payment Id.
	 */
	private static function cinetpay_log_data( $data, $type = '', $payment_id = '' ) {
		\CinetPay_Payment_RCP\Log::insert_payment_log( $data, $type, $payment_id );
	}
}

new Process_Payment();
