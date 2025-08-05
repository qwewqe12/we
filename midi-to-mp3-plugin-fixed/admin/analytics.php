<?php
/**
 * Pagina Analytics MIDI Converter
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$analytics = new MIDI_Converter_Analytics();
$period = sanitize_text_field($_GET['period'] ?? '30 days');
$data = $analytics->get_dashboard_data(['period' => $period]);
?>

<div class="wrap midi-converter-admin">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-chart-area"></span>
        <?php _e('MIDI Converter - Analytics', 'midi-converter'); ?>
    </h1>
    
    <hr class="wp-header-end">
    
    <!-- Filtri Periodo -->
    <div class="analytics-filters">
        <div class="period-selector">
            <label for="analytics-period">Periodo:</label>
            <select id="analytics-period" onchange="window.location.href='?page=midi-converter-analytics&period=' + this.value">
                <option value="7 days" <?php selected($period, '7 days'); ?>>Ultimi 7 giorni</option>
                <option value="30 days" <?php selected($period, '30 days'); ?>>Ultimi 30 giorni</option>
                <option value="90 days" <?php selected($period, '90 days'); ?>>Ultimi 90 giorni</option>
                <option value="1 year" <?php selected($period, '1 year'); ?>>Ultimo anno</option>
            </select>
        </div>
        
        <div class="export-actions">
            <button type="button" class="button" id="export-analytics">
                <span class="dashicons dashicons-download"></span>
                Esporta Report
            </button>
        </div>
    </div>
    
    <!-- Metriche Overview -->
    <div class="analytics-overview">
        <div class="metric-cards">
            <div class="metric-card conversions">
                <div class="metric-icon">🔄</div>
                <div class="metric-content">
                    <div class="metric-number"><?php echo number_format($data['overview']['total_conversions']); ?></div>
                    <div class="metric-label">Conversioni Totali</div>
                    <div class="metric-change positive">+<?php echo $data['overview']['trends']['conversions']; ?>%</div>
                </div>
            </div>
            
            <div class="metric-card success-rate">
                <div class="metric-icon">✅</div>
                <div class="metric-content">
                    <div class="metric-number"><?php echo $data['overview']['conversion_rate']; ?>%</div>
                    <div class="metric-label">Tasso di Successo</div>
                    <div class="metric-detail"><?php echo number_format($data['overview']['successful_conversions']); ?> riuscite</div>
                </div>
            </div>
            
            <div class="metric-card leads">
                <div class="metric-icon">📧</div>
                <div class="metric-content">
                    <div class="metric-number"><?php echo number_format($data['overview']['total_leads']); ?></div>
                    <div class="metric-label">Lead Generati</div>
                    <div class="metric-change positive">+<?php echo $data['overview']['trends']['leads']; ?>%</div>
                </div>
            </div>
            
            <div class="metric-card sessions">
                <div class="metric-icon">👥</div>
                <div class="metric-content">
                    <div class="metric-number"><?php echo number_format($data['overview']['unique_sessions']); ?></div>
                    <div class="metric-label">Sessioni Uniche</div>
                    <div class="metric-detail">Visitatori unici</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="analytics-charts">
        <div class="chart-row">
            <div class="chart-container half">
                <div class="chart-header">
                    <h3>Trend Conversioni</h3>
                    <div class="chart-legend">
                        <span class="legend-item successful">Riuscite</span>
                        <span class="legend-item failed">Fallite</span>
                    </div>
                </div>
                <div class="chart-content">
                    <canvas id="conversions-trend-chart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <div class="chart-container half">
                <div class="chart-header">
                    <h3>Funnel di Conversione</h3>
                </div>
                <div class="chart-content">
                    <div class="funnel-chart">
                        <?php $funnel = $data['conversions']['conversion_funnel']; ?>
                        <div class="funnel-step">
                            <div class="step-bar" style="width: 100%;"></div>
                            <div class="step-label">Visite Convertitore</div>
                            <div class="step-value"><?php echo number_format($funnel['converter_views']); ?></div>
                        </div>
                        <div class="funnel-step">
                            <div class="step-bar" style="width: <?php echo $funnel['converter_views'] > 0 ? ($funnel['midi_uploads'] / $funnel['converter_views']) * 100 : 0; ?>%;"></div>
                            <div class="step-label">Upload MIDI</div>
                            <div class="step-value"><?php echo number_format($funnel['midi_uploads']); ?></div>
                        </div>
                        <div class="funnel-step">
                            <div class="step-bar" style="width: <?php echo $funnel['converter_views'] > 0 ? ($funnel['conversions_started'] / $funnel['converter_views']) * 100 : 0; ?>%;"></div>
                            <div class="step-label">Conversioni Iniziate</div>
                            <div class="step-value"><?php echo number_format($funnel['conversions_started']); ?></div>
                        </div>
                        <div class="funnel-step">
                            <div class="step-bar" style="width: <?php echo $funnel['converter_views'] > 0 ? ($funnel['conversions_completed'] / $funnel['converter_views']) * 100 : 0; ?>%;"></div>
                            <div class="step-label">Conversioni Completate</div>
                            <div class="step-value"><?php echo number_format($funnel['conversions_completed']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="chart-row">
            <div class="chart-container half">
                <div class="chart-header">
                    <h3>SoundFont Popolari</h3>
                </div>
                <div class="chart-content">
                    <canvas id="soundfonts-popularity-chart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <div class="chart-container half">
                <div class="chart-header">
                    <h3>Fonti Lead</h3>
                </div>
                <div class="chart-content">
                    <canvas id="lead-sources-chart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tabelle Dettagliate -->
    <div class="analytics-tables">
        <div class="table-container">
            <div class="table-header">
                <h3>Performance SoundFont</h3>
            </div>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>SoundFont</th>
                        <th>Utilizzi</th>
                        <th>Tempo Medio</th>
                        <th>Tasso Successo</th>
                        <th>Errori</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['conversions']['performance_metrics'])): ?>
                        <?php foreach ($data['conversions']['performance_metrics'] as $performance): ?>
                            <?php 
                            $successRate = $performance->total_conversions > 0 ? 
                                ($performance->successful / $performance->total_conversions) * 100 : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong>SoundFont #<?php echo esc_html($performance->soundfont_id); ?></strong>
                                </td>
                                <td><?php echo number_format($performance->total_conversions); ?></td>
                                <td><?php echo number_format($performance->avg_time, 2); ?>s</td>
                                <td>
                                    <span class="success-rate <?php echo $successRate >= 90 ? 'high' : ($successRate >= 70 ? 'medium' : 'low'); ?>">
                                        <?php echo number_format($successRate, 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php if ($performance->failed > 0): ?>
                                        <span class="error-count"><?php echo number_format($performance->failed); ?></span>
                                    <?php else: ?>
                                        <span class="no-errors">0</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">Nessun dato disponibile per il periodo selezionato</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="table-container">
            <div class="table-header">
                <h3>Pagine Più Visitate</h3>
            </div>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Pagina</th>
                        <th>Visualizzazioni</th>
                        <th>% del Totale</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($data['traffic']['top_pages'])): ?>
                        <?php 
                        $totalViews = array_sum(array_column($data['traffic']['top_pages'], 'views'));
                        foreach ($data['traffic']['top_pages'] as $page): 
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($page->page_title ?: 'Pagina senza titolo'); ?></strong>
                                    <br><small><?php echo esc_html($page->page_url); ?></small>
                                </td>
                                <td><?php echo number_format($page->views); ?></td>
                                <td>
                                    <?php echo $totalViews > 0 ? number_format(($page->views / $totalViews) * 100, 1) : 0; ?>%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="no-data">Nessun dato di traffico disponibile</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Insights Section -->
    <div class="analytics-insights">
        <h3>Insights e Raccomandazioni</h3>
        
        <div class="insights-grid">
            <div class="insight-card performance">
                <div class="insight-icon">📈</div>
                <div class="insight-content">
                    <h4>Performance Conversioni</h4>
                    <p>
                        <?php if ($data['performance']['avg_conversion_time'] < 30): ?>
                            ✅ Tempi di conversione ottimi (<?php echo number_format($data['performance']['avg_conversion_time'], 1); ?>s in media)
                        <?php elseif ($data['performance']['avg_conversion_time'] < 60): ?>
                            ⚠️ Tempi di conversione accettabili (<?php echo number_format($data['performance']['avg_conversion_time'], 1); ?>s in media)
                        <?php else: ?>
                            ❌ Tempi di conversione lenti (<?php echo number_format($data['performance']['avg_conversion_time'], 1); ?>s in media)
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <div class="insight-card errors">
                <div class="insight-icon">⚠️</div>
                <div class="insight-content">
                    <h4>Tasso di Errore</h4>
                    <p>
                        <?php if ($data['performance']['error_rate'] < 5): ?>
                            ✅ Tasso di errore basso (<?php echo $data['performance']['error_rate']; ?>%)
                        <?php elseif ($data['performance']['error_rate'] < 15): ?>
                            ⚠️ Tasso di errore moderato (<?php echo $data['performance']['error_rate']; ?>%)
                        <?php else: ?>
                            ❌ Tasso di errore alto (<?php echo $data['performance']['error_rate']; ?>%) - Verificare configurazione
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <div class="insight-card leads">
                <div class="insight-icon">🎯</div>
                <div class="insight-content">
                    <h4>Conversione Lead</h4>
                    <p>
                        <?php 
                        $leadConversionRate = $data['overview']['unique_sessions'] > 0 ? 
                            ($data['overview']['total_leads'] / $data['overview']['unique_sessions']) * 100 : 0;
                        ?>
                        Tasso di conversione lead: <?php echo number_format($leadConversionRate, 1); ?>%
                        <?php if ($leadConversionRate < 10): ?>
                            - Considera di migliorare il form di lead capture
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Carica charts
    loadAnalyticsCharts();
    
    // Export analytics
    $('#export-analytics').on('click', function() {
        exportAnalyticsReport();
    });
    
    function loadAnalyticsCharts() {
        const chartData = <?php echo json_encode($data); ?>;
        
        // Conversions trend chart
        createConversionsTrendChart(chartData.conversions.daily_stats);
        
        // SoundFonts popularity chart
        createSoundFontsChart(chartData.soundfonts.popular_soundfonts);
        
        // Lead sources chart
        createLeadSourcesChart(chartData.leads.leads_by_source);
    }
    
    function createConversionsTrendChart(data) {
        const ctx = document.getElementById('conversions-trend-chart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(item => {
                    const date = new Date(item.date);
                    return date.toLocaleDateString('it-IT', {month: 'short', day: 'numeric'});
                }),
                datasets: [{
                    label: 'Riuscite',
                    data: data.map(item => item.successful_conversions),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.1
                }, {
                    label: 'Fallite',
                    data: data.map(item => item.failed_conversions),
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    function createSoundFontsChart(data) {
        const ctx = document.getElementById('soundfonts-popularity-chart').getContext('2d');
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.slice(0, 8).map(item => item.name),
                datasets: [{
                    label: 'Utilizzi',
                    data: data.slice(0, 8).map(item => item.usage_count),
                    backgroundColor: '#6366f1',
                    borderColor: '#4f46e5',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
    
    function createLeadSourcesChart(data) {
        const ctx = document.getElementById('lead-sources-chart').getContext('2d');
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.map(item => item.source),
                datasets: [{
                    data: data.map(item => item.count),
                    backgroundColor: [
                        '#6366f1', '#8b5cf6', '#06b6d4', '#10b981',
                        '#f59e0b', '#ef4444', '#84cc16', '#ec4899'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    function exportAnalyticsReport() {
        const button = $('#export-analytics');
        button.prop('disabled', true).text('Esportando...');
        
        // Genera report PDF o CSV
        window.open(
            '<?php echo admin_url("admin-ajax.php"); ?>?action=export_analytics_report&period=<?php echo urlencode($period); ?>&nonce=<?php echo wp_create_nonce("export_analytics"); ?>',
            '_blank'
        );
        
        setTimeout(() => {
            button.prop('disabled', false).html('<span class="dashicons dashicons-download"></span> Esporta Report');
        }, 2000);
    }
});
</script>

<style>
.analytics-filters {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.period-selector select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.analytics-overview {
    margin: 30px 0;
}

.metric-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.metric-card {
    background: white;
    padding: 24px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    gap: 16px;
}

.metric-icon {
    font-size: 32px;
    opacity: 0.8;
}

.metric-number {
    font-size: 32px;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.metric-label {
    font-size: 14px;
    color: #6b7280;
    margin: 4px 0;
}

.metric-change {
    font-size: 12px;
    font-weight: 600;
}

.metric-change.positive {
    color: #10b981;
}

.metric-change.negative {
    color: #ef4444;
}

.analytics-charts {
    margin: 40px 0;
}

.chart-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.chart-container {
    background: white;
    padding: 24px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}

.chart-container.half {
    min-height: 300px;
}

.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #e5e7eb;
}

.chart-header h3 {
    margin: 0;
    color: #1f2937;
}

.chart-legend {
    display: flex;
    gap: 16px;
}

.legend-item {
    font-size: 12px;
    position: relative;
    padding-left: 16px;
}

.legend-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 10px;
    height: 10px;
    border-radius: 50%;
}

.legend-item.successful::before {
    background: #10b981;
}

.legend-item.failed::before {
    background: #ef4444;
}

.funnel-chart {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.funnel-step {
    display: flex;
    align-items: center;
    gap: 12px;
}

.step-bar {
    height: 24px;
    background: linear-gradient(90deg, #6366f1, #8b5cf6);
    border-radius: 4px;
    min-width: 40px;
    transition: width 0.3s ease;
}

.step-label {
    flex: 1;
    font-weight: 500;
    color: #374151;
}

.step-value {
    font-weight: 600;
    color: #6366f1;
    min-width: 60px;
    text-align: right;
}

.analytics-tables {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin: 40px 0;
}

.table-container {
    background: white;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.table-header {
    padding: 20px 24px;
    background: #f8f9fa;
    border-bottom: 1px solid #e5e7eb;
}

.table-header h3 {
    margin: 0;
    color: #1f2937;
}

.success-rate.high {
    color: #10b981;
    font-weight: 600;
}

.success-rate.medium {
    color: #f59e0b;
    font-weight: 600;
}

.success-rate.low {
    color: #ef4444;
    font-weight: 600;
}

.error-count {
    color: #ef4444;
    font-weight: 600;
}

.no-errors {
    color: #10b981;
    font-weight: 600;
}

.analytics-insights {
    margin: 40px 0;
}

.analytics-insights h3 {
    color: #1f2937;
    margin-bottom: 20px;
}

.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.insight-card {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    display: flex;
    gap: 16px;
}

.insight-icon {
    font-size: 24px;
    opacity: 0.8;
}

.insight-content h4 {
    margin: 0 0 8px 0;
    color: #1f2937;
}

.insight-content p {
    margin: 0;
    color: #6b7280;
    line-height: 1.5;
}

@media (max-width: 768px) {
    .chart-row,
    .analytics-tables {
        grid-template-columns: 1fr;
    }
    
    .analytics-filters {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
}
</style>
