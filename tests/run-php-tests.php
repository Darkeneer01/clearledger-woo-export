<?php
/**
 * Zero-dependency deterministic unit tests for ClearLedger core classes.
 * Run via: php tests/run-php-tests.php (also runs in GitHub Actions across PHP 7.4/8.1/8.3).
 */

define( 'ABSPATH', __DIR__ . '/' );

function apply_filters( $tag, $value ) {
	return $value;
}

function get_option( $key, $default = false ) {
	if ( 'woocommerce_default_country' === $key ) {
		return 'CZ';
	}
	return $default;
}

function get_woocommerce_currency() {
	return 'EUR';
}

class MockDate {
	private $ts;
	public function __construct( $ts ) { $this->ts = $ts; }
	public function getTimestamp() { return $this->ts; }
}

class MockTaxItem {
	private $rate;
	public function __construct( $rate ) { $this->rate = $rate; }
	public function get_rate_percent() { return $this->rate; }
}

class WC_Abstract_Order {}

class WC_Order_Refund extends WC_Abstract_Order {
	private $data;
	public function __construct( array $data ) { $this->data = $data; }
	public function get_id() { return $this->data['id']; }
	public function get_parent_id() { return $this->data['parent_id']; }
	public function get_total() { return $this->data['total']; }
	public function get_total_tax() { return $this->data['tax']; }
	public function get_shipping_total() { return $this->data['shipping'] ?? 0.0; }
	public function get_currency() { return $this->data['currency'] ?? 'EUR'; }
	public function get_date_created() { return new MockDate( $this->data['ts'] ?? 1735689600 ); }
	public function get_items( $type = '' ) { return $this->data['tax_items'] ?? array(); }
}

class WC_Order extends WC_Abstract_Order {
	private $data;
	public function __construct( array $data ) { $this->data = $data; }
	public function get_id() { return $this->data['id']; }
	public function get_order_number() { return $this->data['number'] ?? (string) $this->data['id']; }
	public function get_status() { return $this->data['status'] ?? 'completed'; }
	public function get_currency() { return $this->data['currency'] ?? 'EUR'; }
	public function get_billing_country() { return $this->data['billing_country'] ?? 'DE'; }
	public function get_shipping_country() { return $this->data['shipping_country'] ?? ''; }
	public function get_billing_company() { return $this->data['company'] ?? ''; }
	public function get_total() { return $this->data['total']; }
	public function get_total_tax() { return $this->data['tax']; }
	public function get_shipping_total() { return $this->data['shipping'] ?? 0.0; }
	public function get_discount_total() { return $this->data['discount'] ?? 0.0; }
	public function get_payment_method() { return $this->data['payment_method'] ?? 'stripe'; }
	public function get_transaction_id() { return $this->data['tx_id'] ?? 'ch_123'; }
	public function get_date_created() { return new MockDate( $this->data['ts'] ?? 1735689600 ); }
	public function get_items( $type = '' ) { return $this->data['tax_items'] ?? array(); }
	public function get_refunds() { return $this->data['refunds'] ?? array(); }
	public function get_meta( $key, $single = true ) { return $this->data['meta'][ $key ] ?? ''; }
}

$GLOBALS['claew_mock_orders'] = array();

function wc_get_orders( $args ) {
	$page = isset( $args['paged'] ) ? (int) $args['paged'] : 1;
	return (object) array(
		'orders'        => ( 1 === $page ) ? $GLOBALS['claew_mock_orders'] : array(),
		'max_num_pages' => 1,
	);
}

$plugin_dir = dirname( __DIR__ ) . '/plugin/clearledger-accounting-export-for-woocommerce';
require_once $plugin_dir . '/includes/class-eu-countries.php';
require_once $plugin_dir . '/includes/class-order-normalizer.php';
require_once $plugin_dir . '/includes/class-oss-calculator.php';

$passed = 0;
function assert_eq( $actual, $expected, $label ) {
	global $passed;
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL [$label]: expected " . var_export( $expected, true ) . ", got " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
	++$passed;
}

// 1. EU-27 checks
assert_eq( count( CLAEW_EU_Countries::get_eu_countries() ), 27, 'EU-27 count' );
assert_eq( CLAEW_EU_Countries::is_eu_country( 'DE' ), true, 'Germany is EU' );
assert_eq( CLAEW_EU_Countries::is_eu_country( 'GB' ), false, 'UK is not EU' );
assert_eq( CLAEW_EU_Countries::is_eu_country( 'US' ), false, 'US is not EU' );

// 2. CSV Formula Injection guard
assert_eq( CLAEW_Order_Normalizer::escape_csv_text( '=SUM(A1:A2)' ), "'=SUM(A1:A2)", 'Escapes leading =' );
assert_eq( CLAEW_Order_Normalizer::escape_csv_text( '+cmd|calc' ), "'+cmd|calc", 'Escapes leading +' );
assert_eq( CLAEW_Order_Normalizer::escape_csv_text( '@evil' ), "'@evil", 'Escapes leading @' );
assert_eq( CLAEW_Order_Normalizer::escape_csv_text( 'Acme GmbH' ), 'Acme GmbH', 'Keeps normal text' );

// 3. Order & Refund normalization
$de_b2c = new WC_Order(
	array(
		'id'               => 101,
		'billing_country'  => 'DE',
		'shipping_country' => 'DE',
		'total'            => 119.00,
		'tax'              => 19.00,
		'shipping'         => 10.00,
		'tax_items'        => array( new MockTaxItem( 19 ) ),
		'refunds'          => array(
			new WC_Order_Refund(
				array(
					'id'        => 201,
					'parent_id' => 101,
					'total'     => -23.80,
					'tax'       => -3.80,
					'tax_items' => array( new MockTaxItem( 19 ) ),
				)
			),
		),
	)
);

$row = CLAEW_Order_Normalizer::normalize_order( $de_b2c );
assert_eq( count( $row ), count( CLAEW_Order_Normalizer::get_csv_headers() ), 'Order row column count matches headers' );
assert_eq( $row[10], 'B2C', 'DE order classified B2C' );
assert_eq( $row[14], '90.00', 'Net subtotal excludes shipping and tax (119 - 19 - 10 = 90)' );
assert_eq( $row[17], '19.00%', 'Tax rate string' );

$refund_row = CLAEW_Order_Normalizer::normalize_refund( $de_b2c->get_refunds()[0], $de_b2c );
assert_eq( $refund_row[2], 'refund', 'Refund record type' );
assert_eq( $refund_row[18], '-3.80', 'Negative refund tax' );
assert_eq( $refund_row[19], '-23.80', 'Negative refund gross' );

// 4. EU OSS Calculator (Store base = CZ)
$cz_domestic = new WC_Order(
	array(
		'id'              => 102,
		'billing_country' => 'CZ',
		'total'           => 1210.00,
		'tax'             => 210.00,
	)
);

$fr_b2b = new WC_Order(
	array(
		'id'              => 103,
		'billing_country' => 'FR',
		'total'           => 5000.00,
		'tax'             => 0.00,
		'meta'            => array(
			'_billing_eu_vat_number' => 'FR12345678901',
			'is_vat_exempt'          => 'yes',
		),
	)
);

$us_non_eu = new WC_Order(
	array(
		'id'              => 104,
		'billing_country' => 'US',
		'total'           => 300.00,
		'tax'             => 0.00,
	)
);

$GLOBALS['claew_mock_orders'] = array( $de_b2c, $cz_domestic, $fr_b2b, $us_non_eu );
$summary                      = CLAEW_OSS_Calculator::calculate_period_summary( '2026-01-01', '2026-12-31' );

// DE B2C net = (119 - 19) - (23.80 - 3.80) = 100 - 20 = 80.00 EUR
assert_eq( $summary['cross_border_eu_b2c_net'], 80.0, 'Cross-border EU B2C net excludes CZ domestic, FR B2B, US, and subtracts refund' );
assert_eq( $summary['domestic_eu_net'], 1000.0, 'Domestic CZ net' );
assert_eq( $summary['eu_b2b_net'], 5000.0, 'FR B2B net' );
assert_eq( $summary['non_eu_net'], 300.0, 'US non-EU net' );
assert_eq( $summary['threshold_status'], 'safe', 'Threshold status safe' );
assert_eq( CLAEW_OSS_Calculator::determine_threshold_status( 8500.0 ), 'approaching', 'Threshold approaching at 85%' );
assert_eq( CLAEW_OSS_Calculator::determine_threshold_status( 10000.0 ), 'exceeded', 'Threshold exceeded at 10000' );

echo "ALL {$passed} PHP UNIT TESTS PASSED.\n";
