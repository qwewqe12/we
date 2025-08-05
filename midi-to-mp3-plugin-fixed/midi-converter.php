<?php
/**
 * Plugin Name: MIDI to MP3 Converter with SoundFont
 * Plugin URI: https://goldmidisf2.com
 * Description: Plugin professionale per conversione MIDI→MP3 con SoundFont personalizzati, lead capture e analytics avanzate per vendita SoundFont.
 * Version: 1.0.0
 * Author: MiniMax Agent
 * Author URI: https://goldmidisf2.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: midi-converter
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

// Definisci costanti del plugin
define('MIDI_CONVERTER_VERSION', '1.0.0');
define('MIDI_CONVERTER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MIDI_CONVERTER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MIDI_CONVERTER_PLUGIN_FILE', __FILE__);
define('MIDI_CONVERTER_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Classe principale del plugin
 */
class MidiToMp3Converter {
    
    private static $instance = null;
    
    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        register_uninstall_hook(__FILE__, array('MidiToMp3Converter', 'uninstall'));
        
        add_action('init', array($this, 'init'));
        
        // ** NOTA: L'accodamento script e stili è stato spostato in class-public.php per coerenza **
        
        add_action('wp_ajax_midi_convert', array($this, 'handle_midi_conversion'));
        add_action('wp_ajax_nopriv_midi_convert', array($this, 'handle_midi_conversion'));
        add_action('wp_ajax_save_lead', array($this, 'handle_lead_capture'));
        add_action('wp_ajax_nopriv_save_lead', array($this, 'handle_lead_capture'));
        add_action('wp_ajax_get_analytics', array($this, 'get_analytics_data'));
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Shortcode
        add_shortcode('midi_converter', array($this, 'midi_converter_shortcode'));
        
        // Widget per pagine prodotto WooCommerce
        add_action('woocommerce_single_product_summary', array($this, 'add_product_converter'), 25);
    }
    
    private function load_dependencies() {
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'includes/class-database.php';
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'includes/class-analytics.php';
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'includes/class-lead-manager.php';
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'includes/class-conversion-engine.php';
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'admin/class-admin.php';
        require_once MIDI_CONVERTER_PLUGIN_DIR . 'public/class-public.php';
    }
    
    public function init() {
        load_plugin_textdomain('midi-converter', false, dirname(MIDI_CONVERTER_PLUGIN_BASENAME) . '/languages');
        
        // Inizializza classi
        new MIDI_Converter_Database();
        new MIDI_Converter_Analytics();
        new MIDI_Converter_Lead_Manager();
        new MIDI_Converter_Admin();
        new MIDI_Converter_Public();
    }
    
    public function activate() {
        $this->create_database_tables();
        $this->create_plugin_directories();
        $this->setup_user_capabilities();
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    public static function uninstall() {
        global $wpdb;
        
        $remove_data = get_option('midi_converter_remove_data_on_uninstall', false);
        if ($remove_data) {
            $tables = [
                $wpdb->prefix . 'midi_conversions',
                $wpdb->prefix . 'midi_leads',
                $wpdb->prefix . 'midi_analytics'
            ];
            
            foreach ($tables as $table) {
                $wpdb->query("DROP TABLE IF EXISTS $table");
            }
        }
        
        delete_option('midi_converter_version');
        delete_option('midi_converter_settings');
        delete_option('midi_converter_remove_data_on_uninstall');
    }
    
    private function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        $table_conversions = $wpdb->prefix . 'midi_conversions';
        // ... (il resto della funzione create_database_tables rimane invariato)
    }
    
    private function create_plugin_directories() {
        $upload_dir = wp_upload_dir();
        $plugin_upload_dir = $upload_dir['basedir'] . '/midi-converter';
        
        $directories = [
            $plugin_upload_dir,
            $plugin_upload_dir . '/midi-files',
            $plugin_upload_dir . '/mp3-files',
            $plugin_upload_dir . '/temp'
        ];
        
        foreach ($directories as $dir) {
            if (!file_exists($dir)) {
                wp_mkdir_p($dir);
                file_put_contents($dir . '/.htaccess', 'deny from all');
            }
        }
    }
    
    private function setup_user_capabilities() {
        $admin_role = get_role('administrator');
        if ($admin_role) {
            $admin_role->add_cap('manage_midi_converter');
            $admin_role->add_cap('view_midi_analytics');
        }
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'midi-converter') === false) {
            return;
        }
        
        wp_enqueue_style('midi-converter-admin', MIDI_CONVERTER_PLUGIN_URL . 'assets/css/admin.css', [], MIDI_CONVERTER_VERSION);
        
        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', [], '3.9.1', true);
        wp_enqueue_script('midi-converter-admin', MIDI_CONVERTER_PLUGIN_URL . 'assets/js/admin.js', ['jquery', 'chart-js'], MIDI_CONVERTER_VERSION, true);
        
        wp_localize_script('midi-converter-admin', 'midiConverterAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('midi_converter_admin_nonce')
        ]);
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('MIDI Converter', 'midi-converter'),
            __('MIDI Converter', 'midi-converter'),
            'manage_midi_converter',
            'midi-converter',
            array($this, 'admin_dashboard_page'),
            'dashicons-media-audio',
            30
        );
        // ... (il resto della funzione add_admin_menu rimane invariato)
    }
    
    public function admin_dashboard_page() { include MIDI_CONVERTER_PLUGIN_DIR . 'admin/dashboard.php'; }
    public function admin_analytics_page() { include MIDI_CONVERTER_PLUGIN_DIR . 'admin/analytics.php'; }
    public function admin_leads_page() { include MIDI_CONVERTER_PLUGIN_DIR . 'admin/leads.php'; }
    public function admin_settings_page() { include MIDI_CONVERTER_PLUGIN_DIR . 'admin/settings.php'; }
    
    public function admin_init() {
        register_setting('midi_converter_settings', 'midi_converter_settings');
    }
    
    public function midi_converter_shortcode($atts) {
        $atts = shortcode_atts([
            'soundfont' => '',
            'product_id' => '',
            'show_lead_form' => 'true',
            'theme' => 'default',
            'title' => __('Convertitore MIDI → MP3', 'midi-converter'),
            'subtitle' => __('Converti i tuoi file MIDI in MP3 di alta qualità', 'midi-converter')
        ], $atts);
        
        // Enqueue scripts & styles necessari per il convertitore solo quando lo shortcode viene usato
        wp_enqueue_style('midi-converter-public');
        wp_enqueue_script('midi-converter-core');
        
        ob_start();
        include MIDI_CONVERTER_PLUGIN_DIR . 'public/templates/converter-widget.php';
        return ob_get_clean();
    }
    
    public function add_product_converter() {
        global $product;
        if (!$product) return;
        
        $product_categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'slugs'));
        $soundfont_categories = ['soundfont', 'sf2', 'sfkr'];
        
        if (array_intersect($soundfont_categories, $product_categories)) {
            echo do_shortcode('[midi_converter product_id="' . $product->get_id() . '"]');
        }
    }
    
    public function handle_midi_conversion() {
        check_ajax_referer('midi_converter_nonce', 'nonce');
        $conversion_engine = new MIDI_Converter_Conversion_Engine();
        $result = $conversion_engine->process_conversion($_POST);
        wp_send_json($result);
    }
    
    public function handle_lead_capture() {
        check_ajax_referer('midi_converter_nonce', 'nonce');
        $lead_manager = new MIDI_Converter_Lead_Manager();
        $result = $lead_manager->save_lead($_POST);
        wp_send_json($result);
    }
    
    public function get_analytics_data() {
        check_ajax_referer('midi_converter_admin_nonce', 'nonce');
        $analytics = new MIDI_Converter_Analytics();
        $data = $analytics->get_dashboard_data($_POST);
        wp_send_json($data);
    }
    
    public function register_rest_routes() {
        // ... (la funzione register_rest_routes rimane invariata)
    }
    
    public function rest_convert_midi($request) {
        $conversion_engine = new MIDI_Converter_Conversion_Engine();
        return $conversion_engine->process_conversion($request->get_params());
    }
    
    public function rest_get_analytics($request) {
        $analytics = new MIDI_Converter_Analytics();
        return $analytics->get_dashboard_data($request->get_params());
    }
    
    public function check_analytics_permission() {
        return current_user_can('view_midi_analytics');
    }
}

function midi_to_mp3_converter() {
    return MidiToMp3Converter::instance();
}

midi_to_mp3_converter();