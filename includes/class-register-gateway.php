<?php
/**
 * CinetPay RCP Payment Gateway Registration
 *
 * Handle Payment Gateway Registration With RCP.
 *
 * @package CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 * @since 1.0.0
 */

namespace CinetPay_Payment_RCP;

defined( 'ABSPATH' ) || exit;

/**
 * Payment Gateway Registration Class
 *
 * Handle Payment Gateway Registration With RCP.
 *
 * @version  1.0.0
 * @package  CinetPay_Payment_Gateway_For_Restrict_Content_Pro
 */
class Register_Gateway {

	/**
	 * The Constructor.
	 */
	public function __construct() {
		add_filter( 'rcp_payment_gateways', array( $this, 'register_payment_gateway' ), 10, 1 );
		add_action( 'rcp_payments_settings', array( $this, 'register_payment_gateway_settings' ), 10, 1 );
		add_filter( 'rcp_membership_can_cancel', array( $this, 'rcp_membership_can_cancel' ), 10, 3 );
		add_action( 'rcp_edit_payment_after', array( $this, 'display_additional_info' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'display_configuration_notice' ) );
	}

	/**
	 * Register Gateway Class to RCP.
	 *
	 * @param array $gateways List of existing payment gateways.
	 * @return array Updated list of payment gateways.
	 */
	public function register_payment_gateway( array $gateways ): array {
		$gateways['cinetpay'] = array(
			'label'       => __( 'CinetPay', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
			'admin_label' => __( 'CinetPay', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
			'class'       => '\CinetPay_Payment_RCP\Payment_Gateway',
		);

		return $gateways;
	}

	/**
	 * Register Payment Gateway Settings.
	 *
	 * @param array $rcp_options RCP options.
	 * @return void
	 */
	public function register_payment_gateway_settings( array $rcp_options ): void {
		ob_start(); ?>
		<div style="display: block; width: 100%; border-top: 3px solid #1bc3ef; border-bottom: 3px solid #1bc3ef; background: #e8f9fd; margin: 0 -5px; padding: 0 5px;">
			<table class="form-table">
				<tr valign="top">
					<th colspan=2>
						<h3><?php esc_attr_e( 'CinetPay Settings', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></h3>
					</th>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_live_site_id]"><?php esc_attr_e( 'Live Site ID', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_live_site_id]" style="width: 300px;" name="rcp_settings[cinetpay_live_site_id]"
								value="<?php echo isset( $rcp_options['cinetpay_live_site_id'] ) ? esc_attr( $rcp_options['cinetpay_live_site_id'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your live Site ID', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_live_api_key]"><?php esc_attr_e( 'Live API Key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_live_api_key]" style="width: 300px;" name="rcp_settings[cinetpay_live_api_key]"
								value="<?php echo isset( $rcp_options['cinetpay_live_api_key'] ) ? esc_attr( $rcp_options['cinetpay_live_api_key'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your live API key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_live_secret_key]"><?php esc_attr_e( 'Live Secret Key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_live_secret_key]" style="width: 300px;" name="rcp_settings[cinetpay_live_secret_key]"
								value="<?php echo isset( $rcp_options['cinetpay_live_secret_key'] ) ? esc_attr( $rcp_options['cinetpay_live_secret_key'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your live secret key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<td colspan="2">
						<hr/>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_sandbox_site_id]"><?php esc_attr_e( 'Sandbox Site ID', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_sandbox_site_id]" style="width: 300px;" name="rcp_settings[cinetpay_sandbox_site_id]"
								value="<?php echo isset( $rcp_options['cinetpay_sandbox_site_id'] ) ? esc_attr( $rcp_options['cinetpay_sandbox_site_id'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your sandbox Site ID', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_sandbox_api_key]"><?php esc_attr_e( 'Sandbox API Key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_sandbox_api_key]" style="width: 300px;" name="rcp_settings[cinetpay_sandbox_api_key]"
								value="<?php echo isset( $rcp_options['cinetpay_sandbox_api_key'] ) ? esc_attr( $rcp_options['cinetpay_sandbox_api_key'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your sandbox API key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_sandbox_secret_key]"><?php esc_attr_e( 'Sandbox Secret Key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<input type="text" class="regular-text" id="rcp_settings[cinetpay_sandbox_secret_key]" style="width: 300px;" name="rcp_settings[cinetpay_sandbox_secret_key]"
								value="<?php echo isset( $rcp_options['cinetpay_sandbox_secret_key'] ) ? esc_attr( $rcp_options['cinetpay_sandbox_secret_key'] ) : ''; ?>"/>
						<p class="description"><?php esc_attr_e( 'Enter your sandbox secret key', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_payment_channels]"><?php esc_attr_e( 'Payment Channels', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<select id="rcp_settings[cinetpay_payment_channels]" name="rcp_settings[cinetpay_payment_channels]">
							<option value="ALL" <?php selected( isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : 'ALL', 'ALL' ); ?>><?php esc_attr_e( 'All Channels', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></option>
							<option value="MOBILE_MONEY" <?php selected( isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : '', 'MOBILE_MONEY' ); ?>><?php esc_attr_e( 'Mobile Money Only', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></option>
							<option value="CREDIT_CARD" <?php selected( isset( $rcp_options['cinetpay_payment_channels'] ) ? $rcp_options['cinetpay_payment_channels'] : '', 'CREDIT_CARD' ); ?>><?php esc_attr_e( 'Credit Card Only', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></option>
						</select>
						<p class="description"><?php esc_attr_e( 'Select payment channels to display', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th>
						<label for="rcp_settings[cinetpay_language]"><?php esc_attr_e( 'Language', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></label>
					</th>
					<td>
						<select id="rcp_settings[cinetpay_language]" name="rcp_settings[cinetpay_language]">
							<option value="fr" <?php selected( isset( $rcp_options['cinetpay_language'] ) ? $rcp_options['cinetpay_language'] : 'fr', 'fr' ); ?>><?php esc_attr_e( 'French', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></option>
							<option value="en" <?php selected( isset( $rcp_options['cinetpay_language'] ) ? $rcp_options['cinetpay_language'] : '', 'en' ); ?>><?php esc_attr_e( 'English', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></option>
						</select>
						<p class="description"><?php esc_attr_e( 'Select the language for the payment interface', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></p>
					</td>
				</tr>
			</table>
		</div>
		<?php
		$content = ob_get_clean();
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Display additional information in payment details.
	 *
	 * @param object $payment Payment object.
	 * @param object $membership_level Membership level object.
	 * @param object $user User object.
	 */
	public function display_additional_info( $payment, $membership_level, $user ) {
		if ( 'cinetpay' !== $payment->gateway ) {
			return;
		}

		$transaction_id = $payment->transaction_id;
		if ( ! empty( $transaction_id ) ) {
			?>
			<tr>
				<th><?php esc_attr_e( 'CinetPay Transaction ID', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></th>
				<td><?php echo esc_html( $transaction_id ); ?></td>
			</tr>
			<?php
		}
	}

	/**
	 * Check if membership can be cancelled.
	 *
	 * @param bool   $can_cancel Whether the membership can be cancelled.
	 * @param int    $membership_id Membership ID.
	 * @param object $membership Membership object.
	 * @return bool
	 */
	public function rcp_membership_can_cancel( $can_cancel, $membership_id, $membership ): bool {
		if ( 'cinetpay' === $membership->get_gateway() ) {
			// CinetPay doesn't support automatic cancellation, so return false
			return false;
		}

		return $can_cancel;
	}

	/**
	 * Display configuration notice in admin
	 */
	public function display_configuration_notice() {
		// Only show on RCP settings page
		if ( ! isset( $_GET['page'] ) || 'rcp-settings' !== $_GET['page'] ) {
			return;
		}

		$rcp_options = get_option( 'rcp_settings' );
		$is_sandbox  = rcp_is_sandbox();

		// Check if CinetPay is selected as gateway
		if ( ! isset( $rcp_options['gateway'] ) || 'cinetpay' !== $rcp_options['gateway'] ) {
			return;
		}

		// Check if credentials are configured
		$site_id    = $is_sandbox ? ( $rcp_options['cinetpay_sandbox_site_id'] ?? '' ) : ( $rcp_options['cinetpay_live_site_id'] ?? '' );
		$api_key    = $is_sandbox ? ( $rcp_options['cinetpay_sandbox_api_key'] ?? '' ) : ( $rcp_options['cinetpay_live_api_key'] ?? '' );
		$secret_key = $is_sandbox ? ( $rcp_options['cinetpay_sandbox_secret_key'] ?? '' ) : ( $rcp_options['cinetpay_live_secret_key'] ?? '' );

		if ( empty( $site_id ) || empty( $api_key ) || empty( $secret_key ) ) {
			?>
			<div class="notice notice-warning is-dismissible">
				<p>
					<strong><?php esc_html_e( 'CinetPay Configuration Required', 'cinetpay-payment-gateway-for-restrict-content-pro' ); ?></strong><br>
					<?php 
					printf(
						/* translators: %s: environment name */
						esc_html__( 'CinetPay is selected as your payment gateway but the %s credentials are not configured. Please configure your CinetPay credentials below.', 'cinetpay-payment-gateway-for-restrict-content-pro' ),
						$is_sandbox ? __( 'sandbox', 'cinetpay-payment-gateway-for-restrict-content-pro' ) : __( 'live', 'cinetpay-payment-gateway-for-restrict-content-pro' )
					);
					?>
				</p>
			</div>
			<?php
		}
	}
}

new Register_Gateway(); 