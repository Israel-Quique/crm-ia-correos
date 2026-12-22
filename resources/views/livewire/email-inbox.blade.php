<div
    class="content email-inbox-page"
    x-data="{
        previewUrl: null,
        previewDownload: null,
        previewType: null,
        previewName: '',
        previewZoom: 1,
        openPreview(url, download, type, name) {
            this.previewUrl = url;
            this.previewDownload = download;
            this.previewType = type;
            this.previewName = name;
            this.previewZoom = 1;
        },
        closePreview() {
            this.previewUrl = null;
            this.previewZoom = 1;
        },
        zoomPreview(amount) {
            this.previewZoom = Math.min(4, Math.max(0.5, this.previewZoom + amount));
        }
    }"
    @keydown.escape.window="closePreview()"
>
    <section class="card email-inbox-card">
    @if(!$selected)
        <div class="email-toolbar">
                <div class="email-folders" role="tablist" aria-label="Bandejas de correo">
                    <button type="button" class="{{ $folder === 'received' ? 'active' : '' }}" wire:click="setFolder('received')">
                        <span>Recibidos</span>
                        <b>{{ $receivedCount }}</b>
                    </button>
                    <button type="button" class="{{ $folder === 'sent' ? 'active' : '' }}" wire:click="setFolder('sent')">
                        <span>Enviados</span>
                        <b>{{ $sentCount }}</b>
                    </button>
                </div>
                <div class="email-toolbar-actions">
                    <input type="search" class="input email-search" wire:model.live.debounce.300ms="search" placeholder="Buscar correo">
                </div>
            </div>
        @endif

        @if(!$selected)
            <div class="email-list">
                @forelse($messages as $message)
                    @php
                        $contact = $folder === 'received' ? ($message->sender ?: 'Remitente desconocido') : ($message->recipient ?: 'Destinatario desconocido');
                        $date = $message->sent_at ?? $message->received_at ?? $message->created_at;
                        $isToday = $date?->isToday();
                    @endphp
                    <button type="button" class="email-row" wire:click="selectMessage({{ $message->id }})">
                        <span class="email-check" aria-hidden="true"></span>
                        <span class="email-star" aria-hidden="true">☆</span>
                        <strong class="email-sender">{{ $contact }}</strong>
                        <span class="email-message-summary">
                            <strong>{{ $message->subject }}</strong>
                            <span>{{ $message->subject ? ' — ' : '' }}{{ \Illuminate\Support\Str::limit(strip_tags($message->body), 90) }}</span>
                            @if(count($message->attachments ?? []))
                                <span class="email-attachment-indicator" title="{{ count($message->attachments) }} archivo(s) adjunto(s)">📎 {{ count($message->attachments) }}</span>
                            @endif
                        </span>
                        @if($message->status === 'failed')
                            <span class="email-status failed">Fallido</span>
                        @endif
                        <time>{{ $isToday ? $date->format('H:i') : $date?->format('d/m/Y') }}</time>
                    </button>
                @empty
                    <div class="email-empty">
                        <svg class="email-empty-illustration" viewBox="0 0 160 132" aria-hidden="true">
                            <ellipse cx="80" cy="112" rx="66" ry="10" fill="currentColor" opacity=".12"/>
                            <path d="M37 48h86a8 8 0 0 1 8 8v48a8 8 0 0 1-8 8H37a8 8 0 0 1-8-8V56a8 8 0 0 1 8-8Z" fill="currentColor" opacity=".28"/>
                            <path d="m31 55 49 39 49-39" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round" stroke-linejoin="round" opacity=".72"/>
                            <path d="M80 10v17M54 19l10 12m42-12L96 31" fill="none" stroke="#e5ad3f" stroke-width="5" stroke-linecap="round"/>
                        </svg>
                        <strong>No hay correos {{ $folder === 'received' ? 'recibidos' : 'disponibles' }}</strong>
                        <span>{{ $folder === 'received' ? 'Los mensajes entrantes aparecerán aquí cuando esté disponible la integración.' : 'Cuando se envíen correos desde el CRM, aparecerán aquí.' }}</span>
                    </div>
                @endforelse
                @if($messages->hasPages())
                    <div class="email-pagination">{{ $messages->links() }}</div>
                @endif
            </div>
        @else
            <article class="email-detail email-detail-open">
                <div class="email-detail-actions">
                    <button type="button" class="email-back-to-list" wire:click="closeMessage" aria-label="Volver a la bandeja">←</button>
                    <h1>Detalle del correo</h1>
                    <span></span>
                    <a class="email-outline-action" href="{{ route('email.test', ['recipient' => $selected->sender, 'subject' => 'Re: '.$selected->subject]) }}"><span aria-hidden="true">↩</span> Responder</a>
                    <a class="email-outline-action" href="{{ route('email.test', ['subject' => 'Fwd: '.$selected->subject]) }}"><span aria-hidden="true">↗</span> Reenviar</a>
                    <button type="button" class="email-outline-action email-delete-action" wire:click="deleteMessage" wire:confirm="¿Eliminar este correo y sus archivos adjuntos?"><span aria-hidden="true">▤</span> Eliminar</button>
                    <details class="email-more-menu">
                        <summary aria-label="Más opciones">•••</summary>
                        <button type="button" @click="window.print()">Imprimir correo</button>
                    </details>
                </div>
                <div class="email-detail-scroll">
                    <div class="email-message-heading">
                        <div class="email-sender-block">
                            <span class="email-sender-avatar">{{ mb_strtoupper(mb_substr($selected->sender ?: 'C', 0, 1)) }}</span>
                            <div>
                                <strong>{{ $selected->sender ?: 'Conversa OS' }}</strong>
                                <details class="email-recipient-details">
                                    <summary>para {{ $selected->recipient ?: 'Sin destinatario' }}</summary>
                                    <dl>
                                        <div><dt>De:</dt><dd>{{ $selected->sender ?: 'Conversa OS' }}</dd></div>
                                        <div><dt>Para:</dt><dd>{{ $selected->recipient ?: 'Sin destinatario' }}</dd></div>
                                        <div><dt>Asunto:</dt><dd>{{ $selected->subject }}</dd></div>
                                    </dl>
                                </details>
                            </div>
                            <div class="email-brand-stamp" aria-label="Conversa OS">
                                <span aria-hidden="true">✉</span>
                                <strong>CRM Postal<small>Conversa OS</small></strong>
                            </div>
                        </div>
                        <div class="email-detail-subject">
                            <span class="email-detail-type">{{ $selected->direction === 'received' ? 'Recibido' : 'Enviado' }}</span>
                            <h2>{{ $selected->subject }}</h2>
                        </div>
                        <div class="email-message-meta">
                            <span><b aria-hidden="true">▦</b> Fecha: {{ ($selected->sent_at ?? $selected->received_at ?? $selected->created_at)?->format('d/m/Y H:i') }}</span>
                            <span><b aria-hidden="true">◆</b> Prioridad: Normal</span>
                            <span><b aria-hidden="true">▰</b> Carpeta: <strong>{{ $selected->direction === 'received' ? 'Recibidos' : 'Enviados' }}</strong></span>
                            @if($selected->status === 'failed')
                                <span class="email-message-failed">Estado: Fallido</span>
                            @endif
                        </div>
                    </div>
                    @if($selected->error_message)
                        <div class="email-error">{{ $selected->error_message }}</div>
                    @endif
                    @php
                        $escapedBody = e($selected->body);
                        $linkedBody = preg_replace_callback('/https?:\/\/[^\s<]+/iu', static function (array $matches): string {
                            $url = rtrim($matches[0], '.,);!?');
                            $punctuation = substr($matches[0], strlen($url));
                            return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer">'.$url.'</a>'.$punctuation;
                        }, $escapedBody);
                        $safeHtmlBody = $selected->body_format === 'html'
                            ? app(\App\Services\EmailHtmlSanitizer::class)->sanitize($selected->body)
                            : '';
                        $emailDocument = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>html,body{margin:0;min-height:100%;background:#f1f5f9}body{box-sizing:border-box;padding:24px;color:#1e293b;font:15px/1.6 Arial,sans-serif;overflow-wrap:anywhere}table{max-width:100%}</style></head><body>'.$safeHtmlBody.'</body></html>';
                    @endphp
                    <div class="email-body">
                        @if($selected->body_format === 'html')
                            <iframe
                                class="email-body-frame"
                                srcdoc="{{ $emailDocument }}"
                                title="Contenido del correo"
                                sandbox="allow-popups"
                                referrerpolicy="no-referrer"
                            ></iframe>
                        @else
                            {!! nl2br($linkedBody) !!}
                        @endif
                    </div>
                    @if(count($selected->attachments ?? []))
                        <section class="email-attachments" aria-label="Archivos adjuntos">
                            <h3>Archivos adjuntos <span>{{ count($selected->attachments) }}</span></h3>
                            <div class="email-attachment-grid">
                                @foreach($selected->attachments as $index => $attachment)
                                    @php
                                        $mime = $attachment['mime'] ?? 'application/octet-stream';
                                        $showUrl = route('email.attachments.show', [$selected->id, $index]);
                                        $downloadUrl = route('email.attachments.download', [$selected->id, $index]);
                                        $bytes = (int) ($attachment['size'] ?? 0);
                                        $attachmentType = str_starts_with($mime, 'image/') ? 'Imagen'
                                            : (str_starts_with($mime, 'video/') ? 'Video'
                                                : (str_starts_with($mime, 'audio/') ? 'Audio'
                                                    : ($mime === 'application/pdf' ? 'PDF' : 'Archivo')));
                                        $size = $bytes >= 1048576
                                            ? number_format($bytes / 1048576, 1).' MB'
                                            : number_format($bytes / 1024, 0).' KB';
                                    @endphp
                                    <div class="email-attachment-card">
                                        @if(str_starts_with($mime, 'image/'))
                                            <button type="button" class="email-image-preview" data-preview-url="{{ $showUrl }}" data-preview-download="{{ $downloadUrl }}" data-preview-name="{{ $attachment['name'] ?? 'Imagen adjunta' }}" @click="openPreview($el.dataset.previewUrl, $el.dataset.previewDownload, 'image', $el.dataset.previewName)" aria-label="Ampliar imagen adjunta">
                                                <img src="{{ $showUrl }}" alt="{{ $attachment['name'] ?? 'Imagen adjunta' }}" loading="lazy">
                                            </button>
                                        @elseif(str_starts_with($mime, 'video/'))
                                            <button type="button" class="email-media-preview email-media-trigger" data-preview-url="{{ $showUrl }}" data-preview-download="{{ $downloadUrl }}" data-preview-name="{{ $attachment['name'] ?? 'Video adjunto' }}" @click="openPreview($el.dataset.previewUrl, $el.dataset.previewDownload, 'video', $el.dataset.previewName)" aria-label="Reproducir video adjunto">
                                                <span aria-hidden="true">▶</span><strong>Reproducir video</strong>
                                            </button>
                                        @elseif(str_starts_with($mime, 'audio/'))
                                            <button type="button" class="email-media-preview email-media-trigger" data-preview-url="{{ $showUrl }}" data-preview-download="{{ $downloadUrl }}" data-preview-name="{{ $attachment['name'] ?? 'Audio adjunto' }}" @click="openPreview($el.dataset.previewUrl, $el.dataset.previewDownload, 'audio', $el.dataset.previewName)" aria-label="Escuchar audio adjunto">
                                                <span aria-hidden="true">♫</span><strong>Reproducir audio</strong>
                                            </button>
                                        @else
                                            <button type="button" class="email-file-icon" data-preview-url="{{ $showUrl }}" data-preview-download="{{ $downloadUrl }}" data-preview-name="{{ $attachment['name'] ?? 'Archivo adjunto' }}" data-preview-type="{{ $mime === 'application/pdf' ? 'pdf' : (in_array($mime, ['text/plain', 'text/csv'], true) ? 'text' : 'file') }}" @click="openPreview($el.dataset.previewUrl, $el.dataset.previewDownload, $el.dataset.previewType, $el.dataset.previewName)" aria-label="Abrir vista previa del archivo">
                                                {{ strtoupper(pathinfo($attachment['name'] ?? '', PATHINFO_EXTENSION) ?: 'FILE') }}
                                            </button>
                                        @endif
                                        <div class="email-attachment-info">
                                            <strong title="{{ $attachment['name'] ?? '' }}">{{ $attachment['name'] ?? 'Archivo adjunto' }}</strong>
                                            <small>{{ $size }} · {{ $attachmentType }}</small>
                                        </div>
                                        <div class="email-attachment-actions">
                                            <button type="button" data-preview-url="{{ $showUrl }}" data-preview-download="{{ $downloadUrl }}" data-preview-name="{{ $attachment['name'] ?? 'Archivo adjunto' }}" data-preview-type="{{ $mime === 'application/pdf' ? 'pdf' : (in_array($mime, ['text/plain', 'text/csv'], true) ? 'text' : (str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'audio/') ? 'audio' : 'file')))) }}" @click="openPreview($el.dataset.previewUrl, $el.dataset.previewDownload, $el.dataset.previewType, $el.dataset.previewName)">Vista previa</button>
                                            <a href="{{ $downloadUrl }}">Descargar</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>
            </article>
        @endif
    </section>

    <div
        class="email-preview-modal image-preview-modal"
        x-show="previewUrl"
        x-cloak
        x-transition.opacity
        @click.self="closePreview()"
        role="dialog"
        aria-modal="true"
        :aria-label="'Vista previa de ' + previewName"
    >
        <section class="email-preview-dialog">
            <header class="email-preview-header">
                <strong x-text="previewName"></strong>
                <div class="email-preview-controls">
                    <template x-if="previewType === 'image'">
                        <div class="email-zoom-controls" aria-label="Controles de zoom">
                            <button type="button" @click="zoomPreview(-0.25)" :disabled="previewZoom <= 0.5" aria-label="Alejar">−</button>
                            <button type="button" class="email-zoom-level" @click="previewZoom = 1" x-text="Math.round(previewZoom * 100) + '%' " aria-label="Restablecer zoom"></button>
                            <button type="button" @click="zoomPreview(0.25)" :disabled="previewZoom >= 4" aria-label="Acercar">+</button>
                        </div>
                    </template>
                    <a class="email-preview-download" :href="previewDownload">Descargar</a>
                    <button type="button" class="email-preview-close" @click="closePreview()" aria-label="Cerrar vista previa">×</button>
                </div>
            </header>
            <div class="email-preview-stage" @wheel.prevent="if (previewType === 'image') zoomPreview($event.deltaY < 0 ? 0.15 : -0.15)">
                <img x-show="previewType === 'image'" :src="previewUrl" :alt="previewName" :style="'transform: scale(' + previewZoom + ')'" class="email-preview-image">
                <iframe x-show="previewType === 'pdf' || previewType === 'text'" :src="previewUrl" :title="previewName" class="email-preview-document"></iframe>
                <video x-show="previewType === 'video'" :src="previewUrl" controls autoplay class="email-preview-video">
                    Tu navegador no puede reproducir este video.
                </video>
                <audio x-show="previewType === 'audio'" :src="previewUrl" controls autoplay class="email-preview-audio">
                    Tu navegador no puede reproducir este audio.
                </audio>
                <div x-show="previewType === 'file'" class="email-preview-unavailable">
                    <span aria-hidden="true">▤</span>
                    <strong x-text="previewName"></strong>
                    <p>Este formato no se puede previsualizar en el navegador. Descárgalo para abrirlo.</p>
                    <a class="email-preview-download" :href="previewDownload">Descargar archivo</a>
                </div>
            </div>
        </section>
    </div>
</div>

<style>
.email-inbox-page{padding:24px 36px 36px}.email-inbox-card{padding:0!important;border:1px solid #dfe6ef!important;border-radius:12px!important;overflow:hidden;background:#fff!important;box-shadow:0 4px 18px rgba(15,23,42,.10)!important}.email-toolbar{height:64px;display:flex;align-items:center;justify-content:space-between;padding:0 14px;border-bottom:1px solid #dfe6ef;background:#fff}.email-folders{height:100%;display:flex;align-items:center}.email-folders button{height:100%;min-width:155px;display:flex;align-items:center;justify-content:center;gap:8px;border:0;border-bottom:3px solid transparent;background:#fff;padding:0 18px;color:#475569;font-size:14px;font-weight:700}.email-folders button:hover{background:#f8fafc}.email-folders button.active{color:#1d4ed8;border-bottom-color:#2563eb}.email-folders button b{min-width:26px;padding:2px 7px;border-radius:12px;background:#edf2f7;color:#334155;font-size:11px}.email-folders button.active b{background:#dbeafe;color:#1d4ed8}.email-toolbar-actions{display:flex;align-items:center}.email-search{width:min(330px,32vw)!important;height:40px!important;border:1px solid #d8e0ea!important;border-radius:8px!important;background:#f8fafc!important;color:#0f172a!important;padding:9px 13px!important}.email-search::placeholder{color:#64748b}.email-back,.email-icon-button{width:38px;height:38px;border:0;border-radius:50%;background:transparent;color:#334155;font-size:22px;cursor:pointer}.email-back:hover,.email-icon-button:hover{background:#eef2f7}.email-list{min-height:calc(100vh - 260px);background:#fff}.email-row{width:100%;height:48px;display:grid;grid-template-columns:24px 24px minmax(150px,220px) minmax(220px,1fr) auto 90px;align-items:center;gap:8px;border:0;border-bottom:1px solid #e8eef5;background:#fff;color:#1e293b;text-align:left;padding:0 14px;cursor:pointer}.email-row:hover{background:#f8fafc;box-shadow:inset 3px 0 #2563eb}.email-check{width:16px;height:16px;border:1.5px solid #94a3b8;border-radius:3px}.email-star{color:#64748b;font-size:18px}.email-sender{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#0f172a;font-size:14px}.email-message-summary{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#526176;font-size:13px}.email-message-summary strong{color:#1e293b}.email-row time{justify-self:end;color:#526176;font-size:12px}.email-status.failed{padding:2px 7px;border-radius:10px;background:#fee2e2;color:#991b1b;font-size:11px}.email-empty{min-height:420px;display:grid;place-content:center;text-align:center;gap:7px;background:#fff;color:#64748b}.email-empty strong{color:#1e293b}.email-pagination{padding:10px 14px;background:#fff}.email-detail-open{min-height:calc(100vh - 260px);background:#fff}.email-detail-actions{height:58px;display:flex;align-items:center;gap:8px;padding:0 18px;border-bottom:1px solid #dfe6ef;background:#fff}.email-detail-actions>span{flex:1}.email-outline-action{height:36px;display:inline-flex!important;align-items:center;border:1px solid #cbd5e1;border-radius:18px;background:#fff;color:#334155!important;text-decoration:none;padding:0 14px;font-size:12px;font-weight:700}.email-outline-action:hover{background:#f1f5f9;border-color:#94a3b8}.email-detail-scroll{max-width:960px;margin:0 auto;padding:30px 34px 70px;background:#fff}.email-detail-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px}.email-detail-head h2{margin:7px 0 22px;font-size:25px;line-height:1.25;color:#0f172a}.email-detail-head time{color:#526176;font-size:12px}.email-detail-type{color:#1d4ed8;font-size:11px;font-weight:800;text-transform:uppercase}.email-sender-block{display:grid;grid-template-columns:42px minmax(0,1fr) auto;align-items:center;gap:10px;margin-bottom:28px}.email-sender-avatar{width:42px;height:42px;display:grid;place-items:center;border-radius:50%;background:#dbeafe;color:#1d4ed8;font-weight:800}.email-sender-block strong{display:block;color:#0f172a}.email-recipient-toggle{border:0;background:transparent;color:#526176;padding:3px 0;font-size:12px}.email-sender-block time{color:#526176;font-size:12px}.email-body{font-size:15px;line-height:1.8;color:#334155}.email-error{margin:0 0 18px;padding:12px;border-radius:8px;background:#fff1f2;color:#991b1b}@media(max-width:900px){.email-inbox-page{padding:18px 16px}.email-folders button{min-width:110px}.email-row{grid-template-columns:24px 24px minmax(110px,150px) minmax(120px,1fr) 70px}.email-row .email-status{display:none}.email-detail-scroll{padding:24px 18px 50px}.email-detail-head h2{font-size:21px}}@media(max-width:620px){.email-inbox-page{padding:12px 8px}.email-toolbar{height:auto;min-height:64px}.email-folders button{min-width:95px;padding-left:8px;padding-right:8px}.email-search{width:140px!important}.email-row{height:58px;grid-template-columns:20px minmax(100px,150px) minmax(120px,1fr) 68px;padding:0 8px}.email-check{display:none}.email-star{display:none}.email-detail-actions{padding:0 8px}.email-detail-actions .email-outline-action:nth-last-child(1){display:none!important}.email-sender-block{grid-template-columns:42px minmax(0,1fr)}.email-sender-block time{display:none}}

.app-shell .email-inbox-page{padding:18px 24px 28px}
.app-shell .email-inbox-card{min-height:calc(100vh - 150px);border:1px solid #33414e!important;background:#222d38!important;box-shadow:0 10px 24px rgba(0,0,0,.18)!important}
.app-shell .email-toolbar{height:64px;background:#202a34;border-color:#34414d}
.app-shell .email-folders button{min-width:150px;background:#202a34;color:#c1cbd5}
.app-shell .email-folders button:hover{background:#293642}
.app-shell .email-folders button.active{color:#f2bd4b;border-bottom-color:#e5ad3f}
.app-shell .email-folders button b{background:#35424f;color:#e3eaf0}
.app-shell .email-folders button.active b{background:#493f2a;color:#ffd46c}
.app-shell .email-search{border-color:#465563!important;background:#2c3742!important;color:#f1f5f9!important}
.app-shell .email-search::placeholder{color:#c1cbd5}
.app-shell .email-back,.app-shell .email-icon-button{color:#dbe3eb}
.app-shell .email-back:hover,.app-shell .email-icon-button:hover{background:#34414d}
.app-shell .email-list{min-height:calc(100vh - 220px);background:#222d38}
.app-shell .email-row{height:66px;grid-template-columns:24px 24px minmax(150px,240px) minmax(220px,1fr) auto 100px;border-color:#34414d;background:#26323e;color:#e7edf3}
.app-shell .email-row:hover{background:#303d49;box-shadow:inset 3px 0 #e5ad3f}
.app-shell .email-check{border-color:#aab6c2}
.app-shell .email-star{color:#9eabb8}
.app-shell .email-sender,.app-shell .email-message-summary strong{color:#f1f5f9}
.app-shell .email-message-summary{color:#c0cbd5}
.app-shell .email-row time{color:#c0cbd5}
.app-shell .email-status.failed{background:#5b2c31;color:#ffd0d0}
.app-shell .email-empty{min-height:calc(100vh - 290px);padding:48px 24px;background:#222d38;color:#bbc6d0}
.app-shell .email-empty strong{color:#f3f6f9;font-size:23px}
.app-shell .email-empty span{font-size:15px}
.app-shell .email-empty-illustration{width:160px;height:132px;margin:0 auto 8px;color:#8592a0}
.app-shell .email-pagination{background:#222d38}
.app-shell .email-pagination a,.app-shell .email-pagination span{color:#e5ebf1!important}
.app-shell .email-detail-open{min-height:calc(100vh - 220px);background:#222d38}
.app-shell .email-detail-actions{height:60px;background:#26323e;border-color:#394754}
.app-shell .email-outline-action{border-color:#465563;background:#35414d;color:#eef3f7!important}
.app-shell .email-outline-action:hover{border-color:#e5ad3f;background:#3c4853}
.app-shell .email-detail-scroll{max-width:100%;min-height:calc(100vh - 280px);padding:30px clamp(24px,8vw,130px) 70px;background:#222d38}
.app-shell .email-detail-head h2{color:#f4f6f8}
.app-shell .email-detail-head time,.app-shell .email-sender-block time{color:#b4c0cb}
.app-shell .email-detail-type{color:#f2bd4b}
.app-shell .email-detail-divider{height:1px;margin:-8px 0 20px;background:#394754}
.app-shell .email-sender-avatar{background:#405b77;color:#f4f7fa}
.app-shell .email-sender-block strong{color:#f1f5f9}
.app-shell .email-recipient-toggle{color:#c0cbd5}
.app-shell .email-body{color:#e1e7ed}
.app-shell .email-error{background:#512d33;color:#ffd0d0}
.app-shell .email-attachment-indicator{display:inline-flex;margin-left:8px;padding:1px 6px;border-radius:10px;background:#35424f;color:#e5ad3f;font-size:11px;font-weight:700}
.app-shell .email-attachments{margin-top:30px;padding-top:22px;border-top:1px solid #394754}
.app-shell .email-attachments h3{display:flex;align-items:center;gap:8px;margin:0 0 14px;color:#f1f5f9;font-size:15px}
.app-shell .email-attachments h3 span{padding:2px 7px;border-radius:10px;background:#35424f;color:#dbe3eb;font:600 11px 'DM Sans',sans-serif}
.app-shell .email-attachment-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}
.app-shell .email-attachment-card{min-width:0;overflow:hidden;border:1px solid #3b4a57;border-radius:10px;background:#293642}
.app-shell .email-image-preview{display:block;height:150px;background:#1a242d;text-align:center}
.app-shell .email-image-preview img{width:100%;height:100%;object-fit:contain}
.app-shell .email-media-preview{display:block;width:100%;max-height:180px;background:#111820}
.app-shell audio.email-media-preview{height:54px;padding:8px}
.app-shell .email-file-icon{height:92px;display:grid;place-items:center;background:#202a34;color:#f2bd4b;font-size:22px;font-weight:800;letter-spacing:.04em}
.app-shell .email-attachment-info{display:grid;gap:3px;padding:10px 12px 4px}
.app-shell .email-attachment-info strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#f1f5f9;font-size:12px}
.app-shell .email-attachment-info small{color:#b4c0cb;font-size:11px}
.app-shell .email-attachment-actions{display:flex;gap:12px;padding:8px 12px 11px}
.app-shell .email-attachment-actions a{color:#f2bd4b;font-size:12px;font-weight:700;text-decoration:none}
.app-shell .email-attachment-actions a:hover{text-decoration:underline}
@media(max-width:900px){.app-shell .email-inbox-page{padding:14px}.app-shell .email-row{grid-template-columns:24px 24px minmax(110px,150px) minmax(120px,1fr) 70px}.app-shell .email-detail-scroll{padding:24px 22px 50px}}
@media(max-width:620px){.app-shell .email-inbox-page{padding:8px}.app-shell .email-inbox-card{min-height:calc(100vh - 110px)}.app-shell .email-toolbar{min-height:62px}.app-shell .email-folders button{min-width:92px}.app-shell .email-row{height:64px;grid-template-columns:20px minmax(100px,130px) minmax(120px,1fr) 64px}.app-shell .email-detail-actions{padding:0 8px}.app-shell .email-empty{min-height:calc(100vh - 230px)}.app-shell .email-empty strong{font-size:19px}}
.app-shell .email-image-preview{width:100%;padding:0;border:0;cursor:zoom-in}
.app-shell .email-media-trigger{height:150px;justify-content:center;align-content:center;gap:8px;border:0;cursor:pointer;color:#f1f5f9}
.app-shell .email-media-trigger span{font-size:28px;color:#f2bd4b}
.app-shell .email-media-trigger strong{font-size:12px}
.app-shell .email-file-icon{width:100%;border:0;cursor:pointer}
.app-shell .email-attachment-actions button{padding:0;border:0;background:transparent;color:#f2bd4b;font:700 12px 'DM Sans',sans-serif;cursor:pointer}
.app-shell .email-attachment-actions button:hover{text-decoration:underline}
.email-preview-modal{position:fixed;inset:0;z-index:10000;display:grid;place-items:center;padding:24px;background:rgba(7,12,18,.88);backdrop-filter:blur(4px)}
.email-preview-modal[x-cloak]{display:none}
.email-preview-dialog{display:flex;width:min(1240px,calc(100vw - 40px));height:min(900px,calc(100vh - 48px));flex-direction:column;overflow:hidden;border:1px solid #536373;border-radius:14px;background:#1f2a34;box-shadow:0 24px 80px #000b}
.email-preview-header{min-height:58px;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:8px 14px 8px 20px;border-bottom:1px solid #43515e;background:#26323e;color:#f1f5f9}
.email-preview-header>strong{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:14px}
.email-preview-controls{display:flex;align-items:center;gap:10px}
.email-zoom-controls{display:flex;align-items:center;gap:4px;padding:3px;border:1px solid #536373;border-radius:9px;background:#1f2a34}
.email-zoom-controls button,.email-preview-close{width:34px;height:32px;border:0;border-radius:6px;background:transparent;color:#f1f5f9;font-size:21px;cursor:pointer}
.email-zoom-controls button:hover,.email-preview-close:hover{background:#465564}
.email-zoom-controls button:disabled{opacity:.4;cursor:not-allowed}
.email-zoom-controls .email-zoom-level{width:52px;font-size:12px}
.email-preview-download{padding:8px 12px;border-radius:8px;background:#dfaa43;color:#19222b;font-size:12px;font-weight:800;text-decoration:none}
.email-preview-download:hover{background:#f2bd4b}
.email-preview-close{font-size:25px}
.email-preview-stage{min-height:0;flex:1;display:grid;place-items:center;overflow:auto;padding:18px;background:#141c24}
.email-preview-image{display:block;width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain;transform-origin:center center;transition:transform .12s ease;cursor:grab}
.email-preview-image:active{cursor:grabbing}
.email-preview-document{width:100%;height:100%;min-height:400px;border:0;background:#fff}
.email-preview-video{width:auto;height:auto;max-width:100%;max-height:100%;background:#000}
.email-preview-audio{width:min(640px,100%)}
.email-preview-unavailable{max-width:460px;display:grid;justify-items:center;gap:12px;text-align:center;color:#cbd5e1}
.email-preview-unavailable>span{color:#f2bd4b;font-size:52px}
.email-preview-unavailable strong{color:#f8fafc;overflow-wrap:anywhere}
.email-preview-unavailable p{margin:0;line-height:1.5}
@media(max-width:620px){.email-preview-modal{padding:8px}.email-preview-dialog{width:calc(100vw - 16px);height:calc(100vh - 16px);border-radius:10px}.email-preview-header{min-height:54px;padding:7px 9px}.email-preview-header>strong{font-size:12px}.email-preview-controls{gap:4px}.email-preview-download{padding:7px 8px;font-size:11px}.email-zoom-controls button{width:28px}.email-zoom-controls .email-zoom-level{width:42px}.email-preview-stage{padding:8px}}
.app-shell .email-detail-actions{display:flex;align-items:center;gap:10px;min-height:64px;height:auto;padding:10px 20px;background:#1f2933}
.app-shell .email-detail-actions h1{margin:0;color:#f1f5f9;font:700 17px 'DM Sans',sans-serif;white-space:nowrap}
.app-shell .email-detail-actions>span{flex:1}
.app-shell .email-back-to-list{width:38px;height:38px;border:0;border-radius:50%;background:transparent;color:#dbe3eb;font-size:26px;cursor:pointer}
.app-shell .email-back-to-list:hover{background:#364450;color:#f2bd4b}
.app-shell .email-detail-actions .email-outline-action{height:36px;gap:7px;white-space:nowrap}
.app-shell .email-delete-action{font-family:'DM Sans',sans-serif;font-size:12px;cursor:pointer}
.app-shell .email-more-menu{position:relative;flex:none}
.app-shell .email-more-menu summary{width:36px;height:36px;display:grid;place-items:center;border:1px solid #465563;border-radius:9px;background:#35414d;color:#eef3f7;font-weight:800;letter-spacing:1px;cursor:pointer;list-style:none}
.app-shell .email-more-menu summary::-webkit-details-marker{display:none}
.app-shell .email-more-menu>button{position:absolute;top:42px;right:0;z-index:5;min-width:150px;padding:10px 12px;border:1px solid #465563;border-radius:8px;background:#26323e;color:#f1f5f9;text-align:left;cursor:pointer}
.app-shell .email-more-menu>button:hover{background:#364450}
.app-shell .email-detail-scroll{padding:0 40px 48px}
.app-shell .email-message-heading{margin:0 0 22px;border:1px solid #394754;border-top:0;border-radius:0 0 10px 10px;background:#26323e}
.app-shell .email-message-heading .email-sender-block{grid-template-columns:48px minmax(0,1fr) auto;align-items:center;margin:0;padding:16px 18px 12px}
.app-shell .email-message-heading .email-sender-avatar{width:48px;height:48px}
.app-shell .email-brand-stamp{display:flex;align-items:center;gap:8px;padding-left:16px;border-left:1px solid #53616d;color:#e5ad3f}
.app-shell .email-brand-stamp>span{font-size:28px}
.app-shell .email-brand-stamp strong{color:#f1f5f9;font-size:12px;line-height:1.2}
.app-shell .email-brand-stamp small{display:block;color:#aebdca;font-size:10px;font-weight:500}
.app-shell .email-recipient-details{position:relative;margin-top:3px}
.app-shell .email-recipient-details summary{width:max-content;max-width:70vw;color:#b9c5d0;font-size:12px;cursor:pointer;list-style:none}
.app-shell .email-recipient-details summary::-webkit-details-marker{display:none}
.app-shell .email-recipient-details summary::after{content:'⌄';padding-left:6px;color:#aab8c5}
.app-shell .email-recipient-details[open] dl{position:absolute;top:20px;left:0;z-index:3;min-width:300px;display:grid;gap:6px;margin:0;padding:12px;border:1px solid #465563;border-radius:8px;background:#1e2933;box-shadow:0 8px 20px #0006}
.app-shell .email-recipient-details dl div{display:grid;grid-template-columns:56px minmax(0,1fr);gap:8px;font-size:12px}
.app-shell .email-recipient-details dt{color:#aab8c5}
.app-shell .email-recipient-details dd{margin:0;color:#f1f5f9;overflow-wrap:anywhere}
.app-shell .email-message-heading .email-sender-block>time{color:#c0cbd5;font-size:12px}
.app-shell .email-detail-subject{padding:0 18px 12px}
.app-shell .email-detail-subject h2{margin:3px 0 0;color:#f1f5f9;font-size:20px;line-height:1.35}
.app-shell .email-detail-type{display:inline-block;padding:3px 8px;border-radius:12px;background:#3a4651;color:#f2bd4b;font-size:10px}
.app-shell .email-message-meta{display:flex;align-items:center;gap:0;flex-wrap:wrap;padding:10px 18px;border-top:1px solid #394754;color:#c0cbd5;font-size:11px}
.app-shell .email-message-meta>span{display:inline-flex;align-items:center;gap:6px;margin:2px 14px 2px 0;padding-right:14px;border-right:1px solid #465563}
.app-shell .email-message-meta>span:last-child{border:0}
.app-shell .email-message-meta b{color:#aebdca}
.app-shell .email-message-meta strong{padding:3px 9px;border-radius:12px;background:#4b412b;color:#f2bd4b;font-size:10px}
.app-shell .email-message-failed{color:#ffc4c4}
.app-shell .email-body{min-height:100px;padding:2px 4px 12px;color:#e3e9ef;white-space:normal;overflow-wrap:anywhere}
.app-shell .email-body-frame{display:block;width:100%;height:min(68vh,760px);min-height:320px;border:1px solid #d7e0e8;border-radius:8px;background:#f1f5f9}
.app-shell .email-body a{color:#68b4ff;text-decoration:underline;text-underline-offset:2px}
.app-shell .email-attachments{margin-top:0;padding:0 8px 8px;border:1px solid #394754;border-radius:10px;background:#26323e}
.app-shell .email-attachments h3{margin:0;padding:9px 10px;border-bottom:1px solid #394754;font-size:12px}
.app-shell .email-attachment-grid{grid-template-columns:1fr;gap:0}
.app-shell .email-attachment-card{display:grid;grid-template-columns:96px minmax(0,1fr) auto;align-items:center;gap:12px;padding:8px 10px;border:0;border-bottom:1px solid #394754;border-radius:0;background:#222d38}
.app-shell .email-attachment-card:last-child{border-bottom:0}
.app-shell .email-image-preview,.app-shell .email-media-trigger,.app-shell .email-file-icon{width:88px;height:64px;min-height:64px;border:1px solid #3b4a57;border-radius:7px;background:#18232c}
.app-shell .email-image-preview img{width:100%;height:100%;object-fit:contain}
.app-shell .email-media-trigger{display:flex}
.app-shell .email-media-trigger span{font-size:20px}
.app-shell .email-file-icon{font-size:16px}
.app-shell .email-attachment-info{min-width:0;padding:0}
.app-shell .email-attachment-info strong{font-size:12px}
.app-shell .email-attachment-actions{justify-content:flex-end;align-items:center;gap:8px;padding:0}
.app-shell .email-attachment-actions button,.app-shell .email-attachment-actions a{padding:8px 10px;border:1px solid #465563;border-radius:18px;background:#303c47;color:#e8edf2;font-size:10px;white-space:nowrap}
.app-shell .email-attachment-actions button:hover,.app-shell .email-attachment-actions a:hover{border-color:#e5ad3f;background:#3b4650;text-decoration:none}
@media(max-width:850px){.app-shell .email-detail-actions{flex-wrap:wrap}.app-shell .email-detail-actions>span{display:none}.app-shell .email-detail-actions h1{flex:1}.app-shell .email-detail-actions .email-outline-action{padding:0 10px}.app-shell .email-detail-scroll{padding:0 18px 36px}}
@media(max-width:620px){.app-shell .email-detail-actions{gap:6px;padding:8px}.app-shell .email-detail-actions h1{font-size:14px}.app-shell .email-detail-actions .email-outline-action{width:36px;justify-content:center;overflow:hidden;padding:0;font-size:0}.app-shell .email-detail-actions .email-outline-action span{font-size:16px}.app-shell .email-more-menu{display:none}.app-shell .email-message-heading .email-sender-block{grid-template-columns:40px minmax(0,1fr);padding:12px}.app-shell .email-message-heading .email-sender-avatar{width:40px;height:40px}.app-shell .email-brand-stamp{display:none}.app-shell .email-detail-subject{padding:0 12px 12px}.app-shell .email-message-meta{padding:8px 12px}.app-shell .email-message-meta>span{margin-right:8px;padding-right:8px}.app-shell .email-attachment-card{grid-template-columns:64px minmax(0,1fr);gap:8px;padding:8px}.app-shell .email-image-preview,.app-shell .email-media-trigger,.app-shell .email-file-icon{width:60px;height:54px;min-height:54px}.app-shell .email-attachment-actions{grid-column:2;justify-content:flex-start}.app-shell .email-attachment-actions button,.app-shell .email-attachment-actions a{padding:6px 8px}}
</style>
