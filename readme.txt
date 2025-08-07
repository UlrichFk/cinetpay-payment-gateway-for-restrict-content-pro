=== CinetPay Payment Gateway For Restrict Content Pro ===
Contributors: cinetpay
Tags: payment gateway, restrict content pro, cinetpay, content restriction, membership, mobile money, credit card
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

CinetPay payment gateway integration for Restrict Content Pro.

== Description ==

**CinetPay Payment Gateway For Restrict Content Pro** is a WordPress plugin that integrates the CinetPay payment gateway with Restrict Content Pro, allowing your users to make payments via CinetPay when subscribing to your restricted content.

### Features:
* Seamless integration with Restrict Content Pro
* Secure payment processing with CinetPay
* Support for Mobile Money and Credit Card payments
* Easy setup and configuration
* Comprehensive logging system
* Sandbox and Live environment support
* Multi-language support (French and English)

### Supported Payment Methods:
* Mobile Money (Orange Money, MTN Mobile Money, Moov Money, etc.)
* Credit Cards (Visa, Mastercard, etc.)
* Bank Transfers

### Supported Currencies:
* XOF (West African CFA Franc)
* XAF (Central African CFA Franc)
* CDF (Congolese Franc)
* GNF (Guinean Franc)
* EUR (Euro)
* USD (US Dollar)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/cinetpay-payment-gateway-for-restrict-content-pro` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Navigate to Restrict Content Pro settings to configure the CinetPay payment gateway.
4. Add [cinetpay_payment_rcp] shortcode on your Thank You page.

== Configuration ==

### Getting Your CinetPay Credentials:

1. Create an account at [CinetPay](https://cinetpay.com)
2. Log in to your CinetPay merchant dashboard
3. Navigate to "Intégrations" section
4. Copy your Site ID, API Key, and Secret Key

### Plugin Configuration:

1. Go to **Restrict Content Pro > Settings > Payments**
2. Select **CinetPay** as your payment gateway
3. Configure the following settings:

#### Live Environment:
* **Live Site ID**: Your CinetPay live Site ID
* **Live API Key**: Your CinetPay live API Key
* **Live Secret Key**: Your CinetPay live Secret Key

#### Sandbox Environment:
* **Sandbox Site ID**: Your CinetPay sandbox Site ID
* **Sandbox API Key**: Your CinetPay sandbox API Key
* **Sandbox Secret Key**: Your CinetPay sandbox Secret Key

#### General Settings:
* **Payment Channels**: Choose between ALL, MOBILE_MONEY, or CREDIT_CARD
* **Language**: Select French (fr) or English (en) for the payment interface

== Usage ==

### Shortcode:
Add the following shortcode to your Thank You page:
```
[cinetpay_payment_rcp]
```

### Payment Flow:
1. User selects a membership level
2. User fills out the registration form
3. User is redirected to the payment page with the CinetPay button
4. User clicks the payment button and is redirected to CinetPay
5. User completes payment on CinetPay's secure platform
6. User is redirected back to your site
7. Payment is processed and membership is activated

== Frequently Asked Questions ==

= Does this plugin require an API key? =
Yes, you need CinetPay credentials (Site ID, API Key, and Secret Key) to process payments. You can obtain them from your CinetPay merchant account.

= Is this plugin compatible with the latest version of WordPress? =
Yes, the plugin is tested with the latest version of WordPress.

= What version of PHP is required? =
This plugin requires PHP 7.2 or higher.

= Does CinetPay support recurring payments? =
CinetPay primarily supports one-time payments. For recurring subscriptions, you may need to implement manual renewal processes.

= What currencies are supported? =
CinetPay supports multiple currencies including XOF, XAF, CDF, GNF, EUR, and USD.

= Is the plugin secure? =
Yes, the plugin implements proper security measures including HMAC signature verification, nonce validation, and secure API communication.

== External Services ==

This plugin integrates with the "CinetPay API" to process payments securely. This is needed to handle transactions when users make purchases via the plugin.

It sends the following data:
- User's billing information and payment details are sent when the user initiates a purchase.
- The data is sent to the CinetPay API when a transaction is processed to ensure payment completion.

This service is provided by "CinetPay":
- [Terms of Use](https://cinetpay.com/terms)
- [Privacy Policy](https://cinetpay.com/privacy)

== Changelog ==

= 1.0.0 =
* Initial release of CinetPay Payment Gateway For Restrict Content Pro.
* Support for Mobile Money and Credit Card payments.
* Comprehensive logging system.
* Sandbox and Live environment support.
* Multi-language support.

== Upgrade Notice ==

= 1.0.0 =
* Initial release, no upgrade required.

== License ==

This plugin is licensed under the GPLv2 or later. See [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html) for details. 