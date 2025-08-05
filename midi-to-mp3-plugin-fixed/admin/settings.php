<?php
/**
 * Pagina Impostazioni MIDI Converter
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Salva impostazioni
if (isset($_POST['submit']) && wp_verify_nonce($_POST['_wpnonce'], 'midi_converter_settings')) {
    $settings = $_POST['midi_converter_settings'] ?? [];
    $admin = new MIDI_Converter_Admin();
    $sanitized = $admin->sanitize_settings($settings);
    
    update_option('midi_converter_settings', $sanitized);
    echo '<div class="notice notice-success"><p>Impostazioni salvate con successo!</p></div>';
}

$settings = get_option('midi_converter_settings', []);
?>

<div class="wrap midi-converter-admin">
    <h1 class="wp-heading-inline">
        <span class="dashicons dashicons-admin-settings"></span>
        <?php _e('MIDI Converter - Impostazioni', 'midi-converter'); ?>
    </h1>
    
    <hr class="wp-header-end">
    
    <form method="post" action="">
        <?php wp_nonce_field('midi_converter_settings'); ?>
        
        <div class="settings-tabs">
            <nav class="nav-tab-wrapper">
                <a href="#general" class="nav-tab nav-tab-active">Generali</a>
                <a href="#email" class="nav-tab">Email</a>
                <a href="#marketing" class="nav-tab">Marketing</a>
                <a href="#advanced" class="nav-tab">Avanzate</a>
            </nav>
            
            <!-- Tab Generali -->
            <div id="general" class="tab-content active">
                <h2>Impostazioni Generali</h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="conversion_limit">Limite Conversioni per Sessione</label>
                        </th>
                        <td>
                            <input type="number" name="midi_converter_settings[conversion_limit]" id="conversion_limit" 
                                   value="<?php echo esc_attr($settings['conversion_limit'] ?? 10); ?>" 
                                   min="1" max="100" class="small-text">
                            <p class="description">
                                Numero massimo di conversioni per sessione utente. Aiuta a prevenire abusi.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="max_file_size">Dimensione Massima File MIDI (MB)</label>
                        </th>
                        <td>
                            <input type="number" name="midi_converter_settings[max_file_size]" id="max_file_size" 
                                   value="<?php echo esc_attr($settings['max_file_size'] ?? 10); ?>" 
                                   min="1" max="50" class="small-text">
                            <p class="description">
                                Dimensione massima per file MIDI in megabyte.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="require_lead_capture">Richiedi Lead Capture</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="midi_converter_settings[require_lead_capture]" 
                                       id="require_lead_capture" value="1" 
                                       <?php checked(isset($settings['require_lead_capture']) && $settings['require_lead_capture']); ?>>
                                Richiedi sempre la compilazione del form lead prima della conversione
                            </label>
                            <p class="description">
                                Se attivo, gli utenti devono fornire email e consensi prima di convertire.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="allow_guest_conversion">Permetti Conversioni Ospiti</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="midi_converter_settings[allow_guest_conversion]" 
                                       id="allow_guest_conversion" value="1" 
                                       <?php checked(isset($settings['allow_guest_conversion']) && $settings['allow_guest_conversion']); ?>>
                                Permetti conversioni senza registrazione
                            </label>
                            <p class="description">
                                Se disattivo, solo utenti registrati possono usare il convertitore.
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Tab Email -->
            <div id="email" class="tab-content">
                <h2>Impostazioni Email</h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="welcome_email_enabled">Email di Benvenuto</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="midi_converter_settings[welcome_email_enabled]" 
                                       id="welcome_email_enabled" value="1" 
                                       <?php checked(isset($settings['welcome_email_enabled']) && $settings['welcome_email_enabled']); ?>>
                                Invia email di benvenuto ai nuovi lead
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="welcome_email_subject">Oggetto Email di Benvenuto</label>
                        </th>
                        <td>
                            <input type="text" name="midi_converter_settings[welcome_email_subject]" 
                                   id="welcome_email_subject" class="regular-text"
                                   value="<?php echo esc_attr($settings['welcome_email_subject'] ?? 'Benvenuto su GoldMidiSF2!'); ?>">
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="welcome_email_template">Template Email</label>
                        </th>
                        <td>
                            <?php 
                            $content = $settings['welcome_email_template'] ?? '';
                            wp_editor($content, 'welcome_email_template', [
                                'textarea_name' => 'midi_converter_settings[welcome_email_template]',
                                'textarea_rows' => 10,
                                'media_buttons' => false,
                                'teeny' => true
                            ]);
                            ?>
                            <p class="description">
                                Variabili disponibili: {{name}}, {{email}}, {{site_name}}, {{site_url}}, {{unsubscribe_url}}
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="admin_notification_email">Email Notifiche Admin</label>
                        </th>
                        <td>
                            <input type="email" name="midi_converter_settings[admin_notification_email]" 
                                   id="admin_notification_email" class="regular-text"
                                   value="<?php echo esc_attr($settings['admin_notification_email'] ?? get_option('admin_email')); ?>">
                            <p class="description">
                                Email per ricevere notifiche su nuovi lead e conversioni.
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Tab Marketing -->
            <div id="marketing" class="tab-content">
                <h2>Marketing & Analytics</h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="google_analytics_id">Google Analytics ID</label>
                        </th>
                        <td>
                            <input type="text" name="midi_converter_settings[google_analytics_id]" 
                                   id="google_analytics_id" class="regular-text"
                                   value="<?php echo esc_attr($settings['google_analytics_id'] ?? ''); ?>" 
                                   placeholder="G-XXXXXXXXXX">
                            <p class="description">
                                ID Google Analytics per tracciare conversioni e comportamenti utente.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="facebook_pixel_id">Facebook Pixel ID</label>
                        </th>
                        <td>
                            <input type="text" name="midi_converter_settings[facebook_pixel_id]" 
                                   id="facebook_pixel_id" class="regular-text"
                                   value="<?php echo esc_attr($settings['facebook_pixel_id'] ?? ''); ?>" 
                                   placeholder="1234567890">
                            <p class="description">
                                ID Facebook Pixel per remarketing e tracking conversioni.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">MailChimp Integration</th>
                        <td>
                            <fieldset>
                                <label for="mailchimp_api_key">
                                    <strong>API Key</strong><br>
                                    <input type="password" name="midi_converter_settings[mailchimp_api_key]" 
                                           id="mailchimp_api_key" class="regular-text"
                                           value="<?php echo esc_attr($settings['mailchimp_api_key'] ?? ''); ?>">
                                </label>
                                <br><br>
                                <label for="mailchimp_list_id">
                                    <strong>List ID</strong><br>
                                    <input type="text" name="midi_converter_settings[mailchimp_list_id]" 
                                           id="mailchimp_list_id" class="regular-text"
                                           value="<?php echo esc_attr($settings['mailchimp_list_id'] ?? ''); ?>">
                                </label>
                            </fieldset>
                            <p class="description">
                                Integrazione MailChimp per aggiungere automaticamente i lead alla newsletter.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="conversion_goal_value">Valore Obiettivo Conversione</label>
                        </th>
                        <td>
                            <input type="number" name="midi_converter_settings[conversion_goal_value]" 
                                   id="conversion_goal_value" class="small-text" step="0.01"
                                   value="<?php echo esc_attr($settings['conversion_goal_value'] ?? '0'); ?>">
                            <span>€</span>
                            <p class="description">
                                Valore in euro da assegnare a ogni conversione per il tracking ROI.
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Tab Avanzate -->
            <div id="advanced" class="tab-content">
                <h2>Impostazioni Avanzate</h2>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="cleanup_days">Pulizia Automatica File</label>
                        </th>
                        <td>
                            <input type="number" name="midi_converter_settings[cleanup_days]" 
                                   id="cleanup_days" class="small-text"
                                   value="<?php echo esc_attr($settings['cleanup_days'] ?? 7); ?>" 
                                   min="1" max="365">
                            <span>giorni</span>
                            <p class="description">
                                Elimina automaticamente file temporanei più vecchi di X giorni.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="debug_mode">Modalità Debug</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="midi_converter_settings[debug_mode]" 
                                       id="debug_mode" value="1" 
                                       <?php checked(isset($settings['debug_mode']) && $settings['debug_mode']); ?>>
                                Abilita log dettagliati per debug
                            </label>
                            <p class="description">
                                Attiva solo per troubleshooting. Può rallentare le performance.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="custom_css">CSS Personalizzato</label>
                        </th>
                        <td>
                            <textarea name="midi_converter_settings[custom_css]" id="custom_css" 
                                      rows="10" cols="80" class="large-text code"><?php 
                                echo esc_textarea($settings['custom_css'] ?? ''); 
                            ?></textarea>
                            <p class="description">
                                CSS personalizzato per modificare l'aspetto del convertitore.
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="remove_data_on_uninstall">Rimozione Dati</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="midi_converter_settings[remove_data_on_uninstall]" 
                                       id="remove_data_on_uninstall" value="1" 
                                       <?php checked(isset($settings['remove_data_on_uninstall']) && $settings['remove_data_on_uninstall']); ?>>
                                Elimina tutti i dati quando il plugin viene disinstallato
                            </label>
                            <p class="description">
                                <strong>Attenzione:</strong> Questa azione è irreversibile!
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <?php submit_button('Salva Impostazioni', 'primary', 'submit'); ?>
    </form>
</div>

<script>
jQuery(document).ready(function($) {
    // Tab switching
    $('.nav-tab').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this).attr('href');
        
        // Update active tab
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        
        // Show target content
        $('.tab-content').removeClass('active');
        $(target).addClass('active');
    });
    
    // Test MailChimp connection
    $('#test-mailchimp').on('click', function() {
        var apiKey = $('#mailchimp_api_key').val();
        var listId = $('#mailchimp_list_id').val();
        
        if (!apiKey || !listId) {
            alert('Inserisci API Key e List ID prima di testare.');
            return;
        }
        
        $(this).prop('disabled', true).text('Testing...');
        
        $.post(ajaxurl, {
            action: 'test_mailchimp_connection',
            nonce: midiConverterAdmin.nonce,
            api_key: apiKey,
            list_id: listId
        }, function(response) {
            if (response.success) {
                alert('Connessione MailChimp riuscita!');
            } else {
                alert('Errore connessione: ' + response.data.message);
            }
        }).always(function() {
            $('#test-mailchimp').prop('disabled', false).text('Test Connessione');
        });
    });
});
</script>

<style>
.settings-tabs {
    margin-top: 20px;
}

.tab-content {
    display: none;
    padding: 20px 0;
}

.tab-content.active {
    display: block;
}

.form-table th {
    width: 200px;
}

.nav-tab-wrapper {
    border-bottom: 1px solid #ccd0d4;
    margin-bottom: 0;
}
</style>
