<?php
/**
 * Plugin Name:       ClearLedger – Accounting & EU OSS Export for WooCommerce
 * Plugin URI:        https://github.com/clearledger/clearledger-accounting-export-for-woocommerce
 * Description:       Read-only, HPOS-native accounting CSV exporter and EU OSS €10,000 threshold tracker for WooCommerce stores and bookkeepers.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            ClearLedger
 * Author URI:        https://github.com/clearledger
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       clearledger-accounting-export-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLAEW_VERSION', '1.0.0' );
define( 'CLAEW_PLUGIN_FILE', __FILE__ );
define( 'CLAEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLAEW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CLAEW_PRO_WAITLIST_URL', 'https://clearledger.github.io/clearledger-woo-export/#pro-waitlist' );

/**
 * Declare native compatibility with WooCommerce HPOS and Cart/Checkout Blocks.
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Bootstrap the plugin once all plugins are loaded.
 */
add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', 'claew_woocommerce_missing_notice' );
			return;
		}

		require_once CLAEW_PLUGIN_DIR . 'includes/class-eu-countries.php';
		require_once CLAEW_PLUGIN_DIR . 'includes/class-order-normalizer.php';
		require_once CLAEW_PLUGIN_DIR . 'includes/class-oss-calculator.php';
		require_once CLAEW_PLUGIN_DIR . 'includes/class-csv-exporter.php';
		require_once CLAEW_PLUGIN_DIR . 'includes/class-admin-page.php';

		$admin_page = new CLAEW_Admin_Page();
		$admin_page->init();
	}
);

/**
 * Render an admin notice if WooCommerce is not active.
 */
function claew_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>';
	echo esc_html__(
		'ClearLedger – Accounting & EU OSS Export for WooCommerce requires WooCommerce to be installed and active.',
		'clearledger-accounting-export-for-woocommerce'
	);
	echo '</p></div>';
}

/**
 * Add quick link to plugin action links on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$export_url  = admin_url( 'admin.php?page=claew-accounting-export' );
		$custom_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $export_url ),
			esc_html__( 'Open Exporter', 'clearledger-accounting-export-for-woocommerce' )
		);

		array_unshift( $links, $custom_link );
		return $links;
	}
);
