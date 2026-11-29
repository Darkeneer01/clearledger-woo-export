<?php
/**
 * EU-27 country definitions, VAT ID meta detection, and B2B/B2C classification.
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper class for EU member states and VAT/B2B classification.
 */
class CLAEW_EU_Countries {

	/**
	 * EU OSS annual cross-border B2C threshold in EUR.
	 */
	const OSS_THRESHOLD_EUR = 10000.0;

	/**
	 * Return associative array of EU-27 ISO-3166-1 alpha-2 codes => English names.
	 *
	 * @return array<string, string>
	 */
	public static function get_eu_countries() {
		return array(
			'AT' => 'Austria',
			'BE' => 'Belgium',
			'BG' => 'Bulgaria',
			'HR' => 'Croatia',
			'CY' => 'Cyprus',
			'CZ' => 'Czechia',
			'DK' => 'Denmark',
			'EE' => 'Estonia',
			'FI' => 'Finland',
			'FR' => 'France',
			'DE' => 'Germany',
			'GR' => 'Greece',
			'HU' => 'Hungary',
			'IE' => 'Ireland',
			'IT' => 'Italy',
			'LV' => 'Latvia',
			'LT' => 'Lithuania',
			'LU' => 'Luxembourg',
			'MT' => 'Malta',
			'NL' => 'Netherlands',
			'PL' => 'Poland',
			'PT' => 'Portugal',
			'RO' => 'Romania',
			'SK' => 'Slovakia',
			'SI' => 'Slovenia',
			'ES' => 'Spain',
			'SE' => 'Sweden',
		);
	}

	/**
	 * Check whether an ISO-2 country code belongs to the EU-27.
	 *
	 * @param string $country_code Two-letter ISO country code.
	 * @return bool
	 */
	public static function is_eu_country( $country_code ) {
		$code = strtoupper( trim( (string) $country_code ) );
		return array_key_exists( $code, self::get_eu_countries() );
	}

	/**
	 * Return English country name for a code, falling back to the code itself.
	 *
	 * @param string $country_code Two-letter ISO country code.
	 * @return string
	 */
	public static function get_country_name( $country_code ) {
		$code = strtoupper( trim( (string) $country_code ) );
		$eu   = self::get_eu_countries();

		if ( isset( $eu[ $code ] ) ) {
			return $eu[ $code ];
		}

		if ( function_exists( 'WC' ) && WC()->countries ) {
			$all = WC()->countries->get_countries();
			if ( isset( $all[ $code ] ) ) {
				return (string) $all[ $code ];
			}
		}

		return '' !== $code ? $code : 'Unknown';
	}

	/**
	 * Return common order meta keys used by popular WooCommerce EU VAT plugins.
	 *
	 * @return array<int, string>
	 */
	public static function get_vat_meta_keys() {
		$keys = array(
			'_billing_eu_vat_number',
			'_vat_number',
			'vat_number',
			'_billing_vat_number',
			'billing_vat_number',
			'_billing_vat',
			'billing_vat',
			'_eu_vat_number',
			'yweu_billing_vat',
			'_billing_wooccm_vat',
		);

		/**
		 * Filter the list of order meta keys inspected for customer VAT IDs.
		 *
		 * @param array<int, string> $keys Meta keys.
		 */
		return (array) apply_filters( 'claew_vat_meta_keys', $keys );
	}

	/**
	 * Extract a customer VAT ID from a WooCommerce order using HPOS-safe get_meta().
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string
	 */
	public static function extract_vat_id( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return '';
		}

		foreach ( self::get_vat_meta_keys() as $meta_key ) {
			$value = $order->get_meta( $meta_key, true );
			if ( is_string( $value ) ) {
				$clean = strtoupper( preg_replace( '/\s+/', '', trim( $value ) ) );
				if ( '' !== $clean ) {
					return $clean;
				}
			}
		}

		return '';
	}

	/**
	 * Determine whether an order is VAT-exempt (typically EU B2B reverse charge).
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return bool
	 */
	public static function is_order_vat_exempt( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return false;
		}

		$exempt_meta = strtolower( (string) $order->get_meta( 'is_vat_exempt', true ) );
		if ( in_array( $exempt_meta, array( 'yes', '1', 'true' ), true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Classify an order as B2B or B2C.
	 *
	 * An order is treated as B2B if it carries a VAT ID or explicit VAT exemption.
	 *
	 * @param WC_Order $order  WooCommerce order object.
	 * @param string   $vat_id Optional pre-extracted VAT ID.
	 * @return string 'B2B' or 'B2C'.
	 */
	public static function classify_customer_type( $order, $vat_id = '' ) {
		if ( '' === $vat_id ) {
			$vat_id = self::extract_vat_id( $order );
		}

		if ( '' !== $vat_id || self::is_order_vat_exempt( $order ) ) {
			return 'B2B';
		}

		return 'B2C';
	}

	/**
	 * Determine the VAT place-of-supply country for an order.
	 *
	 * Uses shipping country when present (destination principle for physical goods),
	 * falling back to billing country.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return string Uppercase ISO-2 country code.
	 */
	public static function get_supply_country( $order ) {
		$shipping = method_exists( $order, 'get_shipping_country' ) ? strtoupper( trim( (string) $order->get_shipping_country() ) ) : '';
		if ( '' !== $shipping ) {
			return $shipping;
		}

		return method_exists( $order, 'get_billing_country' ) ? strtoupper( trim( (string) $order->get_billing_country() ) ) : '';
	}

	/**
	 * Return the store's base ISO-2 country code.
	 *
	 * @return string
	 */
	public static function get_store_base_country() {
		if ( function_exists( 'WC' ) && WC()->countries ) {
			return strtoupper( trim( (string) WC()->countries->get_base_country() ) );
		}

		$default_location = get_option( 'woocommerce_default_country', '' );
		$parts            = explode( ':', (string) $default_location );
		return strtoupper( trim( (string) $parts[0] ) );
	}
}
