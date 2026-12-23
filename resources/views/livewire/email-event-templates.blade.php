<div class="content email-event-templates">
    <header class="email-event-header">
        <div>
            <h1>Correos personalizados por evento</h1>
            <p>Diseña el asunto y el contenido que se utilizará en las campañas de correo nacionales e internacionales.</p>
        </div>
        <button type="button" class="primary-btn" wire:click="startNewTemplate">＋ Crear mensaje personalizado</button>
    </header>

    @if($feedback)
        <div class="card email-event-feedback" role="status">{{ $feedback }}</div>
    @endif

    <section class="card email-event-workspace">
        <section class="email-event-list-panel">
            <div class="email-event-section-heading">
                <div>
                    <h2><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v6l-4 2v-8z"/></svg>Mensajes personalizados guardados</h2>
                    <p>Selecciona una plantilla para verla a la derecha o haz clic en Editar.</p>
                </div>
                <label class="email-event-scope">
                    Ámbito:
                    <select class="input" wire:model.live="scope">
                        <option value="nacional">Nacional</option>
                        <option value="internacional">Internacional</option>
                    </select>
                </label>
            </div>

            <div class="email-event-table-wrap">
                <table class="email-event-table">
                    <thead>
                        <tr>
                            <th>Plantilla</th>
                            <th>Evento</th>
                            <th>Ámbito</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($templates as $template)
                            <tr class="email-event-row-selectable {{ $selectedCategory === $template->category ? 'is-selected' : '' }}"
                                wire:click="selectTemplate('{{ $template->category }}')"
                                wire:keydown.enter="selectTemplate('{{ $template->category }}')"
                                wire:keydown.space.prevent="selectTemplate('{{ $template->category }}')"
                                tabindex="0" aria-label="Previsualizar {{ $template->name }}">
                                <td><span class="email-event-template-select">{{ $template->name }}</span></td>
                                <td><span class="email-event-pill">{{ $template->category }}</span></td>
                                <td><span class="email-event-pill email-event-pill-scope">{{ ucfirst($template->scope) }}</span></td>
                                <td class="email-event-row-actions">
                                    <button type="button" class="email-event-edit" wire:click.stop="editTemplate('{{ $template->category }}')">Editar</button>
                                    <button type="button" class="email-event-delete" wire:click.stop="deleteTemplate('{{ $template->category }}')"
                                        wire:confirm="¿Eliminar el correo personalizado para el evento {{ $template->category }}?">Eliminar</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="email-event-empty">Todavía no hay mensajes personalizados para este ámbito.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="email-event-preview-panel" aria-label="Vista previa del correo">
            <div class="email-event-section-heading">
                <div>
                    <h2><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>Vista previa del correo</h2>
                    <p>Así es como se verá el correo que se enviará.</p>
                </div>
                <span class="email-preview-indicator"><i></i> En vivo</span>
            </div>
            <div class="email-preview-subject">
                <small>ASUNTO</small>
                <strong>{{ $previewSubject !== '' ? $previewSubject : 'El asunto aparecerá aquí' }}</strong>
            </div>
            <iframe class="email-event-full-preview" srcdoc="{{ $previewHtml }}" title="Vista completa del correo personalizado"></iframe>
            <div class="email-preview-examples">
                <span>{recipient} → Juan Pérez</span>
                <span>{tracking_number} → BO-847291</span>
                <span>{current_event} → {{ $selectedCategory }}</span>
            </div>
        </section>
    </section>

    <dialog id="emailEventTemplateModal" class="email-event-modal" wire:ignore.self
        x-effect="$wire.showEditorModal && !$el.open && $el.showModal()"
        x-on:email-template-modal-close.window="$el.close()"
        x-on:close="$wire.set('showEditorModal', false)">
        <div class="email-event-modal-heading">
            <div>
                <h2>{{ $isNewTemplate ? 'Crear mensaje personalizado' : 'Editar mensaje personalizado' }}</h2>
                <p>{{ $editorStep === 'form' ? 'Completa los datos para preparar el correo.' : 'Revisa el correo antes de guardarlo.' }}</p>
            </div>
            <button type="button" class="email-event-modal-close" onclick="this.closest('dialog').close()" aria-label="Cerrar">×</button>
        </div>

        @if($editorStep === 'form')
            <div class="email-event-editor-mode" role="group" aria-label="Modo de edición">
                <span>Modo de edición</span>
                <div>
                    <button type="button" class="{{ $editorMode === 'form' ? 'is-active' : '' }}"
                        wire:click="setEditorMode('form')" aria-pressed="{{ $editorMode === 'form' ? 'true' : 'false' }}">Formulario</button>
                    <button type="button" class="{{ $editorMode === 'html' ? 'is-active' : '' }}"
                        wire:click="setEditorMode('html')" aria-pressed="{{ $editorMode === 'html' ? 'true' : 'false' }}">HTML</button>
                </div>
            </div>
        @endif

        <div class="email-event-steps" aria-label="Pasos para crear el mensaje">
            <span class="{{ $editorStep === 'form' ? 'is-active' : 'is-complete' }}">1. Editor</span>
            <span class="{{ $editorStep === 'preview' ? 'is-active' : '' }}">2. Cómo se verá</span>
        </div>

        @if($editorStep === 'form')
            <form wire:submit="showPreview" class="email-event-form">
                @if($isNewTemplate)
                    <p class="email-event-replace-notice">Si ya existe un mensaje para el evento seleccionado, se reemplazará al guardar.</p>
                @endif
                <label class="email-event-field">
                    Nombre de la plantilla
                    <input class="input" wire:model="name" maxlength="120" placeholder="Ej. Aviso de paquete disponible">
                    @error('name')<small class="email-event-error">{{ $message }}</small>@enderror
                </label>
                <label class="email-event-field">
                    Evento
                    <select class="input" wire:model="selectedCategory" @disabled(!$isNewTemplate)>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('selectedCategory')<small class="email-event-error">{{ $message }}</small>@enderror
                </label>
                <label class="email-event-field">
                    Asunto del correo
                    <input class="input" wire:model.live="subject" maxlength="255" placeholder="Actualización de tu paquete {tracking_number}">
                    @error('subject')<small class="email-event-error">{{ $message }}</small>@enderror
                </label>
                @if($editorMode === 'form')
                    <label class="email-event-field">
                        Etiqueta del correo
                        <input class="input" wire:model.live="badgeLabel" maxlength="80" placeholder="Ej. Actualización de envío">
                        @error('badgeLabel')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="email-event-field">
                        Título del mensaje
                        <input class="input" wire:model.live="headline" maxlength="160" placeholder="Ej. ¡Tu paquete llegó a La Paz!">
                        @error('headline')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="email-event-field">
                        Saludo
                        <input class="input" wire:model.live="greeting" maxlength="255" placeholder="Ej. Estimado/a {recipient}:">
                        @error('greeting')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="email-event-field">
                        Mensaje principal
                        <textarea class="input" wire:model.live="messageText" rows="4" maxlength="5000"
                            placeholder="Escribe el aviso para el destinatario. Puedes incluir {tracking_number} y {current_event}."></textarea>
                        <small>Escribe el texto normalmente; el diseño del correo se genera automáticamente.</small>
                        @error('messageText')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="email-event-field">
                        Título de los detalles
                        <input class="input" wire:model.live="detailsHeading" maxlength="120" placeholder="Ej. Detalles del paquete">
                        <small>El código de rastreo, la sucursal y el estado se agregan automáticamente.</small>
                        @error('detailsHeading')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="email-event-field">
                        Mensaje final <span class="email-event-optional">(opcional)</span>
                        <textarea class="input" wire:model.live="closingMessage" rows="3" maxlength="2000"
                            placeholder="Texto de cierre del correo"></textarea>
                        @error('closingMessage')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <div class="email-event-tags">
                        <strong>Insertar variable en el mensaje principal</strong>
                        <div>
                            @foreach(['{recipient}', '{tracking_number}', '{current_event}', '{campaign_name}', '{destination_branch}'] as $tag)
                                <button type="button" wire:click="appendTag('{{ $tag }}')">{{ $tag }}</button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <label class="email-event-field">
                        Contenido HTML
                        <textarea class="input email-event-html-editor" wire:model.live="body" rows="16" maxlength="50000"
                            placeholder="<h2>Título del mensaje</h2><p>Hola {recipient}, ...</p>"></textarea>
                        <small>El HTML se sanea al previsualizar y al guardar. Se eliminan scripts y elementos no seguros.</small>
                        @error('body')<small class="email-event-error">{{ $message }}</small>@enderror
                    </label>
                    <div class="email-event-tags">
                        <strong>Insertar variable al final del HTML</strong>
                        <div>
                            @foreach(['{recipient}', '{tracking_number}', '{current_event}', '{campaign_name}', '{destination_branch}'] as $tag)
                                <button type="button" wire:click="appendTag('{{ $tag }}')">{{ $tag }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="email-event-modal-actions">
                    <button type="button" class="secondary-btn" onclick="this.closest('dialog').close()">Cancelar</button>
                    <button class="primary-btn" type="submit" wire:loading.attr="disabled" wire:target="showPreview">
                        <span wire:loading.remove wire:target="showPreview">Cómo se verá →</span>
                        <span wire:loading wire:target="showPreview">Preparando vista previa...</span>
                    </button>
                </div>
            </form>
        @else
            <div class="email-event-modal-preview">
                <div class="email-preview-subject">
                    <small>ASUNTO</small>
                    <strong>{{ $previewSubject !== '' ? $previewSubject : 'El asunto aparecerá aquí' }}</strong>
                </div>
                <iframe class="email-event-full-preview email-event-modal-full-preview" srcdoc="{{ $previewHtml }}" title="Vista completa del correo personalizado"></iframe>
                <div class="email-preview-examples">
                    <span>{recipient} → Juan Pérez</span>
                    <span>{tracking_number} → BO-847291</span>
                    <span>{current_event} → {{ $selectedCategory }}</span>
                </div>
                <div class="email-event-modal-actions">
                    <button type="button" class="secondary-btn" wire:click="backToForm">Volver al formulario</button>
                    <button type="button" class="primary-btn" wire:click="save" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">{{ $isNewTemplate ? 'Crear mensaje' : 'Guardar cambios' }}</span>
                        <span wire:loading wire:target="save">Guardando...</span>
                    </button>
                </div>
            </div>
        @endif
    </dialog>

    <style>
        .email-event-templates{--email-panel:#fff;--email-border:#dbe4ee;--email-text:#17365d;--email-muted:#5b7088;color:var(--email-text)}
        .email-event-header{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:0 0 18px}
        .email-event-header h1{margin:0;color:#14263f;font-size:clamp(24px,2vw,30px);font-weight:800;letter-spacing:-.03em}
        .email-event-header p{margin:7px 0 0;color:#53657a;font-size:14px;line-height:1.5}
        .email-event-header .primary-btn{flex:none;white-space:nowrap}
        .email-event-feedback{margin-bottom:14px;border-color:#a7f3d0;background:#ecfdf5;color:#047857}
        .email-event-workspace{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(420px,1fr);align-items:stretch;gap:14px;padding:10px!important;background:#fff!important;border:1px solid #dbe4ee!important;border-radius:13px}
        .email-event-list-panel,.email-event-preview-panel{min-width:0;padding:16px;border:1px solid var(--email-border);border-radius:12px;background:var(--email-panel)}
        .email-event-section-heading{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:15px}
        .email-event-section-heading h2{margin:0;color:var(--email-text);font-size:16px}
        .email-event-section-heading p{margin:5px 0 0;color:var(--email-muted);font-size:12px;line-height:1.5}
        .email-event-scope{display:flex;align-items:center;gap:8px;flex:none;color:var(--email-text);font-size:12px;font-weight:700}
        .email-event-scope .input{min-width:120px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#17365d}
        .email-event-table-wrap{width:100%;overflow-x:auto}
        .email-event-table{width:100%;border-collapse:collapse;text-align:left;font-size:11px}
        .email-event-table th{padding:9px 8px;border-bottom:1px solid var(--email-border);color:#8293a8;font-size:10px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}
        .email-event-table td{padding:9px 8px;border-bottom:1px solid #edf1f6;vertical-align:middle}
        .email-event-table tr:last-child td{border-bottom:0}
        .email-event-table tbody tr.is-selected{background:#fffcf2}
        .email-event-table tbody tr.email-event-row-selectable{cursor:pointer}
        .email-event-table tbody tr.email-event-row-selectable:focus-visible{outline:2px solid #facc15;outline-offset:-2px}
        .email-event-template-select{padding:0;border:0;background:transparent;color:var(--email-text);font-size:11px;font-weight:700;text-align:left;cursor:pointer}
        .email-event-pill{display:inline-block;padding:4px 7px;border:1px solid #e1e8f0;border-radius:6px;background:#f8fafc;color:#344b67;font-size:10px;white-space:nowrap}
        .email-event-pill-scope{border-color:#dbeafe;background:#eff6ff;color:#2563eb}
        .email-event-row-actions{display:flex;gap:6px;white-space:nowrap}
        .email-event-row-actions button{padding:5px 8px;border:1px solid;border-radius:6px;background:#fff;font-size:10px;font-weight:650;cursor:pointer}
        .email-event-edit{border-color:#f5d477!important;background:#fff8df!important;color:#805400}
        .email-event-delete{border-color:#fecdd3!important;background:#fff1f2!important;color:#be123c}
        .email-event-empty{padding:24px 10px!important;color:var(--email-muted);text-align:center}
        .email-preview-indicator{display:flex;align-items:center;gap:6px;color:#047857;font-size:11px;font-weight:700;white-space:nowrap}
        .email-preview-indicator i{width:7px;height:7px;border-radius:50%;background:#10b981}
        .email-preview-subject{display:grid;gap:6px;margin-bottom:14px;padding:11px;border:1px solid var(--email-border);border-radius:8px;background:#f8fafc}
        .email-preview-subject small{color:var(--email-muted);font-size:9px;font-weight:700;letter-spacing:.08em}
        .email-preview-subject strong{font-size:13px;overflow-wrap:anywhere}
        .email-event-full-preview{display:block;width:100%;height:700px;border:1px solid #e2e8f0;border-radius:9px;background:#f1f5f9}
        .email-event-modal-full-preview{height:min(68vh,720px)}
        .email-preview-card{overflow:hidden;border:1px solid #e2e8f0;border-radius:11px;background:#fff;box-shadow:0 2px 6px #0f172a0d}
        .email-preview-brand{display:flex;align-items:center;gap:10px;padding:12px 15px;background:linear-gradient(110deg,#ffcc00 0 94%,#061a3a 94%);color:#10213a}
        .email-preview-mark{font-size:22px;font-weight:800;line-height:1}
        .email-preview-brand div{display:grid;gap:2px}
        .email-preview-brand strong{font-size:12px}
        .email-preview-brand small{font-size:8px;font-weight:700}
        .email-preview-content{padding:16px}
        .email-preview-event{display:inline-block;margin-bottom:9px;padding:4px 9px;border-radius:999px;background:#ffcc00;color:#10213a;font-size:9px;font-weight:800;text-transform:uppercase}
        .email-preview-body{min-height:44px;padding:12px;border-left:3px solid #092247;border-radius:6px;background:#f1f5f9;color:#344b67;font-size:12px;line-height:1.6;overflow-wrap:anywhere}
        .email-preview-body.has-content{min-height:0;padding:0;border:0;border-radius:0;background:transparent;color:inherit;font-size:inherit;line-height:inherit}
        .email-preview-body:empty{display:grid;place-items:center;color:var(--email-muted)}
        .email-preview-card footer{padding:9px;text-align:center;border-top:1px solid #ffcc00;background:#f1f5f9;color:#64748b;font-size:9px}
        .email-preview-examples{display:grid;gap:5px;margin-top:12px;color:var(--email-muted);font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:10px}
        .email-event-modal{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);width:min(640px,calc(100% - 24px));max-height:min(90vh,850px);margin:0;padding:0;overflow:auto;border:1px solid #dbe4ee;border-radius:14px;background:#fff;color:#17365d;box-shadow:0 24px 80px #02061766}
        .email-event-modal::backdrop{background:#071225b3;backdrop-filter:blur(3px)}
        .email-event-modal-heading{position:sticky;top:0;z-index:1;display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 22px 14px;border-bottom:1px solid #e2e8f0;background:#fff}
        .email-event-modal-heading h2{margin:0;color:#14263f;font-size:19px}
        .email-event-modal-heading p{margin:5px 0 0;color:#64748b;font-size:12px}
        .email-event-modal-close{width:32px;height:32px;border:0;border-radius:8px;background:#f1f5f9;color:#334155;font-size:21px;cursor:pointer}
        .email-event-editor-mode{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 22px 0;color:#64748b;font-size:11px;font-weight:700}
        .email-event-editor-mode>div{display:inline-flex;gap:3px;padding:3px;border:1px solid #d5deea;border-radius:9px;background:#f1f5f9}
        .email-event-editor-mode button{padding:7px 13px;border:0;border-radius:7px;background:transparent;color:#64748b;font-size:11px;font-weight:700;cursor:pointer}
        .email-event-editor-mode button.is-active{background:#facc15;color:#17212a;box-shadow:0 2px 6px #0002}
        .email-event-steps{display:flex;gap:8px;padding:13px 22px 0}
        .email-event-steps span{padding:6px 9px;border-radius:999px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:700}
        .email-event-steps span.is-active{background:#fff4c2;color:#805400}
        .email-event-steps span.is-complete{background:#dcfce7;color:#047857}
        .email-event-form{display:grid;gap:14px;padding:18px 22px 22px}
        .email-event-modal-preview{display:grid;gap:14px;padding:16px 22px 22px}
        .email-event-modal-preview .email-preview-subject{margin:0}
        .email-event-field{display:grid;gap:7px;color:#17365d;font-size:12px;font-weight:700}
        .email-event-field .input{width:100%;padding:10px 11px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#17365d;font-size:13px;font-weight:400}
        .email-event-field select:disabled{background:#f8fafc;color:#64748b}
        .email-event-field textarea{min-height:110px;resize:vertical;line-height:1.55}
        .email-event-html-editor{min-height:320px!important;font-family:ui-monospace,SFMono-Regular,Consolas,monospace!important}
        .email-event-optional{color:#64748b;font-size:10px;font-weight:400}
        .email-event-field small{color:#64748b;font-size:10px;font-weight:400;line-height:1.5}
        .email-event-error{color:#dc2626!important}
        .email-event-replace-notice{margin:0;padding:10px 12px;border:1px solid #fcd34d;border-radius:8px;background:#fffbeb;color:#92400e;font-size:11px}
        .email-event-tags{display:grid;gap:8px}
        .email-event-tags strong{color:#64748b;font-size:11px}
        .email-event-tags>div{display:flex;flex-wrap:wrap;gap:7px}
        .email-event-tags button{padding:6px 8px;border:1px solid #d5deea;border-radius:7px;background:#f8fafc;color:#8a5a00;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:10px;cursor:pointer}
        .email-event-modal-actions{display:flex;justify-content:flex-end;gap:9px;padding-top:13px;border-top:1px solid #e2e8f0}
        .app-shell .content.email-event-templates{padding:14px!important;color:#e2e8f0}
        .app-shell .content.email-event-templates .email-event-header h1{color:#f1f5f9!important}
        .app-shell .content.email-event-templates .email-event-header p{color:#bac6d0!important}
        .app-shell .content.email-event-templates .email-event-header .primary-btn{border:1px solid #455767!important;background:#202c36!important;color:#facc15!important;box-shadow:none!important}
        .app-shell .content.email-event-templates .email-event-feedback{background:#183c36!important;border-color:#276749!important;color:#a7f3d0!important}
        .app-shell .content.email-event-templates .email-event-workspace{background:linear-gradient(145deg,#283641,#202c35)!important;border-color:#344551!important;box-shadow:0 10px 24px #0b111e55!important}
        .app-shell .content.email-event-templates .email-event-list-panel,.app-shell .content.email-event-templates .email-event-preview-panel{background:linear-gradient(145deg,#2c3a45,#26343f)!important;border-color:#394b58!important}
        .app-shell .content.email-event-templates .email-event-section-heading h2{display:flex;align-items:center;gap:8px;color:#f1f5f9!important}
        .app-shell .content.email-event-templates .email-event-section-heading h2 svg{width:16px;height:16px;flex:none;fill:#facc15;stroke:#facc15;stroke-width:1.5}
        .app-shell .content.email-event-templates .email-event-section-heading p{color:#b7c4ce!important}
        .app-shell .content.email-event-templates .email-event-scope{color:#dbe5ed}
        .app-shell .content.email-event-templates .email-event-scope .input{background:#1f2a34!important;border-color:#455767!important;color:#f1f5f9!important}
        .app-shell .content.email-event-templates .email-event-table th{border-color:#40515e;color:#b8c5cf}
        .app-shell .content.email-event-templates .email-event-table td{border-color:#344551;color:#e2e8f0}
        .app-shell .content.email-event-templates .email-event-table tbody tr.is-selected{background:#34434e!important}
        .app-shell .content.email-event-templates .email-event-table tbody tr:hover{background:#3a4a55!important}
        .app-shell .content.email-event-templates .email-event-template-select{color:#f1f5f9}
        .app-shell .content.email-event-templates .email-event-pill{background:#3a4853;border-color:#52616c;color:#dbe5ed}
        .app-shell .content.email-event-templates .email-event-pill-scope{background:#234c8a;border-color:#3266ad;color:#e7f0ff}
        .app-shell .content.email-event-templates .email-event-edit{background:#facc15!important;border-color:#eab308!important;color:#17212a!important}
        .app-shell .content.email-event-templates .email-event-delete{background:#4b2b2d!important;border-color:#754044!important;color:#ffc6c6!important}
        .app-shell .content.email-event-templates .email-preview-indicator{color:#4adea7}
        .app-shell .content.email-event-templates .email-preview-indicator i{background:#31c48d;box-shadow:0 0 0 4px #31c48d22}
        .app-shell .content.email-event-templates .email-preview-subject{background:#202c35!important;border-color:#40515e!important}
        .app-shell .content.email-event-templates .email-preview-subject small{color:#aebdca!important}
        .app-shell .content.email-event-templates .email-preview-subject strong{color:#f1f5f9!important}
        .app-shell .content.email-event-templates .email-event-full-preview{background:#202c35;border-color:#40515e}
        .app-shell .content.email-event-templates .email-event-preview-panel .email-event-full-preview{height:880px}
        .app-shell .content.email-event-templates .email-preview-examples{color:#9eafbc}
        .app-shell .content.email-event-templates .email-event-modal{background:#26343f;color:#edf2f7;border-color:#40515e}
        .app-shell .content.email-event-templates .email-event-modal-heading{background:#202c35;border-color:#40515e}
        .app-shell .content.email-event-templates .email-event-modal-heading h2{color:#f1f5f9}
        .app-shell .content.email-event-templates .email-event-modal-heading p,.app-shell .content.email-event-templates .email-event-field small{color:#b2c0cc}
        .app-shell .content.email-event-templates .email-event-field .input{background:#1b2731;border-color:#40515e;color:#f1f5f9}
        .app-shell .content.email-event-templates .email-event-field .input::placeholder{color:#8999a6}
        .app-shell .content.email-event-templates .email-event-optional{color:#aebdca}
        .app-shell .content.email-event-templates .email-event-editor-mode{color:#c1cdd6}
        .app-shell .content.email-event-templates .email-event-editor-mode>div{background:#1b2731;border-color:#40515e}
        .app-shell .content.email-event-templates .email-event-editor-mode button{color:#b2c0cc}
        .app-shell .content.email-event-templates .email-event-editor-mode button.is-active{background:#facc15;color:#17212a}
        .app-shell .content.email-event-templates .email-event-field select:disabled{background:#26343f;color:#aebdca}
        .app-shell .content.email-event-templates .email-event-modal-close,.app-shell .content.email-event-templates .email-event-tags button{background:#34434e;border-color:#52616c;color:#facc15}
        .app-shell .content.email-event-templates .email-event-tags strong{color:#c1cdd6}
        .app-shell .content.email-event-templates .email-event-steps span{background:#34434e;color:#c1cdd6}
        .app-shell .content.email-event-templates .email-event-steps span.is-active{background:#51431b;color:#facc15}
        .app-shell .content.email-event-templates .email-event-steps span.is-complete{background:#164b3d;color:#a7f3d0}
        .app-shell .content.email-event-templates .email-event-replace-notice{background:#3f361e;border-color:#80651c;color:#f5dc8c}
        .app-shell .content.email-event-templates .email-event-modal-actions{border-color:#40515e}
        .app-shell .content.email-event-templates .email-event-modal-actions .secondary-btn{background:#34434e;border-color:#52616c;color:#e2e8f0}
        @media(max-width:950px){.email-event-workspace{grid-template-columns:1fr}}
        @media(max-width:600px){.email-event-header{align-items:stretch;flex-direction:column}.email-event-header .primary-btn{align-self:flex-start}.email-event-workspace{padding:7px!important}.email-event-list-panel,.email-event-preview-panel{padding:12px}.email-event-section-heading{align-items:flex-start;flex-direction:column}.email-event-scope{width:100%;justify-content:space-between}.email-event-scope .input{flex:1}.email-event-modal-heading,.email-event-form,.email-event-modal-preview{padding-right:15px;padding-left:15px}.email-event-steps{padding-right:15px;padding-left:15px}.email-event-modal-actions{flex-wrap:wrap}}
    </style>
</div>
