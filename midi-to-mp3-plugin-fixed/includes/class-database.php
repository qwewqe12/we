<?php
/**
 * Gestione database per MIDI Converter
 */

class MIDI_Converter_Database {
    
    private $table_conversions;
    private $table_leads;
    private $table_analytics;
    private $table_soundfonts;
    
    public function __construct() {
        global $wpdb;
        
        $this->table_conversions = $wpdb->prefix . 'midi_conversions';
        $this->table_leads = $wpdb->prefix . 'midi_leads';
        $this->table_analytics = $wpdb->prefix . 'midi_analytics';
        $this->table_soundfonts = $wpdb->prefix . 'midi_soundfonts';
    }
    
    /**
     * Salva conversione
     */
    public function save_conversion($data) {
        global $wpdb;
        
        $defaults = [
            'user_id' => get_current_user_id() ?: null,
            'session_id' => $this->get_session_id(),
            'conversion_status' => 'pending',
            'ip_address' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        ];
        
        $data = wp_parse_args($data, $defaults);
        
        $result = $wpdb->insert(
            $this->table_conversions,
            $data,
            [
                '%d', // user_id
                '%s', // session_id
                '%s', // midi_filename
                '%d', // soundfont_id
                '%s', // mp3_filename
                '%s', // conversion_status
                '%s', // audio_settings
                '%d', // file_size_midi
                '%d', // file_size_mp3
                '%f', // conversion_time
                '%s', // ip_address
                '%s', // user_agent
                '%s', // created_at
                '%s'  // completed_at
            ]
        );
        
        if ($result !== false) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Aggiorna conversione
     */
    public function update_conversion($conversion_id, $data) {
        global $wpdb;
        
        if (isset($data['conversion_status']) && $data['conversion_status'] === 'completed') {
            $data['completed_at'] = current_time('mysql');
        }
        
        return $wpdb->update(
            $this->table_conversions,
            $data,
            ['id' => $conversion_id],
            null,
            ['%d']
        );
    }
    
    /**
     * Ottieni conversione
     */
    public function get_conversion($conversion_id) {
        global $wpdb;
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->table_conversions} WHERE id = %d",
                $conversion_id
            )
        );
    }
    
    /**
     * Salva lead
     */
    public function save_lead($data) {
        global $wpdb;
        
        $defaults = [
            'source' => 'midi_converter',
            'marketing_consent' => 0,
            'gdpr_consent' => 0,
            'ip_address' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        ];
        
        $data = wp_parse_args($data, $defaults);
        
        // Controlla se email esiste già
        $existing = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$this->table_leads} WHERE email = %s",
                $data['email']
            )
        );
        
        if ($existing) {
            // Aggiorna record esistente
            $data['updated_at'] = current_time('mysql');
            unset($data['created_at']);
            
            $result = $wpdb->update(
                $this->table_leads,
                $data,
                ['id' => $existing],
                null,
                ['%d']
            );
            
            return $existing;
        } else {
            // Inserisci nuovo record
            $result = $wpdb->insert(
                $this->table_leads,
                $data
            );
            
            if ($result !== false) {
                return $wpdb->insert_id;
            }
        }
        
        return false;
    }
    
    /**
     * Salva evento analytics
     */
    public function save_analytics_event($event_type, $event_data = null, $additional_data = []) {
        global $wpdb;
        
        $data = [
            'event_type' => $event_type,
            'event_data' => is_array($event_data) ? json_encode($event_data) : $event_data,
            'user_id' => get_current_user_id() ?: null,
            'session_id' => $this->get_session_id(),
            'page_url' => $_SERVER['REQUEST_URI'] ?? '',
            'referrer_url' => $_SERVER['HTTP_REFERER'] ?? '',
            'ip_address' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => current_time('mysql')
        ];
        
        $data = array_merge($data, $additional_data);
        
        return $wpdb->insert(
            $this->table_analytics,
            $data
        );
    }
    
    /**
     * Salva/aggiorna SoundFont
     */
    public function save_soundfont($data) {
        global $wpdb;
        
        $defaults = [
            'is_active' => 1,
            'is_default' => 0,
            'usage_count' => 0,
            'created_at' => current_time('mysql')
        ];
        
        $data = wp_parse_args($data, $defaults);
        
        if (isset($data['id']) && $data['id']) {
            // Aggiorna
            $id = $data['id'];
            unset($data['id']);
            $data['updated_at'] = current_time('mysql');
            
            $result = $wpdb->update(
                $this->table_soundfonts,
                $data,
                ['id' => $id],
                null,
                ['%d']
            );
            
            return $id;
        } else {
            // Inserisci
            $result = $wpdb->insert(
                $this->table_soundfonts,
                $data
            );
            
            if ($result !== false) {
                return $wpdb->insert_id;
            }
        }
        
        return false;
    }
    
    /**
     * Ottieni statistiche conversioni
     */
    public function get_conversion_stats($period = '30 days') {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        return $wpdb->get_results(
            "SELECT 
                DATE(created_at) as date,
                COUNT(*) as total_conversions,
                COUNT(CASE WHEN conversion_status = 'completed' THEN 1 END) as successful_conversions,
                COUNT(CASE WHEN conversion_status = 'failed' THEN 1 END) as failed_conversions,
                AVG(conversion_time) as avg_conversion_time
            FROM {$this->table_conversions} 
            WHERE {$date_condition}
            GROUP BY DATE(created_at)
            ORDER BY date DESC"
        );
    }
    
    /**
     * Ottieni statistiche leads
     */
    public function get_lead_stats($period = '30 days') {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        return $wpdb->get_results(
            "SELECT 
                DATE(created_at) as date,
                COUNT(*) as total_leads,
                COUNT(CASE WHEN marketing_consent = 1 THEN 1 END) as marketing_consents,
                source
            FROM {$this->table_leads} 
            WHERE {$date_condition}
            GROUP BY DATE(created_at), source
            ORDER BY date DESC"
        );
    }
    
    /**
     * Ottieni SoundFont più utilizzati
     */
    public function get_popular_soundfonts($limit = 10) {
        global $wpdb;
        
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT 
                    sf.id,
                    sf.name,
                    sf.usage_count,
                    COUNT(c.id) as recent_uses
                FROM {$this->table_soundfonts} sf
                LEFT JOIN {$this->table_conversions} c ON sf.id = c.soundfont_id 
                    AND c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                WHERE sf.is_active = 1
                GROUP BY sf.id
                ORDER BY sf.usage_count DESC, recent_uses DESC
                LIMIT %d",
                $limit
            )
        );
    }
    
    /**
     * Esporta leads in CSV
     */
    public function export_leads_csv($filters = []) {
        global $wpdb;
        
        $where_conditions = ['1=1'];
        $where_values = [];
        
        if (!empty($filters['date_from'])) {
            $where_conditions[] = 'created_at >= %s';
            $where_values[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $where_conditions[] = 'created_at <= %s';
            $where_values[] = $filters['date_to'] . ' 23:59:59';
        }
        
        if (!empty($filters['source'])) {
            $where_conditions[] = 'source = %s';
            $where_values[] = $filters['source'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "SELECT 
            email,
            name,
            phone,
            company,
            source,
            soundfont_interest,
            marketing_consent,
            gdpr_consent,
            created_at
        FROM {$this->table_leads} 
        WHERE {$where_clause}
        ORDER BY created_at DESC";
        
        if (!empty($where_values)) {
            $query = $wpdb->prepare($query, $where_values);
        }
        
        return $wpdb->get_results($query, ARRAY_A);
    }
    
    /**
     * Pulisci dati vecchi
     */
    public function cleanup_old_data($days = 90) {
        global $wpdb;
        
        $date = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // Pulisci conversioni incomplete
        $wpdb->delete(
            $this->table_conversions,
            [
                'conversion_status' => 'pending',
                'created_at' => ['<', $date]
            ],
            ['%s', '%s']
        );
        
        // Pulisci eventi analytics
        $wpdb->delete(
            $this->table_analytics,
            ['created_at' => ['<', $date]],
            ['%s']
        );
        
        return true;
    }
    
    /**
     * Ottieni condizione data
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
     * Ottieni ID sessione
     */
    private function get_session_id() {
        if (!session_id()) {
            session_start();
        }
        
        if (!isset($_SESSION['midi_converter_session'])) {
            $_SESSION['midi_converter_session'] = wp_generate_uuid4();
        }
        
        return $_SESSION['midi_converter_session'];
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
}
