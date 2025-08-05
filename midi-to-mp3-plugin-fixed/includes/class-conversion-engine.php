<?php
/**
 * Engine di conversione MIDI→MP3 per MIDI Converter
 */

class MIDI_Converter_Conversion_Engine {
    
    private $db;
    private $analytics;
    private $soundfont_manager;
    private $upload_dir;
    
    public function __construct() {
        $this->db = new MIDI_Converter_Database();
        $this->soundfont_manager = new MIDI_Converter_SoundFont_Manager();
        
        $upload_dir = wp_upload_dir();
        $this->upload_dir = $upload_dir['basedir'] . '/midi-converter';
        
        add_action('init', array($this, 'init'));
        add_action('wp_ajax_process_conversion', array($this, 'handle_conversion_ajax'));
        add_action('wp_ajax_nopriv_process_conversion', array($this, 'handle_conversion_ajax'));
        add_action('wp_ajax_download_mp3', array($this, 'handle_mp3_download'));
        add_action('wp_ajax_nopriv_download_mp3', array($this, 'handle_mp3_download'));
    }
    
    public function init() {
        $this->analytics = new MIDI_Converter_Analytics();
        
        // Crea directory se non esistono
        $directories = [
            $this->upload_dir . '/midi-files',
            $this->upload_dir . '/mp3-files',
            $this->upload_dir . '/temp'
        ];
        
        foreach ($directories as $dir) {
            if (!file_exists($dir)) {
                wp_mkdir_p($dir);
            }
        }
    }
    
    /**
     * Gestisce richiesta AJAX di conversione
     */
    public function handle_conversion_ajax() {
        check_ajax_referer('midi_converter_nonce', 'nonce');
        
        $result = $this->process_conversion($_POST);
        wp_send_json($result);
    }
    
    /**
     * Processa conversione MIDI→MP3
     */
    public function process_conversion($data) {
        try {
            $start_time = microtime(true);
            
            // Validazione input
            $validation = $this->validate_conversion_input($data);
            if (!$validation['valid']) {
                return $validation;
            }
            
            // Processa file MIDI
            $midi_result = $this->process_midi_file($data);
            if (!$midi_result['success']) {
                return $midi_result;
            }
            
            // Salva conversione nel database
            $conversion_data = [
                'midi_filename' => $midi_result['filename'],
                'soundfont_id' => intval($data['soundfont_id']),
                'audio_settings' => json_encode($this->get_audio_settings($data)),
                'file_size_midi' => $midi_result['file_size']
            ];
            
            $conversion_id = $this->db->save_conversion($conversion_data);
            
            if (!$conversion_id) {
                return [
                    'success' => false,
                    'message' => __('Errore durante il salvataggio della conversione', 'midi-converter')
                ];
            }
            
            // Traccia inizio conversione
            $this->analytics->track_conversion_start($conversion_id, $conversion_data);
            
            // Prepara risposta per frontend (conversione client-side)
            $response = [
                'success' => true,
                'conversion_id' => $conversion_id,
                'midi_data' => $midi_result,
                'soundfont_data' => $this->get_soundfont_data($data['soundfont_id']),
                'audio_settings' => $this->get_audio_settings($data),
                'processing_url' => admin_url('admin-ajax.php?action=complete_conversion'),
                'message' => __('File MIDI processato. Iniziando conversione...', 'midi-converter')
            ];
            
            // Incrementa contatore utilizzo SoundFont
            $this->soundfont_manager->increment_usage_count($data['soundfont_id']);
            
            return $response;
            
        } catch (Exception $e) {
            error_log('MIDI Conversion Error: ' . $e->getMessage());
            
            // Traccia errore se conversion_id è disponibile
            if (isset($conversion_id)) {
                $this->analytics->track_conversion_error($conversion_id, $e->getMessage());
                $this->db->update_conversion($conversion_id, [
                    'conversion_status' => 'failed'
                ]);
            }
            
            return [
                'success' => false,
                'message' => __('Errore durante la conversione', 'midi-converter')
            ];
        }
    }
    
    /**
     * Valida input conversione
     */
    private function validate_conversion_input($data) {
        // File MIDI richiesto
        if (empty($data['midi_file']) && empty($_FILES['midi_file'])) {
            return [
                'valid' => false,
                'success' => false,
                'message' => __('File MIDI richiesto', 'midi-converter')
            ];
        }
        
        // SoundFont richiesto
        if (empty($data['soundfont_id'])) {
            return [
                'valid' => false,
                'success' => false,
                'message' => __('SoundFont richiesto', 'midi-converter')
            ];
        }
        
        // Verifica esistenza SoundFont
        global $wpdb;
        $soundfont_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}midi_soundfonts WHERE id = %d AND is_active = 1",
                intval($data['soundfont_id'])
            )
        );
        
        if (!$soundfont_exists) {
            return [
                'valid' => false,
                'success' => false,
                'message' => __('SoundFont selezionato non disponibile', 'midi-converter')
            ];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Processa file MIDI
     */
    private function process_midi_file($data) {
        try {
            $midi_file = null;
            $filename = '';
            
            // File upload tradizionale
            if (!empty($_FILES['midi_file'])) {
                $file = $_FILES['midi_file'];
                
                // Validazione file
                $validation = $this->validate_midi_file($file);
                if (!$validation['valid']) {
                    return $validation;
                }
                
                $filename = sanitize_file_name($file['name']);
                $file_path = $this->upload_dir . '/midi-files/' . time() . '_' . $filename;
                
                if (!move_uploaded_file($file['tmp_name'], $file_path)) {
                    return [
                        'success' => false,
                        'message' => __('Errore durante il salvataggio del file MIDI', 'midi-converter')
                    ];
                }
                
                $midi_file = file_get_contents($file_path);
                $file_size = filesize($file_path);
                
            } 
            // Dati base64 dal frontend
            elseif (!empty($data['midi_file'])) {
                $filename = sanitize_file_name($data['filename'] ?? 'upload.mid');
                
                // Decodifica base64
                if (strpos($data['midi_file'], 'data:') === 0) {
                    $data_parts = explode(',', $data['midi_file']);
                    $midi_file = base64_decode($data_parts[1]);
                } else {
                    $midi_file = base64_decode($data['midi_file']);
                }
                
                if (!$midi_file) {
                    return [
                        'success' => false,
                        'message' => __('Dati MIDI non validi', 'midi-converter')
                    ];
                }
                
                $file_size = strlen($midi_file);
                
                // Salva file temporaneo
                $file_path = $this->upload_dir . '/midi-files/' . time() . '_' . $filename;
                file_put_contents($file_path, $midi_file);
            }
            
            // Verifica header MIDI
            if (substr($midi_file, 0, 4) !== 'MThd') {
                return [
                    'success' => false,
                    'message' => __('File non è un MIDI valido', 'midi-converter')
                ];
            }
            
            // Analizza MIDI per metadata
            $midi_info = $this->analyze_midi_file($midi_file);
            
            return [
                'success' => true,
                'filename' => $filename,
                'file_path' => $file_path,
                'file_size' => $file_size,
                'data_base64' => base64_encode($midi_file),
                'info' => $midi_info
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => __('Errore durante l\'elaborazione del file MIDI', 'midi-converter')
            ];
        }
    }
    
    /**
     * Valida file MIDI
     */
    private function validate_midi_file($file) {
        // Controllo errori upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [
                'valid' => false,
                'success' => false,
                'message' => $this->get_upload_error_message($file['error'])
            ];
        }
        
        // Dimensione file
        $max_size = 10 * 1024 * 1024; // 10MB
        if ($file['size'] > $max_size) {
            return [
                'valid' => false,
                'success' => false,
                'message' => __('File MIDI troppo grande. Massimo 10MB', 'midi-converter')
            ];
        }
        
        // Estensione file
        $allowed_extensions = ['mid', 'midi', 'kar', 'rmi'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, $allowed_extensions)) {
            return [
                'valid' => false,
                'success' => false,
                'message' => __('Formato file non supportato. Utilizzare .mid, .midi, .kar o .rmi', 'midi-converter')
            ];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Analizza file MIDI
     */
    private function analyze_midi_file($midi_data) {
        try {
            $info = [
                'format' => 0,
                'tracks' => 0,
                'ticks_per_quarter' => 480,
                'duration_estimate' => 0,
                'channels_used' => [],
                'has_lyrics' => false
            ];
            
            // Parse header
            if (strlen($midi_data) >= 14) {
                $header = substr($midi_data, 0, 14);
                
                // Formato MIDI
                $info['format'] = (ord($header[8]) << 8) | ord($header[9]);
                
                // Numero tracce
                $info['tracks'] = (ord($header[10]) << 8) | ord($header[11]);
                
                // Divisione tempo
                $info['ticks_per_quarter'] = (ord($header[12]) << 8) | ord($header[13]);
            }
            
            // Analisi rapida tracce per stima durata
            $info['duration_estimate'] = $this->estimate_midi_duration($midi_data);
            
            return $info;
            
        } catch (Exception $e) {
            return [
                'format' => 0,
                'tracks' => 1,
                'ticks_per_quarter' => 480,
                'duration_estimate' => 60,
                'channels_used' => [],
                'has_lyrics' => false
            ];
        }
    }
    
    /**
     * Stima durata MIDI
     */
    private function estimate_midi_duration($midi_data) {
        // Implementazione semplificata
        // In produzione, parsing completo delle tracce
        $length = strlen($midi_data);
        
        // Stima basata su dimensione file
        if ($length < 5000) return 30;
        if ($length < 20000) return 60;
        if ($length < 50000) return 120;
        if ($length < 100000) return 180;
        
        return 240; // 4 minuti di default
    }
    
    /**
     * Ottieni dati SoundFont per frontend
     */
    private function get_soundfont_data($soundfont_id) {
        global $wpdb;
        
        $soundfont = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, name, filename, file_size FROM {$wpdb->prefix}midi_soundfonts WHERE id = %d",
                $soundfont_id
            )
        );
        
        if (!$soundfont) {
            return null;
        }
        
        $upload_dir = wp_upload_dir();
        $soundfont_url = '';
        
        // URL SoundFont per download frontend
        if ($soundfont->filename === 'default-gm.sf2') {
            $soundfont_url = MIDI_CONVERTER_PLUGIN_URL . 'assets/soundfonts/default-gm.sf2';
        } else {
            $soundfont_url = $upload_dir['url'] . '/midi-converter/soundfonts/' . $soundfont->filename;
        }
        
        return [
            'id' => $soundfont->id,
            'name' => $soundfont->name,
            'filename' => $soundfont->filename,
            'file_size' => $soundfont->file_size,
            'url' => $soundfont_url
        ];
    }
    
    /**
     * Ottieni impostazioni audio
     */
    private function get_audio_settings($data) {
        return [
            'sample_rate' => isset($data['sample_rate']) ? intval($data['sample_rate']) : 44100,
            'bit_depth' => isset($data['bit_depth']) ? intval($data['bit_depth']) : 16,
            'channels' => isset($data['channels']) ? intval($data['channels']) : 2,
            'reverb_enabled' => isset($data['reverb_enabled']) ? (bool) $data['reverb_enabled'] : true,
            'reverb_level' => isset($data['reverb_level']) ? floatval($data['reverb_level']) : 0.3,
            'chorus_enabled' => isset($data['chorus_enabled']) ? (bool) $data['chorus_enabled'] : false,
            'chorus_level' => isset($data['chorus_level']) ? floatval($data['chorus_level']) : 0.2,
            'master_volume' => isset($data['master_volume']) ? floatval($data['master_volume']) : 0.8,
            'mp3_quality' => isset($data['mp3_quality']) ? intval($data['mp3_quality']) : 192
        ];
    }
    
    /**
     * Completa conversione (chiamato dal frontend dopo conversione client-side)
     */
    public function complete_conversion() {
        check_ajax_referer('midi_converter_nonce', 'nonce');
        
        try {
            $conversion_id = intval($_POST['conversion_id']);
            $mp3_data = $_POST['mp3_data'] ?? '';
            $conversion_time = floatval($_POST['conversion_time'] ?? 0);
            
            if (empty($mp3_data)) {
                wp_send_json_error(['message' => __('Dati MP3 mancanti', 'midi-converter')]);
            }
            
            // Decodifica MP3
            $mp3_binary = base64_decode($mp3_data);
            if (!$mp3_binary) {
                wp_send_json_error(['message' => __('Dati MP3 non validi', 'midi-converter')]);
            }
            
            // Salva file MP3
            $mp3_filename = 'conversion_' . $conversion_id . '_' . time() . '.mp3';
            $mp3_path = $this->upload_dir . '/mp3-files/' . $mp3_filename;
            
            if (!file_put_contents($mp3_path, $mp3_binary)) {
                wp_send_json_error(['message' => __('Errore durante il salvataggio MP3', 'midi-converter')]);
            }
            
            // Aggiorna conversione nel database
            $this->db->update_conversion($conversion_id, [
                'mp3_filename' => $mp3_filename,
                'conversion_status' => 'completed',
                'file_size_mp3' => filesize($mp3_path),
                'conversion_time' => $conversion_time
            ]);
            
            // Traccia completamento
            $this->analytics->track_conversion_complete($conversion_id, $conversion_time);
            
            // Genera URL download
            $download_url = admin_url('admin-ajax.php?action=download_mp3&conversion_id=' . $conversion_id . '&nonce=' . wp_create_nonce('download_mp3_' . $conversion_id));
            
            wp_send_json_success([
                'message' => __('Conversione completata con successo!', 'midi-converter'),
                'download_url' => $download_url,
                'filename' => $mp3_filename,
                'file_size' => filesize($mp3_path)
            ]);
            
        } catch (Exception $e) {
            error_log('Complete conversion error: ' . $e->getMessage());
            wp_send_json_error(['message' => __('Errore durante il completamento', 'midi-converter')]);
        }
    }
    
    /**
     * Gestisce download MP3
     */
    public function handle_mp3_download() {
        $conversion_id = intval($_GET['conversion_id'] ?? 0);
        $nonce = $_GET['nonce'] ?? '';
        
        if (!wp_verify_nonce($nonce, 'download_mp3_' . $conversion_id)) {
            wp_die(__('Link di download non valido', 'midi-converter'));
        }
        
        // Ottieni info conversione
        $conversion = $this->db->get_conversion($conversion_id);
        if (!$conversion || $conversion->conversion_status !== 'completed') {
            wp_die(__('Conversione non trovata o non completata', 'midi-converter'));
        }
        
        $mp3_path = $this->upload_dir . '/mp3-files/' . $conversion->mp3_filename;
        
        if (!file_exists($mp3_path)) {
            wp_die(__('File MP3 non trovato', 'midi-converter'));
        }
        
        // Traccia download
        $this->analytics->track_mp3_download($conversion_id, $conversion->mp3_filename);
        
        // Headers download
        header('Content-Type: audio/mpeg');
        header('Content-Disposition: attachment; filename="' . $conversion->mp3_filename . '"');
        header('Content-Length: ' . filesize($mp3_path));
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');
        
        // Output file
        readfile($mp3_path);
        exit;
    }
    
    /**
     * Pulisci file temporanei
     */
    public function cleanup_temp_files($hours = 24) {
        $directories = [
            $this->upload_dir . '/temp',
            $this->upload_dir . '/midi-files',
            $this->upload_dir . '/mp3-files'
        ];
        
        $cutoff_time = time() - ($hours * 3600);
        $deleted_count = 0;
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) continue;
            
            $files = glob($dir . '/*');
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoff_time) {
                    unlink($file);
                    $deleted_count++;
                }
            }
        }
        
        return $deleted_count;
    }
    
    /**
     * Ottieni messaggio errore upload
     */
    private function get_upload_error_message($error_code) {
        switch ($error_code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return __('File troppo grande', 'midi-converter');
            case UPLOAD_ERR_PARTIAL:
                return __('Upload incompleto', 'midi-converter');
            case UPLOAD_ERR_NO_FILE:
                return __('Nessun file selezionato', 'midi-converter');
            case UPLOAD_ERR_NO_TMP_DIR:
                return __('Directory temporanea mancante', 'midi-converter');
            case UPLOAD_ERR_CANT_WRITE:
                return __('Impossibile scrivere il file', 'midi-converter');
            case UPLOAD_ERR_EXTENSION:
                return __('Upload bloccato da estensione', 'midi-converter');
            default:
                return __('Errore sconosciuto durante l\'upload', 'midi-converter');
        }
    }
}

// Hook per completamento conversione
add_action('wp_ajax_complete_conversion', function() {
    $engine = new MIDI_Converter_Conversion_Engine();
    $engine->complete_conversion();
});

add_action('wp_ajax_nopriv_complete_conversion', function() {
    $engine = new MIDI_Converter_Conversion_Engine();
    $engine->complete_conversion();
});
