<?php
/**
 * Gestione analytics per MIDI Converter
 */

class MIDI_Converter_Analytics {
    
    private $db;
    
    public function __construct() {
        $this->db = new MIDI_Converter_Database();
        
        // Hook per tracciare eventi automaticamente
        add_action('wp_footer', array($this, 'track_page_view'));
        add_action('wp_ajax_track_event', array($this, 'track_custom_event'));
        add_action('wp_ajax_nopriv_track_event', array($this, 'track_custom_event'));
    }
    
    /**
     * Traccia visualizzazione pagina
     */
    public function track_page_view() {
        if (is_admin()) return;
        
        $this->db->save_analytics_event('page_view', [
            'page_title' => get_the_title(),
            'page_type' => $this->get_page_type(),
            'is_product_page' => is_product(),
            'is_soundfont_page' => $this->is_soundfont_page()
        ]);
    }
    
    /**
     * Traccia evento personalizzato
     */
    public function track_custom_event() {
        check_ajax_referer('midi_converter_nonce', 'nonce');
        
        $event_type = sanitize_text_field($_POST['event_type']);
        $event_data = isset($_POST['event_data']) ? $_POST['event_data'] : null;
        
        $this->db->save_analytics_event($event_type, $event_data);
        
        wp_send_json_success();
    }
    
    /**
     * Traccia inizio conversione
     */
    public function track_conversion_start($conversion_id, $data) {
        $this->db->save_analytics_event('conversion_start', [
            'conversion_id' => $conversion_id,
            'soundfont_id' => $data['soundfont_id'],
            'midi_filename' => $data['midi_filename'],
            'audio_settings' => $data['audio_settings']
        ]);
    }
    
    /**
     * Traccia completamento conversione
     */
    public function track_conversion_complete($conversion_id, $conversion_time) {
        $this->db->save_analytics_event('conversion_complete', [
            'conversion_id' => $conversion_id,
            'conversion_time' => $conversion_time
        ]);
    }
    
    /**
     * Traccia errore conversione
     */
    public function track_conversion_error($conversion_id, $error_message) {
        $this->db->save_analytics_event('conversion_error', [
            'conversion_id' => $conversion_id,
            'error_message' => $error_message
        ]);
    }
    
    /**
     * Traccia download MP3
     */
    public function track_mp3_download($conversion_id, $mp3_filename) {
        $this->db->save_analytics_event('mp3_download', [
            'conversion_id' => $conversion_id,
            'mp3_filename' => $mp3_filename
        ]);
    }
    
    /**
     * Traccia form lead
     */
    public function track_lead_form_submit($lead_id, $source) {
        $this->db->save_analytics_event('lead_form_submit', [
            'lead_id' => $lead_id,
            'source' => $source
        ]);
    }
    
    /**
     * Ottieni dati dashboard
     */
    public function get_dashboard_data($params = []) {
        $period = isset($params['period']) ? $params['period'] : '30 days';
        
        return [
            'overview' => $this->get_overview_stats($period),
            'conversions' => $this->get_conversion_analytics($period),
            'leads' => $this->get_lead_analytics($period),
            'soundfonts' => $this->get_soundfont_analytics($period),
            'traffic' => $this->get_traffic_analytics($period),
            'performance' => $this->get_performance_metrics($period)
        ];
    }
    
    /**
     * Statistiche panoramica
     */
    private function get_overview_stats($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // Conversioni totali
        $conversions = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}midi_conversions WHERE {$date_condition}"
        );
        
        // Conversioni completate
        $successful_conversions = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}midi_conversions 
             WHERE conversion_status = 'completed' AND {$date_condition}"
        );
        
        // Nuovi leads
        $leads = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE {$date_condition}"
        );
        
        // Sessioni uniche
        $unique_sessions = $wpdb->get_var(
            "SELECT COUNT(DISTINCT session_id) FROM {$wpdb->prefix}midi_analytics WHERE {$date_condition}"
        );
        
        // Calcola trend confrontando con periodo precedente
        $previous_period_condition = $this->get_previous_period_condition($period);
        
        $previous_conversions = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}midi_conversions WHERE {$previous_period_condition}"
        );
        
        $previous_leads = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}midi_leads WHERE {$previous_period_condition}"
        );
        
        return [
            'total_conversions' => $conversions,
            'successful_conversions' => $successful_conversions,
            'conversion_rate' => $conversions > 0 ? round(($successful_conversions / $conversions) * 100, 2) : 0,
            'total_leads' => $leads,
            'unique_sessions' => $unique_sessions,
            'trends' => [
                'conversions' => $this->calculate_trend($conversions, $previous_conversions),
                'leads' => $this->calculate_trend($leads, $previous_leads)
            ]
        ];
    }
    
    /**
     * Analytics conversioni
     */
    private function get_conversion_analytics($period) {
        $stats = $this->db->get_conversion_stats($period);
        
        return [
            'daily_stats' => $stats,
            'popular_soundfonts' => $this->db->get_popular_soundfonts(),
            'conversion_funnel' => $this->get_conversion_funnel($period),
            'performance_metrics' => $this->get_conversion_performance($period)
        ];
    }
    
    /**
     * Analytics leads
     */
    private function get_lead_analytics($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // Leads per fonte
        $leads_by_source = $wpdb->get_results(
            "SELECT source, COUNT(*) as count 
             FROM {$wpdb->prefix}midi_leads 
             WHERE {$date_condition}
             GROUP BY source
             ORDER BY count DESC"
        );
        
        // Tasso di consenso marketing
        $marketing_consent_rate = $wpdb->get_var(
            "SELECT 
                ROUND(
                    (COUNT(CASE WHEN marketing_consent = 1 THEN 1 END) * 100.0 / COUNT(*)), 2
                ) as rate
             FROM {$wpdb->prefix}midi_leads 
             WHERE {$date_condition}"
        );
        
        return [
            'leads_by_source' => $leads_by_source,
            'marketing_consent_rate' => $marketing_consent_rate,
            'daily_stats' => $this->db->get_lead_stats($period)
        ];
    }
    
    /**
     * Analytics SoundFont
     */
    private function get_soundfont_analytics($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // SoundFont più utilizzati nel periodo
        $soundfont_usage = $wpdb->get_results(
            "SELECT 
                sf.name,
                sf.id,
                COUNT(c.id) as usage_count,
                AVG(c.conversion_time) as avg_conversion_time
             FROM {$wpdb->prefix}midi_soundfonts sf
             LEFT JOIN {$wpdb->prefix}midi_conversions c ON sf.id = c.soundfont_id AND {$date_condition}
             WHERE sf.is_active = 1
             GROUP BY sf.id
             ORDER BY usage_count DESC
             LIMIT 20"
        );
        
        return [
            'usage_stats' => $soundfont_usage,
            'popular_soundfonts' => $this->db->get_popular_soundfonts()
        ];
    }
    
    /**
     * Analytics traffico
     */
    private function get_traffic_analytics($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // Pagine più visitate
        $top_pages = $wpdb->get_results(
            "SELECT 
                JSON_EXTRACT(event_data, '$.page_title') as page_title,
                page_url,
                COUNT(*) as views
             FROM {$wpdb->prefix}midi_analytics 
             WHERE event_type = 'page_view' AND {$date_condition}
             GROUP BY page_url
             ORDER BY views DESC
             LIMIT 10"
        );
        
        // Referrer principali
        $top_referrers = $wpdb->get_results(
            "SELECT 
                referrer_url,
                COUNT(DISTINCT session_id) as unique_visitors
             FROM {$wpdb->prefix}midi_analytics 
             WHERE referrer_url != '' AND {$date_condition}
             GROUP BY referrer_url
             ORDER BY unique_visitors DESC
             LIMIT 10"
        );
        
        return [
            'top_pages' => $top_pages,
            'top_referrers' => $top_referrers
        ];
    }
    
    /**
     * Metriche performance
     */
    private function get_performance_metrics($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // Tempo medio conversione
        $avg_conversion_time = $wpdb->get_var(
            "SELECT AVG(conversion_time) 
             FROM {$wpdb->prefix}midi_conversions 
             WHERE conversion_status = 'completed' AND {$date_condition}"
        );
        
        // Tasso errori
        $error_rate = $wpdb->get_var(
            "SELECT 
                ROUND(
                    (COUNT(CASE WHEN conversion_status = 'failed' THEN 1 END) * 100.0 / COUNT(*)), 2
                ) as rate
             FROM {$wpdb->prefix}midi_conversions 
             WHERE {$date_condition}"
        );
        
        return [
            'avg_conversion_time' => round($avg_conversion_time, 2),
            'error_rate' => $error_rate
        ];
    }
    
    /**
     * Funnel di conversione
     */
    private function get_conversion_funnel($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        // Visite pagine con convertitore
        $converter_views = $wpdb->get_var(
            "SELECT COUNT(DISTINCT session_id) 
             FROM {$wpdb->prefix}midi_analytics 
             WHERE event_type = 'converter_view' AND {$date_condition}"
        );
        
        // Upload MIDI iniziati
        $midi_uploads = $wpdb->get_var(
            "SELECT COUNT(DISTINCT session_id) 
             FROM {$wpdb->prefix}midi_analytics 
             WHERE event_type = 'midi_upload_start' AND {$date_condition}"
        );
        
        // Conversioni iniziate
        $conversions_started = $wpdb->get_var(
            "SELECT COUNT(DISTINCT session_id) 
             FROM {$wpdb->prefix}midi_analytics 
             WHERE event_type = 'conversion_start' AND {$date_condition}"
        );
        
        // Conversioni completate
        $conversions_completed = $wpdb->get_var(
            "SELECT COUNT(DISTINCT session_id) 
             FROM {$wpdb->prefix}midi_analytics 
             WHERE event_type = 'conversion_complete' AND {$date_condition}"
        );
        
        return [
            'converter_views' => $converter_views,
            'midi_uploads' => $midi_uploads,
            'conversions_started' => $conversions_started,
            'conversions_completed' => $conversions_completed
        ];
    }
    
    /**
     * Performance conversioni
     */
    private function get_conversion_performance($period) {
        global $wpdb;
        
        $date_condition = $this->get_date_condition($period);
        
        return $wpdb->get_results(
            "SELECT 
                soundfont_id,
                COUNT(*) as total_conversions,
                AVG(conversion_time) as avg_time,
                COUNT(CASE WHEN conversion_status = 'completed' THEN 1 END) as successful,
                COUNT(CASE WHEN conversion_status = 'failed' THEN 1 END) as failed
             FROM {$wpdb->prefix}midi_conversions 
             WHERE {$date_condition}
             GROUP BY soundfont_id
             ORDER BY total_conversions DESC"
        );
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
     * Condizione periodo precedente
     */
    private function get_previous_period_condition($period) {
        switch ($period) {
            case '7 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)';
            case '30 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)';
            case '90 days':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 180 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)';
            case '1 year':
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 2 YEAR) AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)';
            default:
                return 'created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }
    }
    
    /**
     * Calcola trend
     */
    private function calculate_trend($current, $previous) {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        
        return round((($current - $previous) / $previous) * 100, 2);
    }
    
    /**
     * Controlla se è pagina SoundFont
     */
    private function is_soundfont_page() {
        if (!is_product()) return false;
        
        global $product;
        if (!$product) return false;
        
        $categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'slugs'));
        $soundfont_categories = ['soundfont', 'sf2', 'sfkr'];
        
        return !empty(array_intersect($soundfont_categories, $categories));
    }
    
    /**
     * Ottieni tipo pagina
     */
    private function get_page_type() {
        if (is_home()) return 'home';
        if (is_shop()) return 'shop';
        if (is_product()) return 'product';
        if (is_product_category()) return 'category';
        if (is_page()) return 'page';
        if (is_single()) return 'post';
        
        return 'other';
    }
}
