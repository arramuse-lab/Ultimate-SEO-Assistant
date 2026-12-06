<?php
/**
 * PageSpeed Insights & GTmetrix Full Performance Suite tab template.
 *
 * Covers GTmetrix Grade (Performance + Structure), Lab Core Web Vitals, Real User CrUX
 * Field Data (INP/LCP/CLS), Page Weight & Waterfall Summary, 16-Point GTmetrix
 * Recommendations Matrix, Global Locations & Throttling, Scheduled Monitoring,
 * Historical SVG Trend Graph, Regression Alerts, Weekly Digest, and CSV Export.
 *
 * @package Ultimate_SEO_Assistant
 *
 * @var array<string, mixed> $useoa_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $useoa_opts ) {
$useoa_history     = \Ultimate_SEO_Assistant\Pagespeed::get_history();
$useoa_latest      = $useoa_history[0] ?? null;
$useoa_overview    = \Ultimate_SEO_Assistant\Pagespeed::get_page_overview( $useoa_history );
$useoa_trend_svg   = \Ultimate_SEO_Assistant\Pagespeed::render_trend_svg( $useoa_history );
$useoa_checklist   = \Ultimate_SEO_Assistant\Pagespeed::get_recommendations_checklist();
$useoa_alerts      = \Ultimate_SEO_Assistant\Pagespeed::get_alert_log();
$useoa_locations   = \Ultimate_SEO_Assistant\Pagespeed::get_gtmetrix_locations();
$useoa_connections = \Ultimate_SEO_Assistant\Pagespeed::get_gtmetrix_connections();
$useoa_passed_cnt  = count( array_filter( $useoa_checklist, static function ( $c ) { return ! empty( $c['passed'] ); } ) );
$useoa_has_gt_key  = '' !== trim( (string) $useoa_opts['gtmetrix_api_key'] );
?>

<div class="useoa-section">
	<div class="useoa-section-header">
		<h2><?php esc_html_e( 'PageSpeed Insights & GTmetrix Analyzer', 'ultimate-seo-assistant' ); ?></h2>
		<p class="useoa-muted"><?php esc_html_e( 'Measure GTmetrix Grade, Performance & Structure Scores, Lab Core Web Vitals, Real User CrUX Field Data (including INP), Waterfall Payload, Historical Trends, and Automated Alerts.', 'ultimate-seo-assistant' ); ?></p>
	</div>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'Run Live Performance Analysis', 'ultimate-seo-assistant' ); ?></h3>
			<span class="useoa-badge <?php echo $useoa_has_gt_key ? 'useoa-badge--ok' : 'useoa-badge--neutral'; ?>">
				<?php echo $useoa_has_gt_key ? esc_html__( 'PSI v5 + GTmetrix API v2.0 Ready', 'ultimate-seo-assistant' ) : esc_html__( 'Google PSI v5 (Lighthouse + CrUX) Active', 'ultimate-seo-assistant' ); ?>
			</span>
		</div>

		<div class="useoa-psi-controls">
			<div class="useoa-field useoa-field--grow">
				<label for="useoa-psi-url"><?php esc_html_e( 'Public Page URL', 'ultimate-seo-assistant' ); ?></label>
				<input type="url" id="useoa-psi-url" class="useoa-input" value="<?php echo esc_url( home_url( '/' ) ); ?>" placeholder="https://example.com/">
			</div>
			<div class="useoa-field">
				<label for="useoa-psi-engine"><?php esc_html_e( 'Engine', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa-psi-engine" class="useoa-select">
					<option value="psi"><?php esc_html_e( 'PageSpeed Insights (Lighthouse + CrUX)', 'ultimate-seo-assistant' ); ?></option>
					<option value="gtmetrix"><?php esc_html_e( 'GTmetrix API v2.0 (Global Locations)', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="useoa-field">
				<label for="useoa-psi-strategy"><?php esc_html_e( 'Device', 'ultimate-seo-assistant' ); ?></label>
				<select id="useoa-psi-strategy" class="useoa-select">
					<option value="mobile"><?php esc_html_e( 'Mobile', 'ultimate-seo-assistant' ); ?></option>
					<option value="desktop"><?php esc_html_e( 'Desktop', 'ultimate-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="useoa-field useoa-field--btn">
				<button type="button" class="useoa-btn useoa-btn-primary" id="useoa-run-psi">
					<?php esc_html_e( 'Analyze Page', 'ultimate-seo-assistant' ); ?>
				</button>
			</div>
		</div>

		<div id="useoa-psi-results" class="useoa-psi-results<?php echo is_array( $useoa_latest ) ? '' : ' is-empty'; ?>">
			<?php if ( is_array( $useoa_latest ) ) : ?>
				<?php
				$useoa_score  = (int) ( $useoa_latest['score'] ?? 0 );
				$useoa_struct = (int) ( $useoa_latest['structure_score'] ?? $useoa_score );
				$useoa_grade  = (string) ( $useoa_latest['grade'] ?? \Ultimate_SEO_Assistant\Pagespeed::score_to_grade( (int) round( $useoa_score * 0.7 + $useoa_struct * 0.3 ) ) );
				$useoa_band   = $useoa_score >= 90 ? 'good' : ( $useoa_score >= 50 ? 'warn' : 'poor' );
				$useoa_s_band = $useoa_struct >= 90 ? 'good' : ( $useoa_struct >= 50 ? 'warn' : 'poor' );
				$useoa_g_band = in_array( $useoa_grade, array( 'A', 'B' ), true ) ? 'good' : ( in_array( $useoa_grade, array( 'C', 'D' ), true ) ? 'warn' : 'poor' );
				$useoa_m      = is_array( $useoa_latest['metrics'] ?? null ) ? $useoa_latest['metrics'] : array();
				$useoa_crux   = is_array( $useoa_latest['crux']['metrics'] ?? null ) ? $useoa_latest['crux']['metrics'] : array();
				$useoa_res    = is_array( $useoa_latest['resources'] ?? null ) ? $useoa_latest['resources'] : array();
				$useoa_opps   = is_array( $useoa_latest['opportunities'] ?? null ) ? $useoa_latest['opportunities'] : array();
				?>
				<div class="useoa-psi-summary">
					<div class="useoa-grade-tile useoa-grade-tile--<?php echo esc_attr( $useoa_g_band ); ?>">
						<span><?php esc_html_e( 'GRADE', 'ultimate-seo-assistant' ); ?></span>
						<strong><?php echo esc_html( $useoa_grade ); ?></strong>
					</div>
					<div class="useoa-score-circle useoa-score-circle--<?php echo esc_attr( $useoa_band ); ?>">
						<strong><?php echo esc_html( (string) $useoa_score ); ?></strong>
						<span><?php esc_html_e( 'PERF', 'ultimate-seo-assistant' ); ?></span>
					</div>
					<div class="useoa-score-circle useoa-score-circle--<?php echo esc_attr( $useoa_s_band ); ?>">
						<strong><?php echo esc_html( (string) $useoa_struct ); ?></strong>
						<span><?php esc_html_e( 'STRUCT', 'ultimate-seo-assistant' ); ?></span>
					</div>
					<div class="useoa-psi-meta">
						<p class="useoa-psi-url-display"><?php echo esc_html( (string) ( $useoa_latest['url'] ?? '' ) ); ?></p>
						<p class="useoa-muted">
							<?php
							echo esc_html(
								sprintf(
									'%s | %s | %s | %s',
									strtoupper( (string) ( $useoa_latest['engine'] ?? 'psi' ) ),
									strtoupper( (string) ( $useoa_latest['strategy'] ?? 'mobile' ) ),
									(string) ( $useoa_latest['location'] ?? 'Lighthouse Lab' ),
									(string) ( $useoa_latest['tested_at'] ?? '' )
								)
							);
							?>
						</p>
						<?php if ( ! empty( $useoa_latest['report_url'] ) ) : ?>
							<p class="useoa-mt-4">
								<a class="useoa-text-link" href="<?php echo esc_url( (string) $useoa_latest['report_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Open Full External Report', 'ultimate-seo-assistant' ); ?> &nearr;
								</a>
							</p>
						<?php endif; ?>
					</div>
				</div>

				<div class="useoa-cwv-grid">
					<?php
					$useoa_cwv_labels = array(
						'lcp'  => 'LCP',
						'fcp'  => 'FCP',
						'cls'  => 'CLS',
						'tbt'  => 'TBT',
						'si'   => 'Speed Index',
						'ttfb' => 'TTFB',
					);
					foreach ( $useoa_cwv_labels as $useoa_k => $useoa_label ) :
						$useoa_metric = is_array( $useoa_m[ $useoa_k ] ?? null ) ? $useoa_m[ $useoa_k ] : array( 'display' => '-', 'status' => 'neutral' );
						?>
						<div class="useoa-cwv-tile useoa-cwv-tile--<?php echo esc_attr( (string) $useoa_metric['status'] ); ?>">
							<span class="useoa-cwv-label"><?php echo esc_html( $useoa_label ); ?></span>
							<strong class="useoa-cwv-val"><?php echo esc_html( (string) $useoa_metric['display'] ); ?></strong>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( ! empty( $useoa_crux ) ) : ?>
					<div class="useoa-subpanel">
						<div class="useoa-subpanel-head">
							<h4><?php esc_html_e( 'Real User Experience (Chrome UX Report / CrUX Field Data)', 'ultimate-seo-assistant' ); ?></h4>
							<?php if ( ! empty( $useoa_latest['crux']['overall'] ) ) : ?>
								<span class="useoa-badge useoa-badge--ok"><?php echo esc_html( (string) $useoa_latest['crux']['overall'] ); ?></span>
							<?php endif; ?>
						</div>
						<div class="useoa-cwv-grid useoa-cwv-grid--5">
							<?php foreach ( $useoa_crux as $useoa_cm ) : ?>
								<div class="useoa-cwv-tile useoa-cwv-tile--<?php echo esc_attr( (string) ( $useoa_cm['status'] ?? 'neutral' ) ); ?>">
									<span class="useoa-cwv-label"><?php echo esc_html( (string) ( $useoa_cm['label'] ?? '' ) ); ?></span>
									<strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_cm['display'] ?? '-' ) ); ?></strong>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $useoa_res['total_bytes'] ) || ! empty( $useoa_res['total_requests'] ) ) : ?>
					<div class="useoa-subpanel">
						<h4><?php esc_html_e( 'Page Weight & Request Waterfall Summary', 'ultimate-seo-assistant' ); ?></h4>
						<div class="useoa-grid-3 useoa-mb-12">
							<div class="useoa-cwv-tile">
								<span class="useoa-cwv-label"><?php esc_html_e( 'Total Page Size', 'ultimate-seo-assistant' ); ?></span>
								<strong class="useoa-cwv-val"><?php echo esc_html( (string) ( $useoa_res['total_formatted'] ?? '-' ) ); ?></strong>
							</div>
							<div class="useoa-cwv-tile">
								<span class="useoa-cwv-label"><?php esc_html_e( 'Total HTTP Requests', 'ultimate-seo-assistant' ); ?></span>
								<strong class="useoa-cwv-val"><?php echo esc_html( (string) (int) ( $useoa_res['total_requests'] ?? 0 ) ); ?></strong>
							</div>
							<div class="useoa-cwv-tile">
								<span class="useoa-cwv-label"><?php esc_html_e( 'DOM Elements', 'ultimate-seo-assistant' ); ?></span>
								<strong class="useoa-cwv-val"><?php echo esc_html( number_format_i18n( (int) ( $useoa_res['dom_nodes'] ?? 0 ) ) ); ?></strong>
							</div>
						</div>
						<?php if ( ! empty( $useoa_res['breakdown'] ) && is_array( $useoa_res['breakdown'] ) ) : ?>
							<div class="useoa-table-wrap">
								<table class="useoa-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Resource Type', 'ultimate-seo-assistant' ); ?></th>
											<th><?php esc_html_e( 'Requests', 'ultimate-seo-assistant' ); ?></th>
											<th><?php esc_html_e( 'Transfer Size', 'ultimate-seo-assistant' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $useoa_res['breakdown'] as $useoa_rb ) : ?>
											<tr>
												<td><?php echo esc_html( (string) ( $useoa_rb['type'] ?? '' ) ); ?></td>
												<td><?php echo esc_html( (string) (int) ( $useoa_rb['requests'] ?? 0 ) ); ?></td>
												<td><?php echo esc_html( (string) ( $useoa_rb['size'] ?? '-' ) ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $useoa_opps ) ) : ?>
					<div class="useoa-opps">
						<h4><?php esc_html_e( 'Top Optimization Opportunities (Ranked by Impact)', 'ultimate-seo-assistant' ); ?></h4>
						<ul class="useoa-opps-list">
							<?php foreach ( $useoa_opps as $useoa_opp ) : ?>
								<li>
									<span><?php echo esc_html( (string) ( $useoa_opp['title'] ?? '' ) ); ?></span>
									<span class="useoa-muted"><?php echo esc_html( (string) ( $useoa_opp['display'] ?? '' ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			<?php else : ?>
				<p class="useoa-muted"><?php esc_html_e( 'No tests recorded yet. Enter a public URL above, choose PageSpeed Insights or GTmetrix, and click Analyze Page.', 'ultimate-seo-assistant' ); ?></p>
			<?php endif; ?>
		</div>
	</article>

	<?php if ( ! empty( $useoa_overview ) ) : ?>
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Page Overview & Historical Performance Trend', 'ultimate-seo-assistant' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
					<?php wp_nonce_field( 'ultimate_seo_assistant_export_csv_action', 'ultimate_seo_assistant_export_csv_nonce' ); ?>
					<input type="hidden" name="action" value="ultimate_seo_assistant_export_csv">
					<button type="submit" class="useoa-btn useoa-btn-secondary">
						<?php esc_html_e( 'Export History CSV', 'ultimate-seo-assistant' ); ?>
					</button>
				</form>
			</div>

			<div class="useoa-grid-3 useoa-mb-16">
				<div class="useoa-cwv-tile useoa-cwv-tile--good">
					<span class="useoa-cwv-label"><?php esc_html_e( 'Typical (Median)', 'ultimate-seo-assistant' ); ?></span>
					<strong class="useoa-cwv-val">
						<?php echo esc_html( $useoa_overview['typical_grade'] . ' (' . $useoa_overview['typical_score'] . '/100)' ); ?>
					</strong>
				</div>
				<div class="useoa-cwv-tile useoa-cwv-tile--good">
					<span class="useoa-cwv-label"><?php esc_html_e( 'Best Score', 'ultimate-seo-assistant' ); ?></span>
					<strong class="useoa-cwv-val">
						<?php echo esc_html( $useoa_overview['best_grade'] . ' (' . $useoa_overview['best_score'] . '/100)' ); ?>
					</strong>
				</div>
				<div class="useoa-cwv-tile">
					<span class="useoa-cwv-label"><?php esc_html_e( 'Worst Score', 'ultimate-seo-assistant' ); ?></span>
					<strong class="useoa-cwv-val">
						<?php echo esc_html( $useoa_overview['worst_grade'] . ' (' . $useoa_overview['worst_score'] . '/100)' ); ?>
					</strong>
				</div>
			</div>

			<div id="useoa-trend-chart-wrap" class="useoa-trend-wrap">
				<?php if ( '' !== $useoa_trend_svg ) : ?>
					<div class="useoa-trend-legend">
						<span class="useoa-legend-item"><i class="useoa-dot useoa-dot--blue"></i> <?php esc_html_e( 'Performance Score', 'ultimate-seo-assistant' ); ?></span>
						<span class="useoa-legend-item"><i class="useoa-dot useoa-dot--emerald"></i> <?php esc_html_e( 'Structure Score', 'ultimate-seo-assistant' ); ?></span>
					</div>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG generated internally with escaped values.
					echo $useoa_trend_svg;
					?>
				<?php else : ?>
					<p class="useoa-muted"><?php esc_html_e( 'Run at least 2 performance tests to visualize your Performance and Structure historical trend graph.', 'ultimate-seo-assistant' ); ?></p>
				<?php endif; ?>
			</div>
		</article>
	<?php endif; ?>

	<article class="useoa-card">
		<div class="useoa-card-head">
			<h3><?php esc_html_e( 'GTmetrix & Lighthouse Recommendations Checklist', 'ultimate-seo-assistant' ); ?></h3>
			<span class="useoa-badge <?php echo $useoa_passed_cnt >= 12 ? 'useoa-badge--ok' : 'useoa-badge--warn'; ?>">
				<?php echo esc_html( $useoa_passed_cnt . ' / ' . count( $useoa_checklist ) . ' ' . __( 'Active', 'ultimate-seo-assistant' ) ); ?>
			</span>
		</div>
		<p class="useoa-muted useoa-mb-12"><?php esc_html_e( 'Live readiness checklist mapped directly to GTmetrix Lighthouse, Core Web Vitals, PageSpeed, and YSlow performance audits.', 'ultimate-seo-assistant' ); ?></p>

		<div class="useoa-table-wrap">
			<table class="useoa-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'GTmetrix Audit Recommendation', 'ultimate-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Category', 'ultimate-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Impact', 'ultimate-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Status', 'ultimate-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Action', 'ultimate-seo-assistant' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $useoa_checklist as $useoa_chk ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $useoa_chk['audit'] ); ?></td>
							<td><span class="useoa-code-tag"><?php echo esc_html( (string) $useoa_chk['category'] ); ?></span></td>
							<td>
								<span class="useoa-badge <?php echo 'High' === $useoa_chk['impact'] ? 'useoa-badge--warn' : 'useoa-badge--neutral'; ?>">
									<?php echo esc_html( (string) $useoa_chk['impact'] ); ?>
								</span>
							</td>
							<td>
								<span class="useoa-badge <?php echo ! empty( $useoa_chk['passed'] ) ? 'useoa-badge--ok' : 'useoa-badge--bad'; ?>">
									<?php echo ! empty( $useoa_chk['passed'] ) ? esc_html__( 'Optimized', 'ultimate-seo-assistant' ) : esc_html__( 'Recommended', 'ultimate-seo-assistant' ); ?>
								</span>
							</td>
							<td>
								<a class="useoa-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Ultimate_SEO_Assistant\Admin::MENU_SLUG . '&tab=' . $useoa_chk['tab'] ) ); ?>">
									<?php esc_html_e( 'Configure', 'ultimate-seo-assistant' ); ?> &rarr;
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</article>

	<form method="post" action="options.php" class="useoa-form">
		<?php settings_fields( 'ultimate_seo_assistant_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="pagespeed">

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'API Credentials & GTmetrix Test Options (Locations, Throttling & Ad Blocking)', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<p class="useoa-muted useoa-mb-12"><?php esc_html_e( 'Google PageSpeed Insights works free out of the box (add a Google API key to raise quotas). Add your optional GTmetrix API v2.0 key to test from global server locations with custom throttling and ad blocking.', 'ultimate-seo-assistant' ); ?></p>

			<div class="useoa-grid-2 useoa-mb-12">
				<div class="useoa-field">
					<label for="useoa_pagespeed_api_key"><?php esc_html_e( 'Google PageSpeed Insights API Key (Optional)', 'ultimate-seo-assistant' ); ?></label>
					<input type="password" id="useoa_pagespeed_api_key" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[pagespeed_api_key]" value="<?php echo esc_attr( (string) $useoa_opts['pagespeed_api_key'] ); ?>" class="useoa-input" autocomplete="off" placeholder="AIza...">
				</div>
				<div class="useoa-field">
					<label for="useoa_gtmetrix_api_key"><?php esc_html_e( 'GTmetrix REST API v2.0 Key (Optional)', 'ultimate-seo-assistant' ); ?></label>
					<input type="password" id="useoa_gtmetrix_api_key" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_api_key]" value="<?php echo esc_attr( (string) $useoa_opts['gtmetrix_api_key'] ); ?>" class="useoa-input" autocomplete="off" placeholder="Your GTmetrix API key">
				</div>
			</div>

			<div class="useoa-grid-2 useoa-mb-12">
				<div class="useoa-field">
					<label for="useoa_gtmetrix_location"><?php esc_html_e( 'GTmetrix Global Test Location', 'ultimate-seo-assistant' ); ?></label>
					<select id="useoa_gtmetrix_location" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_location]" class="useoa-select">
						<?php foreach ( $useoa_locations as $useoa_loc_id => $useoa_loc_lbl ) : ?>
							<option value="<?php echo esc_attr( $useoa_loc_id ); ?>" <?php selected( (string) $useoa_opts['gtmetrix_location'], (string) $useoa_loc_id ); ?>>
								<?php echo esc_html( $useoa_loc_lbl ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="useoa-field">
					<label for="useoa_gtmetrix_connection"><?php esc_html_e( 'GTmetrix Connection Speed Throttling', 'ultimate-seo-assistant' ); ?></label>
					<select id="useoa_gtmetrix_connection" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_connection]" class="useoa-select">
						<?php foreach ( $useoa_connections as $useoa_conn_id => $useoa_conn_lbl ) : ?>
							<option value="<?php echo esc_attr( $useoa_conn_id ); ?>" <?php selected( (string) $useoa_opts['gtmetrix_connection'], (string) $useoa_conn_id ); ?>>
								<?php echo esc_html( $useoa_conn_lbl ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="useoa-toggle-row">
				<div class="useoa-toggle-info">
					<label for="useoa_gtmetrix_adblock"><?php esc_html_e( 'Enable Ad Blocking During GTmetrix Tests', 'ultimate-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Blocks popular ad networks and trackers during GTmetrix test runs to isolate ad performance overhead.', 'ultimate-seo-assistant' ); ?></p>
				</div>
				<label class="useoa-switch">
					<input type="checkbox" id="useoa_gtmetrix_adblock" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_adblock]" value="1" <?php checked( ! empty( $useoa_opts['gtmetrix_adblock'] ) ); ?>>
					<span class="useoa-switch-track"></span>
				</label>
			</div>
		</article>

		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Scheduled Monitoring, Regression Alerts & Weekly Digest', 'ultimate-seo-assistant' ); ?></h3>
			</div>

			<div class="useoa-toggle-row">
				<div class="useoa-toggle-info">
					<label for="useoa_monitor_enabled"><?php esc_html_e( 'Enable Scheduled Performance Monitoring (WP-Cron)', 'ultimate-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Automatically tests your monitored URLs on schedule to build historical graphs and detect speed regressions early.', 'ultimate-seo-assistant' ); ?></p>
				</div>
				<label class="useoa-switch">
					<input type="checkbox" id="useoa_monitor_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_enabled]" value="1" <?php checked( ! empty( $useoa_opts['monitor_enabled'] ) ); ?>>
					<span class="useoa-switch-track"></span>
				</label>
			</div>

			<div class="useoa-grid-2 useoa-mt-12 useoa-mb-12">
				<div class="useoa-field">
					<label for="useoa_monitor_frequency"><?php esc_html_e( 'Monitoring Frequency', 'ultimate-seo-assistant' ); ?></label>
					<select id="useoa_monitor_frequency" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_frequency]" class="useoa-select">
						<option value="daily" <?php selected( (string) $useoa_opts['monitor_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'ultimate-seo-assistant' ); ?></option>
						<option value="weekly" <?php selected( (string) $useoa_opts['monitor_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly (Recommended)', 'ultimate-seo-assistant' ); ?></option>
						<option value="monthly" <?php selected( (string) $useoa_opts['monitor_frequency'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'ultimate-seo-assistant' ); ?></option>
					</select>
				</div>
				<div class="useoa-field">
					<label for="useoa_monitor_urls"><?php esc_html_e( 'Monitored URLs (up to 5, defaults to Homepage)', 'ultimate-seo-assistant' ); ?></label>
					<textarea id="useoa_monitor_urls" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_urls]" rows="2" class="useoa-textarea" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>"><?php echo esc_textarea( implode( "\n", (array) $useoa_opts['monitor_urls'] ) ); ?></textarea>
				</div>
			</div>

			<div class="useoa-toggle-row">
				<div class="useoa-toggle-info">
					<label for="useoa_alert_enabled"><?php esc_html_e( 'Enable Performance Regression Email Alerts', 'ultimate-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Emails you immediately when a test drops below your score or LCP threshold (includes 6-hour repeat suppression).', 'ultimate-seo-assistant' ); ?></p>
				</div>
				<label class="useoa-switch">
					<input type="checkbox" id="useoa_alert_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_enabled]" value="1" <?php checked( ! empty( $useoa_opts['alert_enabled'] ) ); ?>>
					<span class="useoa-switch-track"></span>
				</label>
			</div>

			<div class="useoa-grid-3 useoa-mt-12 useoa-mb-12">
				<div class="useoa-field">
					<label for="useoa_alert_email"><?php esc_html_e( 'Alert & Digest Recipient Email', 'ultimate-seo-assistant' ); ?></label>
					<input type="email" id="useoa_alert_email" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_email]" value="<?php echo esc_attr( (string) $useoa_opts['alert_email'] ); ?>" class="useoa-input" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email', '' ) ); ?>">
				</div>
				<div class="useoa-field">
					<label for="useoa_alert_score_threshold"><?php esc_html_e( 'Alert if Score Drops Below (10-99)', 'ultimate-seo-assistant' ); ?></label>
					<input type="number" id="useoa_alert_score_threshold" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_score_threshold]" value="<?php echo esc_attr( (string) (int) $useoa_opts['alert_score_threshold'] ); ?>" min="10" max="99" class="useoa-input">
				</div>
				<div class="useoa-field">
					<label for="useoa_alert_lcp_threshold"><?php esc_html_e( 'Alert if LCP Exceeds (ms, e.g. 2500)', 'ultimate-seo-assistant' ); ?></label>
					<input type="number" id="useoa_alert_lcp_threshold" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_lcp_threshold]" value="<?php echo esc_attr( (string) (int) $useoa_opts['alert_lcp_threshold'] ); ?>" min="500" max="10000" step="100" class="useoa-input">
				</div>
			</div>

			<div class="useoa-toggle-row">
				<div class="useoa-toggle-info">
					<label for="useoa_weekly_digest_enabled"><?php esc_html_e( 'Send Weekly Performance Digest Email', 'ultimate-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Delivers a weekly summary of grades, Performance/Structure trends, and Core Web Vitals directly to your inbox.', 'ultimate-seo-assistant' ); ?></p>
				</div>
				<label class="useoa-switch">
					<input type="checkbox" id="useoa_weekly_digest_enabled" name="<?php echo esc_attr( ULTIMATE_SEO_ASSISTANT_OPTION_KEY ); ?>[weekly_digest_enabled]" value="1" <?php checked( ! empty( $useoa_opts['weekly_digest_enabled'] ) ); ?>>
					<span class="useoa-switch-track"></span>
				</label>
			</div>
		</article>

		<div class="useoa-form-footer">
			<button type="submit" class="useoa-btn useoa-btn-primary">
				<?php esc_html_e( 'Save Analyzer, Monitoring & Alert Settings', 'ultimate-seo-assistant' ); ?>
			</button>
		</div>
	</form>

	<?php if ( ! empty( $useoa_history ) ) : ?>
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Recent Test History', 'ultimate-seo-assistant' ); ?></h3>
				<span class="useoa-badge useoa-badge--neutral"><?php echo esc_html( count( $useoa_history ) . ' ' . __( 'runs', 'ultimate-seo-assistant' ) ); ?></span>
			</div>
			<div class="useoa-table-wrap">
				<table class="useoa-table" id="useoa-psi-history-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'URL', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Engine / Device', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Grade', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Perf', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Struct', 'ultimate-seo-assistant' ); ?></th>
							<th>LCP</th>
							<th>CLS</th>
							<th><?php esc_html_e( 'Size / Reqs', 'ultimate-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $useoa_history as $useoa_row ) : ?>
							<?php
							$useoa_row_score  = (int) ( $useoa_row['score'] ?? 0 );
							$useoa_row_struct = (int) ( $useoa_row['structure_score'] ?? $useoa_row_score );
							$useoa_row_grade  = (string) ( $useoa_row['grade'] ?? \Ultimate_SEO_Assistant\Pagespeed::score_to_grade( (int) round( $useoa_row_score * 0.7 + $useoa_row_struct * 0.3 ) ) );
							$useoa_row_cls    = $useoa_row_score >= 90 ? 'ok' : ( $useoa_row_score >= 50 ? 'warn' : 'bad' );
							$useoa_row_size   = (string) ( $useoa_row['resources']['total_formatted'] ?? '-' );
							$useoa_row_reqs   = isset( $useoa_row['resources']['total_requests'] ) && (int) $useoa_row['resources']['total_requests'] > 0
								? (string) (int) $useoa_row['resources']['total_requests'] . ' req'
								: '';
							?>
							<tr>
								<td><?php echo esc_html( (string) ( $useoa_row['tested_at'] ?? '' ) ); ?></td>
								<td class="useoa-cell-url"><?php echo esc_html( (string) ( $useoa_row['url'] ?? '' ) ); ?></td>
								<td><?php echo esc_html( strtoupper( (string) ( $useoa_row['engine'] ?? 'psi' ) ) . ' / ' . ucfirst( (string) ( $useoa_row['strategy'] ?? 'mobile' ) ) ); ?></td>
								<td><span class="useoa-badge useoa-badge--<?php echo esc_attr( $useoa_row_cls ); ?>"><?php echo esc_html( $useoa_row_grade ); ?></span></td>
								<td><?php echo esc_html( (string) $useoa_row_score ); ?></td>
								<td><?php echo esc_html( (string) $useoa_row_struct ); ?></td>
								<td><?php echo esc_html( (string) ( $useoa_row['metrics']['lcp']['display'] ?? '-' ) ); ?></td>
								<td><?php echo esc_html( (string) ( $useoa_row['metrics']['cls']['display'] ?? '-' ) ); ?></td>
								<td><?php echo esc_html( trim( $useoa_row_size . ( '' !== $useoa_row_reqs ? ' (' . $useoa_row_reqs . ')' : '' ) ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</article>
	<?php endif; ?>

	<?php if ( ! empty( $useoa_alerts ) ) : ?>
		<article class="useoa-card">
			<div class="useoa-card-head">
				<h3><?php esc_html_e( 'Regression Alert Log', 'ultimate-seo-assistant' ); ?></h3>
			</div>
			<div class="useoa-table-wrap">
				<table class="useoa-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Time', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'URL', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Grade / Score', 'ultimate-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Trigger Reason', 'ultimate-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( array_slice( $useoa_alerts, 0, 10 ) as $useoa_al ) : ?>
							<tr>
								<td><?php echo esc_html( (string) ( $useoa_al['time'] ?? '' ) ); ?></td>
								<td class="useoa-cell-url"><?php echo esc_html( (string) ( $useoa_al['url'] ?? '' ) ); ?></td>
								<td><span class="useoa-badge useoa-badge--bad"><?php echo esc_html( (string) ( $useoa_al['grade'] ?? 'F' ) . ' (' . (int) ( $useoa_al['score'] ?? 0 ) . ')' ); ?></span></td>
								<td><?php echo esc_html( (string) ( $useoa_al['reason'] ?? '' ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</article>
	<?php endif; ?>
</div>
<?php
};
