# CinetPay Payment Gateway for Restrict Content Pro - Installation Guide

## Prerequisites

Before installing the CinetPay Payment Gateway plugin, ensure you have:

1. **WordPress** version 5.8 or higher
2. **PHP** version 7.2 or higher
3. **Restrict Content Pro** plugin installed and activated
4. **CinetPay merchant account** with API credentials

## Installation Steps

### Step 1: Download and Install the Plugin

#### Method 1: Manual Installation
1. Download the plugin files
2. Extract the ZIP file
3. Upload the `cinetpay-payment-gateway-for-restrict-content-pro` folder to `/wp-content/plugins/`
4. Go to **WordPress Admin > Plugins**
5. Activate the "CinetPay Payment Gateway For Restrict Content Pro" plugin

#### Method 2: WordPress Admin Installation
1. Go to **WordPress Admin > Plugins > Add New**
2. Click **Upload Plugin**
3. Choose the plugin ZIP file
4. Click **Install Now**
5. Click **Activate Plugin**

### Step 2: Configure CinetPay Credentials

1. **Get Your CinetPay Credentials**:
   - Log in to your [CinetPay merchant dashboard](https://cinetpay.com)
   - Navigate to **Intégrations** section
   - Copy your **Site ID**, **API Key**, and **Secret Key**

2. **Configure the Plugin**:
   - Go to **Restrict Content Pro > Settings > Payments**
   - Select **CinetPay** as your payment gateway
   - Fill in your credentials:

#### Live Environment
- **Live Site ID**: Your CinetPay live Site ID
- **Live API Key**: Your CinetPay live API Key
- **Live Secret Key**: Your CinetPay live Secret Key

#### Sandbox Environment (for testing)
- **Sandbox Site ID**: Your CinetPay sandbox Site ID
- **Sandbox API Key**: Your CinetPay sandbox API Key
- **Sandbox Secret Key**: Your CinetPay sandbox Secret Key

#### General Settings
- **Payment Channels**: Choose between ALL, MOBILE_MONEY, or CREDIT_CARD
- **Language**: Select French (fr) or English (en) for the payment interface

### Step 3: Configure Restrict Content Pro

1. **Set up Membership Levels**:
   - Go to **Restrict Content Pro > Membership Levels**
   - Create your membership levels
   - Set pricing and duration

2. **Configure Payment Settings**:
   - Go to **Restrict Content Pro > Settings > Payments**
   - Enable **Sandbox Mode** for testing
   - Set your **Currency** (XOF, XAF, CDF, GNF, EUR, USD)
   - Configure other payment settings as needed

### Step 4: Set up Payment Pages

1. **Create a Thank You Page**:
   - Create a new page in WordPress
   - Add the shortcode: `[cinetpay_payment_rcp]`
   - Set this page as your **Redirect Page** in RCP settings

2. **Test the Integration**:
   - Enable **Sandbox Mode** in RCP settings
   - Create a test membership level
   - Go through the complete payment flow

## Configuration Details

### API Endpoints

The plugin uses the following CinetPay API endpoints:

- **Production**: `https://api-checkout.cinetpay.com/v2`
- **Sandbox**: `https://api-checkout.cinetpay.com/v2`

### Notification URL

The plugin automatically sets up the notification URL as:
```
https://yoursite.com/wp-admin/admin-ajax.php?action=cinetpay_notification
```

### Supported Currencies

- **XOF**: West African CFA Franc
- **XAF**: Central African CFA Franc
- **CDF**: Congolese Franc
- **GNF**: Guinean Franc
- **EUR**: Euro
- **USD**: US Dollar

### Supported Payment Methods

- **Mobile Money**: Orange Money, MTN Mobile Money, Moov Money, Airtel Money, M-Pesa
- **Credit Cards**: Visa, Mastercard, American Express
- **Bank Transfers**: Local bank transfers (varies by country)

## Testing

### Sandbox Testing

1. **Enable Sandbox Mode**:
   - Go to **Restrict Content Pro > Settings > Payments**
   - Check **Sandbox Mode**

2. **Use Test Credentials**:
   - Use your CinetPay sandbox credentials
   - Test with small amounts

3. **Test Payment Flow**:
   - Create a test membership level
   - Go through the complete payment process
   - Verify notifications are received

### Test Cards (Sandbox)

For credit card testing in sandbox mode, you can use:
- **Visa**: 4111111111111111
- **Mastercard**: 5555555555554444
- **Expiry Date**: Any future date
- **CVV**: Any 3-digit number

## Troubleshooting

### Common Issues

1. **Plugin Not Appearing in RCP Settings**:
   - Ensure Restrict Content Pro is activated
   - Check if the plugin files are properly uploaded
   - Verify PHP version compatibility

2. **Payment Link Not Generated**:
   - Verify your CinetPay credentials
   - Check if you're using the correct environment (sandbox/live)
   - Review the error logs in **CinetPay Logs**

3. **Notifications Not Received**:
   - Verify the notification URL is accessible
   - Check server logs for errors
   - Ensure your server can receive POST requests

4. **Payment Status Not Updated**:
   - Check the notification handler
   - Verify database permissions
   - Review the payment logs

### Debug Mode

Enable WordPress debug mode to get detailed error information:

```php
// Add to wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

### Logs

The plugin provides comprehensive logging:
- Go to **Restrict Content Pro > CinetPay Logs**
- Download logs for debugging
- Send logs to CinetPay support when requested

## Security Considerations

1. **API Credentials**:
   - Keep your API credentials secure
   - Never share them publicly
   - Use different credentials for sandbox and live

2. **HMAC Verification**:
   - The plugin verifies HMAC signatures
   - Ensure your secret key is properly configured

3. **IP Whitelisting**:
   - Consider whitelisting CinetPay IP addresses
   - Production: `185.98.128.0/24`

4. **HTTPS**:
   - Always use HTTPS in production
   - Ensure SSL certificates are valid

## Support

### Documentation
- [CinetPay API Documentation](https://docs.cinetpay.com)
- [Restrict Content Pro Documentation](https://docs.restrictcontentpro.com)

### Support Channels
- **CinetPay Support**: support@cinetpay.com
- **Plugin Issues**: Check the logs and error messages
- **WordPress Support**: WordPress.org support forums

### Updates
- Keep the plugin updated to the latest version
- Monitor for security updates
- Test updates in sandbox before applying to live

## Migration from Other Payment Gateways

If you're migrating from another payment gateway:

1. **Backup Your Data**:
   - Export your current membership data
   - Backup your WordPress database

2. **Test in Sandbox**:
   - Set up CinetPay in sandbox mode
   - Test the complete payment flow
   - Verify all functionality works

3. **Gradual Migration**:
   - Consider running both gateways temporarily
   - Migrate users gradually
   - Monitor for issues

4. **Update Documentation**:
   - Update your payment instructions
   - Inform users about the new payment method
   - Update any custom integrations

## Performance Optimization

1. **Caching**:
   - Ensure payment pages are not cached
   - Exclude payment URLs from caching plugins

2. **Database**:
   - Regularly clean old payment logs
   - Optimize database tables

3. **Server**:
   - Ensure adequate server resources
   - Monitor response times

## Compliance

1. **GDPR**:
   - Ensure compliance with data protection regulations
   - Review data handling practices

2. **PCI DSS**:
   - CinetPay handles PCI compliance
   - No card data is stored on your server

3. **Local Regulations**:
   - Comply with local payment regulations
   - Verify CinetPay compliance in your region 