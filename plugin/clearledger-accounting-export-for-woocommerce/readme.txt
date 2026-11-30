=== ClearLedger – Accounting & EU OSS Export for WooCommerce ===
Contributors: clearledger
Tags: woocommerce, accounting, csv export, eu oss, hpos
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Read-only, HPOS-native WooCommerce accounting CSV exporter with separate refund rows, VAT ID detection, and EU OSS €10,000 threshold tracking.

== Description ==

**ClearLedger** is a lightweight, 100% read-only reporting and export utility built specifically for WooCommerce store owners and bookkeepers.

Standard WooCommerce reports often require hours of manual spreadsheet cleanup every month or quarter — especially when reconciling refunds, net vs. tax breakdowns, B2B VAT numbers, and EU One Stop Shop (OSS) cross-border sales. ClearLedger exports clean, normalized accounting CSVs directly from WooCommerce **High-Performance Order Storage (HPOS)** without ever touching your checkout or modifying order data.

= Key Features (Free) =

* **100% Read-Only & HPOS-Native:** Queries orders in memory-safe batches of 200 using official WooCommerce APIs. Never alters checkout, pricing, or order tables.
* **Clean Accountant CSV Exporter (22 Normalized Columns):** Exports Order ID, Order Number, Record Type (`order` or `refund`), UTC Date, Status, Currency, Billing & Supply Country, EU Member flag, Customer Type (`B2B` / `B2C`), VAT ID, VAT Exempt flag, Company, Net Subtotal, Discount Net, Shipping Net, Tax Rate(s) %, Tax Total, Gross Total, Payment Method, and Transaction ID.
* **Separate Negative Refund Rows:** Keeps credit notes and partial refunds on dedicated negative accounting rows tied to their parent order ID — exactly how bookkeepers expect them.
* **European Excel Ready:** Optional UTF-8 BOM (prevents broken accented characters) and selectable comma (`,`) or semicolon (`;`) delimiter.
* **CSV Formula-Injection Protection:** Automatically neutralizes dangerous leading formula characters (`=`, `+`, `-`, `@`) on customer text fields.
* **Automatic VAT ID Detection:** Reads VAT numbers stored by popular WooCommerce EU VAT plugins (including WPFactory, YITH, Aelia, and standard `_billing_eu_vat_number` / `_vat_number` meta keys).
* **EU OSS €10,000 Threshold Tracker:** Calculates year-to-date cross-border EU-27 B2C net sales (automatically excluding your store's domestic country and B2B reverse-charge orders, net of refunds).
* **EU-27 Country Tax Breakdown & CSV Export:** Filter any quarter or date range to inspect per-country order counts, refunds, B2C net, B2B net, VAT collected, and gross totals — and export the country summary to CSV in one click.

= Privacy & Zero External Bloat =

ClearLedger runs 100% locally on your WordPress server. It makes zero external API calls, loads zero third-party scripts, and never transmits your store or customer data anywhere.

= Planned Pro Features (Optional Early Access) =

The free plugin remains free for on-demand CSV exports and EU OSS threshold tracking. Upcoming optional Pro add-ons include:

* Official quarterly EU OSS & B2B EC Sales List exports with ECB EUR conversion
* 1-click accounting presets (Xero, QuickBooks Online, DATEV)
* Scheduled monthly/quarterly auto-email to your accountant
* Custom column mapping and saved export profiles

== Installation ==

1. Upload the `clearledger-accounting-export-for-woocommerce` folder to the `/wp-content/plugins/` directory, or install directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress (requires WooCommerce 8.0+).
3. Go to **WooCommerce → ClearLedger Export** to export accounting CSVs or view your EU OSS €10,000 tracker.

== Frequently Asked Questions ==

= Does ClearLedger modify my orders, taxes, or checkout page? =

No. ClearLedger is strictly read-only. It never injects checkout fields, alters tax calculations, or writes to WooCommerce order tables.

= Is it compatible with WooCommerce HPOS and Cart/Checkout Blocks? =

Yes. ClearLedger declares native compatibility with both High-Performance Order Storage (`custom_order_tables`) and Cart/Checkout Blocks, and uses `wc_get_orders()` in paginated batches of 200 orders.

= How does ClearLedger distinguish B2B from B2C orders for EU OSS? =

An order is classified as `B2B` if it contains a customer VAT ID (auto-detected from common WooCommerce EU VAT plugin meta keys, extensible via the `claew_vat_meta_keys` filter) or has WooCommerce's `is_vat_exempt` meta flag set. All other orders are classified as `B2C`.

= Does this plugin provide legal or tax advice? =

No. ClearLedger is a technical reporting tool that aggregates data stored in your WooCommerce database. Always verify tax declarations and OSS filings with your accountant.

== Screenshots ==

1. Accountant CSV Exporter with quick date presets, refund row toggle, and European Excel semicolon/BOM options.
2. EU OSS €10,000 cross-border B2C threshold tracker and per-country EU-27 tax breakdown table.

== Changelog ==

= 1.0.0 =
* Initial release.
* HPOS-native streaming Accountant CSV Exporter with 22 normalized columns and separate negative refund rows.
* EU OSS €10,000 cross-border B2C threshold tracker and EU-27 per-country tax breakdown with CSV export.
* Automatic VAT ID meta detection and CSV formula-injection protection.

== Upgrade Notice ==

= 1.0.0 =
Initial release of ClearLedger – Accounting & EU OSS Export for WooCommerce.
