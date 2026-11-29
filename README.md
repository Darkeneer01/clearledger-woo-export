# ClearLedger – Accounting & EU OSS Export for WooCommerce

100% read-only, HPOS-native WooCommerce accounting CSV exporter and EU OSS €10,000 threshold tracker for store owners and bookkeepers.

## Highlights
- **Read-Only & HPOS-Native:** Streams orders in memory-safe batches of 200 via `wc_get_orders()` without ever modifying checkout, taxes, or order tables.
- **22 Normalized Accounting Columns:** Includes Order/Refund record types, B2B/B2C classification, automatic VAT ID meta detection, tax rates, net/tax/gross breakdowns, and CSV formula-injection protection.
- **EU OSS €10,000 Threshold Tracker:** Tracks YTD cross-border EU-27 B2C net sales (excluding domestic sales, B2B reverse-charge orders, and refunds) plus per-country EU breakdown CSV export.
- **European Excel Ready:** Optional UTF-8 BOM and comma (`,`) or semicolon (`;`) delimiter toggle.

## Repository Layout
- `plugin/clearledger-accounting-export-for-woocommerce/` — Distributable WordPress.org plugin source
- `site/` — Static landing & Pro Early Access waitlist page (GitHub Pages)
- `tests/` — Deterministic PHP unit tests (`run-php-tests.php`) and WordPress.org static compliance audit (`wp_org_audit.py`)
- `.github/workflows/ci.yml` — Automated PHP 7.4 / 8.1 / 8.3 lint & unit test workflow
