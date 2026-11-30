<?php
/**
 * Streaming HPOS-native CSV exporter for WooCommerce accounting orders and EU OSS summaries.
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles streaming CSV downloads for orders/refunds and EU country tax summaries.
 */
class CLAEW_CSV_Exporter {

	/**
	 * Batch size per paginated WooCommerce query.
	 */
	const BATCH_SIZE = 200;

	/**
	 * Validate and sanitize date string (YYYY-MM-DD), falling back to default.
	 *
	 * @param string $raw_date Raw date input.
	 * @param string $fallback Fallback YYYY-MM-DD date.
	 * @return string
	 */
	public static function sanitize_date( $raw_date, $fallback ) {
		$clean = trim( (string) $raw_date );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $clean ) ) {
			$parts = explode( '-', $clean );
			if ( checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ) {
				return $clean;
			}
		}
		return $fallback;
	}

	/**
	 * Sanitize order status list against allowed WooCommerce statuses.
	 *
	 * @param array<int, string> $raw_statuses Requested statuses.
	 * @return array<int, string>
	 */
	public static function sanitize_statuses( $raw_statuses ) {
		$allowed = array( 'completed', 'processing', 'refunded', 'on-hold', 'pending', 'cancelled', 'failed' );
		$clean   = array();

		foreach ( (array) $raw_statuses as $status ) {
			$key = sanitize_key( str_replace( 'wc-', '', (string) $status ) );
			if ( in_array( $key, $allowed, true ) ) {
				$clean[] = $key;
			}
		}

		$clean = array_values( array_unique( $clean ) );

		return ! empty( $clean ) ? $clean : array( 'completed', 'processing', 'refunded' );
	}

	/**
	 * Sanitize CSV column delimiter (comma or semicolon).
	 *
	 * @param string $raw_delimiter Requested delimiter key ('comma' or 'semicolon').
	 * @return string ',' or ';'.
	 */
	public static function resolve_delimiter( $raw_delimiter ) {
		return ( 'semicolon' === $raw_delimiter ) ? ';' : ',';
	}

	/**
	 * Stream the Accountant Order & Refund CSV download.
	 *
	 * @param array<string, mixed> $args Export parameters.
	 * @return void
	 */
	public static function stream_orders_csv( $args ) {
		$date_from       = self::sanitize_date( isset( $args['date_from'] ) ? $args['date_from'] : '', gmdate( 'Y-m-01' ) );
		$date_to         = self::sanitize_date( isset( $args['date_to'] ) ? $args['date_to'] : '', gmdate( 'Y-m-d' ) );
		$statuses        = self::sanitize_statuses( isset( $args['statuses'] ) ? $args['statuses'] : array() );
		$include_refunds = ! empty( $args['include_refunds'] );
		$include_bom     = ! empty( $args['include_bom'] );
		$delimiter       = self::resolve_delimiter( isset( $args['delimiter'] ) ? $args['delimiter'] : 'comma' );

		$filename = sanitize_file_name( sprintf( 'clearledger-accounting-%s-to-%s.csv', $date_from, $date_to ) );

		self::send_csv_headers( $filename );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming CSV directly to php://output.
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		if ( $include_bom ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for Microsoft Excel compatibility.
			fwrite( $output, "\xEF\xBB\xBF" );
		}

		fputcsv( $output, CLAEW_Order_Normalizer::get_csv_headers(), $delimiter, '"', '\\' );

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

				fputcsv( $output, CLAEW_Order_Normalizer::normalize_order( $order ), $delimiter, '"', '\\' );

				if ( $include_refunds ) {
					foreach ( $order->get_refunds() as $refund ) {
						fputcsv( $output, CLAEW_Order_Normalizer::normalize_refund( $refund, $order ), $delimiter, '"', '\\' );
					}
				}
			}

			++$page;
		} while ( $page <= $max_pages );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
		fclose( $output );
		exit;
	}

	/**
	 * Stream the EU OSS Per-Country Tax Summary CSV download.
	 *
	 * @param array<string, mixed> $args Export parameters.
	 * @return void
	 */
	public static function stream_oss_summary_csv( $args ) {
		$date_from   = self::sanitize_date( isset( $args['date_from'] ) ? $args['date_from'] : '', gmdate( 'Y-01-01' ) );
		$date_to     = self::sanitize_date( isset( $args['date_to'] ) ? $args['date_to'] : '', gmdate( 'Y-m-d' ) );
		$statuses    = self::sanitize_statuses( isset( $args['statuses'] ) ? $args['statuses'] : array() );
		$include_bom = ! empty( $args['include_bom'] );
		$delimiter   = self::resolve_delimiter( isset( $args['delimiter'] ) ? $args['delimiter'] : 'comma' );

		$summary  = CLAEW_OSS_Calculator::calculate_period_summary( $date_from, $date_to, $statuses );
		$filename = sanitize_file_name( sprintf( 'clearledger-eu-oss-summary-%s-to-%s.csv', $date_from, $date_to ) );

		self::send_csv_headers( $filename );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming CSV directly to php://output.
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		if ( $include_bom ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for Microsoft Excel compatibility.
			fwrite( $output, "\xEF\xBB\xBF" );
		}

		fputcsv(
			$output,
			array(
				'country_code',
				'country_name',
				'scope',
				'currency',
				'orders_count',
				'refunds_count',
				'b2c_net_sales',
				'b2b_net_sales',
				'vat_collected',
				'gross_total',
			),
			$delimiter,
			'"',
			'\\'
		);

		foreach ( $summary['countries'] as $row ) {
			fputcsv(
				$output,
				array(
					CLAEW_Order_Normalizer::escape_csv_text( $row['country_code'] ),
					CLAEW_Order_Normalizer::escape_csv_text( $row['country_name'] ),
					$row['is_domestic'] ? 'Domestic' : 'Cross-Border EU',
					CLAEW_Order_Normalizer::escape_csv_text( $summary['currency'] ),
					(string) (int) $row['orders_count'],
					(string) (int) $row['refunds_count'],
					CLAEW_Order_Normalizer::format_amount( $row['b2c_net'] ),
					CLAEW_Order_Normalizer::format_amount( $row['b2b_net'] ),
					CLAEW_Order_Normalizer::format_amount( $row['vat_total'] ),
					CLAEW_Order_Normalizer::format_amount( $row['gross_total'] ),
				),
				$delimiter,
				'"',
				'\\'
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream.
		fclose( $output );
		exit;
	}

	/**
	 * Send HTTP headers for a clean CSV file download.
	 *
	 * @param string $filename Sanitized filename.
	 * @return void
	 */
	private static function send_csv_headers( $filename ) {
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}

		// Clear any accidental output buffers before streaming binary/CSV output.
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
	}
}
