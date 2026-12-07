=== Unzer Payments ===
Contributors: Unzer
Tags: payments, woocommerce
Requires at least: 5.9
Requires PHP: 7.4
Tested up to: 7.1
Stable tag: 2.2.3
License: Apache-2.0
License URI: http://www.apache.org/licenses/LICENSE-2.0
Author URI: https://unzer.com
Attributions: unzer

Use Unzer plugin for WooCommerce to provide an easy-to-install and use payment gateway integration for your payments

## Description ##

* Version 2.0.0 was a breaking change - remember to test and create backup before updating your LIVE environment.
* Easily accept digital payments in your online store with Unzer Plugins.
* Unzer Payments is a 3rd party payment gateway plugin, https://docs.unzer.com/plugins/woocommerce and https://unzer.com/
* Unzer Payments can use external JavaScripts for certain payment methods, Apple Pay https://applepay.cdn-apple.com/jsapi/v1/apple-pay-sdk.js, Google Pay https://pay.google.com/gp/p/js/pay.js, Unzer paylater payment methods https://h.online-metrix.net/fp/tags.js.
* Unzer UI components and Unzer UI Components CSS use external files to style the UI components and prevent flickering of objects. For more information about the files, please go to https://docs.unzer.com/online-payments/ui-component-v2/#content-security-policy-csp


## Features ##

* Customer-friendly dashboard with up-to-date payment details, real-time billing and refunds made easy (Unzer Insights)
* Payment processing via the Unzer Payment API
* 3D-Secure authentication
* PCI-DSS Level 1 certified
* Seamless integration into the WooCommerce

## Available payment methods ##

* Apple Pay
* Bancontact
* Cards and Click to Pay
* EPS
* Google Pay
* iDEAL
* Klarna
* PayPal
* Przelewy24
* TWINT
* Unzer Direct Bank Transfer
* Unzer Direct Debit (SEPA)
* Unzer Direct Debit Secured
* Unzer Installment
* Unzer Invoice
* Unzer Prepayment
* WeChat Pay
* Wero

## Support ##

Personal support via e-mail to support@unzer.com or +49 (6221) 43101-00

## About Unzer ##

Unzer is one of the leading payment companies in Europe. Over 70,000 retailers trust in the end-to-end solutions for more growth * online, mobile or at the point of sale. Whether international payment processing, risk management or analysis of customer behavior: merchants can put together the data-driven services in a modular way. This means that merchants only need one partner to make their payment future-proof, flexible and innovative.

## Changelog ##

# 2.2.3 #
* Fix in webhook validation
* SEPA Direct Debit: show mandate and consent text when paying with a stored SEPA type

# 2.2.2 #
* Critical security fix for Google Pay Express Checkout
* Express buttons on classic cart themes such as Flatsome
* Basket amount and currency for Paylater Invoice and Direct Debit in the classic checkout

# 2.2.1 #
* Improved loading of UI Components for faster checkout experience for the customers
* Wero country restrictions has been lifted to support all countries with Wero

# 2.2.0 #
* New: Added Express Checkout for PayPal, Google Pay, and Apple Pay
* Fix: Automatic capture now triggers correctly when order status changes to the configured capture status

# 2.1.4 #
* Direct Bank Transfer order status now correctly derived from combined payment + transaction state, with webhook handling for delayed settlements
* Fixed UPL 2FA payments bypassing the redirect URL — users are now routed through the 2FA flow before landing on the order success page
* Verified compatibility with WordPress 7.x

# 2.1.3 #
* Fixed order button incorrectly displayed alongside Apple Pay and Google Pay
* Fixed “Blocks not supported” message appearing in the designer
* Improvement: Fixed error when enabling a payment method from the payment overview
* Improvement: Added support for capturing payment when order status is changed to shipped

# 2.1.2 #
* Removed country restrictions for Direct Bank Transfer
* Bufix: Provide default values to prevent undefined index Notices

# 2.1.1 #
* Updated iDEAL Payment naming and logo

# 2.1.0 #
### This is a major release - remember to test and create backup before updating your LIVE environment.
* New: Block code is now fully supported
* New: One key pair logic implemented
* New: Payment method list for new installs, has new design
* New: Wero is set to direct charge for better support from external payment systems
* Fix: Customer saved payment methods can be deleted
* Fix: Apple Pay is now supported in non-Safari browsers
* Fix: Apple Pay did not always return to order page
* Fix: Typos, UI improvements etc.

# 2.0.1 #
* Bugfix dependency Germanized plugin

# 2.0.0 #
* Version 2.0.0 is a breaking change - remember to test and create backup before updating your LIVE environment.
* Migration from Unzer UI Component V1 to Unzer UI Component V2
* EAA Support, https://docs.unzer.com/online-payments/compliance/eaa/
* Deprecated payment methods have been replaced with new ones, removed or renamed. For full list see https://github.com/unzerdev/woocommerce/blob/master/readme.txt for an updated list.

# 1.8.4 #
* Fix correct amount for order pay page

# 1.8.3 #
* Adaption Invoice as commerical customer

# 1.8.2 #
* Compatibility update WP6.8

# 1.8.1 #
* Compatibility update

# 1.8.0 #
* Added Direkt Bank Transfer as new payment method
* Update PHP SDK

# 1.7.8 #
* Added Payment Info in email confirmation for prepayment method

# 1.7.7 #
* Apple Pay Integration update

# 1.7.6 #
* Place Order Button fix

# 1.7.5 #
* Update for wooCommerce requirements

# 1.7.4 #
* Make IBAN form IDs unique
* Update for wooCommerce requirements

# 1.7.3 #
* Workarround for duplicate card fields with slow connections

# 1.7.2 #
* Removal of EPS bank field

# 1.7.1 #
* Added cardholder name to creditcard checkout

# 1.7.0 #
* Added TWINT as a new payment method

# 1.6.2 #
* Removal of giropay in admin panel

# 1.6.1 #
* Fix coupon handling in basket
* Minor updates in code

# 1.6.0 #
* Added compatability for HPOS
* Added Google Pay as a new payment method

# 1.5.1 #
* Bugfix PHP8.1 compatibility
* Added languages de_AT and de_DE_formal

# 1.5.0 #
* Direct Debit Secured as a new payment method
* SEPA mandate is now available for Direct Debit
* Missing Payment ID with redirect payment methods is now fixed

# 1.4.2 #
* Sending metadata for the plugin with shop and plugin version
* Prepayment text is now avaiable in German as well.
* Order status is now fixed: https://github.com/unzerdev/woocommerce/issues/16

# 1.4.1 #
* Adjustments on Recurring Payments ( CC, PayPal, Direct Debit).
* Save Birth date for Unzer paylater invoice and installment.
* Clean and enhance the code of Unzer invoice paylater.

# 1.4.0 #
* Added Unzer Installment payment method
* New order status: `Waiting for payment` for Unzer Prepayment payment method

# 1.3.0 #
* Added Apple Pay payment method
* Added saving multiple key pairs for the Unzer Invoice payment method
* Added LICENSE and NOTICE files for the plugin in GitHub
* Removed the Capture Amount button for Prepayment payment method
* Fixed bug for negative amount in checkout

# 1.2.1 #
* Bugfix tax excluded calculation

# 1.2.0 #
* New payment method PostFinance E-Finance
* New payment method PostFinance Card
* Chargeback transaction display
* Digital products without shipping address
* Order ID Fix
* Update Unzer SDK 3.1.0
* JS Bugfix in Frontend

# 1.1.0 #
* Save card details for subsequent transactions for registered customers
* Save PayPal details for subsequent transactions for registered customers
* The following payment methods are now available in the plugin:
* Alipay
* Bancontact
* Direct Debit
* Prepayment
* Przelewy24
* Wechat Pay

# 1.0.2 #
* Bugfix Logging method / serialization

# 1.0.1 #
* Unzer Invoice (Paylater) payment available
* Bugfixing

# 1.0.0 #
* Release
