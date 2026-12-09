<?php
/**
 * PageSpeed Insights & GTmetrix Full Performance Suite tab template.
 *
 * Covers GTmetrix Grade (Performance + Structure), Lab Core Web Vitals, Real User CrUX
 * Field Data (INP/LCP/CLS), Page Weight & Waterfall Summary, 16-Point GTmetrix
 * Recommendations Matrix, Global Locations & Throttling, Scheduled Monitoring,
 * Historical SVG Trend Graph, Regression Alerts, Weekly Digest, and CSV Export.
 *
 * @package Digitaluna_Technical_SEO_Assistant
 *
 * @var array<string, mixed> $dtseo_opts
 */

defined( 'ABSPATH' ) || exit;

return static function ( $dtseo_opts ) {
$dtseo_history     = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_history();
$dtseo_latest      = $dtseo_history[0] ?? null;
$dtseo_overview    = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_page_overview( $dtseo_history );
$dtseo_trend_svg   = \Digitaluna_Technical_SEO_Assistant\Pagespeed::render_trend_svg( $dtseo_history );
$dtseo_checklist   = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_recommendations_checklist();
$dtseo_alerts      = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_alert_log();
$dtseo_locations   = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_gtmetrix_locations();
$dtseo_connections = \Digitaluna_Technical_SEO_Assistant\Pagespeed::get_gtmetrix_connections();
$dtseo_passed_cnt  = count( array_filter( $dtseo_checklist, static function ( $c ) { return ! empty( $c['passed'] ); } ) );
$dtseo_has_gt_key  = '' !== trim( (string) $dtseo_opts['gtmetrix_api_key'] );
?>

<div class="dtseo-section">
	<div class="dtseo-section-header">
		<h2><?php esc_html_e( 'PageSpeed Insights & GTmetrix Analyzer', 'digitaluna-technical-seo-assistant' ); ?></h2>
		<p class="dtseo-muted"><?php esc_html_e( 'Measure GTmetrix Grade, Performance & Structure Scores, Lab Core Web Vitals, Real User CrUX Field Data (including INP), Waterfall Payload, Historical Trends, and Automated Alerts.', 'digitaluna-technical-seo-assistant' ); ?></p>
	</div>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'Run Live Performance Analysis', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<span class="dtseo-badge <?php echo $dtseo_has_gt_key ? 'dtseo-badge--ok' : 'dtseo-badge--neutral'; ?>">
				<?php echo $dtseo_has_gt_key ? esc_html__( 'PSI v5 + GTmetrix API v2.0 Ready', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Google PSI v5 (Lighthouse + CrUX) Active', 'digitaluna-technical-seo-assistant' ); ?>
			</span>
		</div>

		<div class="dtseo-psi-controls">
			<div class="dtseo-field dtseo-field--grow">
				<label for="dtseo-psi-url"><?php esc_html_e( 'Public Page URL', 'digitaluna-technical-seo-assistant' ); ?></label>
				<input type="url" id="dtseo-psi-url" class="dtseo-input" value="<?php echo esc_url( home_url( '/' ) ); ?>" placeholder="https://example.com/">
			</div>
			<div class="dtseo-field">
				<label for="dtseo-psi-engine"><?php esc_html_e( 'Engine', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo-psi-engine" class="dtseo-select">
					<option value="psi"><?php esc_html_e( 'PageSpeed Insights (Lighthouse + CrUX)', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="gtmetrix"><?php esc_html_e( 'GTmetrix API v2.0 (Global Locations)', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="dtseo-field">
				<label for="dtseo-psi-strategy"><?php esc_html_e( 'Device', 'digitaluna-technical-seo-assistant' ); ?></label>
				<select id="dtseo-psi-strategy" class="dtseo-select">
					<option value="mobile"><?php esc_html_e( 'Mobile', 'digitaluna-technical-seo-assistant' ); ?></option>
					<option value="desktop"><?php esc_html_e( 'Desktop', 'digitaluna-technical-seo-assistant' ); ?></option>
				</select>
			</div>
			<div class="dtseo-field dtseo-field--btn">
				<button type="button" class="dtseo-btn dtseo-btn-primary" id="dtseo-run-psi">
					<?php esc_html_e( 'Analyze Page', 'digitaluna-technical-seo-assistant' ); ?>
				</button>
			</div>
		</div>

		<div id="dtseo-psi-results" class="dtseo-psi-results<?php echo is_array( $dtseo_latest ) ? '' : ' is-empty'; ?>">
			<?php if ( is_array( $dtseo_latest ) ) : ?>
				<?php
				$dtseo_score  = (int) ( $dtseo_latest['score'] ?? 0 );
				$dtseo_struct = (int) ( $dtseo_latest['structure_score'] ?? $dtseo_score );
				$dtseo_grade  = (string) ( $dtseo_latest['grade'] ?? \Digitaluna_Technical_SEO_Assistant\Pagespeed::score_to_grade( (int) round( $dtseo_score * 0.7 + $dtseo_struct * 0.3 ) ) );
				$dtseo_band   = $dtseo_score >= 90 ? 'good' : ( $dtseo_score >= 50 ? 'warn' : 'poor' );
				$dtseo_s_band = $dtseo_struct >= 90 ? 'good' : ( $dtseo_struct >= 50 ? 'warn' : 'poor' );
				$dtseo_g_band = in_array( $dtseo_grade, array( 'A', 'B' ), true ) ? 'good' : ( in_array( $dtseo_grade, array( 'C', 'D' ), true ) ? 'warn' : 'poor' );
				$dtseo_m      = is_array( $dtseo_latest['metrics'] ?? null ) ? $dtseo_latest['metrics'] : array();
				$dtseo_crux   = is_array( $dtseo_latest['crux']['metrics'] ?? null ) ? $dtseo_latest['crux']['metrics'] : array();
				$dtseo_res    = is_array( $dtseo_latest['resources'] ?? null ) ? $dtseo_latest['resources'] : array();
				$dtseo_opps   = is_array( $dtseo_latest['opportunities'] ?? null ) ? $dtseo_latest['opportunities'] : array();
				?>
				<div class="dtseo-psi-summary">
					<div class="dtseo-grade-tile dtseo-grade-tile--<?php echo esc_attr( $dtseo_g_band ); ?>">
						<span><?php esc_html_e( 'GRADE', 'digitaluna-technical-seo-assistant' ); ?></span>
						<strong><?php echo esc_html( $dtseo_grade ); ?></strong>
					</div>
					<div class="dtseo-score-circle dtseo-score-circle--<?php echo esc_attr( $dtseo_band ); ?>">
						<strong><?php echo esc_html( (string) $dtseo_score ); ?></strong>
						<span><?php esc_html_e( 'PERF', 'digitaluna-technical-seo-assistant' ); ?></span>
					</div>
					<div class="dtseo-score-circle dtseo-score-circle--<?php echo esc_attr( $dtseo_s_band ); ?>">
						<strong><?php echo esc_html( (string) $dtseo_struct ); ?></strong>
						<span><?php esc_html_e( 'STRUCT', 'digitaluna-technical-seo-assistant' ); ?></span>
					</div>
					<div class="dtseo-psi-meta">
						<p class="dtseo-psi-url-display"><?php echo esc_html( (string) ( $dtseo_latest['url'] ?? '' ) ); ?></p>
						<p class="dtseo-muted">
							<?php
							echo esc_html(
								sprintf(
									'%s | %s | %s | %s',
									strtoupper( (string) ( $dtseo_latest['engine'] ?? 'psi' ) ),
									strtoupper( (string) ( $dtseo_latest['strategy'] ?? 'mobile' ) ),
									(string) ( $dtseo_latest['location'] ?? 'Lighthouse Lab' ),
									(string) ( $dtseo_latest['tested_at'] ?? '' )
								)
							);
							?>
						</p>
						<?php if ( ! empty( $dtseo_latest['report_url'] ) ) : ?>
							<p class="dtseo-mt-4">
								<a class="dtseo-text-link" href="<?php echo esc_url( (string) $dtseo_latest['report_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Open Full External Report', 'digitaluna-technical-seo-assistant' ); ?> &nearr;
								</a>
							</p>
						<?php endif; ?>
					</div>
				</div>

				<div class="dtseo-cwv-grid">
					<?php
					$dtseo_cwv_labels = array(
						'lcp'  => 'LCP',
						'fcp'  => 'FCP',
						'cls'  => 'CLS',
						'tbt'  => 'TBT',
						'si'   => 'Speed Index',
						'ttfb' => 'TTFB',
					);
					foreach ( $dtseo_cwv_labels as $dtseo_k => $dtseo_label ) :
						$dtseo_metric = is_array( $dtseo_m[ $dtseo_k ] ?? null ) ? $dtseo_m[ $dtseo_k ] : array( 'display' => '-', 'status' => 'neutral' );
						?>
						<div class="dtseo-cwv-tile dtseo-cwv-tile--<?php echo esc_attr( (string) $dtseo_metric['status'] ); ?>">
							<span class="dtseo-cwv-label"><?php echo esc_html( $dtseo_label ); ?></span>
							<strong class="dtseo-cwv-val"><?php echo esc_html( (string) $dtseo_metric['display'] ); ?></strong>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( ! empty( $dtseo_crux ) ) : ?>
					<div class="dtseo-subpanel">
						<div class="dtseo-subpanel-head">
							<h4><?php esc_html_e( 'Real User Experience (Chrome UX Report / CrUX Field Data)', 'digitaluna-technical-seo-assistant' ); ?></h4>
							<?php if ( ! empty( $dtseo_latest['crux']['overall'] ) ) : ?>
								<span class="dtseo-badge dtseo-badge--ok"><?php echo esc_html( (string) $dtseo_latest['crux']['overall'] ); ?></span>
							<?php endif; ?>
						</div>
						<div class="dtseo-cwv-grid dtseo-cwv-grid--5">
							<?php foreach ( $dtseo_crux as $dtseo_cm ) : ?>
								<div class="dtseo-cwv-tile dtseo-cwv-tile--<?php echo esc_attr( (string) ( $dtseo_cm['status'] ?? 'neutral' ) ); ?>">
									<span class="dtseo-cwv-label"><?php echo esc_html( (string) ( $dtseo_cm['label'] ?? '' ) ); ?></span>
									<strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_cm['display'] ?? '-' ) ); ?></strong>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $dtseo_res['total_bytes'] ) || ! empty( $dtseo_res['total_requests'] ) ) : ?>
					<div class="dtseo-subpanel">
						<h4><?php esc_html_e( 'Page Weight & Request Waterfall Summary', 'digitaluna-technical-seo-assistant' ); ?></h4>
						<div class="dtseo-grid-3 dtseo-mb-12">
							<div class="dtseo-cwv-tile">
								<span class="dtseo-cwv-label"><?php esc_html_e( 'Total Page Size', 'digitaluna-technical-seo-assistant' ); ?></span>
								<strong class="dtseo-cwv-val"><?php echo esc_html( (string) ( $dtseo_res['total_formatted'] ?? '-' ) ); ?></strong>
							</div>
							<div class="dtseo-cwv-tile">
								<span class="dtseo-cwv-label"><?php esc_html_e( 'Total HTTP Requests', 'digitaluna-technical-seo-assistant' ); ?></span>
								<strong class="dtseo-cwv-val"><?php echo esc_html( (string) (int) ( $dtseo_res['total_requests'] ?? 0 ) ); ?></strong>
							</div>
							<div class="dtseo-cwv-tile">
								<span class="dtseo-cwv-label"><?php esc_html_e( 'DOM Elements', 'digitaluna-technical-seo-assistant' ); ?></span>
								<strong class="dtseo-cwv-val"><?php echo esc_html( number_format_i18n( (int) ( $dtseo_res['dom_nodes'] ?? 0 ) ) ); ?></strong>
							</div>
						</div>
						<?php if ( ! empty( $dtseo_res['breakdown'] ) && is_array( $dtseo_res['breakdown'] ) ) : ?>
							<div class="dtseo-table-wrap">
								<table class="dtseo-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Resource Type', 'digitaluna-technical-seo-assistant' ); ?></th>
											<th><?php esc_html_e( 'Requests', 'digitaluna-technical-seo-assistant' ); ?></th>
											<th><?php esc_html_e( 'Transfer Size', 'digitaluna-technical-seo-assistant' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $dtseo_res['breakdown'] as $dtseo_rb ) : ?>
											<tr>
												<td><?php echo esc_html( (string) ( $dtseo_rb['type'] ?? '' ) ); ?></td>
												<td><?php echo esc_html( (string) (int) ( $dtseo_rb['requests'] ?? 0 ) ); ?></td>
												<td><?php echo esc_html( (string) ( $dtseo_rb['size'] ?? '-' ) ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $dtseo_opps ) ) : ?>
					<div class="dtseo-opps">
						<h4><?php esc_html_e( 'Top Optimization Opportunities (Ranked by Impact)', 'digitaluna-technical-seo-assistant' ); ?></h4>
						<ul class="dtseo-opps-list">
							<?php foreach ( $dtseo_opps as $dtseo_opp ) : ?>
								<li>
									<span><?php echo esc_html( (string) ( $dtseo_opp['title'] ?? '' ) ); ?></span>
									<span class="dtseo-muted"><?php echo esc_html( (string) ( $dtseo_opp['display'] ?? '' ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			<?php else : ?>
				<p class="dtseo-muted"><?php esc_html_e( 'No tests recorded yet. Enter a public URL above, choose PageSpeed Insights or GTmetrix, and click Analyze Page.', 'digitaluna-technical-seo-assistant' ); ?></p>
			<?php endif; ?>
		</div>
	</article>

	<?php if ( ! empty( $dtseo_overview ) ) : ?>
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Page Overview & Historical Performance Trend', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
					<?php wp_nonce_field( 'digitaluna_technical_seo_assistant_export_csv_action', 'digitaluna_technical_seo_assistant_export_csv_nonce' ); ?>
					<input type="hidden" name="action" value="digitaluna_technical_seo_assistant_export_csv">
					<button type="submit" class="dtseo-btn dtseo-btn-secondary">
						<?php esc_html_e( 'Export History CSV', 'digitaluna-technical-seo-assistant' ); ?>
					</button>
				</form>
			</div>

			<div class="dtseo-grid-3 dtseo-mb-16">
				<div class="dtseo-cwv-tile dtseo-cwv-tile--good">
					<span class="dtseo-cwv-label"><?php esc_html_e( 'Typical (Median)', 'digitaluna-technical-seo-assistant' ); ?></span>
					<strong class="dtseo-cwv-val">
						<?php echo esc_html( $dtseo_overview['typical_grade'] . ' (' . $dtseo_overview['typical_score'] . '/100)' ); ?>
					</strong>
				</div>
				<div class="dtseo-cwv-tile dtseo-cwv-tile--good">
					<span class="dtseo-cwv-label"><?php esc_html_e( 'Best Score', 'digitaluna-technical-seo-assistant' ); ?></span>
					<strong class="dtseo-cwv-val">
						<?php echo esc_html( $dtseo_overview['best_grade'] . ' (' . $dtseo_overview['best_score'] . '/100)' ); ?>
					</strong>
				</div>
				<div class="dtseo-cwv-tile">
					<span class="dtseo-cwv-label"><?php esc_html_e( 'Worst Score', 'digitaluna-technical-seo-assistant' ); ?></span>
					<strong class="dtseo-cwv-val">
						<?php echo esc_html( $dtseo_overview['worst_grade'] . ' (' . $dtseo_overview['worst_score'] . '/100)' ); ?>
					</strong>
				</div>
			</div>

			<div id="dtseo-trend-chart-wrap" class="dtseo-trend-wrap">
				<?php if ( '' !== $dtseo_trend_svg ) : ?>
					<div class="dtseo-trend-legend">
						<span class="dtseo-legend-item"><i class="dtseo-dot dtseo-dot--blue"></i> <?php esc_html_e( 'Performance Score', 'digitaluna-technical-seo-assistant' ); ?></span>
						<span class="dtseo-legend-item"><i class="dtseo-dot dtseo-dot--emerald"></i> <?php esc_html_e( 'Structure Score', 'digitaluna-technical-seo-assistant' ); ?></span>
					</div>
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG generated internally with escaped values.
					echo $dtseo_trend_svg;
					?>
				<?php else : ?>
					<p class="dtseo-muted"><?php esc_html_e( 'Run at least 2 performance tests to visualize your Performance and Structure historical trend graph.', 'digitaluna-technical-seo-assistant' ); ?></p>
				<?php endif; ?>
			</div>
		</article>
	<?php endif; ?>

	<article class="dtseo-card">
		<div class="dtseo-card-head">
			<h3><?php esc_html_e( 'GTmetrix & Lighthouse Recommendations Checklist', 'digitaluna-technical-seo-assistant' ); ?></h3>
			<span class="dtseo-badge <?php echo $dtseo_passed_cnt >= 12 ? 'dtseo-badge--ok' : 'dtseo-badge--warn'; ?>">
				<?php echo esc_html( $dtseo_passed_cnt . ' / ' . count( $dtseo_checklist ) . ' ' . __( 'Active', 'digitaluna-technical-seo-assistant' ) ); ?>
			</span>
		</div>
		<p class="dtseo-muted dtseo-mb-12"><?php esc_html_e( 'Live readiness checklist mapped directly to GTmetrix Lighthouse, Core Web Vitals, PageSpeed, and YSlow performance audits.', 'digitaluna-technical-seo-assistant' ); ?></p>

		<div class="dtseo-table-wrap">
			<table class="dtseo-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'GTmetrix Audit Recommendation', 'digitaluna-technical-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Category', 'digitaluna-technical-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Impact', 'digitaluna-technical-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Status', 'digitaluna-technical-seo-assistant' ); ?></th>
						<th><?php esc_html_e( 'Action', 'digitaluna-technical-seo-assistant' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $dtseo_checklist as $dtseo_chk ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $dtseo_chk['audit'] ); ?></td>
							<td><span class="dtseo-code-tag"><?php echo esc_html( (string) $dtseo_chk['category'] ); ?></span></td>
							<td>
								<span class="dtseo-badge <?php echo 'High' === $dtseo_chk['impact'] ? 'dtseo-badge--warn' : 'dtseo-badge--neutral'; ?>">
									<?php echo esc_html( (string) $dtseo_chk['impact'] ); ?>
								</span>
							</td>
							<td>
								<span class="dtseo-badge <?php echo ! empty( $dtseo_chk['passed'] ) ? 'dtseo-badge--ok' : 'dtseo-badge--bad'; ?>">
									<?php echo ! empty( $dtseo_chk['passed'] ) ? esc_html__( 'Optimized', 'digitaluna-technical-seo-assistant' ) : esc_html__( 'Recommended', 'digitaluna-technical-seo-assistant' ); ?>
								</span>
							</td>
							<td>
								<a class="dtseo-text-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . \Digitaluna_Technical_SEO_Assistant\Admin::MENU_SLUG . '&tab=' . $dtseo_chk['tab'] ) ); ?>">
									<?php esc_html_e( 'Configure', 'digitaluna-technical-seo-assistant' ); ?> &rarr;
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</article>

	<form method="post" action="options.php" class="dtseo-form">
		<?php settings_fields( 'digitaluna_technical_seo_assistant_settings_group' ); ?>
		<input type="hidden" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[_active_tab]" value="pagespeed">

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'API Credentials & GTmetrix Test Options (Locations, Throttling & Ad Blocking)', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<p class="dtseo-muted dtseo-mb-12"><?php esc_html_e( 'Google PageSpeed Insights works free out of the box (add a Google API key to raise quotas). Add your optional GTmetrix API v2.0 key to test from global server locations with custom throttling and ad blocking.', 'digitaluna-technical-seo-assistant' ); ?></p>

			<div class="dtseo-grid-2 dtseo-mb-12">
				<div class="dtseo-field">
					<label for="dtseo_pagespeed_api_key"><?php esc_html_e( 'Google PageSpeed Insights API Key (Optional)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="password" id="dtseo_pagespeed_api_key" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[pagespeed_api_key]" value="<?php echo esc_attr( (string) $dtseo_opts['pagespeed_api_key'] ); ?>" class="dtseo-input" autocomplete="off" placeholder="AIza...">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_gtmetrix_api_key"><?php esc_html_e( 'GTmetrix REST API v2.0 Key (Optional)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="password" id="dtseo_gtmetrix_api_key" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_api_key]" value="<?php echo esc_attr( (string) $dtseo_opts['gtmetrix_api_key'] ); ?>" class="dtseo-input" autocomplete="off" placeholder="Your GTmetrix API key">
				</div>
			</div>

			<div class="dtseo-grid-2 dtseo-mb-12">
				<div class="dtseo-field">
					<label for="dtseo_gtmetrix_location"><?php esc_html_e( 'GTmetrix Global Test Location', 'digitaluna-technical-seo-assistant' ); ?></label>
					<select id="dtseo_gtmetrix_location" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_location]" class="dtseo-select">
						<?php foreach ( $dtseo_locations as $dtseo_loc_id => $dtseo_loc_lbl ) : ?>
							<option value="<?php echo esc_attr( $dtseo_loc_id ); ?>" <?php selected( (string) $dtseo_opts['gtmetrix_location'], (string) $dtseo_loc_id ); ?>>
								<?php echo esc_html( $dtseo_loc_lbl ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="dtseo-field">
					<label for="dtseo_gtmetrix_connection"><?php esc_html_e( 'GTmetrix Connection Speed Throttling', 'digitaluna-technical-seo-assistant' ); ?></label>
					<select id="dtseo_gtmetrix_connection" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_connection]" class="dtseo-select">
						<?php foreach ( $dtseo_connections as $dtseo_conn_id => $dtseo_conn_lbl ) : ?>
							<option value="<?php echo esc_attr( $dtseo_conn_id ); ?>" <?php selected( (string) $dtseo_opts['gtmetrix_connection'], (string) $dtseo_conn_id ); ?>>
								<?php echo esc_html( $dtseo_conn_lbl ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="dtseo-toggle-row">
				<div class="dtseo-toggle-info">
					<label for="dtseo_gtmetrix_adblock"><?php esc_html_e( 'Enable Ad Blocking During GTmetrix Tests', 'digitaluna-technical-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Blocks popular ad networks and trackers during GTmetrix test runs to isolate ad performance overhead.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo_gtmetrix_adblock" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[gtmetrix_adblock]" value="1" <?php checked( ! empty( $dtseo_opts['gtmetrix_adblock'] ) ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>
		</article>

		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Scheduled Monitoring, Regression Alerts & Weekly Digest', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>

			<div class="dtseo-toggle-row">
				<div class="dtseo-toggle-info">
					<label for="dtseo_monitor_enabled"><?php esc_html_e( 'Enable Scheduled Performance Monitoring (WP-Cron)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Automatically tests your monitored URLs on schedule to build historical graphs and detect speed regressions early.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo_monitor_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['monitor_enabled'] ) ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>

			<div class="dtseo-grid-2 dtseo-mt-12 dtseo-mb-12">
				<div class="dtseo-field">
					<label for="dtseo_monitor_frequency"><?php esc_html_e( 'Monitoring Frequency', 'digitaluna-technical-seo-assistant' ); ?></label>
					<select id="dtseo_monitor_frequency" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_frequency]" class="dtseo-select">
						<option value="daily" <?php selected( (string) $dtseo_opts['monitor_frequency'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'digitaluna-technical-seo-assistant' ); ?></option>
						<option value="weekly" <?php selected( (string) $dtseo_opts['monitor_frequency'], 'weekly' ); ?>><?php esc_html_e( 'Weekly (Recommended)', 'digitaluna-technical-seo-assistant' ); ?></option>
						<option value="monthly" <?php selected( (string) $dtseo_opts['monitor_frequency'], 'monthly' ); ?>><?php esc_html_e( 'Monthly', 'digitaluna-technical-seo-assistant' ); ?></option>
					</select>
				</div>
				<div class="dtseo-field">
					<label for="dtseo_monitor_urls"><?php esc_html_e( 'Monitored URLs (up to 5, defaults to Homepage)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<textarea id="dtseo_monitor_urls" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[monitor_urls]" rows="2" class="dtseo-textarea" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>"><?php echo esc_textarea( implode( "\n", (array) $dtseo_opts['monitor_urls'] ) ); ?></textarea>
				</div>
			</div>

			<div class="dtseo-toggle-row">
				<div class="dtseo-toggle-info">
					<label for="dtseo_alert_enabled"><?php esc_html_e( 'Enable Performance Regression Email Alerts', 'digitaluna-technical-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Emails you immediately when a test drops below your score or LCP threshold (includes 6-hour repeat suppression).', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo_alert_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['alert_enabled'] ) ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>

			<div class="dtseo-grid-3 dtseo-mt-12 dtseo-mb-12">
				<div class="dtseo-field">
					<label for="dtseo_alert_email"><?php esc_html_e( 'Alert & Digest Recipient Email', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="email" id="dtseo_alert_email" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_email]" value="<?php echo esc_attr( (string) $dtseo_opts['alert_email'] ); ?>" class="dtseo-input" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email', '' ) ); ?>">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_alert_score_threshold"><?php esc_html_e( 'Alert if Score Drops Below (10-99)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="number" id="dtseo_alert_score_threshold" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_score_threshold]" value="<?php echo esc_attr( (string) (int) $dtseo_opts['alert_score_threshold'] ); ?>" min="10" max="99" class="dtseo-input">
				</div>
				<div class="dtseo-field">
					<label for="dtseo_alert_lcp_threshold"><?php esc_html_e( 'Alert if LCP Exceeds (ms, e.g. 2500)', 'digitaluna-technical-seo-assistant' ); ?></label>
					<input type="number" id="dtseo_alert_lcp_threshold" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[alert_lcp_threshold]" value="<?php echo esc_attr( (string) (int) $dtseo_opts['alert_lcp_threshold'] ); ?>" min="500" max="10000" step="100" class="dtseo-input">
				</div>
			</div>

			<div class="dtseo-toggle-row">
				<div class="dtseo-toggle-info">
					<label for="dtseo_weekly_digest_enabled"><?php esc_html_e( 'Send Weekly Performance Digest Email', 'digitaluna-technical-seo-assistant' ); ?></label>
					<p><?php esc_html_e( 'Delivers a weekly summary of grades, Performance/Structure trends, and Core Web Vitals directly to your inbox.', 'digitaluna-technical-seo-assistant' ); ?></p>
				</div>
				<label class="dtseo-switch">
					<input type="checkbox" id="dtseo_weekly_digest_enabled" name="<?php echo esc_attr( DIGITALUNA_TECHNICAL_SEO_ASSISTANT_OPTION_KEY ); ?>[weekly_digest_enabled]" value="1" <?php checked( ! empty( $dtseo_opts['weekly_digest_enabled'] ) ); ?>>
					<span class="dtseo-switch-track"></span>
				</label>
			</div>
		</article>

		<div class="dtseo-form-footer">
			<button type="submit" class="dtseo-btn dtseo-btn-primary">
				<?php esc_html_e( 'Save Analyzer, Monitoring & Alert Settings', 'digitaluna-technical-seo-assistant' ); ?>
			</button>
		</div>
	</form>

	<?php if ( ! empty( $dtseo_history ) ) : ?>
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Recent Test History', 'digitaluna-technical-seo-assistant' ); ?></h3>
				<span class="dtseo-badge dtseo-badge--neutral"><?php echo esc_html( count( $dtseo_history ) . ' ' . __( 'runs', 'digitaluna-technical-seo-assistant' ) ); ?></span>
			</div>
			<div class="dtseo-table-wrap">
				<table class="dtseo-table" id="dtseo-psi-history-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Date', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'URL', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Engine / Device', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Grade', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Perf', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Struct', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th>LCP</th>
							<th>CLS</th>
							<th><?php esc_html_e( 'Size / Reqs', 'digitaluna-technical-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $dtseo_history as $dtseo_row ) : ?>
							<?php
							$dtseo_row_score  = (int) ( $dtseo_row['score'] ?? 0 );
							$dtseo_row_struct = (int) ( $dtseo_row['structure_score'] ?? $dtseo_row_score );
							$dtseo_row_grade  = (string) ( $dtseo_row['grade'] ?? \Digitaluna_Technical_SEO_Assistant\Pagespeed::score_to_grade( (int) round( $dtseo_row_score * 0.7 + $dtseo_row_struct * 0.3 ) ) );
							$dtseo_row_cls    = $dtseo_row_score >= 90 ? 'ok' : ( $dtseo_row_score >= 50 ? 'warn' : 'bad' );
							$dtseo_row_size   = (string) ( $dtseo_row['resources']['total_formatted'] ?? '-' );
							$dtseo_row_reqs   = isset( $dtseo_row['resources']['total_requests'] ) && (int) $dtseo_row['resources']['total_requests'] > 0
								? (string) (int) $dtseo_row['resources']['total_requests'] . ' req'
								: '';
							?>
							<tr>
								<td><?php echo esc_html( (string) ( $dtseo_row['tested_at'] ?? '' ) ); ?></td>
								<td class="dtseo-cell-url"><?php echo esc_html( (string) ( $dtseo_row['url'] ?? '' ) ); ?></td>
								<td><?php echo esc_html( strtoupper( (string) ( $dtseo_row['engine'] ?? 'psi' ) ) . ' / ' . ucfirst( (string) ( $dtseo_row['strategy'] ?? 'mobile' ) ) ); ?></td>
								<td><span class="dtseo-badge dtseo-badge--<?php echo esc_attr( $dtseo_row_cls ); ?>"><?php echo esc_html( $dtseo_row_grade ); ?></span></td>
								<td><?php echo esc_html( (string) $dtseo_row_score ); ?></td>
								<td><?php echo esc_html( (string) $dtseo_row_struct ); ?></td>
								<td><?php echo esc_html( (string) ( $dtseo_row['metrics']['lcp']['display'] ?? '-' ) ); ?></td>
								<td><?php echo esc_html( (string) ( $dtseo_row['metrics']['cls']['display'] ?? '-' ) ); ?></td>
								<td><?php echo esc_html( trim( $dtseo_row_size . ( '' !== $dtseo_row_reqs ? ' (' . $dtseo_row_reqs . ')' : '' ) ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</article>
	<?php endif; ?>

	<?php if ( ! empty( $dtseo_alerts ) ) : ?>
		<article class="dtseo-card">
			<div class="dtseo-card-head">
				<h3><?php esc_html_e( 'Regression Alert Log', 'digitaluna-technical-seo-assistant' ); ?></h3>
			</div>
			<div class="dtseo-table-wrap">
				<table class="dtseo-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Time', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'URL', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Grade / Score', 'digitaluna-technical-seo-assistant' ); ?></th>
							<th><?php esc_html_e( 'Trigger Reason', 'digitaluna-technical-seo-assistant' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( array_slice( $dtseo_alerts, 0, 10 ) as $dtseo_al ) : ?>
							<tr>
								<td><?php echo esc_html( (string) ( $dtseo_al['time'] ?? '' ) ); ?></td>
								<td class="dtseo-cell-url"><?php echo esc_html( (string) ( $dtseo_al['url'] ?? '' ) ); ?></td>
								<td><span class="dtseo-badge dtseo-badge--bad"><?php echo esc_html( (string) ( $dtseo_al['grade'] ?? 'F' ) . ' (' . (int) ( $dtseo_al['score'] ?? 0 ) . ')' ); ?></span></td>
								<td><?php echo esc_html( (string) ( $dtseo_al['reason'] ?? '' ) ); ?></td>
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
