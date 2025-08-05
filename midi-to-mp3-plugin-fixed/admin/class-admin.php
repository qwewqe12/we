<?php
/**
 * Classe Admin per MIDI Converter
 */

class MIDI_Converter_Admin {
    
    private $db;
    private $analytics;
    private $lead_manager;
    private $soundfont_manager;
    
    public function __construct() {
        $this->db = new MIDI_Converter_Database();
        
        add_action('init', array($this, 'init'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_ajax_export_leads', array($this, 'handle_export_leads'));
        add_action('wp_ajax_get_dashboard_stats', array($this, 'get_dashboard_stats'));
        add_action('wp_ajax_cleanup_files', array($this, 'handle_cleanup_files'));
    }
    
    public function init() {
        $this->analytics = new MIDI_Converter_Analytics();
        $this->lead_manager = new MIDI_Converter_Lead_Manager();
        $this->soundfont_manager = new MIDI_Converter_SoundFont_Manager();
    }
    
    public function admin_init() {
        // Registra settings
        register_setting('midi_converter_settings_group', 'midi_converter_settings', array(
            'sanitize_callback' => array($this, 'sanitize_settings')
        ));
        
        // Sezioni settings
        add_settings_section(
            'midi_converter_general',
            __('Impostazioni Generali', 'midi-converter'),
            array($this, 'general_settings_callback'),
            'midi_converter_settings'
        );
        
        add_settings_section(
            'midi_converter_email',
            __('Impostazioni Email', 'midi-converter'),
            array($this, 'email_settings_callback'),
            'midi_converter_settings'
        );
        
        add_settings_section(
            'midi_converter_marketing',
            __('Marketing & Analytics', 'midi-converter'),
            array($this, 'marketing_settings_callback'),
            'midi_converter_settings'
        );
        
        // Fields generali
        add_settings_field(
            'conversion_limit',
            __('Limite Conversioni per Sessione', 'midi-converter'),
            array($this, 'conversion_limit_field'),
            'midi_converter_settings',
            'midi_converter_general'
        );
        
        add_settings_field(
            'max_file_size',
            __('Dimensione Massima File MIDI (MB)', 'midi-converter'),
            array($this, 'max_file_size_field'),
            'midi_converter_settings',
            'midi_converter_general'
        );
        
        add_settings_field(
            'require_lead_capture',
            __('Richiedi Lead Capture', 'midi-converter'),
            array($this, 'require_lead_capture_field'),
            'midi_converter_settings',
            'midi_converter_general'
        );
        
        // Fields email
        add_settings_field(
            'welcome_email_enabled',
            __('Abilita Email di Benvenuto', 'midi-converter'),
            array($this, 'welcome_email_enabled_field'),
            'midi_converter_settings',
            'midi_converter_email'
        );
        
        add_settings_field(
            'welcome_email_subject',
            __('Oggetto Email di Benvenuto', 'midi-converter'),
            array($this, 'welcome_email_subject_field'),
            'midi_converter_settings',
            'midi_converter_email'
        );
        
        // Fields marketing
        add_settings_field(
            'google_analytics_id',
            __('Google Analytics ID', 'midi-converter'),
            array($this, 'google_analytics_id_field'),
            'midi_converter_settings',
            'midi_converter_marketing'
        );
        
        add_settings_field(
            'facebook_pixel_id',
            __('Facebook Pixel ID', 'midi-converter'),
            array($this, 'facebook_pixel_id_field'),
            'midi_converter_settings',
            'midi_converter_marketing'
        );
        
        add_settings_field(
            'mailchimp_api_key',
            __('MailChimp API Key', 'midi-converter'),
            array($this, 'mailchimp_api_key_field'),
            'midi_converter_settings',
            'midi_converter_marketing'
        );
        
        add_settings_field(
            'mailchimp_list_id',
            __('MailChimp List ID', 'midi-converter'),
            array($this, 'mailchimp_list_id_field'),
            'midi_converter_settings',
            'midi_converter_marketing'
        );
    }
    
    /**
     * Ottieni statistiche dashboard
     */
    public function get_dashboard_stats() {
        check_ajax_referer('midi_converter_admin_nonce', 'nonce');
        
        if (!current_user_can('view_midi_analytics')) {
            wp_send_json_error(['message' => __('Permessi insufficienti', 'midi-converter')]);
        }
        
        $period = sanitize_text_field($_POST['period'] ?? '30 days');
        $data = $this->analytics->get_dashboard_data(['period' => $period]);
        
        wp_send_json_success($data);
    }
    
    /**
     * Esporta leads
     */
    public function handle_export_leads() {
        check_ajax_referer('midi_converter_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_midi_converter')) {
            wp_send_json_error(['message' => __('Permessi insufficienti', 'midi-converter')]);
        }
        
        $filters = [
            'date_from' => sanitize_text_field($_POST['date_from'] ?? ''),
            'date_to' => sanitize_text_field($_POST['date_to'] ?? ''),
            'source' => sanitize_text_field($_POST['source'] ?? '')
        ];
        
        $export_result = $this->lead_manager->generate_leads_csv($filters);
        
        if ($export_result) {
            wp_send_json_success([
                'message' => __('Export completato!', 'midi-converter'),
                'download_url' => $export_result['url'],
                'filename' => $export_result['filename']
            ]);
        } else {
            wp_send_json_error(['message' => __('Nessun lead da esportare', 'midi-converter')]);
        }
    }
    
    /**
     * Pulizia file
     */
    public function handle_cleanup_files() {
        check_ajax_referer('midi_converter_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_midi_converter')) {
            wp_send_json_error(['message' => __('Permessi insufficienti', 'midi-converter')]);
        }
        
        $conversion_engine = new MIDI_Converter_Conversion_Engine();
        $deleted_count = $conversion_engine->cleanup_temp_files(24);
        
        wp_send_json_success([
            'message' => sprintf(__('Eliminati %d file temporanei', 'midi-converter'), $deleted_count)
        ]);
    }
    
    /**
     * Sanitizza settings
     */
    public function sanitize_settings($input) {
        $sanitized = [];
        
        // Impostazioni generali
        $sanitized['conversion_limit'] = intval($input['conversion_limit'] ?? 10);
        $sanitized['max_file_size'] = intval($input['max_file_size'] ?? 10);
        $sanitized['require_lead_capture'] = isset($input['require_lead_capture']) ? 1 : 0;
        
        // Email settings
        $sanitized['welcome_email_enabled'] = isset($input['welcome_email_enabled']) ? 1 : 0;
        $sanitized['welcome_email_subject'] = sanitize_text_field($input['welcome_email_subject'] ?? '');
        $sanitized['welcome_email_template'] = wp_kses_post($input['welcome_email_template'] ?? '');
        
        // Marketing settings
        $sanitized['google_analytics_id'] = sanitize_text_field($input['google_analytics_id'] ?? '');
        $sanitized['facebook_pixel_id'] = sanitize_text_field($input['facebook_pixel_id'] ?? '');
        $sanitized['mailchimp_api_key'] = sanitize_text_field($input['mailchimp_api_key'] ?? '');
        $sanitized['mailchimp_list_id'] = sanitize_text_field($input['mailchimp_list_id'] ?? '');
        
        return $sanitized;
    }
    
    // Settings callbacks
    public function general_settings_callback() {
        echo '<p>' . __('Configura le impostazioni generali del convertitore MIDI.', 'midi-converter') . '</p>';
    }
    
    public function email_settings_callback() {
        echo '<p>' . __('Configura email automatiche e comunicazioni con i lead.', 'midi-converter') . '</p>';
    }
    
    public function marketing_settings_callback() {
        echo '<p>' . __('Integra strumenti di marketing e analytics per ottimizzare le conversioni.', 'midi-converter') . '</p>';
    }
    
    // Field callbacks
    public function conversion_limit_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['conversion_limit'] ?? 10;
        echo '<input type="number" name="midi_converter_settings[conversion_limit]" value="' . esc_attr($value) . '" min="1" max="100" />';
        echo '<p class="description">' . __('Numero massimo di conversioni per sessione utente.', 'midi-converter') . '</p>';
    }
    
    public function max_file_size_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['max_file_size'] ?? 10;
        echo '<input type="number" name="midi_converter_settings[max_file_size]" value="' . esc_attr($value) . '" min="1" max="50" />';
        echo '<p class="description">' . __('Dimensione massima per file MIDI in megabyte.', 'midi-converter') . '</p>';
    }
    
    public function require_lead_capture_field() {
        $settings = get_option('midi_converter_settings', []);
        $checked = isset($settings['require_lead_capture']) && $settings['require_lead_capture'] ? 'checked' : '';
        echo '<input type="checkbox" name="midi_converter_settings[require_lead_capture]" value="1" ' . $checked . ' />';
        echo '<p class="description">' . __('Richiedi sempre la compilazione del form lead prima della conversione.', 'midi-converter') . '</p>';
    }
    
    public function welcome_email_enabled_field() {
        $settings = get_option('midi_converter_settings', []);
        $checked = isset($settings['welcome_email_enabled']) && $settings['welcome_email_enabled'] ? 'checked' : '';
        echo '<input type="checkbox" name="midi_converter_settings[welcome_email_enabled]" value="1" ' . $checked . ' />';
        echo '<p class="description">' . __('Invia email di benvenuto ai nuovi lead.', 'midi-converter') . '</p>';
    }
    
    public function welcome_email_subject_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['welcome_email_subject'] ?? __('Benvenuto su GoldMidiSF2!', 'midi-converter');
        echo '<input type="text" name="midi_converter_settings[welcome_email_subject]" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    public function google_analytics_id_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['google_analytics_id'] ?? '';
        echo '<input type="text" name="midi_converter_settings[google_analytics_id]" value="' . esc_attr($value) . '" class="regular-text" placeholder="G-XXXXXXXXXX" />';
        echo '<p class="description">' . __('ID Google Analytics per tracciare conversioni.', 'midi-converter') . '</p>';
    }
    
    public function facebook_pixel_id_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['facebook_pixel_id'] ?? '';
        echo '<input type="text" name="midi_converter_settings[facebook_pixel_id]" value="' . esc_attr($value) . '" class="regular-text" placeholder="1234567890" />';
        echo '<p class="description">' . __('ID Facebook Pixel per remarketing.', 'midi-converter') . '</p>';
    }
    
    public function mailchimp_api_key_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['mailchimp_api_key'] ?? '';
        echo '<input type="password" name="midi_converter_settings[mailchimp_api_key]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . __('API Key MailChimp per integrazione newsletter.', 'midi-converter') . '</p>';
    }
    
    public function mailchimp_list_id_field() {
        $settings = get_option('midi_converter_settings', []);
        $value = $settings['mailchimp_list_id'] ?? '';
        echo '<input type="text" name="midi_converter_settings[mailchimp_list_id]" value="' . esc_attr($value) . '" class="regular-text" />';
        echo '<p class="description">' . __('ID della lista MailChimp dove aggiungere i lead.', 'midi-converter') . '</p>';
    }
    
    /**
     * Ottieni overview metriche per widget dashboard
     */
    public function get_overview_metrics($period = '30 days') {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        return [
            'conversions' => [
                'total' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_conversions WHERE {$date_condition}"
                ),
                'successful' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_conversions WHERE conversion_status = 'completed' AND {$date_condition}"
                )
            ],
            'leads' => [
                'total' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE {$date_condition}"
                ),
                'with_consent' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE marketing_consent = 1 AND {$date_condition}"
                )
            ],
            'soundfonts' => [
                'active' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_soundfonts WHERE is_active = 1"
                ),
                'total' => $wpdb->get_var(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}midi_soundfonts"
                )
            ],
            'sessions' => $wpdb->get_var(
                "SELECT COUNT(DISTINCT session_id) FROM {$wpdb->prefix}midi_analytics WHERE {$date_condition}"
            )
        ];
    }
    
    /**
     * Ottieni conversioni recenti per tabella admin
     */
    public function get_recent_conversions($limit = 10) {
        global $wpdb;
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT 
                    c.id,
                    c.midi_filename,
                    c.conversion_status,
                    c.conversion_time,
                    c.created_at,
                    sf.name as soundfont_name
                FROM {$wpdb->prefix}midi_conversions c
                LEFT JOIN {$wpdb->prefix}midi_soundfonts sf ON c.soundfont_id = sf.id
                ORDER BY c.created_at DESC
                LIMIT %d",
                $limit
            )
        );
    }
    
    /**
     * Ottieni leads recenti
     */
    public function get_recent_leads($limit = 10) {
        global $wpdb;
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT 
                    email,
                    name,
                    source,
                    marketing_consent,
                    created_at
                FROM {$wpdb->prefix}midi_leads
                ORDER BY created_at DESC
                LIMIT %d",
                $limit
            )
        );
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
    
    /**
     * Genera report performance
     */
    public function generate_performance_report($period = '30 days') {
        $data = $this->analytics->get_dashboard_data(['period' => $period]);
        
        $report = [
            'period' => $period,
            'generated_at' => current_time('mysql'),
            'summary' => $data['overview'],
            'conversion_rate' => $data['overview']['conversion_rate'],
            'avg_conversion_time' => $data['performance']['avg_conversion_time'],
            'error_rate' => $data['performance']['error_rate'],
            'top_soundfonts' => array_slice($data['soundfonts']['popular_soundfonts'], 0, 5),
            'lead_sources' => $data['leads']['leads_by_source']
        ];
        
        return $report;
    }
    
    /**
     * Cron job pulizia automatica
     */
    public static function schedule_cleanup() {
        if (!wp_next_scheduled('midi_converter_cleanup')) {
            wp_schedule_event(time(), 'daily', 'midi_converter_cleanup');
        }
    }
    
    /**
     * Esegui pulizia automatica
     */
    public static function run_cleanup() {
        $db = new MIDI_Converter_Database();
        $conversion_engine = new MIDI_Converter_Conversion_Engine();
        $soundfont_manager = new MIDI_Converter_SoundFont_Manager();
        
        // Pulisci dati vecchi
        $db->cleanup_old_data(90);
        
        // Pulisci file temporanei
        $conversion_engine->cleanup_temp_files(24);
        
        // Pulisci SoundFont non utilizzati
        $soundfont_manager->cleanup_unused_soundfonts(30);
    }
}

// Hook per cron job
add_action('midi_converter_cleanup', array('MIDI_Converter_Admin', 'run_cleanup'));

// Attiva cron job su init
add_action('init', array('MIDI_Converter_Admin', 'schedule_cleanup'));
