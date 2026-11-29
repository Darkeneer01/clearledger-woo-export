<?php
/**
 * Uninstall handler for ClearLedger – Accounting & EU OSS Export for WooCommerce.
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'claew_settings' );
delete_transient( 'claew_oss_ytd_cache' );
