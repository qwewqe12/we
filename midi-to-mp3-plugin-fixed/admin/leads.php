<?php
/**
 * Pagina Gestione Lead MIDI Converter
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$lead_manager = new MIDI_Converter_Lead_Manager();

// Gestione azioni
if (isset($_POST['action']) && wp_verify_nonce($_POST['_wpnonce'], 'midi_converter_leads')) {
    switch ($_POST['action']) {
        case 'export_leads':
            $filters = [
                'date_from' => sanitize_text_field($_POST['date_from'] ?? ''),
                'date_to' => sanitize_text_field($_POST['date_to'] ?? ''),
                'source' => sanitize_text_field($_POST['source'] ?? '')
            ];
            $export_result = $lead_manager->generate_leads_csv($filters);
            if ($export_result) {
                wp_redirect($export_result['url']);
                exit;
            }
            break;
    }
}

// Parametri per paginazione e filtri
$current_page = max(1, intval($_GET['paged'] ?? 1));
$per_page = 20;
$search = sanitize_text_field($_GET['search'] ?? '');
$source_filter = sanitize_text_field($_GET['source'] ?? '');
$consent_filter = sanitize_text_field($_GET['consent'] ?? '');

// Query leads
global $wpdb;
$where_conditions = ['1=1'];
$where_values = [];

if (!empty($search)) {
    $where_conditions[] = '(email LIKE %s OR name LIKE %s)';
    $where_values[] = '%' . $wpdb->esc_like($search) . '%';
    $where_values[] = '%' . $wpdb->esc_like($search) . '%';
}

if (!empty($source_filter)) {
    $where_conditions[] = 'source = %s';
    $where_values[] = $source_filter;
}

if ($consent_filter !== '') {
    $where_conditions[] = 'marketing_consent = %d';
    $where_values[] = intval($consent_filter);
}

$where_clause = implode(' AND ', $where_conditions);
$offset = ($current_page - 1) * $per_page;

// Count totale
$count_query = "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE {$where_clause}";
if (!empty($where_values)) {
    $count_query = $wpdb->prepare($count_query, $where_values);
}
$total_leads = $wpdb->get_var($count_query);

// Query leads
$leads_query = "SELECT * FROM {$wpdb->prefix}midi_leads WHERE {$where_clause} ORDER BY created_at DESC LIMIT %d OFFSET %d";
$query_values = array_merge($where_values, [$per_page, $offset]);
$leads = $wpdb->get_results($wpdb->prepare($leads_query, $query_values));

// Statistiche
$stats = $lead_manager->get_lead_statistics('30 days');
?>

<div class="wrap midi-converter-admin">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-email"></span>
        <?php _e('MIDI Converter - Gestione Lead', 'midi-converter'); ?>
    </h1>
    
    <a href="#" class="page-title-action" id="export-all-leads">Esporta Tutti</a>
    
    <hr class="wp-header-end">
    
    <!-- Statistiche Lead -->
    <div class="lead-stats">
        <div class="stat-boxes">
            <div class="stat-box total">
                <div class="stat-number"><?php echo number_format($stats['total']); ?></div>
                <div class="stat-label">Lead Totali</div>
                <div class="stat-period">Ultimi 30 giorni</div>
            </div>
            
            <div class="stat-box consent">
                <div class="stat-number"><?php echo number_format($stats['with_marketing_consent']); ?></div>
                <div class="stat-label">Con Consenso Marketing</div>
                <div class="stat-period">
                    <?php 
                    $consent_rate = $stats['total'] > 0 ? ($stats['with_marketing_consent'] / $stats['total']) * 100 : 0;
                    echo number_format($consent_rate, 1) . '% del totale';
                    ?>
                </div>
            </div>
            
            <div class="stat-box sources">
                <div class="stat-number"><?php echo count($stats['by_source']); ?></div>
                <div class="stat-label">Fonti Attive</div>
                <div class="stat-period">Canali di acquisizione</div>
            </div>
        </div>
    </div>
    
    <!-- Filtri e Ricerca -->
    <div class="leads-filters">
        <form method="get" action="">
            <input type="hidden" name="page" value="midi-converter-leads">
            
            <div class="filter-row">
                <div class="search-box">
                    <input type="search" name="search" value="<?php echo esc_attr($search); ?>" 
                           placeholder="Cerca per email o nome..." class="search-input">
                </div>
                
                <div class="filter-selects">
                    <select name="source">
                        <option value="">Tutte le fonti</option>
                        <?php foreach ($stats['by_source'] as $source_stat): ?>
                            <option value="<?php echo esc_attr($source_stat->source); ?>" 
                                    <?php selected($source_filter, $source_stat->source); ?>>
                                <?php echo esc_html(ucfirst($source_stat->source)); ?> (<?php echo $source_stat->count; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="consent">
                        <option value="">Tutti i consensi</option>
                        <option value="1" <?php selected($consent_filter, '1'); ?>>Con consenso marketing</option>
                        <option value="0" <?php selected($consent_filter, '0'); ?>>Senza consenso marketing</option>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="button">Filtra</button>
                    <a href="<?php echo admin_url('admin.php?page=midi-converter-leads'); ?>" class="button">Reset</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Export Avanzato -->
    <div class="export-section">
        <details>
            <summary>Esportazione Avanzata</summary>
            <form method="post" action="" class="export-form">
                <?php wp_nonce_field('midi_converter_leads'); ?>
                <input type="hidden" name="action" value="export_leads">
                
                <div class="export-filters">
                    <div class="date-range">
                        <label for="date_from">Da:</label>
                        <input type="date" name="date_from" id="date_from">
                        
                        <label for="date_to">A:</label>
                        <input type="date" name="date_to" id="date_to">
                    </div>
                    
                    <div class="export-options">
                        <label>
                            <input type="checkbox" name="include_gdpr" value="1" checked>
                            Includi informazioni GDPR
                        </label>
                        
                        <label>
                            <input type="checkbox" name="include_analytics" value="1">
                            Includi dati analytics
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="button button-primary">
                    <span class="dashicons dashicons-download"></span>
                    Esporta CSV Personalizzato
                </button>
            </form>
        </details>
    </div>
    
    <!-- Tabella Lead -->
    <div class="leads-table-container">
        <table class="wp-list-table widefat fixed striped leads-table">
            <thead>
                <tr>
                    <th class="column-email">Email</th>
                    <th class="column-name">Nome</th>
                    <th class="column-contact">Contatto</th>
                    <th class="column-source">Fonte</th>
                    <th class="column-consent">Consensi</th>
                    <th class="column-date">Data</th>
                    <th class="column-actions">Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($leads)): ?>
                    <?php foreach ($leads as $lead): ?>
                        <tr>
                            <td class="column-email">
                                <strong><?php echo esc_html($lead->email); ?></strong>
                                <?php if ($lead->marketing_consent): ?>
                                    <span class="lead-badge subscribed">Newsletter</span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="column-name">
                                <?php if (!empty($lead->name)): ?>
                                    <?php echo esc_html($lead->name); ?>
                                <?php else: ?>
                                    <span class="no-data">-</span>
                                <?php endif; ?>
                                
                                <?php if (!empty($lead->company)): ?>
                                    <br><small class="company"><?php echo esc_html($lead->company); ?></small>
                                <?php endif; ?>
                            </td>
                            
                            <td class="column-contact">
                                <?php if (!empty($lead->phone)): ?>
                                    <a href="tel:<?php echo esc_attr($lead->phone); ?>" class="phone-link">
                                        📞 <?php echo esc_html($lead->phone); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="no-data">-</span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="column-source">
                                <span class="source-badge source-<?php echo esc_attr($lead->source); ?>">
                                    <?php echo esc_html(ucfirst($lead->source)); ?>
                                </span>
                                
                                <?php if (!empty($lead->soundfont_interest)): ?>
                                    <br><small class="interest">Interessato a: <?php echo esc_html($lead->soundfont_interest); ?></small>
                                <?php endif; ?>
                            </td>
                            
                            <td class="column-consent">
                                <div class="consent-indicators">
                                    <div class="consent-item">
                                        <span class="consent-label">Marketing:</span>
                                        <?php if ($lead->marketing_consent): ?>
                                            <span class="consent-yes">✅</span>
                                        <?php else: ?>
                                            <span class="consent-no">❌</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="consent-item">
                                        <span class="consent-label">GDPR:</span>
                                        <?php if ($lead->gdpr_consent): ?>
                                            <span class="consent-yes">✅</span>
                                        <?php else: ?>
                                            <span class="consent-no">❌</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            
                            <td class="column-date">
                                <strong><?php echo date_i18n('d/m/Y', strtotime($lead->created_at)); ?></strong>
                                <br><small><?php echo date_i18n('H:i', strtotime($lead->created_at)); ?></small>
                            </td>
                            
                            <td class="column-actions">
                                <div class="lead-actions">
                                    <button type="button" class="button button-small send-email" 
                                            data-email="<?php echo esc_attr($lead->email); ?>" 
                                            data-name="<?php echo esc_attr($lead->name); ?>">
                                        <span class="dashicons dashicons-email-alt"></span>
                                    </button>
                                    
                                    <button type="button" class="button button-small view-details" 
                                            data-lead-id="<?php echo esc_attr($lead->id); ?>">
                                        <span class="dashicons dashicons-visibility"></span>
                                    </button>
                                    
                                    <button type="button" class="button button-small button-link-delete delete-lead" 
                                            data-lead-id="<?php echo esc_attr($lead->id); ?>">
                                        <span class="dashicons dashicons-trash"></span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="no-leads">
                            <div class="no-data-message">
                                <span class="dashicons dashicons-email"></span>
                                <h3>Nessun lead trovato</h3>
                                <p>Non ci sono lead che corrispondono ai filtri selezionati.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Paginazione -->
    <?php if ($total_leads > $per_page): ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                $total_pages = ceil($total_leads / $per_page);
                $page_links = paginate_links([
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => '&laquo; Precedente',
                    'next_text' => 'Successiva &raquo;',
                    'current' => $current_page,
                    'total' => $total_pages
                ]);
                echo $page_links;
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Dettagli Lead -->
<div id="lead-details-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Dettagli Lead</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <div id="lead-details-content"></div>
        </div>
    </div>
</div>

<!-- Modal Invio Email -->
<div id="send-email-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Invia Email</h3>
            <button type="button" class="modal-close">&times;</button>
        </div>
        <div class="modal-body">
            <form id="send-email-form">
                <div class="form-field">
                    <label for="email-to">A:</label>
                    <input type="email" id="email-to" readonly>
                </div>
                
                <div class="form-field">
                    <label for="email-subject">Oggetto:</label>
                    <input type="text" id="email-subject" value="Grazie per il tuo interesse">
                </div>
                
                <div class="form-field">
                    <label for="email-message">Messaggio:</label>
                    <textarea id="email-message" rows="6"></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="button button-primary" id="send-email-btn">
                        Invia Email
                    </button>
                    <button type="button" class="button modal-close">Annulla</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Export tutti i lead
    $('#export-all-leads').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        button.text('Esportando...');
        
        $.post(ajaxurl, {
            action: 'export_leads',
            nonce: midiConverterAdmin.nonce
        }, function(response) {
            if (response.success) {
                window.open(response.data.download_url, '_blank');
                button.text('Esporta Tutti');
            } else {
                alert('Errore durante l\'export: ' + response.data.message);
                button.text('Esporta Tutti');
            }
        });
    });
    
    // Visualizza dettagli lead
    $('.view-details').on('click', function() {
        const leadId = $(this).data('lead-id');
        
        $.post(ajaxurl, {
            action: 'get_lead_details',
            lead_id: leadId,
            nonce: midiConverterAdmin.nonce
        }, function(response) {
            if (response.success) {
                $('#lead-details-content').html(response.data.html);
                $('#lead-details-modal').show();
            }
        });
    });
    
    // Invia email
    $('.send-email').on('click', function() {
        const email = $(this).data('email');
        const name = $(this).data('name');
        
        $('#email-to').val(email);
        $('#email-message').val(`Ciao ${name || ''},\n\nGrazie per aver utilizzato il nostro convertitore MIDI. Speriamo che il nostro servizio ti sia stato utile.\n\nSe hai domande o hai bisogno di assistenza, non esitare a contattarci.\n\nCordiali saluti,\nIl team GoldMidiSF2`);
        
        $('#send-email-modal').show();
    });
    
    // Invio email
    $('#send-email-btn').on('click', function() {
        const formData = {
            action: 'send_lead_email',
            nonce: midiConverterAdmin.nonce,
            to: $('#email-to').val(),
            subject: $('#email-subject').val(),
            message: $('#email-message').val()
        };
        
        const button = $(this);
        button.prop('disabled', true).text('Inviando...');
        
        $.post(ajaxurl, formData, function(response) {
            if (response.success) {
                alert('Email inviata con successo!');
                $('#send-email-modal').hide();
            } else {
                alert('Errore durante l\'invio: ' + response.data.message);
            }
        }).always(function() {
            button.prop('disabled', false).text('Invia Email');
        });
    });
    
    // Elimina lead
    $('.delete-lead').on('click', function() {
        if (!confirm('Sei sicuro di voler eliminare questo lead?')) {
            return;
        }
        
        const leadId = $(this).data('lead-id');
        const row = $(this).closest('tr');
        
        $.post(ajaxurl, {
            action: 'delete_lead',
            lead_id: leadId,
            nonce: midiConverterAdmin.nonce
        }, function(response) {
            if (response.success) {
                row.fadeOut();
            } else {
                alert('Errore durante l\'eliminazione: ' + response.data.message);
            }
        });
    });
    
    // Chiudi modal
    $('.modal-close, .modal').on('click', function(e) {
        if (e.target === this) {
            $('.modal').hide();
        }
    });
});
</script>

<style>
.lead-stats {
    margin: 20px 0 30px 0;
}

.stat-boxes {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    text-align: center;
}

.stat-number {
    font-size: 32px;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.stat-label {
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin: 8px 0 4px 0;
}

.stat-period {
    font-size: 12px;
    color: #6b7280;
}

.leads-filters {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}

.filter-row {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 16px;
    align-items: center;
}

.search-input {
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
    width: 100%;
    max-width: 300px;
}

.filter-selects {
    display: flex;
    gap: 12px;
}

.filter-selects select {
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
}

.filter-actions {
    display: flex;
    gap: 8px;
}

.export-section {
    margin: 20px 0;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
}

.export-section summary {
    padding: 16px 20px;
    cursor: pointer;
    font-weight: 600;
    background: #f8f9fa;
    border-radius: 8px 8px 0 0;
}

.export-form {
    padding: 20px;
}

.export-filters {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 20px;
    align-items: start;
    margin-bottom: 20px;
}

.date-range {
    display: flex;
    gap: 12px;
    align-items: center;
}

.date-range input {
    padding: 6px 8px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
}

.export-options {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.export-options label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.leads-table-container {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
    margin: 20px 0;
}

.leads-table {
    margin: 0;
}

.leads-table th {
    background: #f8f9fa;
    font-weight: 600;
    padding: 12px;
}

.leads-table td {
    padding: 12px;
    vertical-align: top;
}

.lead-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    margin-left: 8px;
}

.lead-badge.subscribed {
    background: #d1fae5;
    color: #065f46;
}

.source-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.source-badge.source-midi_converter {
    background: #dbeafe;
    color: #1e40af;
}

.source-badge.source-product_page {
    background: #fef3c7;
    color: #92400e;
}

.company {
    color: #6b7280;
    font-style: italic;
}

.interest {
    color: #6366f1;
    font-style: italic;
}

.phone-link {
    color: #374151;
    text-decoration: none;
}

.phone-link:hover {
    color: #6366f1;
}

.consent-indicators {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.consent-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
}

.consent-label {
    color: #6b7280;
    min-width: 60px;
}

.consent-yes {
    color: #10b981;
}

.consent-no {
    color: #ef4444;
}

.lead-actions {
    display: flex;
    gap: 4px;
}

.lead-actions .button {
    padding: 4px 8px;
    min-height: auto;
}

.no-data {
    color: #9ca3af;
    font-style: italic;
}

.no-leads {
    text-align: center;
    padding: 40px;
}

.no-data-message {
    color: #6b7280;
}

.no-data-message .dashicons {
    font-size: 48px;
    opacity: 0.5;
    margin-bottom: 16px;
}

.no-data-message h3 {
    margin: 16px 0 8px 0;
    color: #374151;
}

.no-data-message p {
    margin: 0;
}

/* Modal Styles */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white;
    border-radius: 8px;
    max-width: 600px;
    width: 90%;
    max-height: 80%;
    overflow: hidden;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #e5e7eb;
}

.modal-header h3 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #6b7280;
}

.modal-close:hover {
    color: #374151;
}

.modal-body {
    padding: 20px;
    max-height: 400px;
    overflow-y: auto;
}

.form-field {
    margin-bottom: 16px;
}

.form-field label {
    display: block;
    margin-bottom: 4px;
    font-weight: 600;
    color: #374151;
}

.form-field input,
.form-field textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 4px;
}

.form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #e5e7eb;
}

@media (max-width: 768px) {
    .filter-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .export-filters {
        grid-template-columns: 1fr;
    }
    
    .leads-table {
        font-size: 13px;
    }
    
    .leads-table th,
    .leads-table td {
        padding: 8px;
    }
}
</style>
