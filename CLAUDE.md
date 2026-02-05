# 91APP Pay Pages for WooCommerce

## Overview

This is a WooCommerce payment gateway plugin that integrates 91APP Pay Pages payment service, providing multiple payment methods for WooCommerce stores.

## Project Structure

```
wpbr-91app-pay-pages/
├── wpbr-91app-pay-pages.php       # Main plugin file
├── composer.json                   # PSR-4 autoload configuration
├── src/
│   ├── Plugin.php                 # Main plugin class (initialization)
│   ├── Api/
│   │   └── Payment91Api.php       # API client for 91APP Payments
│   ├── Gateways/
│   │   ├── GatewayBase.php        # Abstract base class for all gateways
│   │   ├── CreditCard.php         # Credit card gateway
│   │   ├── ApplePay.php           # Apple Pay gateway
│   │   ├── Atm.php                # ATM transfer gateway
│   │   ├── Cvs.php                # CVS code gateway
│   │   ├── Payment91Request.php   # Payment request handler
│   │   └── Payment91Response.php  # Callback/webhook handler
│   └── Settings/
│       └── SettingsTab.php        # Shared settings page
├── includes/
│   └── settings/
│       ├── CreditCardSetting.php  # Credit card gateway settings
│       ├── ApplePaySetting.php    # Apple Pay gateway settings
│       ├── AtmSetting.php         # ATM gateway settings
│       └── CvsSetting.php         # CVS gateway settings
└── languages/
    ├── wpbr-91app-pay-pages.pot   # Translation template
    └── wpbr-91app-pay-pages-zh_TW.po  # Traditional Chinese
```

## Namespace

`WPBrewer\Payment91`

## Payment Gateways

| PayType | Chinese Name | Gateway ID | Class |
|---------|--------------|------------|-------|
| CreditCard | 信用卡 | `payment-91app-credit` | `CreditCard` |
| ApplePay | Apple Pay | `payment-91app-applepay` | `ApplePay` |
| ATM | ATM 轉帳 | `payment-91app-atm` | `Atm` |
| CVS | 超商代碼 | `payment-91app-cvs` | `Cvs` |

## Key Files

- **GatewayBase.php**: Abstract base class for all payment gateways
  - Shared functionality: process_payment, process_refund, is_available
  - Loads shared settings from SettingsTab
  - Abstract method: `get_pay_type()` - returns PayType for 91APP API

- **Payment91Api.php**: Handles API communication with 91APP Payments
  - `create_signature()` - HMAC-SHA256 signature generation
  - `create_transaction()` - Create pay page URL
  - `query_transaction()` - Query transaction result
  - `refund_transaction()` - Process refunds (API endpoint TBD)

- **SettingsTab.php**: Shared settings page
  - Location: WooCommerce > Settings > Payments > 91APP Payments
  - Settings: test_mode, api_key, api_secret, order_status_*, debug

- **Payment91Request.php**: Payment request handler
  - Builds payment payload with specific PayType from gateway
  - Handles refund requests

- **Payment91Response.php**: Webhook handlers (shared by all gateways)
  - Return URL: `woocommerce_api_payment_91app_return`
  - Callback URL: `woocommerce_api_payment_91app_notify`

## API Endpoints

- **Test**: `https://api.developer.payments.91app.com`
- **Production**: `https://api.payments.91app.com`

## Authentication

Headers required:
- `N1-API-KEY`: API Key
- `N1-DATA-SIGNATURE`: HMAC-SHA256 signature (Base64 encoded)

## Transaction Status Codes

| Code | Description |
|------|-------------|
| 1    | Pending     |
| 2    | Failed      |
| 3    | Cancelled   |
| 4+   | Success     |

## Settings Storage

- Shared settings: `woocommerce_payment_91app_settings`
- Individual gateway settings: `woocommerce_{gateway_id}_settings`

## Notes

- Refund API endpoint needs confirmation from 91APP
- ATM and CVS gateways do not support refunds
- Contact: service.payments@91app.com
- Developer Portal: https://developer.91app.com/docs/index.html
