/**
 * MIDI Converter Core JavaScript - VERSIONE DEFINITIVA CORRETTA
 * Sistema ultra-robusto per conversione MIDI→MP3 con caricamento librerie robusto
 */

class MidiConverter {
    constructor(widgetId, options = {}) {
        this.widgetId = widgetId;
        this.widget = document.getElementById(widgetId);
        this.options = {
            productId: 0,
            requireLeadCapture: false,
            theme: 'default',
            ...options
        };
        
        // Stati interni
        this.currentStep = 1;
        this.midiFile = null;
        this.selectedSoundfont = null;
        this.audioSettings = {};
        this.conversionId = null;
        this.startTime = null;
        
        // Engine di conversione
        this.spessaSynth = null;
        this.ffmpeg = null;
        this.audioContext = null;
        
        // Stato caricamento librerie
        this.librariesReady = false;
        this.libraryCheckAttempts = 0;
        this.maxLibraryCheckAttempts = 30; // 30 secondi di attesa massima
        
        this.init();
    }
    
    async init() {
        if (!this.widget) {
            console.error('MIDI Converter: Widget not found:', this.widgetId);
            return;
        }
        
        console.log('🎵 Inizializzando MIDI Converter...', this.widgetId);
        
        // Attendi il caricamento delle librerie
        await this.waitForLibraries();
        
        // Setup dell'interfaccia
        this.setupEventListeners();
        this.setupDragDrop();
        this.setupSoundfontDragDrop();
        this.updateProgressStep(1);
        this.enableAllControls();
        
        this.trackEvent('converter_view', {
            widget_id: this.widgetId,
            product_id: this.options.productId,
            theme: this.options.theme
        });
        
        console.log('✅ MIDI Converter inizializzato correttamente:', this.widgetId);
        this.showLibraryStatus('Plugin MIDI pronto all\'uso!', 'success');
    }
    
    /**
     * Attende che le librerie siano caricate con sistema di fallback
     */
    async waitForLibraries() {
        console.log('⏳ Attendo caricamento librerie...');
        
        return new Promise((resolve) => {
            const checkLibraries = () => {
                this.libraryCheckAttempts++;
                
                const spessaAvailable = (typeof window.SpessaSynth !== 'undefined') || 
                                       (typeof window.SpessaSynthLib !== 'undefined');
                const ffmpegAvailable = (typeof window.FFmpeg !== 'undefined');
                
                if (spessaAvailable && ffmpegAvailable) {
                    console.log('✅ Tutte le librerie disponibili!');
                    this.librariesReady = true;
                    this.hideLibraryStatus();
                    resolve();
                } else if (this.libraryCheckAttempts >= this.maxLibraryCheckAttempts) {
                    console.warn('⚠️ Timeout attesa librerie, continuo con funzionalità limitate');
                    this.showLibraryStatus('Alcune funzionalità potrebbero essere limitate', 'warning');
                    resolve();
                } else {
                    // Mostra progresso attesa
                    const progress = Math.round((this.libraryCheckAttempts / this.maxLibraryCheckAttempts) * 100);
                    this.showLibraryStatus(`Caricamento librerie... ${progress}%`, 'loading');
                    
                    setTimeout(checkLibraries, 1000);
                }
            };
            
            // Ascolta l'evento di librerie pronte
            document.addEventListener('midiConverterLibrariesReady', () => {
                console.log('📡 Ricevuto evento: librerie pronte');
                this.librariesReady = true;
                this.hideLibraryStatus();
                resolve();
            });
            
            checkLibraries();
        });
    }
    
    /**
     * Mostra stato caricamento librerie all'utente
     */
    showLibraryStatus(message, type = 'loading') {
        // Rimuovi messaggi esistenti
        this.hideLibraryStatus();
        
        const statusDiv = document.createElement('div');
        statusDiv.className = `library-status library-status-${type}`;
        statusDiv.style.cssText = `
            background: ${type === 'success' ? '#d4edda' : type === 'warning' ? '#fff3cd' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
            border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'warning' ? '#ffeaa7' : type === 'error' ? '#f5c6cb' : '#bee5eb'};
            color: ${type === 'success' ? '#155724' : type === 'warning' ? '#856404' : type === 'error' ? '#721c24' : '#0c5460'};
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        `;
        
        const icon = type === 'success' ? '✅' : type === 'warning' ? '⚠️' : type === 'error' ? '❌' : '⏳';
        statusDiv.innerHTML = `
            <span style="font-size: 16px;">${icon}</span>
            <span>${message}</span>
        `;
        
        this.widget.insertBefore(statusDiv, this.widget.firstChild);
        
        // Rimuovi automaticamente i messaggi di successo
        if (type === 'success') {
            setTimeout(() => this.hideLibraryStatus(), 3000);
        }
    }
    
    hideLibraryStatus() {
        const existing = this.widget.querySelectorAll('.library-status');
        existing.forEach(el => el.remove());
    }
    
    /**
     * Abilita forzatamente tutti i controlli del widget
     */
    enableAllControls() {
        // Abilita tutti gli input
        const controls = this.widget.querySelectorAll('input, button, select, textarea');
        controls.forEach(control => {
            control.disabled = false;
            control.removeAttribute('disabled');
            control.style.pointerEvents = 'auto';
            control.style.opacity = '1';
            control.style.cursor = control.tagName.toLowerCase() === 'button' ? 'pointer' : 'auto';
        });
        
        // Abilita drop zones
        const dropZones = this.widget.querySelectorAll('.file-drop-zone, .soundfont-drop-zone');
        dropZones.forEach(zone => {
            zone.style.pointerEvents = 'auto';
            zone.style.opacity = '1';
            zone.style.cursor = 'pointer';
        });
        
        console.log('💪 Tutti i controlli abilitati forzatamente');
    }
    
    setupEventListeners() {
        // File MIDI
        const fileInput = this.widget.querySelector(`#midi-file-input-${this.widgetId}`) || 
                         this.widget.querySelector('input[type="file"][accept*=".mid"]') ||
                         this.widget.querySelector('input[type="file"]');
        const selectFileBtn = this.widget.querySelector('.btn-select-file') ||
                             this.widget.querySelector('button:contains("seleziona")') ||
                             this.widget.querySelector('button');
        const removeFileBtn = this.widget.querySelector('.btn-remove-file');
        
        if (selectFileBtn && fileInput) {
            // Rimuovi listener esistenti e aggiungi i nostri
            const newBtn = selectFileBtn.cloneNode(true);
            selectFileBtn.parentNode.replaceChild(newBtn, selectFileBtn);
            
            newBtn.addEventListener('click', (e) => {
                e.preventDefault();
                console.log('🖱️ Click seleziona file');
                fileInput.click();
            });
        }
        
        if (fileInput) {
            // Ricrea input per rimuovere listener esistenti
            const newInput = fileInput.cloneNode(true);
            fileInput.parentNode.replaceChild(newInput, fileInput);
            
            newInput.addEventListener('change', (e) => this.handleFileSelect(e));
        }
        
        if (removeFileBtn) removeFileBtn.addEventListener('click', () => this.removeFile());
        
        // SoundFont
        const soundfontInput = this.widget.querySelector(`#soundfont-input-${this.widgetId}`) ||
                              this.widget.querySelector('input[type="file"][accept*=".sf2"]');
        const selectSoundfontBtn = this.widget.querySelector('.btn-select-soundfont');
        const removeSoundfontBtn = this.widget.querySelector('.btn-remove-soundfont');
        const useDefaultBtn = this.widget.querySelector('.btn-use-default-soundfont');
        
        if (selectSoundfontBtn && soundfontInput) {
            selectSoundfontBtn.addEventListener('click', () => soundfontInput.click());
        }
        if (soundfontInput) soundfontInput.addEventListener('change', (e) => this.handleSoundfontSelect(e));
        if (removeSoundfontBtn) removeSoundfontBtn.addEventListener('click', () => this.removeSoundfont());
        if (useDefaultBtn) useDefaultBtn.addEventListener('click', () => this.useDefaultSoundfont());
        
        // Range controls
        this.widget.querySelectorAll('input[type="range"]').forEach(range => {
            range.addEventListener('input', (e) => this.updateRangeValue(e));
        });
        
        // Action buttons
        const convertBtn = this.widget.querySelector('.btn-convert');
        const previewBtn = this.widget.querySelector('.btn-preview');
        const newConversionBtn = this.widget.querySelector('.btn-new-conversion');
        const retryBtn = this.widget.querySelector('.btn-retry');
        
        if (convertBtn) convertBtn.addEventListener('click', () => this.startConversion());
        if (previewBtn) previewBtn.addEventListener('click', () => this.previewAudio());
        if (newConversionBtn) newConversionBtn.addEventListener('click', () => this.resetConverter());
        if (retryBtn) retryBtn.addEventListener('click', () => this.startConversion());
        
        console.log('🎛️ Event listeners configurati');
    }
    
    setupDragDrop() {
        const dropZone = this.widget.querySelector('.file-drop-zone');
        if (!dropZone) {
            console.log('⚠️ Drop zone non trovata');
            return;
        }
        
        // Previeni comportamenti di default
        ['dragover', 'dragleave', 'drop', 'dragenter'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            }, false);
        });

        dropZone.addEventListener('dragover', () => {
            dropZone.classList.add('drag-over');
            dropZone.style.backgroundColor = '#e3f2fd';
            dropZone.style.borderColor = '#2196f3';
            dropZone.style.transform = 'scale(1.02)';
        });
        
        dropZone.addEventListener('dragleave', (e) => {
            if (!dropZone.contains(e.relatedTarget)) {
                dropZone.classList.remove('drag-over');
                dropZone.style.backgroundColor = '';
                dropZone.style.borderColor = '';
                dropZone.style.transform = '';
            }
        });
        
        dropZone.addEventListener('drop', (e) => {
            dropZone.classList.remove('drag-over');
            dropZone.style.backgroundColor = '';
            dropZone.style.borderColor = '';
            dropZone.style.transform = '';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                console.log('🎯 File rilasciato:', files[0].name);
                this.handleFileSelect({target: {files: files}});
            }
        });
        
        // Aggiungi click alla drop zone
        dropZone.addEventListener('click', () => {
            const fileInput = this.widget.querySelector('input[type="file"]');
            if (fileInput) {
                console.log('🖱️ Click su drop zone');
                fileInput.click();
            }
        });
        
        console.log('🎯 Drag & Drop configurato');
    }
    
    handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) {
            console.log('❌ Nessun file selezionato');
            return;
        }
        
        console.log('📁 File selezionato:', file.name, file.size, 'bytes');
        
        const validation = this.validateMidiFile(file);
        if (!validation.valid) {
            this.showError(validation.message);
            return;
        }
        
        // Processa il file
        this.processMidiFile(file);
    }
    
    processMidiFile(file) {
        console.log('🔄 Processamento file MIDI:', file.name);
        
        // Mostra progresso
        this.showFileProgress('Lettura file...', 10);
        
        const reader = new FileReader();
        
        reader.onloadstart = () => {
            this.showFileProgress('Avvio lettura...', 0);
        };
        
        reader.onprogress = (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 70) + 10; // 10-80%
                this.showFileProgress(`Lettura... ${percent}%`, percent);
            }
        };
        
        reader.onload = (e) => {
            this.showFileProgress('Verifica formato MIDI...', 80);
            
            const arrayBuffer = e.target.result;
            const uint8Array = new Uint8Array(arrayBuffer);
            
            // Verifica header MIDI
            if (uint8Array.length >= 4) {
                const header = String.fromCharCode(...uint8Array.slice(0, 4));
                if (header === 'MThd') {
                    this.showFileProgress('File MIDI valido!', 100);
                    
                    setTimeout(() => {
                        this.completeFileLoading(file);
                    }, 500);
                } else {
                    this.hideFileProgress();
                    this.showError('File non è un MIDI valido (header MThd non trovato)');
                }
            } else {
                this.hideFileProgress();
                this.showError('File troppo piccolo per essere un MIDI valido');
            }
        };
        
        reader.onerror = () => {
            this.hideFileProgress();
            this.showError('Errore durante la lettura del file');
        };
        
        reader.readAsArrayBuffer(file);
    }
    
    completeFileLoading(file) {
        this.hideFileProgress();
        this.midiFile = file;
        
        console.log('✅ File MIDI caricato completamente:', file.name);
        
        // Aggiorna interfaccia
        this.displayFileInfo(file);
        this.updateProgressStep(2);
        this.showSection('.soundfont-selection-section');
        
        // Messaggio di successo
        this.showSuccess(`File MIDI caricato con successo!\n\n📁 ${file.name}\n📊 ${Math.round(file.size/1024)} KB`);
        
        this.trackEvent('midi_upload_success', { 
            filename: file.name, 
            size: file.size 
        });
    }
    
    showFileProgress(message, percent) {
        let progressDiv = this.widget.querySelector('.file-loading-progress');
        
        if (!progressDiv) {
            progressDiv = document.createElement('div');
            progressDiv.className = 'file-loading-progress';
            progressDiv.style.cssText = `
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: rgba(33, 150, 243, 0.95);
                color: white;
                padding: 20px 30px;
                border-radius: 10px;
                z-index: 1000;
                font-family: Arial, sans-serif;
                text-align: center;
                box-shadow: 0 4px 20px rgba(0,0,0,0.3);
                backdrop-filter: blur(5px);
            `;
            this.widget.style.position = 'relative';
            this.widget.appendChild(progressDiv);
        }
        
        progressDiv.innerHTML = `
            <div style="font-size: 16px; margin-bottom: 10px;">${message}</div>
            <div style="background: rgba(255,255,255,0.3); height: 6px; border-radius: 3px; overflow: hidden;">
                <div style="background: white; height: 100%; width: ${percent}%; transition: width 0.3s ease;"></div>
            </div>
            <div style="font-size: 12px; margin-top: 5px; opacity: 0.9;">${percent}%</div>
        `;
    }
    
    hideFileProgress() {
        const progressDiv = this.widget.querySelector('.file-loading-progress');
        if (progressDiv) {
            progressDiv.remove();
        }
    }
    
    validateMidiFile(file) {
        const allowedExtensions = ['.mid', '.midi', '.kar', '.rmi'];
        const maxSize = midiConverter.settings.max_file_size;
        const extension = '.' + file.name.split('.').pop().toLowerCase();
        
        if (!allowedExtensions.includes(extension)) {
            return { 
                valid: false, 
                message: `Formato file non supportato: ${extension}\n\nSupportati: ${allowedExtensions.join(', ')}` 
            };
        }
        
        if (file.size > maxSize) {
            return { 
                valid: false, 
                message: `File troppo grande: ${Math.round(file.size/1024/1024)} MB\n\nMassimo: ${Math.round(maxSize/1024/1024)} MB` 
            };
        }
        
        if (file.size < 50) {
            return { 
                valid: false, 
                message: 'File troppo piccolo o vuoto' 
            };
        }
        
        return { valid: true };
    }
    
    displayFileInfo(file) {
        const fileInfoDisplay = this.widget.querySelector('.file-info-display');
        const dropZone = this.widget.querySelector('.file-drop-zone');
        
        if (fileInfoDisplay && dropZone) {
            dropZone.style.display = 'none';
            fileInfoDisplay.style.display = 'block';
            
            const elements = {
                '.filename': file.name,
                '.file-size': this.formatFileSize(file.size),
                '.file-format': file.name.split('.').pop().toUpperCase(),
                '.estimated-duration': 'Pronto'
            };
            
            Object.entries(elements).forEach(([selector, value]) => {
                const element = fileInfoDisplay.querySelector(selector);
                if (element) element.textContent = value;
            });
        }
    }
    
    // Resto dei metodi (mantengo quelli esistenti che funzionano)
    setupSoundfontDragDrop() {
        const dropZone = this.widget.querySelector('.soundfont-drop-zone');
        if (!dropZone) return;

        ['dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            }, false);
        });

        dropZone.addEventListener('dragover', () => dropZone.classList.add('drag-over'));
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
        
        dropZone.addEventListener('drop', (e) => {
            dropZone.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                this.handleSoundfontSelect({target: {files: files}});
            }
        });
    }
    
    handleSoundfontSelect(event) {
        const file = event.target.files[0];
        if (!file) return;

        const validation = this.validateSoundfontFile(file);
        if (!validation.valid) {
            this.showError(validation.message);
            return;
        }

        const soundfontInfoDisplay = this.widget.querySelector('.soundfont-info-display');
        const dropZone = this.widget.querySelector('.soundfont-drop-zone');
        const loadingProgress = this.widget.querySelector('.soundfont-loading-progress');

        if (dropZone) dropZone.style.display = 'none';
        if (soundfontInfoDisplay) soundfontInfoDisplay.style.display = 'block';
        if (loadingProgress) loadingProgress.style.display = 'block';

        const reader = new FileReader();
        reader.onload = () => {
            if (loadingProgress) loadingProgress.style.display = 'none';
            
            this.selectedSoundfont = { file, name: file.name, type: 'user_uploaded', size: file.size };
            this.displaySoundfontInfo(file);
            this.updateProgressStep(3);
            this.showSection('.audio-settings-section');
            this.updateConvertButton();
            this.trackEvent('soundfont_uploaded', { filename: file.name, size: file.size });
        };
        
        reader.onerror = () => {
            this.showError('Errore durante la lettura del file SoundFont.');
            this.removeSoundfont();
        };

        reader.readAsArrayBuffer(file);
    }
    
    validateSoundfontFile(file) {
        const allowedExtensions = ['.sf2', '.sf3', '.sfz'];
        const maxSize = 2 * 1024 * 1024 * 1024; // 2GB
        const extension = '.' + file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(extension)) {
            return { valid: false, message: 'File non valido. Seleziona un file SoundFont (.sf2, .sf3, .sfz).' };
        }
        if (file.size > maxSize) {
            return { valid: false, message: 'File SoundFont troppo grande (Max 2GB).' };
        }
        return { valid: true };
    }
    
    displaySoundfontInfo(file) {
        const soundfontInfoDisplay = this.widget.querySelector('.soundfont-info-display');
        if (!soundfontInfoDisplay) return;
        
        const elements = {
            '.soundfont-name': file.name,
            '.soundfont-size': this.formatFileSize(file.size),
            '.soundfont-format': file.name.split('.').pop().toUpperCase()
        };
        
        Object.entries(elements).forEach(([selector, value]) => {
            const element = soundfontInfoDisplay.querySelector(selector);
            if (element) element.textContent = value;
        });
    }
    
    removeSoundfont() {
        const soundfontInfoDisplay = this.widget.querySelector('.soundfont-info-display');
        const dropZone = this.widget.querySelector('.soundfont-drop-zone');
        
        if (soundfontInfoDisplay) soundfontInfoDisplay.style.display = 'none';
        if (dropZone) dropZone.style.display = 'block';
        
        this.selectedSoundfont = null;
        this.updateProgressStep(2);
        this.hideSection('.audio-settings-section');
        this.updateConvertButton();
    }
    
    useDefaultSoundfont() {
        this.selectedSoundfont = { type: 'default', name: 'SoundFont di Base', id: 'default' };
        
        const dropZone = this.widget.querySelector('.soundfont-drop-zone');
        const soundfontInfoDisplay = this.widget.querySelector('.soundfont-info-display');
        
        if (dropZone) dropZone.style.display = 'none';
        if (soundfontInfoDisplay) {
            soundfontInfoDisplay.style.display = 'block';
            
            const loadingProgress = soundfontInfoDisplay.querySelector('.soundfont-loading-progress');
            const details = soundfontInfoDisplay.querySelector('.soundfont-details');
            
            if (loadingProgress) loadingProgress.style.display = 'none';
            if (details) details.style.display = 'flex';

            this.displaySoundfontInfo({ name: 'SoundFont di Base', size: 0 });
            const sizeElement = soundfontInfoDisplay.querySelector('.soundfont-size');
            if (sizeElement) sizeElement.textContent = 'Integrato';
        }
        
        this.updateProgressStep(3);
        this.showSection('.audio-settings-section');
        this.updateConvertButton();
        this.trackEvent('default_soundfont_selected');
    }
    
    updateRangeValue(event) {
        const range = event.target;
        const valueDisplay = range.parentElement.querySelector('.volume-value, .level-value');
        if (valueDisplay) {
            valueDisplay.textContent = `${Math.round(parseFloat(range.value) * 100)}%`;
        }
    }
    
    async startConversion() {
        if (!this.librariesReady) {
            this.showError('Le librerie di conversione non sono ancora pronte. Attendi il caricamento completo.');
            return;
        }
        
        this.hideSection('.error-display');
        
        if (!this.validateConversionRequirements()) return;
            
        this.startTime = Date.now();
        this.showSection('.conversion-status');
        this.updateProgressStep(4);

        try {
            await this.initializeEngines();
            
            this.trackEvent('conversion_start', { 
                midi_filename: this.midiFile.name, 
                soundfont_name: this.selectedSoundfont.name 
            });
            
            this.updateStatus('Caricamento file MIDI...');
            const midiData = await this.loadMidiFile();
            
            this.updateStatus('Caricamento SoundFont...');
            const soundfontData = await this.loadSoundFont();
            
            this.updateStatus('Sintesi audio in corso...');
            const audioBuffer = await this.synthesizeMidi(midiData, soundfontData);
            
            this.updateStatus('Creazione file MP3...');
            const mp3Data = await this.convertToMp3(audioBuffer);
            
            await this.finalizeConversion(mp3Data);
            
        } catch (error) {
            console.error('Conversion error:', error);
            this.handleConversionError(error);
        }
    }
    
    validateConversionRequirements() {
        if (!this.midiFile) { this.showError('Seleziona un file MIDI'); return false; }
        if (!this.selectedSoundfont) { this.showError('Seleziona un SoundFont'); return false; }
        if (!this.checkSessionLimit()) { this.showError(midiConverter.strings.conversionLimit); return false; }
        if (this.options.requireLeadCapture && !this.validateLeadForm()) return false;
        return true;
    }
    
    checkSessionLimit() {
        const sessionCount = parseInt(sessionStorage.getItem('midiConverterCount') || '0');
        return sessionCount < midiConverter.settings.conversion_limit;
    }
    
    validateLeadForm() {
        const leadForm = this.widget.querySelector('.lead-capture-form');
        if (!leadForm) return true;
        
        const email = leadForm.querySelector('[name="email"]').value;
        const gdprConsent = leadForm.querySelector('[name="gdpr_consent"]').checked;
        
        if (!email || !/^\S+@\S+\.\S+$/.test(email)) { 
            this.showError('Email valida richiesta'); 
            return false; 
        }
        if (!gdprConsent) { 
            this.showError('Accettazione privacy richiesta'); 
            return false; 
        }
        return true;
    }

    async initializeEngines() {
        if (!this.audioContext) {
            this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }

        const spessaAvailable = (typeof window.SpessaSynth !== 'undefined') || 
                                (typeof window.SpessaSynthLib !== 'undefined');
        const ffmpegAvailable = (typeof window.FFmpeg !== 'undefined');
        
        if (!spessaAvailable || !ffmpegAvailable) {
            throw new Error('Librerie di conversione non disponibili');
        }

        if (!this.spessaSynth) {
            try {
                if (typeof window.SpessaSynth !== 'undefined') {
                    this.spessaSynth = new window.SpessaSynth(this.audioContext);
                } else if (typeof window.SpessaSynthLib !== 'undefined') {
                    this.spessaSynth = new window.SpessaSynthLib(this.audioContext);
                }
            } catch (error) {
                throw new Error('Impossibile inizializzare il sintetizzatore audio');
            }
        }
        
        if (!this.ffmpeg) {
            try {
                const { FFmpeg } = window.FFmpeg;
                this.ffmpeg = new FFmpeg();
            } catch (error) {
                throw new Error('Impossibile inizializzare il convertitore MP3');
            }
        }
    }
    
    async loadMidiFile() {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                const uint8Array = new Uint8Array(e.target.result);
                if (uint8Array.length < 4 || new TextDecoder().decode(uint8Array.slice(0, 4)) !== 'MThd') {
                    return reject(new Error('File MIDI non valido'));
                }
                resolve(uint8Array);
            };
            reader.onerror = () => reject(new Error('Errore lettura file MIDI'));
            reader.readAsArrayBuffer(this.midiFile);
        });
    }
    
    async loadSoundFont() {
        if (this.selectedSoundfont.type === 'user_uploaded') {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => resolve(new Uint8Array(e.target.result));
                reader.onerror = () => reject(new Error('Errore lettura SoundFont'));
                reader.readAsArrayBuffer(this.selectedSoundfont.file);
            });
        }
        
        const response = await fetch(midiConverter.pluginUrl + 'assets/soundfonts/default-gm.sf2');
        if (!response.ok) throw new Error('Impossibile caricare SoundFont di default');
        return new Uint8Array(await response.arrayBuffer());
    }
    
    async synthesizeMidi(midiData, soundfontData) {
        try {
            await this.spessaSynth.loadSoundFont(soundfontData);
            const settings = this.getAudioSettings();
            this.applyAudioSettings(this.spessaSynth, settings);
            return await this.spessaSynth.renderMidi(midiData, { 
                sampleRate: settings.sample_rate, 
                duration: 300 
            });
        } catch (error) {
            throw new Error(`Errore sintesi audio: ${error.message}`);
        }
    }
    
    async convertToMp3(audioBuffer) {
        try {
            if (!this.ffmpeg.loaded) await this.ffmpeg.load();
            
            const wavData = this.audioBufferToWav(audioBuffer);
            await this.ffmpeg.writeFile('input.wav', wavData);
            
            const settings = this.getAudioSettings();
            await this.ffmpeg.exec([
                '-i', 'input.wav', 
                '-codec:a', 'libmp3lame', 
                '-b:a', `${settings.mp3_quality}k`, 
                '-ar', settings.sample_rate.toString(), 
                'output.mp3'
            ]);
            
            const { data } = await this.ffmpeg.readFile('output.mp3');
            return data;
        } catch (error) {
            throw new Error(`Errore conversione MP3: ${error.message}`);
        }
    }
    
    audioBufferToWav(buffer) {
        const numberOfChannels = buffer.numberOfChannels;
        const sampleRate = buffer.sampleRate;
        const length = buffer.length;
        const wavBuffer = new ArrayBuffer(44 + length * numberOfChannels * 2);
        const view = new DataView(wavBuffer);

        const writeString = (offset, str) => {
            str.split('').forEach((char, i) => view.setUint8(offset + i, char.charCodeAt(0)));
        };

        writeString(0, 'RIFF');
        view.setUint32(4, 36 + length * numberOfChannels * 2, true);
        writeString(8, 'WAVE');
        writeString(12, 'fmt ');
        view.setUint32(16, 16, true);
        view.setUint16(20, 1, true);
        view.setUint16(22, numberOfChannels, true);
        view.setUint32(24, sampleRate, true);
        view.setUint32(28, sampleRate * numberOfChannels * 2, true);
        view.setUint16(32, numberOfChannels * 2, true);
        view.setUint16(34, 16, true);
        writeString(36, 'data');
        view.setUint32(40, length * numberOfChannels * 2, true);

        let offset = 44;
        for (let i = 0; i < length; i++) {
            for (let channel = 0; channel < numberOfChannels; channel++) {
                const sample = Math.max(-1, Math.min(1, buffer.getChannelData(channel)[i]));
                view.setInt16(offset, sample < 0 ? sample * 0x8000 : sample * 0x7FFF, true);
                offset += 2;
            }
        }
        return new Uint8Array(wavBuffer);
    }
    
    getAudioSettings() {
        const getValue = (name, defaultValue, isInt = true) => {
            const el = this.widget.querySelector(`[name="${name}"]`);
            if (!el) return defaultValue;
            const value = isInt ? parseInt(el.value, 10) : parseFloat(el.value);
            return isNaN(value) ? defaultValue : value;
        };
        
        return {
            sample_rate: getValue('sample_rate', 44100),
            bit_depth: getValue('bit_depth', 16),
            channels: getValue('channels', 2),
            reverb_enabled: this.widget.querySelector('[name="reverb_enabled"]')?.checked ?? true,
            reverb_level: getValue('reverb_level', 0.3, false),
            chorus_enabled: this.widget.querySelector('[name="chorus_enabled"]')?.checked ?? false,
            chorus_level: getValue('chorus_level', 0.2, false),
            master_volume: getValue('master_volume', 0.8, false),
            mp3_quality: getValue('mp3_quality', 192)
        };
    }
    
    applyAudioSettings(synth, settings) {
        try {
            if (synth.setMasterVolume) synth.setMasterVolume(settings.master_volume);
            if (synth.setReverb) synth.setReverb(settings.reverb_enabled, settings.reverb_level);
            if (synth.setChorus) synth.setChorus(settings.chorus_enabled, settings.chorus_level);
        } catch (error) {
            console.warn('Alcune impostazioni audio non supportate:', error);
        }
    }
    
    async finalizeConversion(mp3Data) {
        const conversionTime = (Date.now() - this.startTime) / 1000;
        
        // Crea URL download
        const blob = new Blob([mp3Data], { type: 'audio/mpeg' });
        const downloadUrl = URL.createObjectURL(blob);
        const filename = this.midiFile.name.replace(/\.[^/.]+$/, '') + '.mp3';
        
        // Aggiorna UI
        this.hideSection('.conversion-status');
        this.showSection('.download-section');
        this.updateProgressStep(4);
        
        // Configura download
        const downloadLink = this.widget.querySelector('.btn-download');
        if (downloadLink) {
            downloadLink.href = downloadUrl;
            downloadLink.download = filename;
            
            const btnText = downloadLink.querySelector('.btn-text');
            if (btnText) btnText.textContent = `Scarica ${filename}`;
        }
        
        // Aggiorna contatore sessione
        const currentCount = parseInt(sessionStorage.getItem('midiConverterCount') || '0');
        sessionStorage.setItem('midiConverterCount', (currentCount + 1).toString());
        
        this.trackEvent('conversion_complete', {
            filename: filename,
            conversion_time: conversionTime,
            file_size: mp3Data.length
        });
        
        this.updateStatus(`Conversione completata in ${conversionTime.toFixed(1)}s!`);
        this.showSuccess(`Conversione completata!\n\n🎵 ${filename}\n⏱️ ${conversionTime.toFixed(1)}s`);
    }
    
    handleConversionError(error) {
        console.error('Conversion error:', error);
        
        this.hideSection('.conversion-status');
        this.showError(error.message || 'Errore durante la conversione');
        
        this.trackEvent('conversion_error', {
            error_message: error.message,
            midi_filename: this.midiFile?.name
        });
    }
    
    // Utility methods
    showError(message) {
        let errorDisplay = this.widget.querySelector('.error-display');
        if (!errorDisplay) {
            errorDisplay = this.createErrorDisplay();
        }
        
        const errorMessage = errorDisplay.querySelector('.error-message');
        if (errorMessage) errorMessage.textContent = message;
        errorDisplay.style.display = 'block';
        
        // Scroll to error
        errorDisplay.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    showSuccess(message) {
        // Rimuovi messaggi esistenti
        const existing = this.widget.querySelectorAll('.success-message');
        existing.forEach(el => el.remove());
        
        const successDiv = document.createElement('div');
        successDiv.className = 'success-message';
        successDiv.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 25px 35px;
            border-radius: 15px;
            z-index: 99999;
            font-family: Arial, sans-serif;
            font-size: 16px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(40, 167, 69, 0.4);
            white-space: pre-line;
        `;
        
        successDiv.innerHTML = `
            <div style="font-size: 24px; margin-bottom: 10px;">✅</div>
            <div style="font-weight: bold; margin-bottom: 10px;">SUCCESSO!</div>
            <div>${message}</div>
            <button onclick="this.parentElement.remove()" style="
                background: rgba(255,255,255,0.2);
                border: 1px solid rgba(255,255,255,0.3);
                color: white;
                padding: 8px 15px;
                border-radius: 8px;
                cursor: pointer;
                font-size: 12px;
                margin-top: 15px;
            ">Chiudi</button>
        `;
        
        document.body.appendChild(successDiv);
        
        setTimeout(() => {
            if (successDiv.parentElement) successDiv.remove();
        }, 8000);
    }
    
    createErrorDisplay() {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-display';
        errorDiv.innerHTML = `
            <div class="error-content" style="
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 15px;
                border-radius: 5px;
                margin: 15px 0;
                display: flex;
                align-items: center;
                gap: 10px;
            ">
                <span class="error-icon">⚠️</span>
                <span class="error-message"></span>
                <button type="button" class="error-close" onclick="this.parentElement.parentElement.style.display='none'" style="
                    background: none;
                    border: none;
                    color: #721c24;
                    font-size: 18px;
                    cursor: pointer;
                    margin-left: auto;
                ">×</button>
            </div>
        `;
        
        this.widget.appendChild(errorDiv);
        return errorDiv;
    }
    
    updateStatus(message) {
        const statusMessage = this.widget.querySelector('.status-message');
        if (statusMessage) {
            statusMessage.textContent = message;
        }
    }
    
    updateProgressStep(step) {
        this.currentStep = step;
        const progressSteps = this.widget.querySelectorAll('.progress-steps .step');
        
        progressSteps.forEach((stepEl, index) => {
            stepEl.classList.toggle('active', index + 1 <= step);
            stepEl.classList.toggle('current', index + 1 === step);
        });
        
        const progressFill = this.widget.querySelector('.progress-fill');
        if (progressFill) {
            progressFill.style.width = `${(step / 4) * 100}%`;
        }
    }
    
    showSection(selector) {
        const section = this.widget.querySelector(selector);
        if (section) section.style.display = 'block';
    }
    
    hideSection(selector) {
        const section = this.widget.querySelector(selector);
        if (section) section.style.display = 'none';
    }
    
    updateConvertButton() {
        const convertBtn = this.widget.querySelector('.btn-convert');
        if (convertBtn) {
            const isReady = this.midiFile && this.selectedSoundfont && this.librariesReady;
            convertBtn.disabled = !isReady;
            convertBtn.classList.toggle('btn-ready', isReady);
        }
    }
    
    resetConverter() {
        this.midiFile = null;
        this.selectedSoundfont = null;
        this.currentStep = 1;
        
        // Reset UI
        this.hideSection('.error-display');
        this.hideSection('.conversion-status');
        this.hideSection('.download-section');
        this.hideSection('.soundfont-selection-section');
        this.hideSection('.audio-settings-section');
        
        const dropZone = this.widget.querySelector('.file-drop-zone');
        const fileInfo = this.widget.querySelector('.file-info-display');
        
        if (dropZone) dropZone.style.display = 'block';
        if (fileInfo) fileInfo.style.display = 'none';
        
        this.updateProgressStep(1);
        this.updateConvertButton();
    }
    
    removeFile() {
        this.midiFile = null;
        
        const dropZone = this.widget.querySelector('.file-drop-zone');
        const fileInfo = this.widget.querySelector('.file-info-display');
        
        if (dropZone) dropZone.style.display = 'block';
        if (fileInfo) fileInfo.style.display = 'none';
        
        this.updateProgressStep(1);
        this.hideSection('.soundfont-selection-section');
        this.hideSection('.audio-settings-section');
        this.updateConvertButton();
    }
    
    previewAudio() {
        // Implementazione preview audio
        console.log('🎵 Preview audio non ancora implementato');
    }
    
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    trackEvent(eventName, data = {}) {
        if (typeof gtag !== 'undefined') {
            gtag('event', eventName, {
                event_category: 'midi_converter',
                ...data
            });
        }
        
        if (typeof fbq !== 'undefined') {
            fbq('track', 'CustomEvent', {
                event_name: eventName,
                ...data
            });
        }
        
        console.log(`📊 Evento tracciato: ${eventName}`, data);
    }
}

// Inizializzazione automatica quando DOM è pronto
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inizializzazione MIDI Converter widgets...');
    
    const widgets = document.querySelectorAll('.midi-converter-widget');
    console.log(`🎯 Trovati ${widgets.length} widget(s) MIDI Converter`);
    
    widgets.forEach((widget, index) => {
        const widgetId = widget.id || `midi-converter-${Date.now()}-${index}`;
        if (!widget.id) widget.id = widgetId;
        
        const options = {
            productId: widget.dataset.productId || 0,
            requireLeadCapture: widget.dataset.requireLeadCapture === 'true',
            theme: widget.dataset.theme || 'default'
        };
        
        console.log(`🔧 Inizializzazione widget ${index + 1}: ${widgetId}`);
        
        // Inizializza con delay per permettere caricamento librerie
        setTimeout(() => {
            try {
                window[`midiConverter_${widgetId}`] = new MidiConverter(widgetId, options);
            } catch (error) {
                console.error(`❌ Errore inizializzazione widget ${widgetId}:`, error);
            }
        }, 1000 + (index * 500)); // Delay incrementale per widget multipli
    });
});

// Gestione errori globali
window.addEventListener('error', function(e) {
    if (e.filename && e.filename.includes('midi-converter-core')) {
        console.error('❌ MIDI Converter Error:', e.message, e.filename, e.lineno);
    }
});

// Export per uso globale
window.MidiConverter = MidiConverter;
