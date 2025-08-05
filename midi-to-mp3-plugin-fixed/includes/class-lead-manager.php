<?php
/**
 * Gestione lead capture per MIDI Converter
 */

class MIDI_Converter_Lead_Manager {
    
    private $db;
    private $analytics;
    
    public function __construct() {
        $this->db = new MIDI_Converter_Database();
        
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        $this->analytics = new MIDI_Converter_Analytics();
    }
    
    /**
     * Salva lead con validazione GDPR
     */
    public function save_lead($data) {
        try {
            // Validazione input
            $validation = $this->validate_lead_data($data);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $validation['message']
                ];
            }
            
            // Prepara dati puliti
            $clean_data = $this->sanitize_lead_data($data);
            
            // Salva nel database
            $lead_id = $this->db->save_lead($clean_data);
            
            if ($lead_id) {
                // Traccia evento analytics
                $this->analytics->track_lead_form_submit($lead_id, $clean_data['source']);
                
                // Invia email di benvenuto se consenso marketing
                if ($clean_data['marketing_consent']) {
                    $this->send_welcome_email($clean_data);
                }
                
                // Integrazione newsletter se configurata
                $this->maybe_subscribe_newsletter($clean_data);
                
                return [
                    'success' => true,
                    'message' => __('Lead salvato con successo!', 'midi-converter'),
                    'lead_id' => $lead_id
                ];
            } else {
                return [
                    'success' => false,
                    'message' => __('Errore durante il salvataggio del lead', 'midi-converter')
                ];
            }
            
        } catch (Exception $e) {
            error_log('MIDI Converter Lead Save Error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('Errore interno del server', 'midi-converter')
            ];
        }
    }
    
    /**
     * Valida dati lead
     */
    private function validate_lead_data($data) {
        // Email obbligatoria e valida
        if (empty($data['email']) || !is_email($data['email'])) {
            return [
                'valid' => false,
                'message' => __('Email valida richiesta', 'midi-converter')
            ];
        }
        
        // GDPR consent obbligatorio per utenti EU
        if ($this->is_eu_user() && empty($data['gdpr_consent'])) {
            return [
                'valid' => false,
                'message' => __('Consenso GDPR richiesto', 'midi-converter')
            ];
        }
        
        // Validazione nome (se fornito)
        if (!empty($data['name']) && strlen($data['name']) > 255) {
            return [
                'valid' => false,
                'message' => __('Nome troppo lungo', 'midi-converter')
            ];
        }
        
        // Validazione telefono (se fornito)
        if (!empty($data['phone']) && !$this->validate_phone($data['phone'])) {
            return [
                'valid' => false,
                'message' => __('Formato telefono non valido', 'midi-converter')
            ];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Pulisce dati lead
     */
    private function sanitize_lead_data($data) {
        return [
            'email' => sanitize_email($data['email']),
            'name' => !empty($data['name']) ? sanitize_text_field($data['name']) : null,
            'phone' => !empty($data['phone']) ? sanitize_text_field($data['phone']) : null,
            'company' => !empty($data['company']) ? sanitize_text_field($data['company']) : null,
            'source' => !empty($data['source']) ? sanitize_text_field($data['source']) : 'midi_converter',
            'conversion_id' => !empty($data['conversion_id']) ? intval($data['conversion_id']) : null,
            'soundfont_interest' => !empty($data['soundfont_interest']) ? sanitize_text_field($data['soundfont_interest']) : null,
            'marketing_consent' => !empty($data['marketing_consent']) ? 1 : 0,
            'gdpr_consent' => !empty($data['gdpr_consent']) ? 1 : 0
        ];
    }
    
    /**
     * Invia email di benvenuto
     */
    private function send_welcome_email($lead_data) {
        $settings = get_option('midi_converter_settings', []);
        
        if (empty($settings['welcome_email_enabled'])) {
            return false;
        }
        
        $to = $lead_data['email'];
        $subject = $settings['welcome_email_subject'] ?? __('Benvenuto su GoldMidiSF2!', 'midi-converter');
        
        $message = $this->build_welcome_email_content($lead_data, $settings);
        
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_option('blogname') . ' <' . get_option('admin_email') . '>'
        ];
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Costruisce contenuto email di benvenuto
     */
    private function build_welcome_email_content($lead_data, $settings) {
        $template = $settings['welcome_email_template'] ?? $this->get_default_welcome_template();
        
        $placeholders = [
            '{{name}}' => $lead_data['name'] ?: 'Caro/a cliente',
            '{{email}}' => $lead_data['email'],
            '{{site_name}}' => get_option('blogname'),
            '{{site_url}}' => home_url(),
            '{{unsubscribe_url}}' => $this->get_unsubscribe_url($lead_data['email'])
        ];
        
        return str_replace(array_keys($placeholders), array_values($placeholders), $template);
    }
    
    /**
     * Template email di benvenuto di default
     */
    private function get_default_welcome_template() {
        return '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2c5aa0; color: white; padding: 20px; text-align: center; }
                .content { padding: 30px 20px; }
                .button { display: inline-block; background: #2c5aa0; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>Benvenuto su {{site_name}}!</h1>
                </div>
                <div class="content">
                    <p>Ciao {{name}},</p>
                    
                    <p>Grazie per aver utilizzato il nostro convertitore MIDI→MP3! Ti sei unito alla community di musicisti che utilizzano i nostri SoundFont professionali.</p>
                    
                    <p><strong>Cosa puoi fare ora:</strong></p>
                    <ul>
                        <li>🎵 Esplora la nostra collezione di SoundFont premium</li>
                        <li>🎹 Converti i tuoi file MIDI con qualità professionale</li>
                        <li>📧 Ricevi aggiornamenti sui nuovi SoundFont disponibili</li>
                        <li>💡 Accedi a tutorial e guide per musicisti</li>
                    </ul>
                    
                    <a href="{{site_url}}" class="button">Visita il nostro store</a>
                    
                    <p>Il nostro team è sempre disponibile per aiutarti a trovare i SoundFont perfetti per la tua musica.</p>
                    
                    <p>Buona musica!<br>
                    Il team {{site_name}}</p>
                </div>
                <div class="footer">
                    <p>Hai ricevuto questa email perché hai utilizzato il nostro convertitore MIDI.</p>
                    <p><a href="{{unsubscribe_url}}">Disiscriviti</a> | <a href="{{site_url}}">Visita il sito</a></p>
                </div>
            </div>
        </body>
        </html>
        ';
    }
    
    /**
     * Integrazione newsletter
     */
    private function maybe_subscribe_newsletter($lead_data) {
        if (!$lead_data['marketing_consent']) {
            return false;
        }
        
        $settings = get_option('midi_converter_settings', []);
        
        // MailChimp integration
        if (!empty($settings['mailchimp_api_key']) && !empty($settings['mailchimp_list_id'])) {
            $this->subscribe_mailchimp($lead_data, $settings);
        }
        
        // Altre integrazioni newsletter possono essere aggiunte qui
        do_action('midi_converter_newsletter_subscribe', $lead_data, $settings);
    }
    
    /**
     * Iscrizione MailChimp
     */
    private function subscribe_mailchimp($lead_data, $settings) {
        $api_key = $settings['mailchimp_api_key'];
        $list_id = $settings['mailchimp_list_id'];
        
        $datacenter = substr($api_key, strpos($api_key, '-') + 1);
        $url = 'https://' . $datacenter . '.api.mailchimp.com/3.0/lists/' . $list_id . '/members';
        
        $data = [
            'email_address' => $lead_data['email'],
            'status' => 'subscribed',
            'merge_fields' => [
                'FNAME' => $lead_data['name'] ?: '',
                'PHONE' => $lead_data['phone'] ?: '',
                'COMPANY' => $lead_data['company'] ?: ''
            ],
            'tags' => ['midi-converter']
        ];
        
        $response = wp_remote_post($url, [
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode('user:' . $api_key),
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode($data),
            'timeout' => 10
        ]);
        
        if (is_wp_error($response)) {
            error_log('MailChimp subscription error: ' . $response->get_error_message());
            return false;
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        return isset($body['id']);
    }
    
    /**
     * Ottieni leads per export
     */
    public function get_leads_for_export($filters = []) {
        return $this->db->export_leads_csv($filters);
    }
    
    /**
     * Genera CSV leads
     */
    public function generate_leads_csv($filters = []) {
        $leads = $this->get_leads_for_export($filters);
        
        if (empty($leads)) {
            return false;
        }
        
        $upload_dir = wp_upload_dir();
        $filename = 'midi-converter-leads-' . date('Y-m-d-H-i-s') . '.csv';
        $filepath = $upload_dir['path'] . '/' . $filename;
        
        $file = fopen($filepath, 'w');
        
        // Header CSV
        $headers = [
            'Email',
            'Nome',
            'Telefono',
            'Azienda',
            'Fonte',
            'SoundFont di Interesse',
            'Consenso Marketing',
            'Consenso GDPR',
            'Data Registrazione'
        ];
        fputcsv($file, $headers);
        
        // Dati
        foreach ($leads as $lead) {
            $row = [
                $lead['email'],
                $lead['name'],
                $lead['phone'],
                $lead['company'],
                $lead['source'],
                $lead['soundfont_interest'],
                $lead['marketing_consent'] ? 'Sì' : 'No',
                $lead['gdpr_consent'] ? 'Sì' : 'No',
                $lead['created_at']
            ];
            fputcsv($file, $row);
        }
        
        fclose($file);
        
        return [
            'filepath' => $filepath,
            'filename' => $filename,
            'url' => $upload_dir['url'] . '/' . $filename
        ];
    }
    
    /**
     * URL di disiscrizione
     */
    private function get_unsubscribe_url($email) {
        $hash = hash('sha256', $email . wp_salt());
        return home_url('/midi-converter/unsubscribe?email=' . urlencode($email) . '&hash=' . $hash);
    }
    
    /**
     * Gestisce disiscrizione
     */
    public function handle_unsubscribe() {
        if (!isset($_GET['email']) || !isset($_GET['hash'])) {
            wp_die(__('Link di disiscrizione non valido', 'midi-converter'));
        }
        
        $email = sanitize_email($_GET['email']);
        $provided_hash = sanitize_text_field($_GET['hash']);
        $expected_hash = hash('sha256', $email . wp_salt());
        
        if (!hash_equals($expected_hash, $provided_hash)) {
            wp_die(__('Link di disiscrizione non valido', 'midi-converter'));
        }
        
        global $wpdb;
        
        $result = $wpdb->update(
            $wpdb->prefix . 'midi_leads',
            ['marketing_consent' => 0],
            ['email' => $email],
            ['%d'],
            ['%s']
        );
        
        if ($result !== false) {
            echo '<h2>' . __('Disiscrizione completata', 'midi-converter') . '</h2>';
            echo '<p>' . __('Ti sei disiscritto con successo dalla nostra newsletter.', 'midi-converter') . '</p>';
        } else {
            echo '<h2>' . __('Errore', 'midi-converter') . '</h2>';
            echo '<p>' . __('Si è verificato un errore durante la disiscrizione.', 'midi-converter') . '</p>';
        }
        
        exit;
    }
    
    /**
     * Validazione telefono
     */
    private function validate_phone($phone) {
        // Rimuove spazi e caratteri speciali
        $clean_phone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Lunghezza minima e massima
        return strlen($clean_phone) >= 8 && strlen($clean_phone) <= 20;
    }
    
    /**
     * Controlla se utente è da EU
     */
    private function is_eu_user() {
        // Lista paesi EU
        $eu_countries = [
            'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
            'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
            'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'
        ];
        
        // Ottieni paese da IP (implementazione semplificata)
        $ip = $this->get_client_ip();
        $country_code = $this->get_country_from_ip($ip);
        
        return in_array($country_code, $eu_countries);
    }
    
    /**
     * Ottieni IP cliente
     */
    private function get_client_ip() {
        $ip_keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Ottieni paese da IP (implementazione semplificata)
     */
    private function get_country_from_ip($ip) {
        // In produzione, utilizzare un servizio di geolocalizzazione
        // Per ora, ritorna Italia di default
        return 'IT';
    }
    
    /**
     * Statistiche leads
     */
    public function get_lead_statistics($period = '30 days') {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        return [
            'total' => $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE {$date_condition}"
            ),
            'with_marketing_consent' => $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE marketing_consent = 1 AND {$date_condition}"
            ),
            'by_source' => $wpdb->get_results(
                "SELECT source, COUNT(*) as count FROM {$wpdb->prefix}midi_leads WHERE {$date_condition} GROUP BY source"
            )
        ];
    }
    
    /**
     * Condizione data per query
     */
    private function get_date_condition($period) {
        switch ($period) {
            case '7 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            case '30 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            case '90 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)';
            case '1 year':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)';
            default:
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }
    }
}
