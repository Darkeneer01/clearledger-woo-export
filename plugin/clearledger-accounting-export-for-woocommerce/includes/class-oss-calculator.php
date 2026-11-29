<?php
/**
 * EU OSS €10,000 threshold tracker and per-country tax breakdown calculator (HPOS-native).
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates cross-border EU B2C net sales against the €10,000 EU OSS threshold
 * and aggregates per-country EU sales/VAT breakdowns using paginated HPOS queries.
 */
class CLAEW_OSS_Calculator {

	/**
	 * Batch size for paginated wc_get_orders() queries.
	 */
	const BATCH_SIZE = 200;

	/**
	 * Compute EU country breakdown and EU OSS cross-border B2C totals for a date range.
	 *
	 * @param string             $date_from Start date (YYYY-MM-DD).
	 * @param string             $date_to   End date (YYYY-MM-DD).
	 * @param array<int, string> $statuses  Order statuses without 'wc-' prefix.
	 * @return array<string, mixed>
	 */
	public static function calculate_period_summary( $date_from, $date_to, $statuses = array( 'completed', 'processing', 'refunded' ) ) {
		$base_country = CLAEW_EU_Countries::get_store_base_country();
		$currency     = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'EUR';

		$countries                = array();
		$cross_border_eu_b2c_net  = 0.0;
		$cross_border_eu_b2c_vat  = 0.0;
		$domestic_eu_net          = 0.0;
		$eu_b2b_net               = 0.0;
		$non_eu_net               = 0.0;
		$total_orders_processed   = 0;
		$total_refunds_processed  = 0;

		$page = 1;
		do {
			$results = wc_get_orders(
				array(
					'type'         => 'shop_order',
					'status'       => $statuses,
					'date_created' => $date_from . '...' . $date_to,
					'limit'        => self::BATCH_SIZE,
					'paged'        => $page,
					'paginate'     => true,
					'orderby'      => 'date',
					'order'        => 'ASC',
				)
			);

			$orders    = isset( $results->orders ) ? $results->orders : array();
			$max_pages = isset( $results->max_num_pages ) ? (int) $results->max_num_pages : 1;

			foreach ( $orders as $order ) {
				if ( ! $order instanceof WC_Order ) {
					continue;
				}

				++$total_orders_processed;

				$supply_country = CLAEW_EU_Countries::get_supply_country( $order );
				$is_eu          = CLAEW_EU_Countries::is_eu_country( $supply_country );
				$customer_type  = CLAEW_EU_Countries::classify_customer_type( $order );

				$gross = (float) $order->get_total();
				$tax   = (float) $order->get_total_tax();
				$net   = $gross - $tax;

				// Subtract associated refunds to compute net retained revenue for this order.
				$refund_gross_sum = 0.0;
				$refund_tax_sum   = 0.0;
				$refund_count     = 0;
				foreach ( $order->get_refunds() as $refund ) {
					++$refund_count;
					++$total_refunds_processed;
					$refund_gross_sum += abs( (float) $refund->get_total() );
					$refund_tax_sum   += abs( (float) $refund->get_total_tax() );
				}

				$retained_gross = $gross - $refund_gross_sum;
				$retained_tax   = $tax - $refund_tax_sum;
				$retained_net   = $retained_gross - $retained_tax;

				if ( ! $is_eu ) {
					$non_eu_net += $retained_net;
					continue;
				}

				if ( ! isset( $countries[ $supply_country ] ) ) {
					$countries[ $supply_country ] = array(
						'country_code' => $supply_country,
						'country_name' => CLAEW_EU_Countries::get_country_name( $supply_country ),
						'is_domestic'  => ( $supply_country === $base_country ),
						'orders_count' => 0,
						'refunds_count'=> 0,
						'b2c_net'      => 0.0,
						'b2b_net'      => 0.0,
						'vat_total'    => 0.0,
						'gross_total'  => 0.0,
					);
				}

				$countries[ $supply_country ]['orders_count']  += 1;
				$countries[ $supply_country ]['refunds_count'] += $refund_count;
				$countries[ $supply_country ]['vat_total']     += $retained_tax;
				$countries[ $supply_country ]['gross_total']   += $retained_gross;

				if ( 'B2B' === $customer_type ) {
					$countries[ $supply_country ]['b2b_net'] += $retained_net;
					$eu_b2b_net                              += $retained_net;
				} else {
					$countries[ $supply_country ]['b2c_net'] += $retained_net;
					if ( $supply_country === $base_country ) {
						$domestic_eu_net += $retained_net;
					} else {
						$cross_border_eu_b2c_net += $retained_net;
						$cross_border_eu_b2c_vat += $retained_tax;
					}
				}
			}

			++$page;
		} while ( $page <= $max_pages );

		// Sort EU countries by highest gross sales first.
		uasort(
			$countries,
			static function ( $a, $b ) {
				if ( $a['gross_total'] === $b['gross_total'] ) {
					return strcmp( $a['country_code'], $b['country_code'] );
				}
				return ( $a['gross_total'] < $b['gross_total'] ) ? 1 : -1;
			}
		);

		$threshold         = CLAEW_EU_Countries::OSS_THRESHOLD_EUR;
		$threshold_percent = $threshold > 0 ? min( 100.0, max( 0.0, ( $cross_border_eu_b2c_net / $threshold ) * 100.0 ) ) : 0.0;
		$threshold_status  = self::determine_threshold_status( $cross_border_eu_b2c_net, $threshold );

		return array(
			'date_from'                => $date_from,
			'date_to'                  => $date_to,
			'base_country'             => $base_country,
			'currency'                 => $currency,
			'is_eur_currency'          => ( 'EUR' === strtoupper( $currency ) ),
			'threshold_eur'            => $threshold,
			'cross_border_eu_b2c_net'  => round( $cross_border_eu_b2c_net, 2 ),
			'cross_border_eu_b2c_vat'  => round( $cross_border_eu_b2c_vat, 2 ),
			'domestic_eu_net'          => round( $domestic_eu_net, 2 ),
			'eu_b2b_net'               => round( $eu_b2b_net, 2 ),
			'non_eu_net'               => round( $non_eu_net, 2 ),
			'threshold_percent'        => round( $threshold_percent, 1 ),
			'threshold_status'         => $threshold_status,
			'total_orders_processed'   => $total_orders_processed,
			'total_refunds_processed'  => $total_refunds_processed,
			'countries'                => $countries,
		);
	}

	/**
	 * Return status label key for EU OSS threshold progress.
	 *
	 * @param float $amount    Cross-border EU B2C net total.
	 * @param float $threshold Threshold amount (10000.0 EUR).
	 * @return string 'safe', 'approaching', or 'exceeded'.
	 */
	public static function determine_threshold_status( $amount, $threshold = CLAEW_EU_Countries::OSS_THRESHOLD_EUR ) {
		if ( $amount >= $threshold ) {
			return 'exceeded';
		}

		if ( $amount >= ( $threshold * 0.8 ) ) {
			return 'approaching';
		}

		return 'safe';
	}
}
