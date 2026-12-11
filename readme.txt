=== Payahead – Pre-Orders & Deposits for WooCommerce ===
Contributors: codeboiler
Tags: pre-orders, deposits, partial payment, preorder, woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take pre-orders with a release date or "when available", and let customers pay a deposit now and the balance later.

== Description ==

Payahead lets you sell products before they are in stock, and take part of the price up front instead of all of it. It works with the classic and the block cart and checkout, with High-Performance Order Storage, and with any payment method your store already uses.

**Pre-orders**

* Turn pre-orders on for a product or for one variation
* A release date, or "when available" when you do not know the date yet
* Your own button text ("Pre-order now", "Reserve yours") and message ("Available on {date}")
* The customer pays when they order
* On the release date the product goes on normal sale by itself, and every waiting order moves on
* A "Pre-ordered" order status, so pre-orders stay out of your shipping queue until release
* A Pre-orders screen under WooCommerce: what is on pre-order, how many orders and units wait for each product, and a "Release now" button
* Emails: pre-order confirmed (customer), new pre-order (store), pre-order available (customer)
* Pre-orders are bought on their own, not in the same cart as items that ship now (you can turn this off)

**Deposits**

* A percentage or a fixed amount per item
* Set it for the whole store, a product category or one product; the most specific one wins
* The customer chooses deposit or full payment on the product page, or you always take a deposit
* The cart and checkout show what is paid now and the balance due later
* A "Deposit paid" order status for orders with a balance left
* The order screen shows the balance, what is paid and what is left
* "Request the balance" creates a payment for the rest and emails the customer a link to pay it with any payment method
* When the balance is paid the order moves to Processing, and you and the customer are both emailed
* Emails: deposit received, payment due, payment received (customer and store)

All emails use WooCommerce's email system: turn them on or off, change the subject and text, or copy a template to your theme under WooCommerce → Settings → Emails.

**Payahead Pro**

Payahead is complete on its own. [Payahead Pro](https://codeboiler.io/wordpress/payahead/) is a separate plugin for stores that need more: charge for a pre-order only on release, a due date and reminder emails for balances, payment plans in instalments, and a "Pay balance" button in My Account.

== Installation ==

1. Install and activate WooCommerce.
2. Install Payahead from Plugins → Add New, or upload the zip, and activate it.
3. Store-wide settings are under WooCommerce → Settings → Products → Pre-orders & deposits.
4. For one product, open it and use the "Pre-order & deposit" tab in the Product data box. For a variation, use the fields in that variation's settings.
5. Deposits for a category are on the category's edit screen.

== Frequently Asked Questions ==

= Which payment methods work? =

Any payment method your store offers at checkout. The deposit is paid at checkout as usual. The balance is paid on WooCommerce's own "Pay for order" page, so the customer can use any enabled method there too.

= How is the balance collected? =

Open the order and click "Request the balance". Payahead creates a small payment order for what is left, linked to the original order, and emails the customer a link to pay it. When it is paid, the original order shows the balance as paid and moves to Processing. Payahead Pro can do this by itself on a due date or when a pre-order is released.

= Does a balance payment change stock or create a second shipment? =

No. Stock is reduced once, when the original order is placed. The payment order is only a record of the money; it is marked Completed as soon as it is paid and never appears as something to ship. WooCommerce's "new order" and "order complete" emails are not sent for it.

= What happens on the release date? =

The product goes back on normal sale (its stock settings apply again), and every order waiting only for it moves on: to Processing when it is fully paid, or to "Deposit paid" when a balance is left. The customer gets the "pre-order available" email. The release runs through WooCommerce's scheduled actions, and an hourly check catches anything a busy site missed.

= Can a customer buy a pre-order and an in-stock item together? =

Not by default: an order then waits for the pre-order before anything ships. You can allow mixed carts under WooCommerce → Settings → Products → Pre-orders & deposits.

= Does it work with the block checkout? =

Yes. The cart and checkout blocks show the payment choice on each line and a "Balance due later" row in the totals. It has been tested with the classic shortcode cart and checkout as well.

= Is tax handled on the balance? =

The deposit is part of the line price, so tax is worked out on it at checkout as usual. The balance payment carries the rest of the line, with tax worked out the same way.

= What does Payahead store, and what happens when I delete it? =

Settings are WordPress options; product, variation and category settings are stored as their meta; order details are order and order item meta. Nothing is sent anywhere. Deleting the plugin keeps everything unless you tick "Remove data on delete" in the settings first. Orders always keep their records.

== Screenshots ==

1. The product page: release date message and the choice between a deposit and full payment.
2. The block checkout: amount due now, and the balance due later.
3. The order screen: pre-order lines, the deposit, payments received and "Request the balance".
4. WooCommerce → Pre-orders: what is on pre-order and what waits for each product.
5. The "Pre-order & deposit" tab in a product's Product data box.

== Changelog ==

= 0.1.0 =
* First release: pre-orders with a release date or "when available", deposits by store, category or product, balance payment requests, two order statuses, seven emails, classic and block checkout, HPOS.

== Upgrade Notice ==

= 0.1.0 =
First release.
