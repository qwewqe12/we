<?php
/**
 * Template Widget Convertitore MIDI→MP3
 */

// Impedisci accesso diretto
if (!defined('ABSPATH')) {
    exit;
}

$widget_id = 'midi-converter-' . uniqid();
$settings = get_option('midi_converter_settings', []);
$require_lead = $settings['require_lead_capture'] ?? false;
?>

<div id="<?php echo esc_attr($widget_id); ?>" class="midi-converter-widget theme-<?php echo esc_attr($atts['theme']); ?>">
    
    <!-- Header -->
    <div class="midi-converter-header">
        <h3 class="converter-title"><?php echo esc_html($atts['title']); ?></h3>
        <?php if (!empty($atts['subtitle'])): ?>
            <p class="converter-subtitle"><?php echo esc_html($atts['subtitle']); ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Progress Indicator -->
    <div class="conversion-progress" style="display: none;">
        <div class="progress-steps">
            <div class="step active" data-step="1">
                <div class="step-icon">🎵</div>
                <span>File MIDI</span>
            </div>
            <div class="step" data-step="2">
                <div class="step-icon">🎹</div>
                <span>SoundFont</span>
            </div>
            <div class="step" data-step="3">
                <div class="step-icon">⚙️</div>
                <span>Conversione</span>
            </div>
            <div class="step" data-step="4">
                <div class="step-icon">📦</div>
                <span>Download</span>
            </div>
        </div>
        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>
        <div class="progress-text">Pronto per iniziare</div>
    </div>
    
    <!-- File Upload Section -->
    <div class="file-upload-section">
        <div class="file-drop-zone" id="file-drop-<?php echo esc_attr($widget_id); ?>">
            <div class="drop-zone-content">
                <div class="upload-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14,2 14,8 20,8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10,9 9,9 8,9"></polyline>
                    </svg>
                </div>
                <h4>Trascina qui il file MIDI</h4>
                <p>oppure <button type="button" class="btn-select-file">clicca per selezionare</button></p>
                <p class="file-info">Supportati: .mid, .midi, .kar, .rmi (max <?php echo esc_html($settings['max_file_size'] ?? 10); ?>MB)</p>
            </div>
            <input type="file" id="midi-file-input-<?php echo esc_attr($widget_id); ?>" accept=".mid,.midi,.kar,.rmi" style="display: none;">
        </div>
        
        <!-- File Info -->
        <div class="file-info-display" style="display: none;">
            <div class="file-details">
                <div class="file-icon">🎵</div>
                <div class="file-meta">
                    <div class="filename"></div>
                    <div class="file-stats">
                        <span class="file-size"></span>
                        <span class="file-format"></span>
                        <span class="estimated-duration"></span>
                    </div>
                </div>
                <button type="button" class="btn-remove-file" aria-label="Rimuovi file">×</button>
            </div>
        </div>
    </div>
    
    <!-- SoundFont Selection -->
    <div class="soundfont-selection-section" style="display: none;">
        <h4>🎼 Carica il tuo SoundFont</h4>
        <p class="soundfont-instructions">Carica il file SoundFont (.sf2, .sf3, .sfz) che hai acquistato per una conversione di alta qualità, oppure usa il SoundFont di base.</p>
        
        <div class="soundfont-upload-area">
            <div class="soundfont-drop-zone" id="soundfont-drop-<?php echo esc_attr($widget_id); ?>">
                <div class="drop-zone-content">
                    <div class="upload-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 12l2 2 4-4"></path>
                            <path d="M21 12c-1 0-3-1-3-3s2-3 3-3 3 1 3 3-2 3-3 3"></path>
                            <path d="M3 12c1 0 3-1 3-3s-2-3-3-3-3 1-3 3 2 3 3 3"></path>
                        </svg>
                    </div>
                    <h4>Trascina qui il tuo SoundFont</h4>
                    <p>oppure <button type="button" class="btn-select-soundfont">clicca per selezionare</button></p>
                    <p class="file-info">Supportati: .sf2, .sf3, .sfz (max 2GB)</p>
                </div>
                <input type="file" id="soundfont-input-<?php echo esc_attr($widget_id); ?>" accept=".sf2,.sf3,.sfz" style="display: none;">
            </div>
            
            <!-- SoundFont Info -->
            <div class="soundfont-info-display" style="display: none;">
                <div class="soundfont-details">
                    <div class="soundfont-icon">🎼</div>
                    <div class="soundfont-meta">
                        <div class="soundfont-name"></div>
                        <div class="soundfont-stats">
                            <span class="soundfont-size"></span>
                            <span class="soundfont-format"></span>
                        </div>
                    </div>
                    <button type="button" class="btn-remove-soundfont" aria-label="Rimuovi SoundFont">×</button>
                </div>
                
                <!-- NUOVO CODICE DA AGGIUNGERE -->
                <div class="soundfont-loading-progress" style="display: none;">
                    <div class="progress-bar">
                        <div class="progress-fill"></div>
                    </div>
                    <span class="progress-text">Caricamento... 0%</span>
                </div>
                <!-- FINE NUOVO CODICE -->

            </div>
        </div>
        
        <!-- Default SoundFont Option -->
        <div class="default-soundfont-option">
            <div class="divider">
                <span>oppure</span>
            </div>
            <button type="button" class="btn-use-default-soundfont">
                <span class="icon">🎹</span>
                <div class="default-info">
                    <strong>Usa SoundFont di Base</strong>
                    <small>Qualità standard per test rapidi</small>
                </div>
            </button>
        </div>
    </div>
    
    <!-- Audio Settings -->
    <div class="audio-settings-section" style="display: none;">
        <h4>Impostazioni Audio</h4>
        <div class="settings-grid">
            <div class="setting-group">
                <label for="sample-rate-<?php echo esc_attr($widget_id); ?>">Frequenza di Campionamento</label>
                <select id="sample-rate-<?php echo esc_attr($widget_id); ?>" name="sample_rate">
                    <option value="44100" selected>44.1 kHz (CD Quality)</option>
                    <option value="48000">48 kHz (Studio)</option>
                    <option value="22050">22.05 kHz (Compresso)</option>
                </select>
            </div>
            
            <div class="setting-group">
                <label for="mp3-quality-<?php echo esc_attr($widget_id); ?>">Qualità MP3</label>
                <select id="mp3-quality-<?php echo esc_attr($widget_id); ?>" name="mp3_quality">
                    <option value="320">320 kbps (Massima)</option>
                    <option value="256">256 kbps (Alta)</option>
                    <option value="192" selected>192 kbps (Standard)</option>
                    <option value="128">128 kbps (Compressa)</option>
                </select>
            </div>
            
            <div class="setting-group">
                <label for="master-volume-<?php echo esc_attr($widget_id); ?>">Volume Generale</label>
                <div class="volume-control">
                    <input type="range" id="master-volume-<?php echo esc_attr($widget_id); ?>" name="master_volume" min="0" max="1" step="0.1" value="0.8">
                    <span class="volume-value">80%</span>
                </div>
            </div>
        </div>
        
        <div class="effects-section">
            <h5>Effetti Audio</h5>
            <div class="effects-grid">
                <div class="effect-control">
                    <label class="effect-toggle">
                        <input type="checkbox" name="reverb_enabled" checked>
                        <span class="toggle-slider"></span>
                        Reverb
                    </label>
                    <div class="effect-level">
                        <input type="range" name="reverb_level" min="0" max="1" step="0.1" value="0.3">
                        <span class="level-value">30%</span>
                    </div>
                </div>
                
                <div class="effect-control">
                    <label class="effect-toggle">
                        <input type="checkbox" name="chorus_enabled">
                        <span class="toggle-slider"></span>
                        Chorus
                    </label>
                    <div class="effect-level">
                        <input type="range" name="chorus_level" min="0" max="1" step="0.1" value="0.2">
                        <span class="level-value">20%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($atts['show_lead_form'] === 'true' && ($require_lead || !$require_lead)): ?>
    <!-- Lead Capture Form -->
    <div class="lead-capture-section" style="<?php echo $require_lead ? '' : 'display: none;'; ?>">
        <div class="lead-form-header">
            <h4>📧 Ricevi il tuo MP3 via email</h4>
            <p>Inserisci la tua email per ricevere il file convertito e restare aggiornato sui nostri SoundFont.</p>
        </div>
        
        <form class="lead-capture-form" id="lead-form-<?php echo esc_attr($widget_id); ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="lead-email-<?php echo esc_attr($widget_id); ?>">Email *</label>
                    <input type="email" id="lead-email-<?php echo esc_attr($widget_id); ?>" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="lead-name-<?php echo esc_attr($widget_id); ?>">Nome</label>
                    <input type="text" id="lead-name-<?php echo esc_attr($widget_id); ?>" name="name">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="lead-phone-<?php echo esc_attr($widget_id); ?>">Telefono</label>
                    <input type="tel" id="lead-phone-<?php echo esc_attr($widget_id); ?>" name="phone">
                </div>
                
                <div class="form-group">
                    <label for="lead-company-<?php echo esc_attr($widget_id); ?>">Azienda/Studio</label>
                    <input type="text" id="lead-company-<?php echo esc_attr($widget_id); ?>" name="company">
                </div>
            </div>
            
            <div class="consent-section">
                <label class="consent-checkbox">
                    <input type="checkbox" name="marketing_consent">
                    <span class="checkmark"></span>
                    <span class="consent-text">
                        Desidero ricevere aggiornamenti su nuovi SoundFont e offerte speciali
                    </span>
                </label>
                
                <label class="consent-checkbox required">
                    <input type="checkbox" name="gdpr_consent" required>
                    <span class="checkmark"></span>
                    <span class="consent-text">
                        Accetto la <a href="<?php echo esc_url(get_privacy_policy_url()); ?>" target="_blank">Privacy Policy</a> *
                    </span>
                </label>
            </div>
        </form>
    </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="action-buttons">
        <button type="button" class="btn btn-secondary btn-preview" style="display: none;" disabled>
            <span class="btn-icon">▶️</span>
            Anteprima Audio
        </button>
        
        <button type="button" class="btn btn-primary btn-convert" disabled>
            <span class="btn-icon">🔄</span>
            <span class="btn-text">Converti in MP3</span>
        </button>
    </div>
    
    <!-- Conversion Status -->
    <div class="conversion-status" style="display: none;">
        <div class="status-message"></div>
        <div class="conversion-timer">
            <span class="timer-label">Tempo trascorso:</span>
            <span class="timer-value">00:00</span>
        </div>
    </div>
    
    <!-- Download Section -->
    <div class="download-section" style="display: none;">
        <div class="download-success">
            <div class="success-icon">✅</div>
            <h4>Conversione Completata!</h4>
            <p>Il tuo file MP3 è pronto per il download.</p>
        </div>
        
        <div class="download-actions">
            <a href="#" class="btn btn-primary btn-download" download>
                <span class="btn-icon">📦</span>
                Scarica MP3
            </a>
            
            <button type="button" class="btn btn-secondary btn-new-conversion">
                <span class="btn-icon">🔄</span>
                Nuova Conversione
            </button>
        </div>
        
        <div class="download-info">
            <div class="file-details">
                <span class="detail-item">
                    <strong>Nome file:</strong> <span class="output-filename"></span>
                </span>
                <span class="detail-item">
                    <strong>Dimensione:</strong> <span class="output-filesize"></span>
                </span>
                <span class="detail-item">
                    <strong>Qualità:</strong> <span class="output-quality"></span>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Error Display -->
    <div class="error-display" style="display: none;">
        <div class="error-icon">⚠️</div>
        <div class="error-message"></div>
        <button type="button" class="btn btn-secondary btn-retry">
            � Riprova
        </button>
    </div>
</div>

<!-- Audio Preview (hidden) -->
<audio id="audio-preview-<?php echo esc_attr($widget_id); ?>" style="display: none;" controls preload="none"></audio>

<script>
// Inizializza convertitore per questo widget
jQuery(document).ready(function($) {
    if (typeof MidiConverter !== 'undefined') {
        new MidiConverter('<?php echo esc_js($widget_id); ?>', {
            productId: <?php echo intval($atts['product_id'] ?: 0); ?>,
            // RIMOSSO: soundfonts dal database - ora solo client-side
            requireLeadCapture: <?php echo json_encode($require_lead); ?>,
            theme: '<?php echo esc_js($atts['theme']); ?>'
        });
    }
});
</script>
�