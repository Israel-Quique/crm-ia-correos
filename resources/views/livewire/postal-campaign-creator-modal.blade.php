<div class="postal-campaign-creator {{ $importMode ? 'import-only-campaign' : '' }}">
    @if (session()->has('campaignError'))
        <div class="card" role="alert">
            {{ session('campaignError') }}
            @if($channel === 'email')
                <a href="{{ route('email.event-templates') }}">Configurar correos personalizados</a>
            @endif
        </div>
    @endif
    @if($importMode)
        <form wire:submit="prepareCampaign" class="campaign-import-form">
            <section class="campaign-import-intro">
                <span class="campaign-import-icon" aria-hidden="true">⇧</span>
                <div>
                    <h3>Importa tus destinatarios</h3>
                    <p>Sube un Excel o CSV con las columnas <strong>Consignee</strong> y <strong>Email</strong>. Se detectan correos escritos o enlazados en el archivo; no se inventan direcciones a partir del nombre. Para campañas por evento, puedes agregar también una columna opcional <strong>Tracking Number</strong> o <strong>Guía</strong>.</p>
                </div>
            </section>

            <div class="campaign-import-settings">
                <label>Nombre de la campaña
                    <input wire:model="campaignName" class="input" placeholder="Campaña por correo electrónico">
                    @error('campaignName')<small class="campaign-import-error">{{ $message }}</small>@enderror
                </label>
                <label>Tipo de campaña
                    <select wire:model="campaignType" class="input">
                        <option value="operativa">Operativa</option>
                        <option value="promocional">Promocional</option>
                    </select>
                </label>
                <label>Duración total (segundos)
                    <input wire:model="intervalSeconds" type="number" min="30" class="input">
                    @error('intervalSeconds')<small class="campaign-import-error">{{ $message }}</small>@enderror
                </label>
            </div>

            <label class="campaign-event-email-toggle">
                <input type="checkbox" wire:model.live="emailEventMode">
                Usar un correo personalizado por ámbito y evento
            </label>
            @if($emailEventMode)
                <div class="campaign-import-settings">
                    <label>Ámbito postal
                        <select wire:model.live="scope" class="input">
                            <option value="nacional">Nacional</option>
                            <option value="internacional">Internacional</option>
                        </select>
                    </label>
                    <label>Evento del archivo
                        <select wire:model.live="eventFilter" class="input">
                            <option value="">Selecciona un evento</option>
                            @foreach($this->emailEventCategories as $category)
                                <option value="{{ $category }}">{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('eventFilter')<small class="campaign-import-error">{{ $message }}</small>@enderror
                    </label>
                </div>
                <small class="campaign-import-status">El evento seleccionado se aplicará a todos los destinatarios del archivo. Añade una columna opcional <strong>Tracking Number</strong> o <strong>Guía</strong> para personalizar también la guía y la sucursal.</small>
                @if($eventFilter !== '' && $template === '')
                    <div class="card" role="alert">No hay una plantilla guardada para este evento. <a href="{{ route('email.event-templates') }}">Crear correo personalizado</a>.</div>
                @endif
            @endif

            <section class="campaign-import-box" aria-label="Importar destinatarios por correo">
                <label class="campaign-import-file-label" for="campaignFileInput">Archivo de destinatarios</label>
                <input id="campaignFileInput" type="file" wire:model="campaignFile" accept=".xlsx,.csv,.txt" class="input">
                <small>Formatos permitidos: .xlsx, .csv o .txt; máximo 10 MB.</small>
                <div wire:loading wire:target="campaignFile" class="campaign-import-status" role="status">Analizando archivo...</div>
                @if($campaignFileMessage)<small class="campaign-import-status">{{ $campaignFileMessage }}</small>@endif
                @error('campaignFile')<small class="campaign-import-error">{{ $message }}</small>@enderror
            </section>

            @if($showImportPreview)
                <section class="campaign-import-preview" aria-live="polite">
                    <div class="campaign-import-preview-heading">
                        <div><h3>Vista previa</h3><p>{{ number_format($importRows) }} registros · {{ number_format($importEmails) }} {{ $importEmails === 1 ? 'correo encontrado' : 'correos encontrados' }} · {{ number_format($importRows - $importEmails) }} {{ $importRows - $importEmails === 1 ? 'sin correo válido' : 'sin correos válidos' }}</p></div>
                        <span class="{{ $importEmails > 0 ? 'campaign-import-valid' : 'campaign-import-invalid' }}">{{ $importEmails > 0 ? 'Listo para crear' : 'Sin destinatarios válidos' }}</span>
                    </div>
                    @if($emailEventMode)
                        <label>Asunto personalizado
                            <input wire:model="emailSubject" class="input" maxlength="255">
                            @error('emailSubject')<small class="campaign-import-error">{{ $message }}</small>@enderror
                        </label>
                        <label>Contenido HTML del correo
                            <textarea wire:model="template" class="input" rows="8"></textarea>
                            <small>Variables: <code>{recipient}</code>, <code>{tracking_number}</code>, <code>{current_event}</code>, <code>{campaign_name}</code> y <code>{destination_branch}</code>.</small>
                            @error('template')<small class="campaign-import-error">{{ $message }}</small>@enderror
                        </label>
                    @else
                        <label>Mensaje del correo
                            <textarea wire:model="template" class="input" rows="4" placeholder="Escribe el mensaje. Usa {recipient} para insertar el nombre."></textarea>
                            <small>Variable disponible: <code>{recipient}</code>.</small>
                            @error('template')<small class="campaign-import-error">{{ $message }}</small>@enderror
                        </label>
                    @endif
                    <div class="campaign-import-table-wrap">
                        <table class="campaign-import-table">
                            <thead><tr><th>Nombre</th><th>Primer apellido</th><th>Correo</th><th>Guía</th></tr></thead>
                            <tbody>
                                @foreach($importPreview as $row)
                                    <tr><td>{{ $row['first_name'] }}</td><td>{{ $row['first_surname'] }}</td><td>{{ $row['email'] ?: 'Sin correo válido' }}</td><td>{{ $row['tracking_number'] ?: '—' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($importRows > count($importPreview))
                        <small class="campaign-import-status">Se muestran los primeros {{ count($importPreview) }} registros; la campaña incluirá todos los correos válidos del archivo.</small>
                    @endif
                </section>
            @endif

            <div class="campaign-modal-actions">
                <button type="button" class="secondary-btn" onclick="this.closest('dialog').close()">Cerrar</button>
                <button type="submit" class="primary-btn campaign-submit-button" wire:loading.attr="disabled" wire:target="prepareCampaign" @disabled(!$showImportPreview || $importEmails < 1)>
                    <span wire:loading.remove wire:target="prepareCampaign">Crear campaña</span>
                    <span wire:loading wire:target="prepareCampaign" role="status">Creando campaña...</span>
                </button>
            </div>
        </form>
        <div class="campaign-loading-overlay" wire:loading wire:target="prepareCampaign" role="status" aria-live="polite">
            <div class="campaign-loading-card"><strong>Creando campaña de correo</strong><small>Estamos guardando los destinatarios y sus mensajes.</small></div>
        </div>
    @else
    @if ($cdsSyncNotice)
        <div class="card" role="status">{{ $cdsSyncNotice }}</div>
    @endif

    <form class="campaign-modal-form" wire:submit="prepareCampaign">
        <div class="campaign-modal-scroll">
            <section class="card campaign-filters">
            <div class="card-title campaign-filter-heading">
                <div class="campaign-filter-intro">
                    <h3>Filtrar paquetes {{ strtoupper($source) }}</h3>
                    <small class="filter-help">Solo se incluyen paquetes con {{ $channel === 'email' ? 'correo electrónico válido' : 'teléfono' }}.</small>
                </div>
                <div class="campaign-filter-meta">
                    <span class="campaign-package-count">
                        @if($eventFilter !== '')
                            {{ $this->availablePackageCount }} paquetes en {{ $this->eventFilterLabel($eventFilter) }} para el rango seleccionado
                        @else
                            {{ $this->availablePackageCount }} paquetes para el rango seleccionado
                        @endif
                    </span>
                    @if(!$this->latestSyncAt || !$this->latestSyncAt->isSameMonth(now()))
                        <button type="button" class="secondary-btn sync-now-button" wire:click="syncNow" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="syncNow">↻ Sincronizar ahora</span>
                            <span wire:loading wire:target="syncNow">⟳ Sincronizando...</span>
                        </button>
                    @else
                        <span class="sync-completed-label">✓ Sincronizado este mes · {{ $this->latestSyncAt->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
            </div>
            <div class="campaign-event-buttons" role="group" aria-label="Eventos {{ $scope === 'nacional' ? 'nacionales' : 'internacionales' }}">
                <span class="campaign-event-buttons-label">Eventos {{ $scope === 'nacional' ? 'nacionales' : 'internacionales' }}</span>
                <button
                    type="button"
                    class="secondary-btn campaign-event-button {{ $eventFilter === '' ? 'is-active' : '' }}"
                    wire:click="filterByEvent('')"
                    aria-pressed="{{ $eventFilter === '' ? 'true' : 'false' }}"
                >Todos ({{ array_sum($this->eventSummary) }})</button>
                @foreach($this->eventSummary as $event => $count)
                    @if($count > 0 && !in_array($event, ['Sin evento', 'Otros'], true) && !($scope === 'nacional' && $event === 'Entregado'))
                        <button
                            type="button"
                            class="secondary-btn campaign-event-button {{ $eventFilter === $event ? 'is-active' : '' }}"
                            wire:click="filterByEvent(@js($event))"
                            aria-pressed="{{ $eventFilter === $event ? 'true' : 'false' }}"
                        >{{ $this->eventFilterLabel($event) }} ({{ $count }})</button>
                    @endif
                @endforeach
            </div>
            <div class="filter-grid">
                @if($modalMode)
                    <label>Ámbito del envío
                        <select wire:model.live="scope" class="input">
                            <option value="nacional">Nacional</option>
                            <option value="internacional">Internacional</option>
                        </select>
                    </label>
                @endif
                <label>Desde<input wire:model.live="from" type="date" class="input"></label>
                <label>Hasta<input wire:model.live="to" type="date" class="input"></label>
                <label>Departamento<select wire:model.live="destinationDepartment" class="input"><option value="">Todos los departamentos</option>@foreach($this->departments() as $department)<option value="{{ $department }}">{{ $department }}</option>@endforeach</select></label>
            </div>
            </section>

            <section class="card campaign-builder">
                <h3>Configuración de campaña</h3>
                <div class="campaign-builder-grid">
                <label>Nombre de la campaña<input wire:model="campaignName" class="input" placeholder="Campaña postal"></label>
                <label>Tipo de campaña<select wire:model.live="campaignType" class="input"><option value="operativa">Operativa</option><option value="promocional">Promocional</option></select></label>
                @if($campaignType === 'promocional')
                    <label>Plantilla aprobada de Meta
                        <select wire:model="selectedMetaTemplate" class="input" required>
                            <option value="">Selecciona una plantilla</option>
                            @foreach($metaTemplates as $templateName => $templateLabel)
                                <option value="{{ $templateName }}">{{ $templateLabel }}</option>
                            @endforeach
                        </select>
                        @if(count($metaTemplates) === 0)<small>No se encontraron plantillas aprobadas de Meta.</small>@endif
                    </label>
                        <label>Promoción (opcional)
                            <select wire:model="selectedPromotionId" class="input">
                                <option value="">Sin promoción asociada</option>
                                @foreach($this->availablePromotions as $promotion)
                                    <option value="{{ $promotion->id }}">
                                        {{ $promotion->name }} · {{ $promotion->benefit }}{{ $promotion->promo_code ? ' · Código: '.$promotion->promo_code : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <small>Para insertar la promoción, la plantilla aprobada debe incluir el parámetro 6. Los parámetros 1–5 conservan sus datos actuales.</small>
                            @error('selectedPromotionId') <small role="alert">{{ $message }}</small> @enderror
                            @if($this->availablePromotions->isEmpty())
                                <small>No hay promociones activas y vigentes. Puedes crearlas desde el menú Promociones.</small>
                            @endif
                        </label>
                    <label>Imagen del encabezado (URL pública)
                        <input wire:model="metaHeaderImageUrl" type="url" class="input" placeholder="https://ejemplo.com/imagen.jpg">
                        <small>Obligatoria si la plantilla usa encabezado de imagen. Meta debe poder acceder a la URL.</small>
                    </label>
                @endif
                <label class="campaign-duration-field">Duración total (segundos)<input wire:model="intervalSeconds" type="number" min="30" class="input"><small>Mínimo 30 segundos.</small></label>
                </div>
                @if($channel === 'email')
                    <p class="campaign-email-template">Cada paquete recibirá el correo personalizado guardado para su evento, con el asunto y diseño de la plantilla. <a href="{{ route('email.event-templates') }}">Administrar correos personalizados</a>.</p>
                @endif
            </section>
        </div>
        <div class="campaign-modal-actions">
            <button type="button" class="secondary-btn" wire:loading.attr="disabled" wire:target="prepareCampaign" onclick="this.closest('dialog').close()">Cerrar</button>
            <button type="submit" class="primary-btn campaign-submit-button" wire:loading.attr="disabled" wire:target="prepareCampaign">
                <span wire:loading.remove wire:target="prepareCampaign">{{ $channel === 'email' ? 'Preparar campaña de correo' : 'Crear y enviar' }}</span>
                <span class="campaign-loading-label" wire:loading wire:target="prepareCampaign" role="status" aria-live="polite">
                    <span class="campaign-message-loader" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false"><path d="M4 5.75A2.75 2.75 0 0 1 6.75 3h10.5A2.75 2.75 0 0 1 20 5.75v6.5A2.75 2.75 0 0 1 17.25 15H12l-4.2 3.25V15h-1.05A2.75 2.75 0 0 1 4 12.25v-6.5Z"/><path d="m8 8 4 3 4-3"/></svg>
                        <i></i>
                    </span>
                    Preparando envío...
                </span>
            </button>
        </div>
    </form>
    <div class="campaign-loading-overlay" wire:loading wire:target="prepareCampaign" role="status" aria-live="polite">
        <div class="campaign-loading-card">
            <span class="campaign-message-loader campaign-message-loader-large" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><path d="M4 5.75A2.75 2.75 0 0 1 6.75 3h10.5A2.75 2.75 0 0 1 20 5.75v6.5A2.75 2.75 0 0 1 17.25 15H12l-4.2 3.25V15h-1.05A2.75 2.75 0 0 1 4 12.25v-6.5Z"/><path d="m8 8 4 3 4-3"/></svg>
                <i></i>
            </span>
            <strong>{{ $channel === 'email' ? 'Preparando campaña de correo' : 'Programando envío automático' }}</strong>
            <small>{{ $channel === 'email' ? 'Estamos guardando los destinatarios y sus mensajes.' : 'Estamos creando la campaña y programando sus mensajes.' }}</small>
        </div>
    </div>
    @endif
</div>
<style>
    .sync-now-button{min-width:165px}.sync-now-button span:last-child{animation:sync-spin 1s linear infinite}
    .campaign-submit-button{min-width:164px;display:inline-flex;justify-content:center;align-items:center;gap:8px}
    .campaign-loading-label{display:inline-flex;align-items:center;gap:8px}
    .campaign-message-loader{position:relative;width:19px;height:19px;display:inline-grid;place-items:center}
    .campaign-message-loader svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.7}
    .campaign-message-loader i{position:absolute;inset:-2px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:campaign-loader-spin .8s linear infinite}
    .postal-campaign-creator{position:relative}
    .campaign-loading-overlay{position:absolute;inset:0;z-index:10;display:grid;place-items:center;border-radius:12px;background:rgba(7,18,37,.78);backdrop-filter:blur(2px);color:#f8fafc}
    .campaign-loading-card{display:flex;align-items:center;flex-direction:column;gap:8px;padding:22px 28px;text-align:center}
    .campaign-loading-card strong{font-size:15px}
    .campaign-loading-card small{color:#b9c8da;font-size:12px}
    .campaign-import-box{display:grid;gap:10px;margin-top:16px;padding:14px;border:1px solid rgba(148,163,184,.28);border-radius:10px;background:rgba(15,23,42,.28)}.campaign-import-box h4{margin:0 0 4px;font-size:14px}.campaign-import-box small{color:#b9c8da}.campaign-import-status{color:#f5bd32}.campaign-import-error{color:#fca5a5!important}.campaign-import-preview{display:grid;gap:10px;padding-top:8px}.campaign-import-preview h4{margin:0}.campaign-import-preview p{margin:0;color:#b9c8da;font-size:12px}.campaign-import-table-wrap{max-height:230px;overflow:auto;border:1px solid rgba(148,163,184,.2);border-radius:8px}.campaign-import-table{width:100%;border-collapse:collapse;font-size:12px}.campaign-import-table th,.campaign-import-table td{padding:8px;text-align:left;border-bottom:1px solid rgba(148,163,184,.16)}.campaign-import-table th{color:#f5bd32}
    .campaign-import-form{display:grid;gap:16px;padding:16px}.campaign-import-intro{display:flex;align-items:flex-start;gap:14px}.campaign-import-icon{display:grid;width:38px;height:38px;flex:none;place-items:center;border-radius:10px;background:#facc1522;color:#f5bd32;font-size:22px}.campaign-import-intro h3,.campaign-import-preview-heading h3{margin:0 0 5px;color:#f8fafc;font-size:16px}.campaign-import-intro p{margin:0;color:#b9c8da;font-size:12px;line-height:1.55}.campaign-import-settings{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.campaign-import-settings label,.campaign-import-preview>label{display:grid;gap:7px;color:#dbe5ef;font-size:12px;font-weight:600}.campaign-import-settings label:first-child{grid-column:1/-1}.campaign-import-file-label{color:#f8fafc;font-size:13px;font-weight:700}.campaign-import-preview{display:grid;gap:12px;padding:14px;border:1px solid rgba(148,163,184,.24);border-radius:10px;background:rgba(15,23,42,.24)}.campaign-import-preview-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.campaign-import-valid,.campaign-import-invalid{padding:5px 8px;border-radius:999px;font-size:11px;font-weight:700}.campaign-import-valid{background:#064e3b;color:#a7f3d0}.campaign-import-invalid{background:#7f1d1d;color:#fecaca}.campaign-import-form .campaign-modal-actions{display:flex;justify-content:flex-end;gap:10px}.campaign-import-form .campaign-modal-actions button{margin:0}
    .campaign-event-email-toggle{display:flex;align-items:center;gap:8px;color:#dbe5ef;font-size:12px;font-weight:600}
    .campaign-message-loader-large{width:48px;height:48px;margin-bottom:4px}
    .campaign-message-loader-large svg{width:32px;height:32px;stroke-width:1.5}
    .campaign-message-loader-large i{inset:-3px;border-width:3px}
    @keyframes campaign-loader-spin{to{transform:rotate(360deg)}}
    @keyframes sync-spin{to{opacity:.45}}
    @media(prefers-reduced-motion:reduce){.campaign-message-loader i{animation:none}}
    @media(max-width:600px){.campaign-import-form{padding:12px}.campaign-import-settings{grid-template-columns:1fr}.campaign-import-settings label:first-child{grid-column:auto}.campaign-import-preview-heading{align-items:flex-start;flex-direction:column}}
</style>
