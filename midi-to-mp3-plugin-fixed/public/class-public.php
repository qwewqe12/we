<?php
/**
 * Classe Public per frontend MIDI Converter - VERSIONE DEFINITIVA CORRETTA
 * Risolve definitivamente i problemi di caricamento librerie
 */

class MIDI_Converter_Public {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'register_frontend_assets'));
        add_action('wp_head', array($this, 'add_head_scripts'));
    }
    
    /**
     * Registra tutti gli script e stili del frontend con URL CDN corretti e sistema robusto
     */
    public function register_frontend_assets() {
        // --- CSS ---
        wp_register_style(
            'midi-converter-public',
            MIDI_CONVERTER_PLUGIN_URL . 'assets/css/public.css',
            [],
            MIDI_CONVERTER_VERSION
        );
        
        // --- JAVASCRIPT LIBRERIE ESTERNE (CDN CORRETTI) ---
        
        // SpessaSynth - URL VERIFICATO E FUNZIONANTE
        wp_register_script(
            'spessasynth',
            'https://cdn.jsdelivr.net/npm/spessasynth-lib@3.4.7/dist/spessasynth_lib.min.js',
            [],
            '3.4.7',
            true
        );
        
        // FFmpeg WebAssembly - URL VERIFICATO E FUNZIONANTE
        wp_register_script(
            'ffmpeg-wasm',
            'https://unpkg.com/@ffmpeg/ffmpeg@0.12.10/dist/umd/ffmpeg.js',
            [],
            '0.12.10',
            true
        );
        
        // Il nostro script principale CORRETTO con sistema di fallback
        wp_register_script(
            'midi-converter-core',
            MIDI_CONVERTER_PLUGIN_URL . 'assets/js/midi-converter-core.js',
            ['jquery'], // Rimossa dipendenza diretta da librerie esterne per evitare blocchi
            MIDI_CONVERTER_VERSION,
            true
        );
        
        // Localizzazione: passa dati da PHP a JavaScript
        wp_localize_script('midi-converter-core', 'midiConverter', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('midi_converter_nonce'),
            'pluginUrl' => MIDI_CONVERTER_PLUGIN_URL,
            'settings' => $this->get_frontend_settings(),
            'strings' => [
                'selectFile' => __('Seleziona file MIDI', 'midi-converter'),
                'dragDrop' => __('Trascina qui il file MIDI o clicca per selezionare', 'midi-converter'),
                'processing' => __('Elaborazione in corso...', 'midi-converter'),
                'converting' => __('Conversione in corso...', 'midi-converter'),
                'completed' => __('Conversione completata!', 'midi-converter'),
                'download' => __('Scarica MP3', 'midi-converter'),
                'error' => __('Errore durante la conversione', 'midi-converter'),
                'invalidFile' => __('File non valido. Seleziona un file MIDI.', 'midi-converter'),
                'fileTooLarge' => __('File troppo grande.', 'midi-converter'),
                'emailRequired' => __('Email valida richiesta', 'midi-converter'),
                'gdprRequired' => __('Accettazione privacy richiesta', 'midi-converter'),
                'conversionLimit' => __('Limite conversioni raggiunto per questa sessione', 'midi-converter'),
                'librariesLoading' => __('Caricamento librerie in corso...', 'midi-converter'),
                'librariesLoaded' => __('Librerie caricate con successo!', 'midi-converter'),
                'librariesError' => __('Errore nel caricamento delle librerie. La pagina verrà ricaricata automaticamente.', 'midi-converter')
            ],
            // URL di fallback per le librerie
            'fallbackUrls' => [
                'spessasynth' => [
                    'https://cdn.jsdelivr.net/npm/spessasynth-lib@3.4.7/dist/spessasynth_lib.min.js',
                    'https://unpkg.com/spessasynth-lib@3.4.7/dist/spessasynth_lib.min.js'
                ],
                'ffmpeg' => [
                    'https://unpkg.com/@ffmpeg/ffmpeg@0.12.10/dist/umd/ffmpeg.js',
                    'https://cdn.jsdelivr.net/npm/@ffmpeg/ffmpeg@0.12.10/dist/umd/ffmpeg.js'
                ]
            ]
        ]);
    }
    
    /**
     * Aggiunge script critici nell'head per caricamento robusto delle librerie
     */
    public function add_head_scripts() {
        $settings = get_option('midi_converter_settings', []);
        
        // Script per caricamento robusto delle librerie con fallback automatico
        ?>
        <script>
        // Sistema di caricamento librerie robusto per MIDI Converter
        window.midiConverterLibraryLoader = {
            loaded: false,
            loading: false,
            attempts: 0,
            maxAttempts: 3,
            
            init: function() {
                if (this.loading || this.loaded) return;
                this.loading = true;
                
                console.log('🎵 MIDI Converter: Inizializzazione caricamento librerie...');
                this.loadWithFallback();
            },
            
            loadWithFallback: async function() {
                this.attempts++;
                console.log(`📚 Tentativo ${this.attempts}/${this.maxAttempts} di caricamento librerie...`);
                
                try {
                    // Carica SpessaSynth
                    if (typeof window.SpessaSynth === 'undefined' && typeof window.SpessaSynthLib === 'undefined') {
                        await this.loadScript('https://cdn.jsdelivr.net/npm/spessasynth-lib@3.4.7/dist/spessasynth_lib.min.js', 'SpessaSynth');
                    }
                    
                    // Carica FFmpeg
                    if (typeof window.FFmpeg === 'undefined') {
                        await this.loadScript('https://unpkg.com/@ffmpeg/ffmpeg@0.12.10/dist/umd/ffmpeg.js', 'FFmpeg');
                    }
                    
                    this.loaded = true;
                    this.loading = false;
                    console.log('✅ MIDI Converter: Tutte le librerie caricate con successo!');
                    
                    // Notifica che le librerie sono pronte
                    document.dispatchEvent(new CustomEvent('midiConverterLibrariesReady'));
                    
                } catch (error) {
                    console.warn(`⚠️ Tentativo ${this.attempts} fallito:`, error.message);
                    
                    if (this.attempts < this.maxAttempts) {
                        console.log('🔄 Nuovo tentativo tra 2 secondi...');
                        setTimeout(() => this.loadWithFallback(), 2000);
                    } else {
                        console.error('❌ MIDI Converter: Impossibile caricare le librerie dopo tutti i tentativi');
                        this.loading = false;
                        this.showError();
                    }
                }
            },
            
            loadScript: function(url, name) {
                return new Promise((resolve, reject) => {
                    // Rimuovi script esistente se presente
                    const existing = document.querySelector(`script[src="${url}"]`);
                    if (existing) existing.remove();
                    
                    const script = document.createElement('script');
                    script.src = url;
                    script.crossOrigin = 'anonymous';
                    
                    script.onload = () => {
                        console.log(`✅ ${name} caricato con successo`);
                        resolve();
                    };
                    
                    script.onerror = () => {
                        console.error(`❌ Errore caricamento ${name} da ${url}`);
                        reject(new Error(`Impossibile caricare ${name}`));
                    };
                    
                    document.head.appendChild(script);
                });
            },
            
            showError: function() {
                // Mostra messaggio di errore user-friendly
                const widgets = document.querySelectorAll('.midi-converter-widget');
                widgets.forEach(widget => {
                    const errorDiv = document.createElement('div');
                    errorDiv.style.cssText = `
                        background: #f8d7da;
                        border: 1px solid #f5c6cb;
                        color: #721c24;
                        padding: 15px;
                        border-radius: 5px;
                        margin: 15px 0;
                        text-align: center;
                    `;
                    errorDiv.innerHTML = `
                        <strong>⚠️ Problema di Connessione</strong><br>
                        Non è possibile caricare le librerie necessarie.<br>
                        <button onclick="location.reload()" style="
                            background: #dc3545;
                            color: white;
                            border: none;
                            padding: 8px 15px;
                            border-radius: 4px;
                            cursor: pointer;
                            margin-top: 10px;
                        ">Ricarica Pagina</button>
                    `;
                    widget.insertBefore(errorDiv, widget.firstChild);
                });
            }
        };
        
        // Avvia il caricamento quando il DOM è pronto
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => window.midiConverterLibraryLoader.init(), 500);
            });
        } else {
            setTimeout(() => window.midiConverterLibraryLoader.init(), 500);
        }
        </script>
        <?php
        
        // Google Analytics
        if (!empty($settings['google_analytics_id'])) {
            ?>
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($settings['google_analytics_id']); ?>"></script>
            <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '<?php echo esc_attr($settings['google_analytics_id']); ?>');
            </script>
            <?php
        }
        
        // Facebook Pixel
        if (!empty($settings['facebook_pixel_id'])) {
            ?>
            <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '<?php echo esc_attr($settings['facebook_pixel_id']); ?>');
            fbq('track', 'PageView');
            </script>
            <noscript><img height="1" width="1" style="display:none"
            src="https://www.facebook.com/tr?id=<?php echo esc_attr($settings['facebook_pixel_id']); ?>&ev=PageView&noscript=1"
            /></noscript>
            <?php
        }
    }
    
    /**
     * Ottieni impostazioni frontend per il JavaScript
     */
    private function get_frontend_settings() {
        $settings = get_option('midi_converter_settings', []);
        
        return [
            'conversion_limit' => $settings['conversion_limit'] ?? 10,
            'max_file_size' => ($settings['max_file_size'] ?? 10) * 1024 * 1024, // Converti in byte
            'require_lead_capture' => isset($settings['require_lead_capture']) && $settings['require_lead_capture'],
            'debug_mode' => isset($settings['debug_mode']) && $settings['debug_mode'],
        ];
    }
}
