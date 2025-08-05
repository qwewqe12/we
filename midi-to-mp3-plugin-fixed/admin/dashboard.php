<?php
/**
 * Dashboard Amministrativo MIDI Converter
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$admin = new MIDI_Converter_Admin();
$analytics = new MIDI_Converter_Analytics();

// Ottieni metriche overview
$overview = $admin->get_overview_metrics('30 days');
$recent_conversions = $admin->get_recent_conversions(5);
$recent_leads = $admin->get_recent_leads(5);
?>

<div class="wrap midi-converter-admin">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-media-audio"></span>
        <?php _e('MIDI Converter - Dashboard', 'midi-converter'); ?>
    </h1>
    
    <hr class="wp-header-end">
    
    <!-- Quick Stats -->
    <div class="dashboard-stats">
        <div class="stat-cards">
            <div class="stat-card conversions">
                <div class="stat-icon">🔄</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($overview['conversions']['total']); ?></div>
                    <div class="stat-label">Conversioni Totali</div>
                    <div class="stat-detail">
                        <?php echo number_format($overview['conversions']['successful']); ?> completate
                    </div>
                </div>
            </div>
            
            <div class="stat-card leads">
                <div class="stat-icon">📧</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($overview['leads']['total']); ?></div>
                    <div class="stat-label">Nuovi Lead</div>
                    <div class="stat-detail">
                        <?php echo number_format($overview['leads']['with_consent']); ?> con consenso marketing
                    </div>
                </div>
            </div>
            
            <div class="stat-card soundfonts">
                <div class="stat-icon">🎼</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($overview['soundfonts']['active']); ?></div>
                    <div class="stat-label">SoundFont Attivi</div>
                    <div class="stat-detail">
                        <?php echo number_format($overview['soundfonts']['total']); ?> totali
                    </div>
                </div>
            </div>
            
            <div class="stat-card sessions">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($overview['sessions']); ?></div>
                    <div class="stat-label">Sessioni Uniche</div>
                    <div class="stat-detail">Ultimi 30 giorni</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="dashboard-charts">
        <div class="chart-container">
            <div class="chart-header">
                <h3>Conversioni Giornaliere</h3>
                <div class="chart-controls">
                    <select id="chart-period">
                        <option value="7 days">7 giorni</option>
                        <option value="30 days" selected>30 giorni</option>
                        <option value="90 days">90 giorni</option>
                    </select>
                </div>
            </div>
            <div class="chart-content">
                <canvas id="conversions-chart" width="400" height="200"></canvas>
            </div>
        </div>
        
        <div class="chart-container">
            <div class="chart-header">
                <h3>SoundFont Più Utilizzati</h3>
            </div>
            <div class="chart-content">
                <canvas id="soundfonts-chart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Tables Section -->
    <div class="dashboard-tables">
        <!-- Recent Conversions -->
        <div class="table-container">
            <div class="table-header">
                <h3>Conversioni Recenti</h3>
                <a href="<?php echo admin_url('admin.php?page=midi-converter-analytics'); ?>" class="button">
                    Vedi Tutte
                </a>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>File MIDI</th>
                        <th>SoundFont</th>
                        <th>Stato</th>
                        <th>Tempo</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_conversions)): ?>
                        <?php foreach ($recent_conversions as $conversion): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($conversion->midi_filename); ?></strong>
                                </td>
                                <td><?php echo esc_html($conversion->soundfont_name ?: 'N/A'); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo esc_attr($conversion->conversion_status); ?>">
                                        <?php 
                                        switch ($conversion->conversion_status) {
                                            case 'completed':
                                                echo '✅ Completata';
                                                break;
                                            case 'failed':
                                                echo '❌ Fallita';
                                                break;
                                            case 'pending':
                                                echo '⏳ In corso';
                                                break;
                                            default:
                                                echo esc_html($conversion->conversion_status);
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($conversion->conversion_time): ?>
                                        <?php echo number_format($conversion->conversion_time, 2); ?>s
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date_i18n('d/m/Y H:i', strtotime($conversion->created_at)); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">
                                Nessuna conversione recente
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Recent Leads -->
        <div class="table-container">
            <div class="table-header">
                <h3>Lead Recenti</h3>
                <a href="<?php echo admin_url('admin.php?page=midi-converter-leads'); ?>" class="button">
                    Gestisci Lead
                </a>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Nome</th>
                        <th>Fonte</th>
                        <th>Marketing</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_leads)): ?>
                        <?php foreach ($recent_leads as $lead): ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($lead->email); ?></strong>
                                </td>
                                <td><?php echo esc_html($lead->name ?: '-'); ?></td>
                                <td>
                                    <span class="source-badge source-<?php echo esc_attr($lead->source); ?>">
                                        <?php echo esc_html($lead->source); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($lead->marketing_consent): ?>
                                        <span class="consent-yes">✅ Sì</span>
                                    <?php else: ?>
                                        <span class="consent-no">❌ No</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date_i18n('d/m/Y H:i', strtotime($lead->created_at)); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">
                                Nessun lead recente
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="dashboard-actions">
        <div class="action-cards">
            <div class="action-card">
                <h4>Gestione SoundFont</h4>
                <p>Carica e gestisci i tuoi file SoundFont</p>
                <a href="<?php echo admin_url('admin.php?page=midi-converter-soundfonts'); ?>" class="button button-primary">
                    Gestisci SoundFont
                </a>
            </div>
            
            <div class="action-card">
                <h4>Esporta Lead</h4>
                <p>Scarica i dati dei lead in formato CSV</p>
                <button type="button" class="button button-secondary" id="quick-export-leads">
                    Esporta CSV
                </button>
            </div>
            
            <div class="action-card">
                <h4>Pulizia File</h4>
                <p>Elimina file temporanei e vecchi</p>
                <button type="button" class="button button-secondary" id="cleanup-files">
                    Pulisci File
                </button>
            </div>
            
            <div class="action-card">
                <h4>Impostazioni</h4>
                <p>Configura il plugin e le integrazioni</p>
                <a href="<?php echo admin_url('admin.php?page=midi-converter-settings'); ?>" class="button button-secondary">
                    Impostazioni
                </a>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Carica dati charts
    loadDashboardCharts();
    
    // Event handlers
    $('#chart-period').on('change', function() {
        loadDashboardCharts($(this).val());
    });
    
    $('#quick-export-leads').on('click', function() {
        exportLeads();
    });
    
    $('#cleanup-files').on('click', function() {
        cleanupFiles();
    });
    
    // Funzioni
    function loadDashboardCharts(period = '30 days') {
        $.post(ajaxurl, {
            action: 'get_dashboard_stats',
            nonce: midiConverterAdmin.nonce,
            period: period
        }, function(response) {
            if (response.success) {
                updateConversionsChart(response.data.conversions.daily_stats);
                updateSoundfontsChart(response.data.soundfonts.popular_soundfonts);
            }
        });
    }
    
    function updateConversionsChart(data) {
        const ctx = document.getElementById('conversions-chart').getContext('2d');
        
        if (window.conversionsChart) {
            window.conversionsChart.destroy();
        }
        
        window.conversionsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(item => item.date),
                datasets: [{
                    label: 'Conversioni Completate',
                    data: data.map(item => item.successful_conversions),
                    borderColor: '#2271b1',
                    backgroundColor: 'rgba(34, 113, 177, 0.1)',
                    tension: 0.1
                }, {
                    label: 'Conversioni Totali',
                    data: data.map(item => item.total_conversions),
                    borderColor: '#72aee6',
                    backgroundColor: 'rgba(114, 174, 230, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
    
    function updateSoundfontsChart(data) {
        const ctx = document.getElementById('soundfonts-chart').getContext('2d');
        
        if (window.soundfontsChart) {
            window.soundfontsChart.destroy();
        }
        
        window.soundfontsChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.map(item => item.name),
                datasets: [{
                    data: data.map(item => item.usage_count),
                    backgroundColor: [
                        '#2271b1', '#72aee6', '#00a32a', '#00ba37',
                        '#e65054', '#ff6900', '#f0b849', '#826eb4'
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
    
    function exportLeads() {
        const button = $('#quick-export-leads');
        button.prop('disabled', true).text('Esportando...');
        
        $.post(ajaxurl, {
            action: 'export_leads',
            nonce: midiConverterAdmin.nonce
        }, function(response) {
            if (response.success) {
                window.open(response.data.download_url, '_blank');
                alert('Export completato! Il download dovrebbe iniziare automaticamente.');
            } else {
                alert('Errore durante l\'export: ' + response.data.message);
            }
        }).always(function() {
            button.prop('disabled', false).text('Esporta CSV');
        });
    }
    
    function cleanupFiles() {
        const button = $('#cleanup-files');
        button.prop('disabled', true).text('Pulendo...');
        
        $.post(ajaxurl, {
            action: 'cleanup_files',
            nonce: midiConverterAdmin.nonce
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
            } else {
                alert('Errore durante la pulizia: ' + response.data.message);
            }
        }).always(function() {
            button.prop('disabled', false).text('Pulisci File');
        });
    }
});
</script>
