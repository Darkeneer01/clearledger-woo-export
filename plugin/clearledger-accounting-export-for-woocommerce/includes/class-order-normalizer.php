<?php
/**
 * Deterministic WooCommerce HPOS order and refund row normalizer for accounting CSV exports.
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts WooCommerce orders and refunds into accountant-ready flat rows.
 */
class CLAEW_Order_Normalizer {

	/**
	 * Ordered list of CSV column headers.
	 *
	 * @return array<int, string>
	 */
	public static function get_csv_headers() {
		return array(
			'order_id',
			'order_number',
			'record_type',
			'parent_order_id',
			'date_utc',
			'status',
			'currency',
			'billing_country',
			'supply_country',
			'eu_member',
			'customer_type',
			'vat_id',
			'vat_exempt',
			'customer_company',
			'net_subtotal',
			'discount_net',
			'shipping_net',
			'tax_rates_pct',
			'tax_total',
			'gross_total',
			'payment_method',
			'transaction_id',
		);
	}

	/**
	 * Normalize a standard WC_Order into an accounting CSV row.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return array<int, string>
	 */
	public static function normalize_order( $order ) {
		$vat_id          = CLAEW_EU_Countries::extract_vat_id( $order );
		$customer_type   = CLAEW_EU_Countries::classify_customer_type( $order, $vat_id );
		$vat_exempt      = CLAEW_EU_Countries::is_order_vat_exempt( $order ) ? 'Yes' : 'No';
		$billing_country = strtoupper( trim( (string) $order->get_billing_country() ) );
		$supply_country  = CLAEW_EU_Countries::get_supply_country( $order );
		$eu_member       = CLAEW_EU_Countries::is_eu_country( $supply_country ) ? 'Yes' : 'No';

		$gross_total  = (float) $order->get_total();
		$tax_total    = (float) $order->get_total_tax();
		$shipping_net = (float) $order->get_shipping_total();
		$discount_net = (float) $order->get_discount_total();
		$net_subtotal = $gross_total - $tax_total - $shipping_net;

		$date_created = $order->get_date_created();
		$date_utc     = $date_created ? gmdate( 'Y-m-d H:i:s', $date_created->getTimestamp() ) : '';

		return array(
			(string) $order->get_id(),
			self::escape_csv_text( (string) $order->get_order_number() ),
			'order',
			'',
			$date_utc,
			self::escape_csv_text( (string) $order->get_status() ),
			self::escape_csv_text( (string) $order->get_currency() ),
			self::escape_csv_text( $billing_country ),
			self::escape_csv_text( $supply_country ),
			$eu_member,
			$customer_type,
			self::escape_csv_text( $vat_id ),
			$vat_exempt,
			self::escape_csv_text( (string) $order->get_billing_company() ),
			self::format_amount( $net_subtotal ),
			self::format_amount( $discount_net ),
			self::format_amount( $shipping_net ),
			self::escape_csv_text( self::extract_tax_rates_string( $order ) ),
			self::format_amount( $tax_total ),
			self::format_amount( $gross_total ),
			self::escape_csv_text( (string) $order->get_payment_method() ),
			self::escape_csv_text( (string) $order->get_transaction_id() ),
		);
	}

	/**
	 * Normalize a WC_Order_Refund into a negative accounting CSV row.
	 *
	 * @param WC_Order_Refund $refund       WooCommerce refund object.
	 * @param WC_Order|null   $parent_order Parent order for country/VAT context.
	 * @return array<int, string>
	 */
	public static function normalize_refund( $refund, $parent_order = null ) {
		$vat_id          = $parent_order ? CLAEW_EU_Countries::extract_vat_id( $parent_order ) : '';
		$customer_type   = $parent_order ? CLAEW_EU_Countries::classify_customer_type( $parent_order, $vat_id ) : 'B2C';
		$vat_exempt      = ( $parent_order && CLAEW_EU_Countries::is_order_vat_exempt( $parent_order ) ) ? 'Yes' : 'No';
		$billing_country = $parent_order ? strtoupper( trim( (string) $parent_order->get_billing_country() ) ) : '';
		$supply_country  = $parent_order ? CLAEW_EU_Countries::get_supply_country( $parent_order ) : '';
		$eu_member       = CLAEW_EU_Countries::is_eu_country( $supply_country ) ? 'Yes' : 'No';
		$company         = $parent_order ? (string) $parent_order->get_billing_company() : '';
		$payment_method  = $parent_order ? (string) $parent_order->get_payment_method() : '';
		$parent_number   = $parent_order ? (string) $parent_order->get_order_number() : (string) $refund->get_parent_id();

		// WC_Order_Refund stores totals as negative floats; enforce negative sign defensively.
		$gross_total  = -1 * abs( (float) $refund->get_total() );
		$tax_total    = -1 * abs( (float) $refund->get_total_tax() );
		$shipping_net = -1 * abs( (float) $refund->get_shipping_total() );
		$net_subtotal = $gross_total - $tax_total - $shipping_net;

		$date_created = $refund->get_date_created();
		$date_utc     = $date_created ? gmdate( 'Y-m-d H:i:s', $date_created->getTimestamp() ) : '';

		return array(
			(string) $refund->get_id(),
			self::escape_csv_text( $parent_number . '-R' . $refund->get_id() ),
			'refund',
			(string) $refund->get_parent_id(),
			$date_utc,
			'refunded',
			self::escape_csv_text( (string) $refund->get_currency() ),
			self::escape_csv_text( $billing_country ),
			self::escape_csv_text( $supply_country ),
			$eu_member,
			$customer_type,
			self::escape_csv_text( $vat_id ),
			$vat_exempt,
			self::escape_csv_text( $company ),
			self::format_amount( $net_subtotal ),
			self::format_amount( 0.0 ),
			self::format_amount( $shipping_net ),
			self::escape_csv_text( self::extract_tax_rates_string( $refund ) ),
			self::format_amount( $tax_total ),
			self::format_amount( $gross_total ),
			self::escape_csv_text( $payment_method ),
			'',
		);
	}

	/**
	 * Extract unique tax rate percentages applied to an order or refund (e.g. "21.00%" or "10.00%; 21.00%").
	 *
	 * @param WC_Abstract_Order $order Order or refund object.
	 * @return string
	 */
	public static function extract_tax_rates_string( $order ) {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return '0.00%';
		}

		$rates = array();
		foreach ( $order->get_items( 'tax' ) as $tax_item ) {
			if ( method_exists( $tax_item, 'get_rate_percent' ) ) {
				$pct = (float) $tax_item->get_rate_percent();
				$rates[] = number_format( $pct, 2, '.', '' ) . '%';
			}
		}

		$rates = array_values( array_unique( $rates ) );
		sort( $rates );

		return ! empty( $rates ) ? implode( '; ', $rates ) : '0.00%';
	}

	/**
	 * Format a numeric monetary value cleanly to 2 decimal places (dot separator, no thousands commas).
	 *
	 * @param float $amount Monetary amount.
	 * @return string
	 */
	public static function format_amount( $amount ) {
		// Prevent "-0.00" output for tiny floating-point residuals.
		$rounded = round( (float) $amount, 2 );
		if ( abs( $rounded ) < 0.005 ) {
			$rounded = 0.0;
		}
		return number_format( $rounded, 2, '.', '' );
	}

	/**
	 * Neutralize CSV formula injection (DDE/Excel) on free-text fields.
	 *
	 * Prefixes dangerous leading characters (=, +, -, @, tab, CR) with a single quote.
	 *
	 * @param string $value Raw cell text.
	 * @return string Safe CSV cell text.
	 */
	public static function escape_csv_text( $value ) {
		$value = (string) $value;
		$value = str_replace( array( "\r\n", "\r", "\n" ), ' ', $value );

		if ( '' !== $value && preg_match( '/^[\=\+\-\@\t\r]/', $value ) ) {
			return "'" . $value;
		}

		return $value;
	}
}
