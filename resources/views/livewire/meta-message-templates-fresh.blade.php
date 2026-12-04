<div class="mt-screen">
    <div class="mt-heading">
        <div><h1>Plantillas de Meta</h1><p>Consulta, valida y administra las plantillas de WhatsApp Business.</p></div>
        <div class="mt-heading-actions"><button type="button" class="mt-btn mt-btn-dark" wire:click="syncMetaTemplates">↻ Consultar Meta</button><button type="button" class="mt-btn mt-btn-light" wire:click="openCreateWizard">+ Nueva plantilla</button></div>
    </div>

    @if($success)<div class="mt-alert mt-alert-success">{{ $success }}</div>@endif

    @if($showCreateForm)
        <section class="mt-wizard">
            <header>
                <div class="mt-steps" aria-label="Pasos para crear una plantilla">
                    <span class="{{ $createStep >= 1 ? 'active' : '' }}"><b>1</b>Configurar plantilla</span>
                    <i aria-hidden="true">›</i>
                    <span class="{{ $createStep >= 2 ? 'active' : '' }}"><b>2</b>Editar plantilla</span>
                    <i aria-hidden="true">›</i>
                    <span class="{{ $createStep >= 3 ? 'active' : '' }}"><b>3</b>Enviar a revisión</span>
                </div>
                <button class="mt-wizard-close" type="button" aria-label="Cerrar formulario" wire:click="$set('showCreateForm', false)">×</button>
            </header>
            <div class="mt-wizard-body">
                <div class="mt-wizard-form">
                    @if($createStep === 1)
                        <h2>Configura tu plantilla</h2>
                        <p>Elige la categoría que mejor describa tu mensaje.</p>
                        <div class="mt-category-options">
                            <button type="button" class="{{ $category === 'MARKETING' ? 'selected' : '' }}" aria-pressed="{{ $category === 'MARKETING' ? 'true' : 'false' }}" wire:click="selectTemplateCategory('MARKETING')">
                                <span class="mt-category-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 11v2h3l11 5V6L6 11H3Z"/><path d="m6 13 1.5 5h3l-2-4.2M20 9a4 4 0 0 1 0 6"/></svg></span>
                                <span class="mt-category-copy"><strong>Marketing</strong><small>Promociones y novedades</small></span>
                            </button>
                            <button type="button" class="{{ $category === 'UTILITY' ? 'selected' : '' }}" aria-pressed="{{ $category === 'UTILITY' ? 'true' : 'false' }}" wire:click="selectTemplateCategory('UTILITY')">
                                <span class="mt-category-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h8l5 5v13H6zM14 3v5h5"/><path d="m9 15 2 2 4-4"/></svg></span>
                                <span class="mt-category-copy"><strong>Servicio</strong><small>Avisos y actualizaciones</small></span>
                            </button>
                            <button type="button" class="{{ $category === 'AUTHENTICATION' ? 'selected' : '' }}" aria-pressed="{{ $category === 'AUTHENTICATION' ? 'true' : 'false' }}" wire:click="selectTemplateCategory('AUTHENTICATION')">
                                <span class="mt-category-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></svg></span>
                                <span class="mt-category-copy"><strong>Autenticación</strong><small>Códigos de verificación</small></span>
                            </button>
                        </div>
                        @if($category === 'MARKETING')
                            <div class="mt-type-section-heading">
                                <div><strong>Tipo de plantilla</strong><small>Elige cómo presentar tu promoción.</small></div>
                                <span>4 formatos</span>
                            </div>
                            <div class="mt-template-type-options" role="radiogroup" aria-label="Tipo de plantilla de marketing">
                                <label class="mt-template-type-option {{ $templateType === 'PREDEFINED' ? 'selected' : '' }}">
                                    <input type="radio" name="templateType" value="PREDEFINED" wire:click="selectTemplateType('PREDEFINED')" @checked($templateType === 'PREDEFINED')>
                                    <span><strong>Predeterminado</strong><small>Envía promociones con contenido personalizado para tus clientes.</small></span>
                                </label>
                                <label class="mt-template-type-option {{ $templateType === 'CATALOG' ? 'selected' : '' }}">
                                    <input type="radio" name="templateType" value="CATALOG" wire:click="selectTemplateType('CATALOG')" @checked($templateType === 'CATALOG')>
                                    <span><span class="mt-template-type-title"><strong>Catálogo</strong><em>Vista previa</em></span><small>Invita a descubrir productos desde tu catálogo.</small></span>
                                </label>
                                <label class="mt-template-type-option {{ $templateType === 'CALL_PERMISSION' ? 'selected' : '' }}">
                                    <input type="radio" name="templateType" value="CALL_PERMISSION" wire:click="selectTemplateType('CALL_PERMISSION')" @checked($templateType === 'CALL_PERMISSION')>
                                    <span><span class="mt-template-type-title"><strong>Solicitud de permisos de llamada</strong><em>Vista previa</em></span><small>Pregunta si puedes llamar al cliente por WhatsApp.</small></span>
                                </label>
                                <label class="mt-template-type-option {{ $templateType === 'CAROUSEL' ? 'selected' : '' }}">
                                    <input type="radio" name="templateType" value="CAROUSEL" wire:click="selectTemplateType('CAROUSEL')" @checked($templateType === 'CAROUSEL')>
                                    <span><span class="mt-template-type-title"><strong>Secuencia</strong><em>Vista previa</em></span><small>Muestra varias tarjetas de productos en un carrusel.</small></span>
                                </label>
                            </div>
                            @if($templateType !== 'PREDEFINED')
                                <p class="mt-preview-only-note">Vista de ejemplo: para continuar con una plantilla compatible, selecciona “Predeterminado”.</p>
                            @endif
                            @error('templateType')<div class="mt-form-error">{{ $message }}</div>@enderror
                        @else
                            <label class="mt-choice"><input type="radio" checked> Predeterminado<small>Configura una plantilla de {{ $this->translateCategory($category) }}.</small></label>
                        @endif
                    @elseif($createStep === 2)
                        <h2>Nombre y contenido de la plantilla</h2>
                        @error("name")<div class="mt-form-error">{{ $message }}</div>@enderror
                        <div class="mt-two-fields">
                            <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg>Nombre</span><input wire:model.live="name" placeholder="aviso_envio"></label>
                            <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>Idioma</span><select wire:model.live="language"><option value="es">Español (es)</option><option value="es_MX">Español (México)</option><option value="es_ES">Español (España)</option><option value="en_US">Inglés (Estados Unidos)</option><option value="en">Inglés</option><option value="pt_BR">Portugués (Brasil)</option></select></label>
                        </div>
                        <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/></svg>Contenido multimedia</span><select wire:model.live="mediaType"><option value="NONE">Ninguno</option><option value="IMAGE">Imagen</option></select></label>
                        @if($mediaType === 'IMAGE')
                            <label class="mt-upload"><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v4h16v-4"/></svg>Selecciona la imagen</span><input type="file" accept="image/jpeg,image/png" wire:model="mediaFile"><small>JPG o PNG · máximo 5 MB. Se usará como encabezado.</small>@error('mediaFile')<span>{{ $message }}</span>@enderror</label>
                        @else
                            <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h7"/></svg>Encabezado opcional</span><input wire:model.live="header" placeholder="Título de la plantilla"></label>
                        @endif
                        <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v13H9l-5 4z"/><path d="M8 9h8M8 13h5"/></svg>Texto del mensaje</span><textarea wire:model.live="body" rows="7" placeholder="Hola {{1}}, tu envío {{2}} está listo."></textarea></label>
                        <label><span class="mt-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h12M4 18h8"/></svg>Pie de página opcional</span><input wire:model.live="footer" placeholder="Correos Tracking"></label>
                    @else
                        <h2>Enviar a revisión</h2>
                        @if($submissionError)<div class="mt-form-error">{{ $submissionError }}</div>@endif
                        <p>Revisa los datos antes de enviar la solicitud a Meta.</p>
                        <div class="mt-review">
                            <b>{{ $name ?: 'Sin nombre' }}</b>
                            <span>{{ $this->translateLanguage($language) }} · {{ $this->translateCategory($category) }}</span>
                            <p>{{ $body }}</p>
                        </div>
                    @endif
                </div>
                <aside class="mt-wizard-preview">
                    <b>Vista previa de la plantilla</b>
                    @if($createStep === 1)
                        <div class="mt-meta-example">
                            <div class="mt-meta-example-chat">
                                @if($templateType === 'CATALOG')
                                    <p>Descubre productos y novedades en nuestro catálogo.</p>
                                    <div class="mt-example-catalog-art" aria-hidden="true"><span>🥑</span><span>🍊</span><span>🍅</span></div>
                                    <div class="mt-example-product-copy"><strong>Selección de la semana</strong><small>Productos destacados para ti</small></div>
                                    <button type="button">Ver catálogo</button>
                                @elseif($templateType === 'CALL_PERMISSION')
                                    <div class="mt-example-call-icon" aria-hidden="true">☎</div>
                                    <p><strong>¿Podemos llamarte?</strong><br>Un asesor quiere comunicarse contigo por WhatsApp.</p>
                                    <button type="button">Elegir preferencia</button>
                                @elseif($templateType === 'CAROUSEL')
                                    <p>Descubre nuestras novedades de esta semana.</p>
                                    <div class="mt-example-carousel">
                                        <article><span aria-hidden="true">📦</span><strong>Producto destacado</strong><small>Conoce más</small></article>
                                        <article><span aria-hidden="true">🚚</span><strong>Envío rápido</strong><small>Ver detalles</small></article>
                                    </div>
                                @else
                                    <p>Hola, tenemos novedades preparadas para ti.</p>
                                    <div class="mt-example-default-art" aria-hidden="true"><span>✦</span></div>
                                    <small>11:59</small>
                                @endif
                            </div>
                        </div>
                        <div class="mt-meta-preview-copy">
                            <div>
                            <strong>Objetivo</strong>
                            @if($templateType === 'CATALOG')
                                <p>Compartir productos y facilitar que tus clientes exploren el catálogo.</p>
                            @elseif($templateType === 'CALL_PERMISSION')
                                <p>Solicitar permiso antes de llamar a un cliente por WhatsApp.</p>
                            @elseif($templateType === 'CAROUSEL')
                                <p>Presentar varios productos u ofertas en tarjetas desplazables.</p>
                            @elseif($category === 'AUTHENTICATION')
                                <p>Enviar códigos de verificación para confirmar la identidad de tus clientes.</p>
                            @elseif($category === 'UTILITY')
                                <p>Enviar avisos y actualizaciones útiles relacionados con una solicitud.</p>
                            @else
                                <p>Compartir promociones, novedades, ofertas y cupones.</p>
                            @endif
                            </div>
                            <div>
                            <strong>Personalización</strong>
                            @if($templateType === 'CATALOG')
                                <p>Catálogo conectado y texto del mensaje.</p>
                            @elseif($templateType === 'CALL_PERMISSION')
                                <p>Encabezado, cuerpo y pie de página.</p>
                            @elseif($templateType === 'CAROUSEL')
                                <p>Texto, imágenes, contenido de las tarjetas y botones.</p>
                            @elseif($category === 'AUTHENTICATION')
                                <p>Contenido del código y medidas de seguridad.</p>
                            @elseif($category === 'UTILITY')
                                <p>Encabezado, cuerpo y pie de página.</p>
                            @else
                                <p>Contenido multimedia, encabezado, cuerpo, pie de página y botones.</p>
                            @endif
                            </div>
                        </div>
                    @else
                        <div class="mt-wa-small">
                            @if($mediaFile)<img class="mt-live-image" src="{{ $mediaFile->temporaryUrl() }}" alt="Vista previa de la imagen">@elseif($mediaType !== 'NONE')<strong class="mt-live-media">Contenido: {{ $mediaType }}</strong>@endif
                            @if($header && $mediaType !== 'IMAGE')<strong class="mt-live-header">{{ $header }}</strong>@endif
                            <span>{{ $body ?: 'Hola, este es un ejemplo de tu mensaje.' }}</span>
                            @if($footer)<small class="mt-live-footer">{{ $footer }}</small>@endif
                            <small>11:59</small>
                        </div>
                        <p>Esta plantilla será revisada por Meta antes de su aprobación.</p>
                    @endif
                </aside>
            </div>
            <footer>
                <button type="button" class="mt-btn mt-btn-cancel" wire:click="$set('showCreateForm', false)">Descartar</button>
                <div>
                    @if($createStep > 1)<button type="button" class="mt-btn mt-btn-cancel" wire:click="previousCreateStep">Anterior</button>@endif
                    @if($createStep < 3)
                        <button type="button" class="mt-btn mt-btn-dark" wire:click="nextCreateStep" @disabled($createStep === 1 && $templateType !== 'PREDEFINED')>Siguiente</button>
                    @else
                        <button type="button" class="mt-btn mt-btn-dark" wire:click="createTemplate">Enviar a revisión</button>
                    @endif
                </div>
            </footer>
        </section>
    @endif

    <div class="mt-layout">
        <div class="mt-list-column">
            <section class="mt-toolbar">
                <div class="mt-summary"><span>Total: <b>{{ count($metaTemplates) }}</b></span><span class="is-approved">Aprobadas: <b>{{ collect($metaTemplates)->where('status','APPROVED')->count() }}</b></span><span class="is-pending">Pendientes: <b>{{ collect($metaTemplates)->where('status','PENDING')->count() }}</b></span><span class="is-local">Validadas localmente: <b>{{ collect($metaTemplates)->filter(fn ($item) => $this->localTemplateExists($item['name']))->count() }}/{{ count($metaTemplates) }}</b></span></div>
                <div class="mt-filters"><input wire:model.live="search" placeholder="Filtrar nombre, ID o variable..."><select wire:model.live="categoryFilter"><option value="">Todas las categorías</option><option>UTILITY</option><option>MARKETING</option><option>AUTHENTICATION</option></select><select wire:model.live="statusFilter"><option value="">Todos los estados</option><option>APPROVED</option><option>PENDING</option><option>REJECTED</option></select><select wire:model.live="localFilter"><option value="">Toda validación local</option><option value="yes">Existe localmente</option><option value="no">No existe localmente</option></select></div>
                <div class="mt-sync">Última sincronización con Meta: <strong>{{ $metaLoaded ? 'Hace unos momentos' : 'No realizada' }}</strong></div>
            </section>

            <section class="mt-list">
                @if($metaError)<div class="mt-empty mt-error">{{ $metaError }}</div>@elseif(!$metaLoaded)<div class="mt-empty">Usa «Consultar Meta» para cargar las plantillas.</div>@elseif(count($this->filteredTemplates()) === 0)<div class="mt-empty">No hay plantillas que coincidan con los filtros.</div>@else
                    <table><thead><tr><th>Nombre</th><th>Idioma</th><th>Categoría</th><th>Estado</th><th>Validación local</th><th>Acciones</th></tr></thead><tbody>@foreach($this->filteredTemplates() as $item)<tr wire:key="template-{{ $item['id'] }}" wire:click="selectTemplate('{{ $item['name'] }}')" class="{{ ($selectedName === $item['name']) ? 'is-selected' : '' }}"><td><strong>{{ $item['name'] }}</strong><small>ID: {{ $item['id'] }}</small></td><td>{{ $item['language'] }}</td><td><em class="mt-category">{{ $item['category'] }}</em></td><td><em class="mt-status mt-status-{{ strtolower($item['status']) }}">{{ $item['status'] }}</em></td><td><span class="mt-local {{ $this->localTemplateExists($item['name']) ? 'yes' : 'no' }}">{{ $this->localTemplateExists($item['name']) ? '✓ Coincide' : 'No existe localmente' }}</span></td><td><button type="button" class="mt-view">Ver</button><button type="button" class="mt-detail">Detalle</button></td></tr>@endforeach</tbody></table>
                @endif
            </section>
        </div>

        @php($preview = $this->selectedTemplate())
        <aside class="mt-preview">
            <div class="mt-preview-label">DETALLE DE PLANTILLA <span>{{ $preview ? $this->translateStatus($preview['status']) : '—' }}</span></div>
            @if($preview)
                <h2>{{ $preview['name'] }}</h2>
                <p class="mt-preview-id">ID: {{ $preview['id'] }}</p>
                @php($header = $this->templateComponent($preview, 'HEADER'))
                @php($footer = $this->templateComponent($preview, 'FOOTER'))
                @php($buttons = $this->templateButtons($preview))
                @php($savedPreview = $this->templatePreview($preview['id']))
                <div class="mt-whatsapp">
                    <small>MENSAJE EN WHATSAPP BUSINESS</small>
                    <div class="mt-wa-message">
                        @if($header)
                            @if(($header['format'] ?? '') === 'IMAGE')
                                @if($savedPreview)
                                    <img class="mt-wa-image" src="{{ route('meta-template-previews.show', ['templateId' => $preview['id']]) }}?v={{ $savedPreview->updated_at->timestamp }}" alt="Imagen de encabezado de {{ $preview['name'] }}">
                                @else
                                    <div class="mt-wa-image-placeholder" role="img" aria-label="Imagen de encabezado; carga el archivo original para verla aquí">
                                        <span aria-hidden="true">▧</span>
                                        <strong>Imagen de encabezado</strong>
                                        <small>Carga aquí el archivo original de Meta</small>
                                    </div>
                                @endif
                            @else
                                <strong class="mt-wa-header">{{ $header['text'] ?? '' }}</strong>
                            @endif
                        @endif
                        <span>{{ $this->templateBody($preview) }}</span>
                        @if($footer)<small class="mt-wa-footer">{{ $footer['text'] ?? '' }}</small>@endif
                        <time>Vista previa de WhatsApp Business</time>
                    </div>
                    @if(count($buttons))
                        <div class="mt-wa-buttons">
                            @foreach($buttons as $button)
                                <span>{{ $button['text'] ?? 'Botón' }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <p class="mt-preview-empty">Selecciona una fila para ver su información.</p>
            @endif
        </aside>
    </div>

    <style>
        .mt-screen{box-sizing:border-box;width:min(1180px,100%);margin:0 auto;padding:4px 0 36px;color:#17263a;font-family:inherit}.mt-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:24px;margin-bottom:24px}.mt-heading h1{margin:0;color:#f8fafc;font-size:24px;font-weight:800}.mt-heading p{margin:7px 0 0;color:#9fb2c8;font-size:14px}.mt-heading-actions{display:flex;flex-direction:column;gap:10px;min-width:145px}.mt-btn{border:0;border-radius:8px;padding:11px 15px;font-size:13px;font-weight:800;cursor:pointer}.mt-btn-dark{background:#0b192c;color:#facc15;border:1px solid #263b53}.mt-btn-light{background:#fff;color:#17263a;border:2px solid #facc15}.mt-btn-cancel{margin-left:8px;background:#e5edf4;color:#17263a}.mt-alert{padding:12px 14px;border-radius:8px;margin-bottom:16px}.mt-alert-success{background:#dff8ec;color:#08734d}.mt-toolbar{padding:16px;border:1px solid #2c455d;border-radius:12px;background:#101e2d;box-shadow:0 8px 22px #0002}.mt-summary,.mt-filters{display:flex;flex-wrap:wrap;align-items:center;gap:9px}.mt-summary span{padding:8px 11px;border:1px solid #405a72;border-radius:18px;color:#dbe7f3;font-size:12px}.mt-summary .is-approved{border-color:#07875c;color:#36e5a2}.mt-summary .is-pending{border-color:#a37a00;color:#ffd33d}.mt-summary .is-local{border-color:#087da5;color:#5ed6ff}.mt-filters{margin-top:14px}.mt-filters input,.mt-filters select{box-sizing:border-box;height:39px;padding:0 11px;border:1px solid #38536b;border-radius:7px;background:#223447;color:#e8f1f8;font:inherit;font-size:13px}.mt-filters input{width:230px}.mt-sync{margin-top:14px;padding-top:12px;border-top:1px solid #2a4056;color:#9fb2c8;font-size:12px}.mt-create{display:grid;grid-template-columns:260px 1fr;gap:20px;margin-top:18px;padding:18px;border:1px solid #2c455d;border-radius:12px;background:#101e2d;color:#dbe7f3}.mt-create h2{margin:0;color:#fff;font-size:17px}.mt-create p{color:#9fb2c8;font-size:13px}.mt-create form{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px}.mt-create input,.mt-create select,.mt-create textarea{box-sizing:border-box;width:100%;padding:10px;border:1px solid #49637c;border-radius:7px;background:#223447;color:#fff;font:inherit}.mt-create textarea{grid-column:1/-1;min-height:80px}.mt-create form>div{grid-column:1/-1}.mt-layout{display:grid;grid-template-columns:minmax(0,2fr) minmax(330px,1fr);gap:18px;align-items:start;margin-top:18px}.mt-list{overflow:hidden;border:1px solid #e5b900;border-radius:14px;background:#fff;box-shadow:0 8px 22px #0002}.mt-list table{width:100%;border-collapse:collapse;font-size:13px}.mt-list th{padding:15px 13px;text-align:left;border-bottom:1px solid #d9e2ea;color:#263b53;font-size:11px;text-transform:uppercase;letter-spacing:.02em}.mt-list td{padding:15px 13px;border-bottom:1px solid #d9e2ea;color:#17263a;vertical-align:middle}.mt-list tbody tr{cursor:pointer}.mt-list tbody tr:hover,.mt-list tbody tr.is-selected{background:#fff9e8}.mt-list strong{display:block;color:#14263f}.mt-list small{display:block;margin-top:5px;color:#8294a8;font-size:10px}.mt-category{padding:5px 8px;border:1px solid #d6e0e9;border-radius:5px;color:#2d4b68;font-size:10px;font-style:normal}.mt-status,.mt-local{display:inline-block;padding:5px 8px;border-radius:14px;font-size:10px;font-style:normal;font-weight:800;white-space:nowrap}.mt-status-approved,.mt-local.yes{background:#dcfaeb;color:#08734d}.mt-status-pending{background:#fff6d8;color:#9a7100}.mt-status-rejected,.mt-local.no{background:#f2f5f7;color:#526577}.mt-view,.mt-detail{padding:7px 9px;border:0;border-radius:5px;font-size:11px;cursor:pointer}.mt-view{background:#eef3f7;color:#17263a}.mt-detail{margin-left:5px;background:#facc15;color:#17263a}.mt-empty{padding:38px 20px;color:#8498ad}.mt-error{color:#b91c1c}.mt-preview{box-sizing:border-box;min-height:300px;padding:18px;border:1px solid #2d4a64;border-radius:14px;background:#101e2d;color:#dbe7f3}.mt-preview-label{display:flex;justify-content:space-between;align-items:center;color:#facc15;font-size:10px;font-weight:900;letter-spacing:.05em}.mt-preview-label span{padding:5px 8px;border:1px solid #a37a00;border-radius:14px;font-size:10px}.mt-preview h2{margin:12px 0 4px;color:#fff;font-size:17px}.mt-preview-id{margin:0;color:#8298ad;font-size:10px}.mt-whatsapp{margin-top:25px;padding:15px;border:1px solid #334d63;border-radius:10px;background:#0c1722}.mt-whatsapp small{color:#88bce0;font-size:10px}.mt-whatsapp div{margin-top:12px;padding:15px;border:1px solid #39745f;border-radius:8px;background:#183d34;color:#fff;font-size:13px;line-height:1.5}.mt-whatsapp time{display:block;margin-top:10px;text-align:right;color:#7cbda7;font-size:10px}.mt-preview-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:20px;color:#a9bdd0;font-size:12px}.mt-validate{padding:9px 11px;border:0;border-radius:7px;background:#facc15;color:#17263a;font-weight:800;font-size:11px}.mt-preview-empty{color:#9fb2c8}@media(max-width:950px){.mt-layout{grid-template-columns:1fr}.mt-preview{order:-1}}@media(max-width:700px){.mt-heading{flex-direction:column}.mt-heading-actions{width:100%;flex-direction:row}.mt-create{grid-template-columns:1fr}.mt-create form{grid-template-columns:1fr}.mt-create textarea{grid-column:auto}.mt-filters input{width:100%}.mt-list{overflow-x:auto}.mt-list table{min-width:760px}}
        .mt-details{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:16px 0 0;padding:12px;border:1px solid #334d63;border-radius:8px;background:#0c1722}.mt-details dt{color:#88bce0;font-size:10px}.mt-details dd{margin:4px 0 0;color:#fff;font-size:12px}.mt-wizard{position:relative;margin-top:18px;border:1px solid #e5b900;border-radius:14px;background:#101b28;color:#dbe7f3;overflow:hidden}.mt-wizard>header,.mt-wizard>footer{display:flex;justify-content:space-between;align-items:center;padding:15px 20px;border-bottom:1px solid #2c455d}.mt-wizard>header>button{border:0;background:none;color:#9fb2c8;font-size:22px;cursor:pointer}.mt-wizard>footer{border-top:1px solid #2c455d;border-bottom:0}.mt-steps{display:flex;align-items:center;gap:10px}.mt-steps span{padding:8px 12px;border-radius:18px;background:#253547;color:#aebfd0;font-size:12px;font-weight:800}.mt-steps span.active{background:#facc15;color:#17263a}.mt-steps i{color:#8196aa;font-style:normal}.mt-wizard-body{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(280px,.8fr);gap:18px;padding:20px}.mt-wizard-form{padding:18px;border:1px solid #2c455d;border-radius:10px}.mt-wizard-form h2{margin:0 0 8px;color:#fff;font-size:18px}.mt-wizard-form>p{color:#9fb2c8;font-size:13px}.mt-wizard-form label{display:block;margin:13px 0;color:#b9c9d8;font-size:12px;font-weight:700}.mt-wizard-form input,.mt-wizard-form textarea{box-sizing:border-box;width:100%;margin-top:6px;padding:11px;border:1px solid #49637c;border-radius:7px;background:#223447;color:#fff;font:inherit}.mt-two-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px}.mt-category-options{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:20px 0}.mt-category-options button{padding:14px 8px;border:1px solid #38536b;border-radius:8px;background:#172635;color:#dbe7f3;font-weight:700;cursor:pointer}.mt-category-options button.selected{border-color:#facc15;background:#facc15;color:#17263a}.mt-choice{padding:15px;border:1px solid #facc15;border-radius:8px}.mt-choice small{display:block;margin:7px 0 0 24px;color:#9fb2c8}.mt-wizard-preview{padding:18px;border:1px solid #2c455d;border-radius:10px;background:#0c1722}.mt-wizard-preview>b{color:#fff;font-size:15px}.mt-wa-small{margin-top:20px;padding:18px;border-radius:9px;background:#eee9df;color:#263442}.mt-wa-small small{display:block;margin-top:20px;text-align:right;color:#8090a0}.mt-wizard-preview p{color:#aebfd0;font-size:13px;line-height:1.5}.mt-review{margin-top:20px;padding:16px;border:1px solid #38536b;border-radius:8px;background:#172635}.mt-review b,.mt-review span{display:block}.mt-review span{margin-top:6px;color:#facc15;font-size:12px}.mt-review p{margin-bottom:0;color:#fff;white-space:pre-wrap}@media(max-width:800px){.mt-wizard-body{grid-template-columns:1fr}.mt-category-options{grid-template-columns:1fr}.mt-steps span{font-size:10px}.mt-steps i{display:none}}
        .mt-wa-message{display:flex;flex-direction:column;gap:10px}.mt-wa-message>span{white-space:pre-wrap}.mt-wa-header{display:block;padding-bottom:8px;color:#fff}.mt-wa-footer{display:block;color:#8cc4b0!important}.mt-wa-buttons{display:grid;gap:6px;margin-top:8px}.mt-wa-buttons button{padding:9px;border:1px solid #3c7180;border-radius:6px;background:#102e31;color:#66d5e8;font-weight:700;font-size:11px}
        .mt-form-error{margin:8px 0;padding:8px;border-radius:6px;background:#4a2024;color:#ffb3b3;font-size:12px}.mt-wizard{position:fixed;z-index:1000;top:4vh;left:50%;bottom:auto;transform:translateX(-50%);margin:0;width:min(1120px,92vw);max-height:92vh;overflow:auto;box-shadow:0 24px 80px #020617cc;background:#101e2d;color:#e5edf5}.mt-wizard:before{content:'';position:fixed;z-index:-1;inset:0;background:#020617cc;pointer-events:none}.mt-wizard-body{min-height:0;background:#101e2d}.mt-wizard>header{position:sticky;top:0;z-index:2;background:#0d1928;border-bottom-color:#2d465e}.mt-wizard>footer{position:sticky;bottom:0;z-index:2;background:#0d1928;border-top-color:#2d465e}.mt-wizard-form,.mt-wizard-preview{background:#172635;border-color:#304b63}.mt-wizard-form h2,.mt-wizard-preview>b{color:#f8fafc}.mt-wizard-form>p,.mt-wizard-preview p{color:#aebfd0}.mt-choice{background:#101e2d;border-color:#facc15;color:#f8fafc}.mt-choice small{color:#aebfd0}.mt-choice input[type=radio]{display:inline-block;width:16px;height:16px;margin:0 8px 0 0;vertical-align:middle;accent-color:#facc15}.mt-choice{display:block!important}.mt-category-options button{background:#1c3042;border-color:#3a5871;color:#e5edf5}.mt-category-options button:hover{border-color:#facc15;background:#243b50}.mt-category-options button.selected{border-color:#facc15;background:#facc15;color:#14263f}.mt-wizard-form input,.mt-wizard-form textarea{background:#223447;border-color:#49637c;color:#f8fafc}.mt-wa-small{background:#eee9df;color:#263442}.mt-btn-cancel{background:#e5edf4;color:#17263a}.mt-steps span{background:#263a4e;color:#c6d4e1}.mt-steps span.active{background:#facc15;color:#17263a}
        .mt-screen{color:#e7edf3}.mt-toolbar,.mt-wizard,.mt-wizard-body{background:#1c2a36}.mt-toolbar{border-color:#3d566b}.mt-summary span{background:#1f3040;border-color:#526a7e}.mt-filters input,.mt-filters select,.mt-wizard-form input,.mt-wizard-form textarea{background:#202f3c;border-color:#526a7e;color:#f3f6f8}.mt-wizard-form,.mt-wizard-preview{background:#34495a;border-color:#526a7e}.mt-wizard>header,.mt-wizard>footer{background:#182733;border-color:#526a7e}.mt-category-options button{background:#24394a;border-color:#587188}.mt-category-options button.selected,.mt-btn-dark,.mt-validate{background:#eab83f;color:#182733;border-color:#eab83f}.mt-btn-light{border-color:#eab83f}.mt-list{border-color:#eab83f}.mt-preview{background:#1c2a36;border-color:#3d566b}.mt-details,.mt-whatsapp{background:#101d28;border-color:#526a7e}
        .main:has(.mt-screen){background:#1c2a36}
        .mt-wa-small{display:flex;flex-direction:column;gap:9px;white-space:pre-wrap}.mt-live-media{padding:10px;border-radius:6px;background:#d8d1c2;color:#536273;font-size:12px}.mt-live-header{font-size:14px;color:#263442}.mt-live-footer{color:#778696!important;font-size:11px}
        .mt-upload{padding:10px 12px;border:1px dashed #eab83f;border-radius:8px;background:#202f3c}.mt-upload input{margin-top:8px!important;padding:8px!important}.mt-upload small,.mt-upload span{display:block;margin-top:6px;color:#aebfd0;font-size:11px}.mt-upload span{color:#ffb3b3}.mt-live-image{display:block;width:100%;max-height:150px;object-fit:cover;border-radius:7px;margin-bottom:4px}
        .mt-wizard-close{display:grid;width:34px;height:34px;flex:none;place-items:center;border:1px solid #40566b!important;border-radius:8px;background:#1c2a36!important;color:#cbd5e1!important;font-size:22px!important;line-height:1;cursor:pointer}.mt-wizard-close:hover{border-color:#eab83f!important;background:#263a4e!important;color:#f8fafc!important}
        .mt-steps{gap:8px}.mt-steps>span{display:flex;align-items:center;gap:8px;padding:7px 11px;border:1px solid #40566b;border-radius:8px;background:#1d2b3a;color:#aebfd0;font-size:11px;white-space:nowrap}.mt-steps>span.active{border-color:#eab83f;background:#eab83f;color:#17263a}.mt-steps>span>b{display:grid;width:20px;height:20px;flex:none;place-items:center;border-radius:50%;background:#344a5f;color:#e5edf5;font-size:10px}.mt-steps>span.active>b{background:#17263a;color:#f4c450}.mt-steps>i{color:#70869b;font-size:21px;font-style:normal;line-height:1}
        .mt-category-options{gap:10px;margin:18px 0}.mt-category-options>button{display:flex;min-width:0;min-height:78px;align-items:center;justify-content:flex-start;gap:10px;padding:11px;text-align:left;transition:background .16s ease,border-color .16s ease,transform .16s ease}.mt-category-options>button:hover{transform:translateY(-1px)}.mt-category-icon{display:grid;width:34px;height:34px;flex:none;place-items:center;border:1px solid #425c74;border-radius:9px;background:#1a2a3a;color:#c4d2df}.mt-category-icon svg{width:19px;height:19px;fill:none;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.7}.mt-category-copy{display:grid;min-width:0;gap:4px}.mt-category-copy strong{color:inherit;font-size:12px}.mt-category-copy small{color:#aebfd0;font-size:10px;font-weight:500;line-height:1.35}.mt-category-options>button.selected .mt-category-icon{border-color:#1c3042;background:#1c3042;color:#efc24d}.mt-category-options>button.selected .mt-category-copy small{color:#4b5663}
        .mt-field-label{display:flex;align-items:center;gap:7px;margin:0 0 7px;color:#cbd5e1;font-size:12px;font-weight:700}.mt-field-label svg{width:15px;height:15px;flex:none;fill:none;stroke:#e1b454;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.7}
        .mt-wizard-form select{box-sizing:border-box;width:100%;min-height:42px;margin-top:6px;padding:10px 12px;border:1px solid #526a7e;border-radius:7px;background:#202f3c;color:#f3f6f8;font:inherit;color-scheme:dark}.mt-wizard-form select option{background:#202f3c;color:#f3f6f8}.mt-wizard-form select:focus{border-color:#eab83f;outline:2px solid #eab83f55;outline-offset:1px}
        .mt-wizard-preview>p{margin-top:12px}.mt-wizard-preview .mt-wa-small{min-height:108px;justify-content:space-between}
        @media(max-width:800px){.mt-category-options>button{min-height:68px}.mt-steps>span{padding:6px 8px;gap:5px}.mt-steps>span:not(.active){font-size:0}.mt-steps>span:not(.active)>b{font-size:10px}}
        .mt-screen{padding-top:0}.mt-heading{align-items:center;margin-bottom:10px}.mt-heading h1{font-size:22px}.mt-heading p{margin-top:4px}.mt-heading-actions{gap:6px}.mt-heading-actions .mt-btn{padding:8px 12px}.mt-list-column{display:grid;min-width:0;gap:12px}.mt-toolbar{margin:0;padding:10px 12px}.mt-summary,.mt-filters{gap:7px}.mt-summary span{padding:5px 9px;font-size:11px}.mt-filters{margin-top:8px}.mt-filters input,.mt-filters select{height:34px;padding:0 9px;font-size:12px}.mt-sync{margin-top:8px;padding-top:8px}.mt-layout{margin-top:12px}
        .mt-template-type-options{display:grid;gap:8px;margin:12px 0}.mt-template-type-option{display:grid;grid-template-columns:16px minmax(0,1fr);align-items:start;gap:10px;padding:11px 12px;border:1px solid #40566b;border-radius:9px;background:#1d2b3a;color:#e5edf5;cursor:pointer;transition:border-color .16s ease,background .16s ease}.mt-template-type-option:hover{border-color:#71869a;background:#223447}.mt-template-type-option.selected{border-color:#eab83f;background:#263749;box-shadow:0 0 0 1px #eab83f22}.mt-template-type-option input{width:15px;height:15px;margin:2px 0 0;accent-color:#eab83f}.mt-template-type-option span{display:grid;gap:4px}.mt-template-type-option strong{font-size:12px}.mt-template-type-option small{color:#aebfd0;font-size:10px;font-weight:500;line-height:1.4}.mt-preview-only-note{margin:10px 0 0;padding:9px 10px;border:1px solid #8a6e31;border-radius:8px;background:#382f1e;color:#f6dfa2;font-size:11px;line-height:1.45}.mt-form-error{margin-top:7px;color:#ffb3b3;font-size:11px}
        .mt-meta-example{display:flex;min-height:230px;align-items:flex-end;margin-top:12px;padding:13px;border:1px solid #d5d9d2;border-radius:10px;background:linear-gradient(145deg,#e5e9e2,#d6ddd4);overflow:hidden}.mt-meta-example-chat{position:relative;width:min(100%,290px);margin:0 auto;padding:12px;border:1px solid #e6e9e3;border-radius:10px;background:#fff;color:#344054;box-shadow:0 5px 18px #21354a18;font-size:12px;line-height:1.45}.mt-meta-example-chat>p{margin:0 0 9px}.mt-meta-example-chat>small{display:block;margin-top:8px;color:#89939c;text-align:right;font-size:9px}.mt-example-default-art{display:grid;height:100px;place-items:center;border-radius:7px;background:linear-gradient(135deg,#dce8f0,#c9d9e7);color:#52728a}.mt-example-default-art span{font-size:38px}.mt-example-catalog-art{display:flex;height:98px;align-items:center;justify-content:center;gap:14px;border-radius:7px;background:linear-gradient(135deg,#e2f0db,#f5edcf)}.mt-example-catalog-art span{display:grid;width:52px;height:52px;place-items:center;border:1px solid #fff9;border-radius:50%;background:#fff9;font-size:26px;box-shadow:0 3px 8px #223a2418}.mt-example-product-copy{display:grid;gap:2px;padding:8px 2px}.mt-example-product-copy strong{font-size:11px}.mt-example-product-copy small{color:#77818b;font-size:10px}.mt-meta-example-chat>button{width:100%;padding:8px;border:0;border-top:1px solid #edf0ed;background:#fff;color:#16865b;font-size:11px;font-weight:700;cursor:default}.mt-example-call-icon{display:grid;width:38px;height:38px;place-items:center;margin-bottom:9px;border-radius:50%;background:#e8f5ee;color:#16865b;font-size:20px}.mt-example-carousel{display:grid;grid-auto-columns:76%;grid-auto-flow:column;gap:8px;overflow:hidden}.mt-example-carousel article{display:grid;gap:5px;padding:8px;border:1px solid #edf0ed;border-radius:7px;background:#fff}.mt-example-carousel article>span{display:grid;height:62px;place-items:center;border-radius:5px;background:linear-gradient(135deg,#e2eaf1,#cfdae5);font-size:24px}.mt-example-carousel article strong{font-size:10px}.mt-example-carousel article small{color:#16865b;font-size:9px}.mt-meta-preview-copy{display:grid;gap:5px;margin-top:14px;color:#dbe5ed}.mt-meta-preview-copy>strong{margin-top:4px;color:#f1c95d;font-size:11px}.mt-meta-preview-copy>p{margin:0;color:#bdcbd7;font-size:11px;line-height:1.5}
        @media(max-width:800px){.mt-meta-example{min-height:210px;padding:10px}.mt-example-carousel{grid-auto-columns:72%}}
        .mt-category-options{margin:14px 0}.mt-category-copy small{font-size:11px}
        .mt-type-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 9px}.mt-type-section-heading>div{display:grid;gap:3px}.mt-type-section-heading strong{color:#f1c95d;font-size:12px}.mt-type-section-heading small{color:#aebfd0;font-size:11px}.mt-type-section-heading>span{padding:4px 8px;border:1px solid #526a7e;border-radius:20px;color:#c5d2dd;font-size:10px;white-space:nowrap}
        .mt-template-type-options{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}.mt-wizard-form .mt-template-type-option{min-height:86px;align-content:center;gap:9px;margin:0;padding:12px}.mt-template-type-option span{gap:5px}.mt-template-type-option .mt-template-type-title{display:flex;align-items:center;justify-content:space-between;gap:6px}.mt-template-type-option strong{font-size:12px;line-height:1.3}.mt-template-type-option small{font-size:11px;line-height:1.4}.mt-template-type-title em{flex:none;padding:3px 6px;border:1px solid #526a7e;border-radius:12px;color:#c0cfdb;font-size:9px;font-style:normal;font-weight:600;white-space:nowrap}.mt-template-type-option.selected .mt-template-type-title em{border-color:#eab83f;color:#f6dfa2}
        .mt-meta-preview-copy{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:12px}.mt-meta-preview-copy>div{padding:10px;border:1px solid #526a7e;border-radius:8px;background:#293d4d}.mt-meta-preview-copy>div>strong{display:block;margin:0 0 5px;color:#f1c95d;font-size:11px}.mt-meta-preview-copy>div>p{color:#d2dde6;font-size:11px;line-height:1.45}
        .mt-meta-example{min-height:215px;align-items:center;padding:11px}.mt-wizard-preview>b{display:block;padding-bottom:10px;border-bottom:1px solid #526a7e}
        @media(max-width:800px){.mt-template-type-options{grid-template-columns:1fr}.mt-template-type-option{min-height:72px}.mt-meta-preview-copy{grid-template-columns:1fr}}
        .mt-wizard{display:flex;height:92vh;max-height:92vh;flex-direction:column;overflow:hidden}.mt-wizard>header,.mt-wizard>footer{position:relative;top:auto;bottom:auto;flex:none}.mt-wizard-body{min-height:0;flex:1 1 auto;overflow-y:auto;overscroll-behavior:contain}
        @media(max-height:650px){.mt-wizard>header,.mt-wizard>footer{padding:10px 16px}.mt-wizard-body{gap:12px;padding:12px}.mt-wizard-form,.mt-wizard-preview{padding:12px}.mt-wizard-form h2{font-size:16px}.mt-wizard-form>p{margin:5px 0;font-size:12px}.mt-category-options{gap:6px;margin:10px 0}.mt-category-options>button{min-height:60px;padding:8px;gap:7px}.mt-category-icon{width:30px;height:30px}.mt-category-copy strong{font-size:11px}.mt-category-copy small{font-size:10px}.mt-type-section-heading{margin-bottom:7px}.mt-template-type-options{gap:7px;margin-bottom:8px}.mt-wizard-form .mt-template-type-option{min-height:68px;gap:7px;padding:8px}.mt-template-type-option strong{font-size:11px}.mt-template-type-option small{font-size:10px}.mt-meta-example{min-height:175px;padding:8px}.mt-meta-preview-copy{gap:7px;margin-top:8px}.mt-meta-preview-copy>div{padding:8px}.mt-meta-preview-copy>div>p{font-size:10px}}
    </style>
</div>



