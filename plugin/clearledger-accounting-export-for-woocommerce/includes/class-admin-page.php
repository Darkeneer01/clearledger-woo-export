<?php
/**
 * Admin UI and export action handlers for ClearLedger – Accounting & EU OSS Export for WooCommerce.
 *
 * @package ClearLedger_Accounting_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the WooCommerce → ClearLedger Export admin screen and processes export requests.
 */
class CLAEW_Admin_Page {

	/**
	 * Admin page slug.
	 */
	const PAGE_SLUG = 'claew-accounting-export';

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_claew_export_orders_csv', array( $this, 'handle_export_orders_csv' ) );
		add_action( 'admin_post_claew_export_oss_csv', array( $this, 'handle_export_oss_csv' ) );
	}

	/**
	 * Register submenu item under WooCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'ClearLedger Accounting Export', 'clearledger-accounting-export-for-woocommerce' ),
			__( 'ClearLedger Export', 'clearledger-accounting-export-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue styles and scripts strictly on our admin screen.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'claew-admin-css',
			CLAEW_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			CLAEW_VERSION
		);

		wp_enqueue_script(
			'claew-admin-js',
			CLAEW_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			CLAEW_VERSION,
			true
		);
	}

	/**
	 * Handle Accountant Order & Refund CSV export submission.
	 *
	 * @return void
	 */
	public function handle_export_orders_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to export WooCommerce accounting data.', 'clearledger-accounting-export-for-woocommerce' ), 403 );
		}

		check_admin_referer( 'claew_export_orders_action', 'claew_nonce' );

		$date_from       = isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : gmdate( 'Y-m-01' );
		$date_to         = isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : gmdate( 'Y-m-d' );
		$raw_statuses    = isset( $_POST['statuses'] ) && is_array( $_POST['statuses'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['statuses'] ) ) : array();
		$include_refunds = ! empty( $_POST['include_refunds'] );
		$include_bom     = ! empty( $_POST['include_bom'] );
		$delimiter       = isset( $_POST['delimiter'] ) ? sanitize_key( wp_unslash( $_POST['delimiter'] ) ) : 'comma';

		CLAEW_CSV_Exporter::stream_orders_csv(
			array(
				'date_from'       => $date_from,
				'date_to'         => $date_to,
				'statuses'        => $raw_statuses,
				'include_refunds' => $include_refunds,
				'include_bom'     => $include_bom,
				'delimiter'       => $delimiter,
			)
		);
	}

	/**
	 * Handle EU OSS Per-Country Summary CSV export submission.
	 *
	 * @return void
	 */
	public function handle_export_oss_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to export EU OSS reports.', 'clearledger-accounting-export-for-woocommerce' ), 403 );
		}

		check_admin_referer( 'claew_export_oss_action', 'claew_nonce' );

		$date_from   = isset( $_POST['date_from'] ) ? sanitize_text_field( wp_unslash( $_POST['date_from'] ) ) : gmdate( 'Y-01-01' );
		$date_to     = isset( $_POST['date_to'] ) ? sanitize_text_field( wp_unslash( $_POST['date_to'] ) ) : gmdate( 'Y-m-d' );
		$include_bom = ! empty( $_POST['include_bom'] );
		$delimiter   = isset( $_POST['delimiter'] ) ? sanitize_key( wp_unslash( $_POST['delimiter'] ) ) : 'comma';

		CLAEW_CSV_Exporter::stream_oss_summary_csv(
			array(
				'date_from'   => $date_from,
				'date_to'     => $date_to,
				'include_bom' => $include_bom,
				'delimiter'   => $delimiter,
			)
		);
	}

	/**
	 * Render the main admin screen with tabs.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Access denied.', 'clearledger-accounting-export-for-woocommerce' ), 403 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'exporter';
		if ( ! in_array( $active_tab, array( 'exporter', 'oss', 'pro' ), true ) ) {
			$active_tab = 'exporter';
		}

		$base_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		?>
		<div class="wrap claew-wrap">
			<div class="claew-header">
				<div>
					<h1><?php esc_html_e( 'ClearLedger – Accounting & EU OSS Export', 'clearledger-accounting-export-for-woocommerce' ); ?></h1>
					<p class="claew-subtitle">
						<?php esc_html_e( '100% read-only, HPOS-native WooCommerce accounting CSV exporter and EU OSS €10,000 threshold tracker.', 'clearledger-accounting-export-for-woocommerce' ); ?>
					</p>
				</div>
				<span class="claew-badge claew-badge-readonly">
					<?php esc_html_e( 'Read-Only • HPOS Native', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</span>
			</div>

			<nav class="nav-tab-wrapper claew-tabs" aria-label="<?php esc_attr_e( 'ClearLedger sections', 'clearledger-accounting-export-for-woocommerce' ); ?>">
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'exporter', $base_url ) ); ?>" class="nav-tab <?php echo 'exporter' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Accountant CSV Exporter', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'oss', $base_url ) ); ?>" class="nav-tab <?php echo 'oss' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'EU OSS €10k Tracker & Breakdown', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'tab', 'pro', $base_url ) ); ?>" class="nav-tab <?php echo 'pro' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Pro Early Access', 'clearledger-accounting-export-for-woocommerce' ); ?>
					<span class="claew-pill-pro"><?php esc_html_e( '50% Off', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
				</a>
			</nav>

			<div class="claew-content">
				<?php
				if ( 'oss' === $active_tab ) {
					$this->render_oss_tab( $base_url );
				} elseif ( 'pro' === $active_tab ) {
					$this->render_pro_tab();
				} else {
					$this->render_exporter_tab();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 1: Clean Accountant CSV Exporter.
	 *
	 * @return void
	 */
	private function render_exporter_tab() {
		$default_from = gmdate( 'Y-m-01' );
		$default_to   = gmdate( 'Y-m-d' );
		?>
		<div class="claew-grid">
			<div class="claew-card">
				<h2><?php esc_html_e( 'Export Orders & Refunds for Your Accountant', 'clearledger-accounting-export-for-woocommerce' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Streams orders in batches of 200 directly from WooCommerce HPOS tables. Never modifies orders or impacts checkout.', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="claew-form">
					<input type="hidden" name="action" value="claew_export_orders_csv" />
					<?php wp_nonce_field( 'claew_export_orders_action', 'claew_nonce' ); ?>

					<div class="claew-field-group">
						<label class="claew-label"><?php esc_html_e( 'Quick Date Presets', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
						<div class="claew-preset-buttons" data-target-from="claew-export-from" data-target-to="claew-export-to">
							<button type="button" class="button button-secondary claew-preset-btn" data-preset="this_month"><?php esc_html_e( 'This Month', 'clearledger-accounting-export-for-woocommerce' ); ?></button>
							<button type="button" class="button button-secondary claew-preset-btn" data-preset="last_month"><?php esc_html_e( 'Last Month', 'clearledger-accounting-export-for-woocommerce' ); ?></button>
							<button type="button" class="button button-secondary claew-preset-btn" data-preset="last_quarter"><?php esc_html_e( 'Last Quarter', 'clearledger-accounting-export-for-woocommerce' ); ?></button>
							<button type="button" class="button button-secondary claew-preset-btn" data-preset="this_year"><?php esc_html_e( 'Year to Date', 'clearledger-accounting-export-for-woocommerce' ); ?></button>
						</div>
					</div>

					<div class="claew-row-2">
						<div class="claew-field-group">
							<label for="claew-export-from" class="claew-label"><?php esc_html_e( 'From Date', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<input type="date" id="claew-export-from" name="date_from" value="<?php echo esc_attr( $default_from ); ?>" required />
						</div>
						<div class="claew-field-group">
							<label for="claew-export-to" class="claew-label"><?php esc_html_e( 'To Date', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<input type="date" id="claew-export-to" name="date_to" value="<?php echo esc_attr( $default_to ); ?>" required />
						</div>
					</div>

					<div class="claew-field-group">
						<span class="claew-label"><?php esc_html_e( 'Order Statuses', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
						<div class="claew-checkbox-row">
							<label><input type="checkbox" name="statuses[]" value="completed" checked /> <?php esc_html_e( 'Completed', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<label><input type="checkbox" name="statuses[]" value="processing" checked /> <?php esc_html_e( 'Processing', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<label><input type="checkbox" name="statuses[]" value="refunded" checked /> <?php esc_html_e( 'Refunded', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<label><input type="checkbox" name="statuses[]" value="on-hold" /> <?php esc_html_e( 'On Hold', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
						</div>
					</div>

					<div class="claew-row-2">
						<div class="claew-field-group">
							<label for="claew-delimiter" class="claew-label"><?php esc_html_e( 'CSV Delimiter', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
							<select id="claew-delimiter" name="delimiter">
								<option value="comma"><?php esc_html_e( 'Comma ( , ) — Standard', 'clearledger-accounting-export-for-woocommerce' ); ?></option>
								<option value="semicolon"><?php esc_html_e( 'Semicolon ( ; ) — EU Excel', 'clearledger-accounting-export-for-woocommerce' ); ?></option>
							</select>
						</div>

						<div class="claew-field-group">
							<span class="claew-label"><?php esc_html_e( 'Accounting Options', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
							<label class="claew-block-check">
								<input type="checkbox" name="include_refunds" value="1" checked />
								<?php esc_html_e( 'Include Refunds as separate negative rows', 'clearledger-accounting-export-for-woocommerce' ); ?>
							</label>
							<label class="claew-block-check">
								<input type="checkbox" name="include_bom" value="1" checked />
								<?php esc_html_e( 'Add UTF-8 BOM (fixes accented characters in Excel)', 'clearledger-accounting-export-for-woocommerce' ); ?>
							</label>
						</div>
					</div>

					<p class="submit">
						<button type="submit" class="button button-primary button-large">
							<?php esc_html_e( 'Download Accountant CSV', 'clearledger-accounting-export-for-woocommerce' ); ?>
						</button>
					</p>
				</form>
			</div>

			<div class="claew-card claew-card-side">
				<h3><?php esc_html_e( 'Included Columns (22)', 'clearledger-accounting-export-for-woocommerce' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Every export includes clean, normalized accounting columns with CSV formula-injection protection:', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
				<ul class="claew-col-list">
					<li><code>order_id</code>, <code>order_number</code>, <code>record_type</code>, <code>parent_order_id</code></li>
					<li><code>date_utc</code>, <code>status</code>, <code>currency</code></li>
					<li><code>billing_country</code>, <code>supply_country</code>, <code>eu_member</code></li>
					<li><code>customer_type</code> (B2B/B2C), <code>vat_id</code>, <code>vat_exempt</code>, <code>customer_company</code></li>
					<li><code>net_subtotal</code>, <code>discount_net</code>, <code>shipping_net</code></li>
					<li><code>tax_rates_pct</code>, <code>tax_total</code>, <code>gross_total</code></li>
					<li><code>payment_method</code>, <code>transaction_id</code></li>
				</ul>

				<div class="claew-callout">
					<strong><?php esc_html_e( 'Need Xero, QuickBooks, or Scheduled Auto-Email?', 'clearledger-accounting-export-for-woocommerce' ); ?></strong>
					<p><?php esc_html_e( 'ClearLedger Pro adds 1-click accounting presets, official quarterly EU OSS & EC Sales List exports, and automatic monthly emails to your bookkeeper.', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
					<a href="<?php echo esc_url( CLAEW_PRO_WAITLIST_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
						<?php esc_html_e( 'Join Pro Waitlist (50% Founder Discount)', 'clearledger-accounting-export-for-woocommerce' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 2: EU OSS €10,000 Threshold Tracker & Country Breakdown.
	 *
	 * @param string $base_url Base admin page URL.
	 * @return void
	 */
	private function render_oss_tab( $base_url ) {
		$current_year_from = gmdate( 'Y-01-01' );
		$today             = gmdate( 'Y-m-d' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only date filter.
		$filter_from = isset( $_GET['oss_from'] ) ? CLAEW_CSV_Exporter::sanitize_date( sanitize_text_field( wp_unslash( $_GET['oss_from'] ) ), $current_year_from ) : $current_year_from;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only date filter.
		$filter_to   = isset( $_GET['oss_to'] ) ? CLAEW_CSV_Exporter::sanitize_date( sanitize_text_field( wp_unslash( $_GET['oss_to'] ) ), $today ) : $today;

		$ytd_summary    = CLAEW_OSS_Calculator::calculate_period_summary( $current_year_from, $today );
		$period_summary = ( $filter_from === $current_year_from && $filter_to === $today )
			? $ytd_summary
			: CLAEW_OSS_Calculator::calculate_period_summary( $filter_from, $filter_to );

		$status_labels = array(
			'safe'        => __( 'Below €10,000 EU OSS Threshold', 'clearledger-accounting-export-for-woocommerce' ),
			'approaching' => __( 'Approaching €10,000 EU OSS Threshold (80%+)', 'clearledger-accounting-export-for-woocommerce' ),
			'exceeded'    => __( 'Exceeded €10,000 EU OSS Threshold — OSS Registration Typically Required', 'clearledger-accounting-export-for-woocommerce' ),
		);
		$status_key    = $ytd_summary['threshold_status'];
		$status_label  = isset( $status_labels[ $status_key ] ) ? $status_labels[ $status_key ] : $status_labels['safe'];
		?>
		<div class="claew-card">
			<div class="claew-oss-header">
				<div>
					<h2>
						<?php
						printf(
							/* translators: %s: current calendar year */
							esc_html__( 'EU OSS €10,000 Cross-Border B2C Tracker (%s YTD)', 'clearledger-accounting-export-for-woocommerce' ),
							esc_html( gmdate( 'Y' ) )
						);
						?>
					</h2>
					<p class="description">
						<?php
						printf(
							/* translators: %s: store base country code */
							esc_html__( 'Tracks net B2C sales shipped/billed to EU-27 countries outside your store base country (%s), net of refunds. B2B VAT-exempt orders are excluded.', 'clearledger-accounting-export-for-woocommerce' ),
							esc_html( '' !== $ytd_summary['base_country'] ? $ytd_summary['base_country'] : 'N/A' )
						);
						?>
					</p>
				</div>
				<span class="claew-status claew-status-<?php echo esc_attr( $status_key ); ?>">
					<?php echo esc_html( $status_label ); ?>
				</span>
			</div>

			<?php if ( ! $ytd_summary['is_eur_currency'] ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php
						printf(
							/* translators: %s: store currency code */
							esc_html__( 'Your store currency is %s. The official EU OSS threshold is €10,000 EUR — convert the figure below using the official ECB rate when checking legal compliance.', 'clearledger-accounting-export-for-woocommerce' ),
							esc_html( $ytd_summary['currency'] )
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<div class="claew-kpi-grid">
				<div class="claew-kpi">
					<span class="claew-kpi-label"><?php esc_html_e( 'Cross-Border EU B2C (Net)', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
					<strong class="claew-kpi-value">
						<?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $ytd_summary['cross_border_eu_b2c_net'] ) . ' ' . $ytd_summary['currency'] ); ?>
					</strong>
				</div>
				<div class="claew-kpi">
					<span class="claew-kpi-label"><?php esc_html_e( 'Cross-Border EU B2C VAT', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
					<strong class="claew-kpi-value">
						<?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $ytd_summary['cross_border_eu_b2c_vat'] ) . ' ' . $ytd_summary['currency'] ); ?>
					</strong>
				</div>
				<div class="claew-kpi">
					<span class="claew-kpi-label"><?php esc_html_e( 'Domestic EU Sales (Net)', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
					<strong class="claew-kpi-value">
						<?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $ytd_summary['domestic_eu_net'] ) . ' ' . $ytd_summary['currency'] ); ?>
					</strong>
				</div>
				<div class="claew-kpi">
					<span class="claew-kpi-label"><?php esc_html_e( 'EU B2B Sales (Net)', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
					<strong class="claew-kpi-value">
						<?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $ytd_summary['eu_b2b_net'] ) . ' ' . $ytd_summary['currency'] ); ?>
					</strong>
				</div>
			</div>

			<div class="claew-progress-wrap" aria-label="<?php esc_attr_e( 'EU OSS threshold progress', 'clearledger-accounting-export-for-woocommerce' ); ?>">
				<div class="claew-progress-bar">
					<div class="claew-progress-fill claew-status-<?php echo esc_attr( $status_key ); ?>" style="width: <?php echo esc_attr( (string) $ytd_summary['threshold_percent'] ); ?>%;"></div>
				</div>
				<div class="claew-progress-meta">
					<span>
						<?php
						printf(
							/* translators: 1: percentage, 2: threshold amount */
							esc_html__( '%1$s%% of %2$s EUR threshold', 'clearledger-accounting-export-for-woocommerce' ),
							esc_html( (string) $ytd_summary['threshold_percent'] ),
							esc_html( number_format( CLAEW_EU_Countries::OSS_THRESHOLD_EUR, 0, '.', ',' ) )
						);
						?>
					</span>
					<span>
						<?php
						$orders_count  = (int) $ytd_summary['total_orders_processed'];
						$refunds_count = (int) $ytd_summary['total_refunds_processed'];
						printf(
							/* translators: 1: formatted orders count, 2: formatted refunds count */
							esc_html__( 'Analyzed %1$s & %2$s YTD', 'clearledger-accounting-export-for-woocommerce' ),
							esc_html(
								sprintf(
									/* translators: %d: number of orders */
									_n( '%d order', '%d orders', $orders_count, 'clearledger-accounting-export-for-woocommerce' ),
									$orders_count
								)
							),
							esc_html(
								sprintf(
									/* translators: %d: number of refunds */
									_n( '%d refund', '%d refunds', $refunds_count, 'clearledger-accounting-export-for-woocommerce' ),
									$refunds_count
								)
							)
						);
						?>
					</span>
				</div>
			</div>
		</div>

		<div class="claew-card">
			<div class="claew-table-toolbar">
				<h2><?php esc_html_e( 'EU-27 Country Breakdown', 'clearledger-accounting-export-for-woocommerce' ); ?></h2>

				<form method="get" action="<?php echo esc_url( $base_url ); ?>" class="claew-inline-filter">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>" />
					<input type="hidden" name="tab" value="oss" />
					<label for="claew-oss-from"><?php esc_html_e( 'From', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
					<input type="date" id="claew-oss-from" name="oss_from" value="<?php echo esc_attr( $filter_from ); ?>" />
					<label for="claew-oss-to"><?php esc_html_e( 'To', 'clearledger-accounting-export-for-woocommerce' ); ?></label>
					<input type="date" id="claew-oss-to" name="oss_to" value="<?php echo esc_attr( $filter_to ); ?>" />
					<button type="submit" class="button button-secondary"><?php esc_html_e( 'Filter', 'clearledger-accounting-export-for-woocommerce' ); ?></button>
				</form>
			</div>

			<?php if ( empty( $period_summary['countries'] ) ) : ?>
				<p class="description">
					<?php esc_html_e( 'No EU-27 orders found for the selected date range.', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</p>
			<?php else : ?>
				<table class="widefat striped claew-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Country', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Scope', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'Orders', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'Refunds', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'B2C Net', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'B2B Net', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'VAT Collected', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
							<th class="claew-num"><?php esc_html_e( 'Gross Total', 'clearledger-accounting-export-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $period_summary['countries'] as $row ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $row['country_name'] . ' (' . $row['country_code'] . ')' ); ?></strong></td>
								<td>
									<?php
									echo $row['is_domestic']
										? '<span class="claew-tag-domestic">' . esc_html__( 'Domestic', 'clearledger-accounting-export-for-woocommerce' ) . '</span>'
										: '<span class="claew-tag-oss">' . esc_html__( 'Cross-Border EU', 'clearledger-accounting-export-for-woocommerce' ) . '</span>';
									?>
								</td>
								<td class="claew-num"><?php echo esc_html( (string) (int) $row['orders_count'] ); ?></td>
								<td class="claew-num"><?php echo esc_html( (string) (int) $row['refunds_count'] ); ?></td>
								<td class="claew-num"><?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $row['b2c_net'] ) ); ?></td>
								<td class="claew-num"><?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $row['b2b_net'] ) ); ?></td>
								<td class="claew-num"><?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $row['vat_total'] ) ); ?></td>
								<td class="claew-num"><strong><?php echo esc_html( CLAEW_Order_Normalizer::format_amount( $row['gross_total'] ) ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="claew-oss-export-form">
					<input type="hidden" name="action" value="claew_export_oss_csv" />
					<?php wp_nonce_field( 'claew_export_oss_action', 'claew_nonce' ); ?>
					<input type="hidden" name="date_from" value="<?php echo esc_attr( $filter_from ); ?>" />
					<input type="hidden" name="date_to" value="<?php echo esc_attr( $filter_to ); ?>" />
					<input type="hidden" name="include_bom" value="1" />
					<select name="delimiter" aria-label="<?php esc_attr_e( 'CSV Delimiter', 'clearledger-accounting-export-for-woocommerce' ); ?>">
						<option value="comma"><?php esc_html_e( 'Comma ( , )', 'clearledger-accounting-export-for-woocommerce' ); ?></option>
						<option value="semicolon"><?php esc_html_e( 'Semicolon ( ; )', 'clearledger-accounting-export-for-woocommerce' ); ?></option>
					</select>
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Export EU Country Summary CSV', 'clearledger-accounting-export-for-woocommerce' ); ?>
					</button>
				</form>
			<?php endif; ?>

			<p class="claew-disclaimer">
				<?php esc_html_e( 'Note: ClearLedger is a technical reporting utility and does not constitute tax or legal advice. Always confirm tax filings with your accountant.', 'clearledger-accounting-export-for-woocommerce' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render Tab 3: Transparent Pro Early Access Waitlist (no payment collected yet).
	 *
	 * @return void
	 */
	private function render_pro_tab() {
		?>
		<div class="claew-card claew-pro-card">
			<span class="claew-pill-pro"><?php esc_html_e( 'Early Access • 50% Founder Discount', 'clearledger-accounting-export-for-woocommerce' ); ?></span>
			<h2><?php esc_html_e( 'ClearLedger Pro — Put Monthly Bookkeeping on Autopilot', 'clearledger-accounting-export-for-woocommerce' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'The free version stays 100% free forever for on-demand CSV exports and EU OSS threshold tracking. Join the Pro waitlist to get notified first and lock in 50% off launch pricing.', 'clearledger-accounting-export-for-woocommerce' ); ?>
			</p>

			<div class="claew-pro-grid">
				<div class="claew-pro-feature">
					<h3><?php esc_html_e( 'Official Quarterly EU OSS & EC Sales List', 'clearledger-accounting-export-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Separate B2C OSS returns and B2B reverse-charge EC Sales Lists (by VAT ID), with automatic ECB currency conversion to EUR.', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
				</div>
				<div class="claew-pro-feature">
					<h3><?php esc_html_e( '1-Click Accounting Presets', 'clearledger-accounting-export-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Pre-mapped export schemas ready for Xero, QuickBooks Online, DATEV, and European accounting software without manual spreadsheet cleanup.', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
				</div>
				<div class="claew-pro-feature">
					<h3><?php esc_html_e( 'Scheduled Auto-Email to Your Accountant', 'clearledger-accounting-export-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Automatically email clean monthly or quarterly CSV/XLSX reports directly to your bookkeeper on the 1st of every month.', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
				</div>
				<div class="claew-pro-feature">
					<h3><?php esc_html_e( 'Custom Column Mapper & Saved Profiles', 'clearledger-accounting-export-for-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'Rename columns, reorder fields, add custom order meta keys (e.g., PO numbers or ERP IDs), and reuse saved export profiles.', 'clearledger-accounting-export-for-woocommerce' ); ?></p>
				</div>
			</div>

			<p>
				<a href="<?php echo esc_url( CLAEW_PRO_WAITLIST_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
					<?php esc_html_e( 'Join Pro Early Access Waitlist →', 'clearledger-accounting-export-for-woocommerce' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
