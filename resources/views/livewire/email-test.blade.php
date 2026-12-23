<div
    class="content email-test-page"
    x-on:email-compose-updated.window="$nextTick(() => { if ($event.detail.message !== undefined) $refs.editor.innerHTML = $event.detail.message; if ($event.detail.emailStyle !== undefined) selectedEmailStyle = $event.detail.emailStyle; charCount = $refs.editor.innerText.length; schedulePreview() })"
    x-on:livewire-upload-finish.window="schedulePreview()"
    @keydown.escape.window="closeImagePreview(); closeEmailPreview()"
    x-data="{
        dragOver: false,
        editorFullscreen: false,
        showEmailPreview: false,
        imagePreviewUrl: null,
        imagePreviewName: '',
        imagePreviewZoom: 1,
        previewHtml: @js($previewHtml),
        previewError: '',
        previewTimer: null,
        previewRequest: 0,
        charCount: 0,
        selectedEmailStyle: @js($emailStyle),
        openImagePreview(url, name) {
            this.imagePreviewUrl = url;
            this.imagePreviewName = name;
            this.imagePreviewZoom = 1;
        },
        closeImagePreview() {
            this.imagePreviewUrl = null;
            this.imagePreviewZoom = 1;
        },
        async openEmailPreview() {
            await this.refreshPreview();
            this.showEmailPreview = true;
            this.$nextTick(() => this.$refs.previewCloseButton.focus());
        },
        closeEmailPreview() {
            if (!this.showEmailPreview) return;
            this.showEmailPreview = false;
            this.$nextTick(() => this.$refs.previewOpenButton.focus());
        },
        zoomImage(amount) {
            this.imagePreviewZoom = Math.min(4, Math.max(0.5, this.imagePreviewZoom + amount));
        },
        collectActionButtons() {
            const buttons = this.$wire.get('actionButtons');
            if (!Array.isArray(buttons)) return [];

            return buttons.map((button) => ({
                label: button.label || '',
                url: button.url || ''
            }));
        },
        async addActionButton() {
            await this.$wire.call('addActionButton');
            await this.$nextTick();
            await this.refreshPreview();
        },
        async removeActionButton(index) {
            await this.$wire.call('removeActionButton', index);
            await this.$nextTick();
            await this.refreshPreview();
        },
        syncEditor(updatePreview = true) {
            this.charCount = this.$refs.editor.innerText.length;
            $wire.set('message', this.$refs.editor.innerHTML, false);
            if (updatePreview) this.schedulePreview();
        },
        async saveEmailDraft() {
            this.syncEditor(false);
            $wire.set('emailStyle', this.selectedEmailStyle, false);
            $wire.set('actionButtons', this.collectActionButtons(), false);
            await $wire.call('saveDraft');
        },
        async sendEmail() {
            this.syncEditor(false);
            $wire.set('emailStyle', this.selectedEmailStyle, false);
            $wire.set('actionButtons', this.collectActionButtons(), false);
            await $wire.call('send');
        },
        schedulePreview() {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.refreshPreview(), 250);
        },
        async refreshPreview() {
            const request = ++this.previewRequest;
            this.previewError = '';

            try {
                const html = await $wire.renderEmailPreview(
                    this.selectedEmailStyle,
                    this.$refs.subjectInput.value,
                    this.$refs.greetingInput.value,
                    this.$refs.editor.innerHTML,
                    this.collectActionButtons(),
                    this.$refs.headerTaglineInput.value,
                    this.$refs.noticeLabelInput.value
                );

                if (request === this.previewRequest) this.previewHtml = html;
            } catch (error) {
                if (request === this.previewRequest) {
                    this.previewHtml = '';
                    this.previewError = 'No se pudo actualizar la vista previa. Inténtalo de nuevo.';
                }
            }
        },
        format(command, value = null) {
            this.$refs.editor.focus();
            document.execCommand(command, false, value);
            this.syncEditor();
        },
        setBlock(tag) {
            this.format('formatBlock', tag);
        },
        addLink() {
            const url = window.prompt('Ingresa la dirección del enlace (https://...)');
            if (url) this.format('createLink', url.trim());
        },
        insertTable() {
            this.format('insertHTML', '<table><tbody><tr><td>Celda</td><td>Celda</td></tr><tr><td>Celda</td><td>Celda</td></tr></tbody></table><p><br></p>');
        },
        parseClipboardTable(html) {
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const table = parsed.querySelector('table');
            if (!table) return null;

            return Array.from(table.rows).map((row) =>
                Array.from(row.cells).map((cell) => cell.textContent || '')
            );
        },
        parseTabularText(text) {
            const normalized = text.replace(/\r\n?/g, '\n');
            const rows = [[]];
            let value = '';
            let quoted = false;

            for (let index = 0; index < normalized.length; index += 1) {
                const character = normalized[index];
                if (character.charCodeAt(0) === 34) {
                    if (quoted && normalized.charCodeAt(index + 1) === 34) {
                        value += String.fromCharCode(34);
                        index += 1;
                    } else {
                        quoted = !quoted;
                    }
                } else if (character === '\t' && !quoted) {
                    rows[rows.length - 1].push(value);
                    value = '';
                } else if (character === '\n' && !quoted) {
                    rows[rows.length - 1].push(value);
                    rows.push([]);
                    value = '';
                } else {
                    value += character;
                }
            }

            rows[rows.length - 1].push(value);
            if (normalized.endsWith('\n') && rows[rows.length - 1].length === 1 && rows[rows.length - 1][0] === '') {
                rows.pop();
            }

            return rows;
        },
        pasteIntoEditor(event) {
            const clipboard = event.clipboardData;
            if (!clipboard) return;

            const html = clipboard.getData('text/html');
            const text = clipboard.getData('text/plain');
            let rows = html ? this.parseClipboardTable(html) : null;
            if (!rows && (text.includes('\t') || /[\r\n]/.test(text))) {
                rows = this.parseTabularText(text);
            }

            if (rows) {
                this.insertPastedTable(rows);
            } else {
                document.execCommand('insertText', false, text);
                this.syncEditor();
            }
        },
        insertPastedTable(rows) {
            const table = document.createElement('table');
            table.setAttribute('border', '1');
            table.setAttribute('cellpadding', '6');
            table.setAttribute('cellspacing', '0');
            table.setAttribute('width', '100%');

            const body = document.createElement('tbody');
            rows.forEach((row) => {
                const tableRow = document.createElement('tr');
                row.forEach((value) => {
                    const cell = document.createElement('td');
                    cell.style.border = '1px solid #667583';
                    cell.style.padding = '6px';
                    cell.textContent = value;
                    tableRow.appendChild(cell);
                });
                body.appendChild(tableRow);
            });
            table.appendChild(body);

            document.execCommand('insertHTML', false, table.outerHTML + '<p><br></p>');
            this.syncEditor();
        },
        dropFiles(event) {
            const input = this.$refs.attachmentInput;
            input.files = event.dataTransfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }"
    x-init="charCount = $refs.editor.innerText.length; schedulePreview()"
>
    <section class="card email-test-card">
        <header class="email-compose-heading">
            <div class="email-compose-title">
                <span class="email-compose-icon" aria-hidden="true">➤</span>
                <div>
                    <h1>Redactar mensaje</h1>
                    <p>Envía un nuevo correo electrónico desde Conversa OS.</p>
                </div>
            </div>
            @if($drafts->isNotEmpty())
                <details class="email-drafts-dropdown">
                    <summary>Borradores <span>{{ $drafts->count() }}</span></summary>
                    <div class="email-draft-list">
                        @foreach($drafts as $draft)
                            <button type="button" wire:click="loadDraft({{ $draft->id }})">
                                <strong>{{ $draft->subject ?: 'Sin asunto' }}</strong>
                                <small>{{ $draft->updated_at->format('d/m/Y H:i') }}</small>
                            </button>
                        @endforeach
                    </div>
                </details>
            @endif
        </header>

        @if($success)<div class="email-compose-alert success" role="status">{{ $success }}</div>@endif
        @if($error)<div class="email-compose-alert error" role="alert">{{ $error }}</div>@endif

        <form @submit.prevent="sendEmail()">
            <div class="email-compose-layout">
                <div class="email-compose-main">
                    <label class="email-compose-field">
                        <span>Destinatarios <b>*</b></span>
                        <span class="email-input-wrap">
                            <span class="email-field-icon" aria-hidden="true">♧</span>
                            <input x-ref="recipientInput" wire:model="recipient" @input="recipientPreview = $event.target.value" type="text" class="input" placeholder="Ingrese correos electrónicos separados por coma (,)" required autocomplete="email" list="sent-email-recipients">
                        </span>
                        <datalist id="sent-email-recipients">
                            @foreach($recipientSuggestions as $suggestion)
                                <option value="{{ $suggestion }}"></option>
                            @endforeach
                        </datalist>
                    </label>
                    @error('recipient')<small class="form-error">{{ $message }}</small>@enderror

                    <label class="email-compose-field">
                        <span>Asunto y título visible <b>*</b></span>
                        <span class="email-input-wrap">
                            <span class="email-field-icon" aria-hidden="true">◇</span>
                            <input x-ref="subjectInput" wire:model="subject" @input="schedulePreview()" type="text" class="input" placeholder="Este texto será el título del correo..." required>
                        </span>
                    </label>
                    @error('subject')<small class="form-error">{{ $message }}</small>@enderror

                    <label class="email-compose-field">
                        <span>Texto de la franja institucional <b>*</b></span>
                        <input x-ref="headerTaglineInput" wire:model="headerTagline" @input="schedulePreview()" type="text" class="input" maxlength="120" required>
                    </label>

                    <label class="email-compose-field">
                        <span>Etiqueta del aviso <b>*</b></span>
                        <input x-ref="noticeLabelInput" wire:model="noticeLabel" @input="schedulePreview()" type="text" class="input" maxlength="80" required>
                    </label>

                    <fieldset class="email-style-selector">
                        <legend>Estilo del correo</legend>
                        <label class="email-style-option" :class="selectedEmailStyle === 'branded' ? 'selected' : ''">
                            <input type="radio" name="email-style" value="branded" wire:model="emailStyle" x-model="selectedEmailStyle" @change="schedulePreview()">
                            <span class="email-style-option-copy"><strong>Institucional</strong><small>Con encabezado, saludo y firma de marca</small></span>
                        </label>
                        <label class="email-style-option" :class="selectedEmailStyle === 'plain' ? 'selected' : ''">
                            <input type="radio" name="email-style" value="plain" wire:model="emailStyle" x-model="selectedEmailStyle" @change="schedulePreview()">
                            <span class="email-style-option-copy"><strong>Sencillo</strong><small>Solo el mensaje, conservando su formato</small></span>
                        </label>
                    </fieldset>
                    @error('emailStyle')<small class="form-error">{{ $message }}</small>@enderror

                    <label class="email-compose-field" x-show="selectedEmailStyle === 'branded'" x-cloak>
                        <span>Saludo <b>*</b></span>
                        <span class="email-input-wrap">
                            <span class="email-field-icon" aria-hidden="true">✉</span>
                            <input x-ref="greetingInput" wire:model="greeting" @input="schedulePreview()" type="text" class="input" placeholder="Estimado/a," maxlength="120" :required="selectedEmailStyle === 'branded'">
                        </span>
                    </label>
                    @error('greeting')<small class="form-error">{{ $message }}</small>@enderror

                    <div x-show="selectedEmailStyle === 'branded'" x-cloak>
                        @foreach($actionButtons as $index => $actionButton)
                            <div wire:key="email-action-button-{{ $index }}" data-email-action-button>
                                <div class="email-optional-action">
                                    <label class="email-compose-field">
                                        <span>Texto del botón {{ $index + 1 }} <small>(opcional)</small></span>
                                        <input data-action-button-label wire:model="actionButtons.{{ $index }}.label" @input="schedulePreview()" type="text" class="input" placeholder="Acceder a la Intranet AGBC" maxlength="80">
                                    </label>
                                    <label class="email-compose-field">
                                        <span>Enlace del botón {{ $index + 1 }} <small>(opcional)</small></span>
                                        <input data-action-button-url wire:model="actionButtons.{{ $index }}.url" @input="schedulePreview()" type="url" class="input" placeholder="https://ejemplo.com" maxlength="2048">
                                    </label>
                                </div>
                                @error('actionButtons.'.$index.'.label')<small class="form-error">{{ $message }}</small>@enderror
                                @error('actionButtons.'.$index.'.url')<small class="form-error">{{ $message }}</small>@enderror
                                @if(count($actionButtons) > 1)
                                    <button type="button" class="email-cancel-button" @click="removeActionButton({{ $index }})">Quitar botón {{ $index + 1 }}</button>
                                @endif
                            </div>
                        @endforeach
                        <button type="button" class="email-draft-button" @click="addActionButton()">＋ Agregar botón</button>
                        @error('actionButtons')<small class="form-error">{{ $message }}</small>@enderror
                    </div>
                    <small class="email-action-hint" x-show="selectedEmailStyle === 'branded'">Completa el texto y el enlace de cada botón para incluirlo en el correo.</small>

                    <div class="email-compose-field">
                        <label for="email-message-editor">Mensaje</label>
                        <div class="email-editor-shell" :class="editorFullscreen ? 'email-editor-fullscreen' : ''">
                            <div class="email-editor-toolbar" role="toolbar" aria-label="Formato del mensaje">
                                <select aria-label="Estilo de párrafo" @change="setBlock($event.target.value)">
                                    <option value="p">Párrafo</option>
                                    <option value="h1">Título 1</option>
                                    <option value="h2">Título 2</option>
                                    <option value="h3">Título 3</option>
                                    <option value="blockquote">Cita</option>
                                </select>
                                <span class="toolbar-separator"></span>
                                <button type="button" title="Negrita" aria-label="Negrita" @mousedown.prevent @click="format('bold')"><strong>B</strong></button>
                                <button type="button" title="Cursiva" aria-label="Cursiva" @mousedown.prevent @click="format('italic')"><em>I</em></button>
                                <button type="button" title="Subrayado" aria-label="Subrayado" @mousedown.prevent @click="format('underline')"><u>U</u></button>
                                <button type="button" title="Tachado" aria-label="Tachado" @mousedown.prevent @click="format('strikeThrough')"><s>S</s></button>
                                <label class="email-color-picker" title="Color del texto" aria-label="Color del texto">A<input type="color" @input="format('foreColor', $event.target.value)"></label>
                                <span class="toolbar-separator"></span>
                                <button type="button" title="Alinear a la izquierda" aria-label="Alinear a la izquierda" @mousedown.prevent @click="format('justifyLeft')">≡</button>
                                <button type="button" title="Centrar" aria-label="Centrar" @mousedown.prevent @click="format('justifyCenter')">☰</button>
                                <button type="button" title="Alinear a la derecha" aria-label="Alinear a la derecha" @mousedown.prevent @click="format('justifyRight')">≡</button>
                                <button type="button" title="Lista numerada" aria-label="Lista numerada" @mousedown.prevent @click="format('insertOrderedList')">1.</button>
                                <button type="button" title="Lista con viñetas" aria-label="Lista con viñetas" @mousedown.prevent @click="format('insertUnorderedList')">☷</button>
                                <span class="toolbar-separator"></span>
                                <button type="button" title="Insertar enlace" aria-label="Insertar enlace" @mousedown.prevent @click="addLink()">↗</button>
                                <button type="button" title="Adjuntar imagen" aria-label="Adjuntar imagen" @click="$refs.attachmentInput.click()">▧</button>
                                <button type="button" title="Insertar tabla" aria-label="Insertar tabla" @mousedown.prevent @click="insertTable()">▦</button>
                                <button type="button" title="Bloque de código" aria-label="Bloque de código" @mousedown.prevent @click="setBlock('pre')">&lt;/&gt;</button>
                                <button type="button" title="Ampliar editor" aria-label="Ampliar editor" @click="editorFullscreen = !editorFullscreen">⛶</button>
                            </div>
                            <div
                                id="email-message-editor"
                                x-ref="editor"
                                class="email-message-editor"
                                contenteditable="true"
                                role="textbox"
                                aria-multiline="true"
                                aria-label="Mensaje del correo"
                                data-placeholder="Escriba su mensaje aquí..."
                                @input.debounce.250ms="syncEditor()"
                                @paste.prevent="pasteIntoEditor($event)"
                                wire:ignore
                            >{!! app(\App\Services\EmailHtmlSanitizer::class)->sanitize($message) !!}</div>
                            <footer class="email-editor-footer"><span x-text="charCount"></span> / 10000</footer>
                        </div>
                        @error('message')<small class="form-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <aside class="email-compose-sidebar">
                    <div class="email-compose-field">
                        <div class="email-attachments-label"><span>♧ &nbsp; Adjuntos <small>(opcional)</small></span></div>
                        <input x-ref="attachmentInput" wire:model="attachments" type="file" class="email-hidden-file" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.mp4,.mov,.avi,.mkv,.webm,.3gp,.mp3,.wav,.m4a,.ogg,.zip,.rar,.7z">
                        <div
                            class="email-dropzone"
                            :class="dragOver ? 'dragging' : ''"
                            @dragover.prevent="dragOver = true"
                            @dragleave.prevent="dragOver = false"
                            @drop.prevent="dragOver = false; dropFiles($event)"
                            @click="$refs.attachmentInput.click()"
                            role="button"
                            tabindex="0"
                            @keydown.enter.prevent="$refs.attachmentInput.click()"
                            @keydown.space.prevent="$refs.attachmentInput.click()"
                        >
                            <span class="email-drop-icon" aria-hidden="true">♧</span>
                            <span class="email-drop-copy"><strong>Arrastra archivos o selecciona</strong><small>Máx. 10 MB por archivo</small></span>
                            <span class="email-select-files">Seleccionar</span>
                        </div>
                        @error('attachments')<small class="form-error">{{ $message }}</small>@enderror
                        @error('attachments.*')<small class="form-error">{{ $message }}</small>@enderror
                        <div wire:loading wire:target="attachments" class="upload-status">Cargando archivos...</div>
                        @if($savedAttachments || $attachments)
                            <div class="attachment-preview-list">
                                @foreach($savedAttachments as $index => $attachment)
                                    <div class="attachment-preview">
                                        @if(str_starts_with($attachment['mime'] ?? '', 'image/') && $draftId)
                                            @php($savedImageUrl = route('email.drafts.attachments.show', [$draftId, $index]))
                                            <button type="button" class="attachment-preview-image-button" data-preview-url="{{ $savedImageUrl }}" data-preview-name="{{ $attachment['name'] }}" @click="openImagePreview($el.dataset.previewUrl, $el.dataset.previewName)" aria-label="Abrir vista previa de {{ $attachment['name'] }}">
                                                <img src="{{ $savedImageUrl }}" alt="">
                                            </button>
                                        @else
                                            <span class="attachment-file-icon" aria-hidden="true">{{ strtoupper(pathinfo($attachment['name'] ?? '', PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                        @endif
                                        <span>{{ $attachment['name'] }}<small>{{ number_format(($attachment['size'] ?? 0) / 1024, 0) }} KB · Guardado</small></span>
                                        <button type="button" wire:click="removeSavedAttachment({{ $index }})" aria-label="Quitar {{ $attachment['name'] }}">×</button>
                                    </div>
                                @endforeach
                                @foreach($attachments as $index => $attachment)
                                    <div class="attachment-preview">
                                        @if(str_starts_with($attachment->getMimeType(), 'image/'))
                                            @php($temporaryImageUrl = $attachment->temporaryUrl())
                                            <button type="button" class="attachment-preview-image-button" data-preview-url="{{ $temporaryImageUrl }}" data-preview-name="{{ $attachment->getClientOriginalName() }}" @click="openImagePreview($el.dataset.previewUrl, $el.dataset.previewName)" aria-label="Abrir vista previa de {{ $attachment->getClientOriginalName() }}">
                                                <img src="{{ $temporaryImageUrl }}" alt="">
                                            </button>
                                        @else
                                            <span class="attachment-file-icon" aria-hidden="true">{{ strtoupper($attachment->getClientOriginalExtension() ?: 'FILE') }}</span>
                                        @endif
                                        <span>{{ $attachment->getClientOriginalName() }}<small>{{ number_format($attachment->getSize() / 1024, 0) }} KB</small></span>
                                        <button type="button" wire:click="removeAttachment({{ $index }})" aria-label="Quitar {{ $attachment->getClientOriginalName() }}">×</button>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="email-no-attachments">Aún no has agregado archivos.</p>
                        @endif
                    </div>

                    <section class="email-live-preview" aria-label="Vista previa del correo">
                        <header class="email-live-preview-heading">
                            <div>
                                <h2>Vista previa en vivo</h2>
                                <span>Se actualiza mientras redactas</span>
                            </div>
                            <button
                                x-ref="previewOpenButton"
                                type="button"
                                class="email-preview-open-button"
                                @click="openEmailPreview()"
                                aria-haspopup="dialog"
                                :aria-expanded="showEmailPreview"
                            >Vista completa</button>
                        </header>
                        <p class="email-preview-error" x-show="previewError" x-text="previewError" role="alert"></p>
                        <iframe class="email-template-preview" :srcdoc="previewHtml" title="Vista previa del correo que recibirá el destinatario" sandbox="allow-popups allow-popups-to-escape-sandbox"></iframe>
                    </section>
                </aside>
            </div>

            <footer class="email-compose-footer">
                <button class="email-draft-button" type="button" @click="saveEmailDraft()" wire:loading.attr="disabled" wire:target="saveDraft">▧ &nbsp; Guardar borrador</button>
                <span></span>
                <button class="email-cancel-button" type="button" wire:click="cancel">× &nbsp; Cancelar</button>
                <button class="email-send-button" type="submit" wire:loading.attr="disabled" wire:target="send">➤ &nbsp; Enviar</button>
            </footer>
            <span wire:loading wire:target="send" class="email-sending-status">Conectando con el servidor SMTP...</span>
        </form>
    </section>

    <div
        class="email-preview-modal"
        x-show="showEmailPreview"
        x-cloak
        x-transition.opacity
        @click.self="closeEmailPreview()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="email-preview-modal-title"
    >
        <section class="email-preview-modal-dialog" @click.stop>
            <header class="email-preview-modal-header">
                <div>
                    <h2 id="email-preview-modal-title">Vista previa del envío</h2>
                    <p>Así se verá el diseño del correo en un espacio amplio.</p>
                </div>
                <button x-ref="previewCloseButton" type="button" @click="closeEmailPreview()" aria-label="Cerrar vista previa">×</button>
            </header>
            <p class="email-preview-error" x-show="previewError" x-text="previewError" role="alert"></p>
            <iframe class="email-preview-modal-frame" :srcdoc="previewHtml" title="Vista completa del correo" sandbox="allow-popups allow-popups-to-escape-sandbox"></iframe>
        </section>
    </div>

    <div
        class="email-compose-image-modal"
        x-show="imagePreviewUrl"
        x-cloak
        x-transition.opacity
        @click.self="closeImagePreview()"
        @wheel.prevent="zoomImage($event.deltaY < 0 ? 0.15 : -0.15)"
        role="dialog"
        aria-modal="true"
        :aria-label="'Vista previa de ' + imagePreviewName"
    >
        <section class="email-compose-image-dialog" @click.stop>
            <header class="email-compose-image-header">
                <strong x-text="imagePreviewName"></strong>
                <div class="email-compose-image-controls">
                    <div class="email-compose-zoom-controls" aria-label="Controles de zoom">
                        <button type="button" @click="zoomImage(-0.25)" :disabled="imagePreviewZoom <= 0.5" aria-label="Alejar">−</button>
                        <button type="button" @click="imagePreviewZoom = 1" x-text="Math.round(imagePreviewZoom * 100) + '%'" aria-label="Restablecer zoom"></button>
                        <button type="button" @click="zoomImage(0.25)" :disabled="imagePreviewZoom >= 4" aria-label="Acercar">+</button>
                    </div>
                    <button type="button" class="email-compose-image-close" @click="closeImagePreview()" aria-label="Cerrar vista previa">×</button>
                </div>
            </header>
            <div class="email-compose-image-stage">
                <img :src="imagePreviewUrl" :alt="imagePreviewName" :style="'transform: scale(' + imagePreviewZoom + ')'" class="email-compose-image">
            </div>
        </section>
    </div>
</div>

<style>
.app-shell .email-test-page{padding:18px 16px 30px;background:transparent!important;color:#eef3f7}
.app-shell .content.email-test-page .email-test-card{width:100%;max-width:none;padding:18px 20px!important;border:1px solid #344451!important;border-radius:16px!important;background:#202b35!important;box-shadow:0 10px 24px #0003!important;color:#f1f5f9!important}
.email-compose-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:0 0 14px;border-bottom:1px solid #42505d}
.email-compose-title{display:flex;align-items:center;gap:14px}.email-compose-icon{color:#e5ad3f;font-size:34px;transform:rotate(-12deg)}
.email-compose-title h1{margin:0;color:#f7f8fa;font-size:21px}.email-compose-title p{margin:3px 0 0;color:#b4c0cb;font-size:12px}
.app-shell .content.email-test-page .email-compose-title h1{color:#f7f8fa!important}.app-shell .content.email-test-page .email-compose-title p{color:#b4c0cb!important}
.email-drafts-dropdown{position:relative}.email-drafts-dropdown summary{padding:8px 11px;border:1px solid #465563;border-radius:9px;color:#dbe3eb;font-size:12px;cursor:pointer;list-style:none}.email-drafts-dropdown summary::-webkit-details-marker{display:none}.email-drafts-dropdown summary span{margin-left:5px;padding:2px 6px;border-radius:10px;background:#3c4853;color:#f2bd4b}
.email-draft-list{position:absolute;right:0;top:42px;z-index:5;width:min(320px,80vw);max-height:300px;overflow:auto;padding:5px;border:1px solid #465563;border-radius:10px;background:#202b35;box-shadow:0 12px 30px #0007}.email-draft-list button{width:100%;display:flex;justify-content:space-between;gap:12px;padding:10px;border:0;border-radius:7px;background:transparent;color:#f1f5f9;text-align:left;cursor:pointer}.email-draft-list button:hover{background:#35424f}.email-draft-list small{color:#b4c0cb;white-space:nowrap}
.email-compose-alert{margin:12px 0;padding:10px 12px;border-radius:8px;font-size:13px}.email-compose-alert.success{background:#173d32;color:#9be2c0}.email-compose-alert.error{background:#512d33;color:#ffd0d0}
.email-test-card form{display:grid;gap:12px;margin-top:12px}.email-compose-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(340px,420px);gap:20px;align-items:stretch}.email-compose-main,.email-compose-sidebar{min-width:0;display:grid;gap:12px}.email-compose-sidebar{grid-template-rows:auto minmax(0,1fr);padding:12px;border:1px solid #394754;border-radius:12px;background:#1b2630}.email-compose-sidebar>.email-compose-field{min-width:0}.email-compose-field{display:grid;gap:6px;color:#e3eaf0;font-size:13px;font-weight:700}.app-shell .content.email-test-page .email-compose-field,.app-shell .content.email-test-page .email-compose-field label{color:#e3eaf0!important}.email-compose-field>span:first-child b{color:#f2bd4b}
.email-optional-action{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.email-optional-action .input{height:38px;min-width:0;padding:8px 11px;border:1px solid #465563!important;border-radius:9px!important;background:#19232c!important;color:#f1f5f9!important;font-size:12px;box-shadow:none!important}.email-optional-action .input::placeholder{color:#aab7c4}.email-optional-action .email-compose-field>span small{color:#aab7c4;font-weight:400}.email-action-hint{margin-top:-6px;color:#aab7c4;font-size:10px;font-weight:400}
.email-style-selector{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:0;padding:0;border:0}.email-style-selector legend{margin-bottom:6px;color:#e3eaf0;font-size:13px;font-weight:700}.email-style-option{display:flex;align-items:flex-start;gap:9px;min-width:0;padding:11px;border:1px solid #465563;border-radius:9px;background:#19232c;color:#e3eaf0;cursor:pointer}.email-style-option.selected{border-color:#d6a53f;background:#2c302f;box-shadow:0 0 0 1px #d6a53f33}.email-style-option input{margin:2px 0 0;accent-color:#e5ad3f}.email-style-option-copy{display:grid;gap:3px}.email-style-option-copy strong{font-size:12px}.email-style-option-copy small{color:#aab7c4;font-size:10px;font-weight:400;line-height:1.4}
.email-input-wrap{display:flex;min-width:0;align-items:center;border:1px solid #465563;border-radius:9px;background:#19232c}.email-field-icon{width:40px;flex:none;display:grid;place-items:center;color:#c4d0dc;font-size:18px}.email-input-wrap .input{height:38px;min-width:0;padding:8px 11px;border:0!important;border-radius:0 8px 8px 0!important;background:transparent!important;color:#f1f5f9!important;box-shadow:none!important;font-size:13px}.email-input-wrap .input::placeholder{color:#aab7c4}.email-input-wrap:focus-within{border-color:#e5ad3f;box-shadow:0 0 0 2px #e5ad3f26}
.email-editor-shell{overflow:hidden;border:1px solid #465563;border-radius:9px;background:#19232c}.email-editor-toolbar{min-height:40px;display:flex;align-items:center;gap:3px;flex-wrap:wrap;padding:4px 8px;border-bottom:1px solid #394754;background:#222d37}.email-editor-toolbar button,.email-editor-toolbar select,.email-color-picker{height:30px;min-width:30px;display:inline-flex;align-items:center;justify-content:center;padding:0 7px;border:0;border-radius:5px;background:transparent;color:#e2e8f0;font:600 14px 'DM Sans',sans-serif;cursor:pointer}.email-editor-toolbar button:hover,.email-editor-toolbar select:hover,.email-color-picker:hover{background:#3a4651}.email-editor-toolbar select{max-width:112px;color:#e2e8f0}.email-editor-toolbar select option{background:#202b35;color:#f1f5f9}.email-editor-toolbar .toolbar-separator{height:22px;border-left:1px solid #465563;margin:0 3px}.email-color-picker{position:relative;font-size:16px}.email-color-picker input{position:absolute;width:18px;height:18px;inset:0;opacity:0;cursor:pointer}.email-message-editor{min-height:clamp(380px,calc(100vh - 400px),700px);max-height:720px;overflow:auto;padding:18px 20px;color:#eef3f7;font-size:14px;line-height:1.6;outline:none}.email-message-editor:empty::before{content:attr(data-placeholder);color:#9eabb8;pointer-events:none}.email-message-editor h1,.email-message-editor h2,.email-message-editor h3{color:#f8fafc}.email-message-editor a{color:#70b7ff;text-decoration:underline}.email-message-editor table{width:100%;border-collapse:collapse}.email-message-editor td,.email-message-editor th{min-width:80px;padding:6px;border:1px solid #667583}.email-editor-footer{height:26px;padding:4px 10px;border-top:1px solid #394754;color:#aab7c4;text-align:right;font-size:10px}.email-editor-fullscreen{position:fixed;inset:14px;z-index:10001;display:flex;flex-direction:column;background:#19232c;box-shadow:0 0 0 100vmax #000b}.email-editor-fullscreen .email-message-editor{flex:1;max-height:none}
.email-attachments-label{color:#e3eaf0;font-size:13px;font-weight:700}.email-attachments-label small{color:#aab7c4;font-weight:400}.email-dropzone{position:relative;min-height:70px;display:flex;align-items:center;justify-content:flex-start;gap:10px;padding:10px;border:1px dashed #536373;border-radius:12px;background:#222d37;color:#dbe3eb;cursor:pointer;transition:border-color .15s,background .15s}.email-dropzone:hover,.email-dropzone.dragging{border-color:#e5ad3f;background:#293642}.email-hidden-file{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}.email-drop-icon{color:#c3d0dd;font-size:24px}.email-drop-copy{min-width:0;display:grid;gap:3px}.email-drop-copy strong{font-size:11px}.email-drop-copy small{color:#aab7c4;font-size:9px}.email-select-files{margin-left:auto;padding:8px 10px;border:1px solid #465563;border-radius:20px;background:#35414d;color:#eef3f7;font-size:10px;white-space:nowrap}
.form-error{color:#ffb4b4;font-size:11px}.upload-status,.email-sending-status{color:#f2bd4b;font-size:12px}.attachment-preview-list{display:grid;grid-template-columns:1fr;gap:7px}.attachment-preview{min-width:0;display:flex;align-items:center;gap:9px;padding:7px;border:1px solid #465563;border-radius:8px;background:#26323e;color:#eef3f7;font-size:11px}.attachment-preview img,.attachment-file-icon{width:72px;height:72px;flex:none;display:grid;place-items:center;object-fit:cover;border-radius:6px;background:#19232c;color:#f2bd4b;font-size:10px;font-weight:800}.attachment-preview>span:nth-child(2){min-width:0;flex:1;overflow-wrap:anywhere}.attachment-preview small{display:block;margin-top:3px;color:#aab7c4}.attachment-preview>button{width:25px;height:25px;flex:none;border:0;border-radius:50%;background:#394754;color:#f1f5f9;font-size:17px;cursor:pointer}.attachment-preview>button:hover{background:#663a40}.email-no-attachments{margin:0;padding:10px;border:1px dashed #465563;border-radius:8px;color:#aab7c4;text-align:center;font-size:11px}
.attachment-preview-image-button{width:72px;height:72px;flex:none;overflow:hidden;padding:0;border:0;border-radius:6px;background:#19232c;cursor:zoom-in}.attachment-preview-image-button img{display:block;width:100%;height:100%;object-fit:cover}.attachment-preview-image-button:focus-visible{outline:2px solid #e5ad3f;outline-offset:2px}
.email-live-preview{min-width:0;display:flex;flex-direction:column;overflow:hidden;border:1px solid #394754;border-radius:10px;background:#222d37;color:#e3eaf0}.email-live-preview-heading{flex:none;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid #394754}.email-live-preview-heading h2{margin:0;color:#f2bd4b;font-size:14px}.email-live-preview-heading span{display:block;margin-top:3px;color:#aab7c4;font-size:10px}.email-preview-open-button{flex:none;padding:7px 10px;border:1px solid #e5ad3f;border-radius:8px;background:#e5ad3f;color:#17232d;font:700 10px 'DM Sans',sans-serif;cursor:pointer}.email-preview-open-button:hover{background:#f2bd4b}.email-template-preview{width:100%;min-height:0;flex:1;border:0;background:#f1f5f9}.email-preview-error{margin:0;padding:8px 12px;background:#512d33;color:#ffd0d0;font-size:11px}
.email-preview-modal{position:fixed;inset:0;z-index:10010;display:grid;place-items:center;padding:24px;background:rgba(7,12,18,.9);backdrop-filter:blur(4px)}.email-preview-modal[x-cloak]{display:none}.email-preview-modal-dialog{width:min(1120px,calc(100vw - 48px));height:min(92vh,1000px);display:flex;flex-direction:column;overflow:hidden;border:1px solid #536373;border-radius:14px;background:#f1f5f9;box-shadow:0 24px 80px #000b}.email-preview-modal-header{min-height:66px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 18px;border-bottom:1px solid #43515e;background:#26323e;color:#f1f5f9}.email-preview-modal-header h2{margin:0;color:#f2bd4b;font-size:16px}.email-preview-modal-header p{margin:3px 0 0;color:#c0cbd5;font-size:11px}.email-preview-modal-header button{width:36px;height:36px;border:0;border-radius:8px;background:#35414d;color:#f1f5f9;font-size:25px;cursor:pointer}.email-preview-modal-header button:hover{background:#465564}.email-preview-modal-frame{width:100%;min-height:0;flex:1;border:0;background:#f1f5f9}
.email-compose-image-modal{position:fixed;inset:0;z-index:10020;display:grid;place-items:center;padding:24px;background:rgba(7,12,18,.9);backdrop-filter:blur(4px)}.email-compose-image-modal[x-cloak]{display:none}.email-compose-image-dialog{display:flex;width:min(1100px,calc(100vw - 40px));height:min(820px,calc(100vh - 48px));flex-direction:column;overflow:hidden;border:1px solid #536373;border-radius:14px;background:#1f2a34;box-shadow:0 24px 80px #000b}.email-compose-image-header{min-height:58px;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:8px 14px 8px 20px;border-bottom:1px solid #43515e;background:#26323e;color:#f1f5f9}.email-compose-image-header>strong{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px}.email-compose-image-controls{display:flex;align-items:center;gap:10px}.email-compose-zoom-controls{display:flex;align-items:center;gap:4px;padding:3px;border:1px solid #536373;border-radius:9px;background:#1f2a34}.email-compose-zoom-controls button,.email-compose-image-close{width:34px;height:32px;border:0;border-radius:6px;background:transparent;color:#f1f5f9;font-size:21px;cursor:pointer}.email-compose-zoom-controls button:hover,.email-compose-image-close:hover{background:#465564}.email-compose-zoom-controls button:disabled{opacity:.4;cursor:not-allowed}.email-compose-zoom-controls button:nth-child(2){width:52px;font-size:12px}.email-compose-image-close{font-size:25px}.email-compose-image-stage{min-height:0;flex:1;display:grid;place-items:center;overflow:auto;padding:18px;background:#141c24}.email-compose-image{display:block;width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain;transform-origin:center center;transition:transform .12s ease;cursor:zoom-in}
.email-compose-footer{display:flex;align-items:center;gap:9px;padding-top:3px}.email-compose-footer>span{flex:1}.email-draft-button,.email-cancel-button,.email-send-button{height:39px;padding:0 15px;border:1px solid #465563;border-radius:10px;background:#35414d;color:#e3eaf0;font:600 12px 'DM Sans',sans-serif;cursor:pointer}.email-draft-button:hover,.email-cancel-button:hover{background:#414f5c}.email-send-button{border-color:#e5ad3f;background:#e5ad3f;color:#17232d;font-weight:800}.email-send-button:hover{background:#f2bd4b}.email-sending-status{display:block}
@media(max-width:700px){.app-shell .email-test-page{padding:10px 8px}.app-shell .email-test-card{padding:14px 12px!important}.email-compose-title h1{font-size:18px}.email-compose-title p{font-size:11px}.email-editor-toolbar{gap:1px;padding:4px}.email-editor-toolbar button,.email-editor-toolbar select,.email-color-picker{min-width:27px;padding:0 5px}.email-message-editor{min-height:320px;max-height:55vh}.email-dropzone{justify-content:flex-start;gap:8px;padding:10px}.email-drop-icon{font-size:22px}.email-drop-copy strong{font-size:11px}.email-drop-copy small{font-size:9px}.email-select-files{padding:7px 8px;font-size:10px}.email-compose-footer{flex-wrap:wrap}.email-compose-footer>span{flex-basis:100%;display:none}.email-draft-button,.email-cancel-button,.email-send-button{padding:0 10px;font-size:11px}.email-preview-modal{padding:8px}.email-preview-modal-dialog{width:calc(100vw - 16px);height:calc(100vh - 16px);border-radius:10px}.email-preview-modal-header{min-height:58px;padding:8px 10px}.email-preview-modal-header h2{font-size:14px}}
@media(max-width:620px){.email-compose-image-modal{padding:8px}.email-compose-image-dialog{width:calc(100vw - 16px);height:calc(100vh - 16px);border-radius:10px}.email-compose-image-header{min-height:54px;padding:7px 9px}.email-compose-image-header>strong{font-size:12px}.email-compose-image-controls{gap:4px}.email-compose-zoom-controls button,.email-compose-image-close{width:28px}.email-compose-zoom-controls button:nth-child(2){width:42px}.email-compose-image-stage{padding:8px}}
@media(max-width:980px){.email-compose-layout{grid-template-columns:minmax(0,1fr)}.email-compose-sidebar{grid-template-columns:minmax(0,1fr);grid-template-rows:auto;align-items:start}}
@media(max-width:700px){.email-optional-action,.email-style-selector{grid-template-columns:minmax(0,1fr)}.email-template-preview{max-height:700px}}
</style>
