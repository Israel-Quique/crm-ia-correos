<div class="content postal-registry-page">
@php($campaigns = $this->campaigns)
@php($campaignSummary = $this->campaignSummary)
@php($isSending = (bool) $campaignSummary->is_sending)
<div class="welcome">
    <div class="registry-page-heading">
        <span class="registry-eyebrow">MENSAJERÍA · GESTIÓN</span>
        <h1>Campañas de {{ $this->channelLabel }} @if($isSending)<span class="registry-system-badge"><i></i>Envíos activos</span>@endif</h1>
        <p>Gestiona por separado tus campañas de {{ $this->channelLabel }}. Organiza y supervisa tus envíos.</p>
    </div>
    <div class="registry-header-actions">
        @if($channel === 'email')
            <button type="button" class="secondary-btn registry-import-trigger" x-on:click="document.getElementById('registryImportCampaign').showModal()" wire:click="openImportCampaign">Importar Excel</button>
        @endif
        <button type="button" class="primary-btn registry-create-trigger" x-on:click="document.getElementById('registryCreateCampaign').showModal()" wire:click="openCreateCampaign"><span aria-hidden="true">＋</span> Crear campaña</button>
    </div>
</div>
<nav class="registry-channel-nav" aria-label="Canal de campañas">
    @foreach([
        'whatsapp' => ['label' => 'WhatsApp', 'route' => 'postal-campaigns.whatsapp'],
        'sms' => ['label' => 'SMS', 'route' => 'postal-campaigns.sms'],
        'email' => ['label' => 'Correo electrónico', 'route' => 'postal-campaigns.email'],
    ] as $channelKey => $channelTab)
        <a class="registry-channel-link {{ $channel === $channelKey ? 'active' : '' }}"
           href="{{ route($channelTab['route']) }}"
           @if($channel === $channelKey) aria-current="page" @endif>
            {{ $channelTab['label'] }}
        </a>
    @endforeach
</nav>
@if($campaignFeedback)<div class="card" role="status">{{ $campaignFeedback }}</div>@endif
@if($campaignError)<div class="card" role="alert">{{ $campaignError }}</div>@endif
<section class="registry-summary" aria-label="Resumen de campañas">
    <article class="registry-summary-card"><div class="registry-summary-label"><span>Total de registros</span><i class="summary-icon navy" aria-hidden="true">▱</i></div><strong>{{ number_format($campaignSummary->campaign_count) }}</strong><small>{{ number_format($campaignSummary->total_packages) }} {{ $channel === 'email' ? 'destinatarios' : 'paquetes' }} en campañas filtradas</small></article>
    <article class="registry-summary-card"><div class="registry-summary-label"><span>Completados</span><i class="summary-icon blue" aria-hidden="true">✓</i></div><strong>{{ number_format($campaignSummary->completed_campaigns) }}</strong><small>Campañas enviadas</small></article>
    <article class="registry-summary-card"><div class="registry-summary-label"><span>En preparación</span><i class="summary-icon yellow" aria-hidden="true">◷</i></div><strong>{{ number_format($campaignSummary->pending_messages) }}</strong><small>Mensajes pendientes</small></article>
    <article class="registry-summary-card"><div class="registry-summary-label"><span>Mensajes enviados</span><i class="summary-icon navy" aria-hidden="true">➤</i></div><strong>{{ number_format($campaignSummary->sent_messages) }}</strong><small>En todas las campañas filtradas</small></article>
</section>
<section class="registry-filters-panel">
    <div class="registry-filters-heading"><div><span class="registry-section-icon" aria-hidden="true">⌕</span><div><h2>Filtros de búsqueda</h2><p>Filtra por nombre, estado o fechas.</p></div></div><span class="result-count">{{ number_format($campaigns->total()) }} {{ $campaigns->total() === 1 ? 'resultado' : 'resultados' }}</span></div>
    <div class="registry-filters">
        <div class="registry-filter-main">
            <label>Buscar campaña
                <input class="input" type="search" wire:model.live.debounce.300ms="campaignSearch" placeholder="Ej. Campaña de bienvenida" aria-label="Buscar por nombre de campaña">
            </label>
            <label>Estado
                <select class="input" wire:model.live="campaignStatus">
                    <option value="">Todos los estados</option>
                    <option value="prepared">Preparada</option>
                    <option value="sending">Enviando</option>
                    <option value="paused">Pausada</option>
                    <option value="partial">Parcial</option>
                    <option value="sent">Enviada</option>
                    <option value="failed">Fallida</option>
                    <option value="cancelled">Cancelada</option>
                </select>
            </label>
        </div>
        <div class="registry-filter-dates">
            <div class="registry-filter-range">
                <span>Período de campaña</span>
                <div>
                    <label><input class="input" type="date" aria-label="Período de campaña desde" wire:model.live="campaignPeriodFrom"></label>
                    <label><input class="input" type="date" aria-label="Período de campaña hasta" wire:model.live="campaignPeriodTo"></label>
                </div>
            </div>
            <div class="registry-filter-range">
                <span>Fecha de creación</span>
                <div>
                    <label><input class="input" type="date" aria-label="Fecha de creación desde" wire:model.live="campaignCreatedFrom"></label>
                    <label><input class="input" type="date" aria-label="Fecha de creación hasta" wire:model.live="campaignCreatedTo"></label>
                </div>
            </div>
            <button type="button" class="secondary-btn registry-clear-filters" wire:click="clearCampaignFilters">Limpiar filtros</button>
        </div>
    </div>
    </section>
<section class="registry-table-card">
    <div class="registry-list-heading">
        <div><h2>Listado de campañas</h2><p>Selecciona una campaña para consultar sus mensajes y resultados.</p></div>
        <span class="registry-list-count">{{ number_format($campaigns->total()) }} {{ $campaigns->total() === 1 ? 'campaña' : 'campañas' }}</span>
    </div>
    <div class="registry-table-wrap" @if($isSending) wire:poll.500ms="processNextCampaignMessage" @endif><table class="registry-table"><thead><tr><th>Campaña</th><th>Rango de fechas</th><th>Departamentos</th><th>{{ $channel === 'email' ? 'Destinatarios' : 'Paquetes' }}</th><th>Mensajes</th><th>Progreso</th><th>Estado</th><th>Creada</th><th>Acciones</th></tr></thead><tbody>
@forelse($campaigns as $campaign)
@php($progress = $campaign->total ? min(100, round(($campaign->sent / $campaign->total) * 100)) : 0)
@php($campaignFrom = data_get($campaign->filters, 'from'))
@php($campaignTo = data_get($campaign->filters, 'to'))
<tr class="registry-campaign-row" wire:click="openCampaignInfo({{ $campaign->id }})" wire:keydown.enter="openCampaignInfo({{ $campaign->id }})" wire:keydown.space.prevent="openCampaignInfo({{ $campaign->id }})" tabindex="0" aria-label="Ver paquetes y mensajes de {{ $campaign->name }}" title="Selecciona para ver los paquetes y mensajes de esta campaña">
    <td>
        <span class="registry-campaign-name"><i class="{{ $campaign->status === 'sent' ? 'completed' : '' }}">{{ $campaign->status === 'sent' ? '✓' : '▱' }}</i><strong>{{ $campaign->name }}</strong></span>
        @if(data_get($campaign->promotion_snapshot, 'name'))
            <small class="registry-campaign-promotion">
                Promoción: {{ data_get($campaign->promotion_snapshot, 'name') }} · {{ data_get($campaign->promotion_snapshot, 'benefit') }}
                @if(data_get($campaign->promotion_snapshot, 'promo_code')) · Código: {{ data_get($campaign->promotion_snapshot, 'promo_code') }} @endif
            </small>
        @endif
    </td>
    <td>
        @if($campaignFrom && $campaignTo)
            {{ \Illuminate\Support\Carbon::parse($campaignFrom)->format('d/m/Y') }} - {{ \Illuminate\Support\Carbon::parse($campaignTo)->format('d/m/Y') }}
        @elseif($campaignFrom)
            Desde {{ \Illuminate\Support\Carbon::parse($campaignFrom)->format('d/m/Y') }}
        @elseif($campaignTo)
            Hasta {{ \Illuminate\Support\Carbon::parse($campaignTo)->format('d/m/Y') }}
        @else
            Todas las fechas
        @endif
    </td>
    <td class="registry-departments">
        <small>Origen: {{ data_get($campaign->filters, 'origin_department') ?: 'Todos' }}</small>
        <small>Destino: {{ data_get($campaign->filters, 'destination_department') ?: 'Todos' }}</small>
    </td>
    <td>{{ $campaign->total }}</td>
    <td>{{ $campaign->messages_count }}</td>
    <td><div class="registry-progress-display"><span class="registry-progress"><i style="width:{{ $progress }}%"></i></span><small>{{ $campaign->sent }}/{{ $campaign->total }} ({{ $progress }}%)</small></div></td>
    <td><span class="registry-status-badge status-{{ $campaign->status }}"><i></i>{{ $this->campaignStatusLabel($campaign->status) }}</span><small class="registry-state-counts">{{ $campaign->pending }} pend. · {{ $campaign->failed }} fallidos</small></td>
    <td>{{ optional($campaign->created_at)->format('d/m/Y H:i') }}</td>
    <td class="registry-actions">
        <div class="registry-action-group" x-on:click.stop x-on:keydown.stop>
            @if(in_array($campaign->channel, ['whatsapp', 'email'], true) && $campaign->pending > 0 && in_array($campaign->status, ['prepared', 'partial'], true))
                <button type="button" class="primary-btn registry-send-btn" wire:click="sendCampaign({{ $campaign->id }})" wire:confirm="¿Enviar los {{ $campaign->pending }} mensajes pendientes de esta campaña?" wire:loading.attr="disabled">▶ Enviar pendientes</button>
            @endif
            @if(in_array($campaign->channel, ['whatsapp', 'email'], true) && $campaign->status === 'sending')
                <button type="button" class="secondary-btn registry-pause-btn" wire:click="pauseCampaign({{ $campaign->id }})" wire:loading.attr="disabled">Ⅱ Pausar</button>
            @elseif(in_array($campaign->channel, ['whatsapp', 'email'], true) && $campaign->status === 'paused' && $campaign->pending > 0)
                <button type="button" class="primary-btn" wire:click="resumeCampaign({{ $campaign->id }})" wire:loading.attr="disabled">▶ Reanudar</button>
            @endif
            @if(in_array($campaign->channel, ['whatsapp', 'email'], true) && $campaign->pending > 0 && in_array($campaign->status, ['prepared', 'partial', 'sending', 'paused'], true))
                <button type="button" class="secondary-btn registry-cancel-btn" wire:click="cancelCampaign({{ $campaign->id }})" wire:confirm="¿Cancelar los envíos pendientes de esta campaña? Un mensaje que ya esté siendo enviado podría terminar; los mensajes ya enviados se conservarán." wire:loading.attr="disabled">⊗ Cancelar envíos</button>
            @endif
            @if(in_array($campaign->channel, ['whatsapp', 'email'], true) && $campaign->failed > 0)
                <button type="button" class="secondary-btn" wire:click="retryFailedCampaign({{ $campaign->id }})" wire:confirm="¿Reintentar {{ $campaign->failed }} mensaje(s) fallido(s)? Los mensajes ya enviados no se repetirán." wire:loading.attr="disabled">Reintentar fallidos</button>
            @endif
        </div>
    </td>
</tr>
@empty <tr><td colspan="9">Aún no hay campañas registradas.</td></tr>
@endforelse
</tbody></table></div>
<div class="registry-table-footer">
    <span>Mostrando {{ $campaigns->firstItem() ?? 0 }}–{{ $campaigns->lastItem() ?? 0 }} de {{ number_format($campaigns->total()) }} campañas</span>
    @if($campaigns->hasPages())
        <nav class="registry-pagination" aria-label="Paginación de campañas">
            <button type="button" class="secondary-btn" wire:click="previousPage('campaignPage')" @disabled($campaigns->onFirstPage()) aria-label="Página anterior">← Anterior</button>
            <span>Página {{ $campaigns->currentPage() }} de {{ $campaigns->lastPage() }}</span>
            <button type="button" class="secondary-btn" wire:click="nextPage('campaignPage')" @disabled(!$campaigns->hasMorePages()) aria-label="Página siguiente">Siguiente →</button>
        </nav>
    @endif
    <span>{{ number_format($campaignSummary->total_packages) }} {{ $channel === 'email' ? 'destinatarios' : 'paquetes' }} · {{ number_format($campaignSummary->pending_messages) }} pendientes</span>
</div>
</section>
<dialog id="registryCreateCampaign" class="campaign-history-modal registry-create-modal" wire:ignore.self x-effect="$wire.showCreateCampaign && !$el.open && $el.showModal()" x-on:campaign-modal-close.window="$el.close()" x-on:close="$wire.set('showCreateCampaign', false)">
    <div class="modal-head"><div><h2>Nueva campaña</h2><p>Selecciona el ámbito, filtra los paquetes actualizados hoy y configura los mensajes.</p></div><button type="button" class="modal-close" onclick="this.closest('dialog').close()" aria-label="Cerrar">×</button></div>
    <div class="registry-creator-loading" wire:loading wire:target="openCreateCampaign" role="status" aria-live="polite">
        <span class="registry-creator-spinner" aria-hidden="true"></span>
        <span>Cargando paquetes y filtros...</span>
    </div>
    @if($showCreateCampaign)
    <livewire:postal-campaign-manager :scope="$scope === 'all' ? 'nacional' : $scope" :channel="$channel" :modal-mode="true" :key="'campaign-creator-'.$scope.'-'.$channel" lazy />
    @endif
</dialog>
<dialog id="registryImportCampaign" class="campaign-history-modal registry-create-modal import-campaign-modal" wire:ignore.self x-effect="$wire.showImportCampaign && !$el.open && $el.showModal()" x-on:campaign-modal-close.window="$el.close()" x-on:close="$wire.set('showImportCampaign', false)">
    <div class="modal-head"><div><h2>Importar destinatarios</h2><p>Importa, revisa y personaliza los destinatarios de tu campaña por correo.</p></div><button type="button" class="modal-close" onclick="this.closest('dialog').close()" aria-label="Cerrar">×</button></div>
    @if($showImportCampaign)
        <livewire:postal-campaign-manager :scope="$scope === 'all' ? 'nacional' : $scope" channel="email" :modal-mode="true" import-mode="true" :key="'campaign-import-'.$scope.'-email'" lazy />
    @endif
</dialog>
@if($infoCampaignId && $this->infoCampaign)
    @php($infoCampaign = $this->infoCampaign)
    <div class="registry-info-overlay" wire:key="registry-info-overlay-{{ $infoCampaign->id }}">
        <section id="registryCampaignInfo" class="campaign-history-modal registry-info-panel" role="dialog" aria-modal="true" aria-labelledby="registry-info-title" wire:poll.2s>
            <div class="modal-head"><div><h2 id="registry-info-title">{{ $infoCampaign->name }}</h2><p>Los estados y las respuestas se actualizan automáticamente cada 2 segundos.</p></div><button type="button" class="modal-close" wire:click="closeCampaignInfo" aria-label="Cerrar">×</button></div>
            <div class="registry-info-controls">
                <input
                    class="input registry-info-search"
                    type="search"
                    wire:model.live.debounce.300ms="infoSearch"
                    placeholder="{{ $infoCampaign->channel === 'email' ? 'Buscar por correo electrónico o guía' : 'Buscar por número de paquete o celular' }}"
                    aria-label="{{ $infoCampaign->channel === 'email' ? 'Buscar por correo electrónico o guía' : 'Buscar por número de paquete o celular' }}"
                >
            </div>
            @php($infoMessageCounts = $this->infoMessageCounts)
            <div class="registry-info-summary" role="group" aria-label="Filtrar mensajes por estado">
                <button type="button" class="registry-info-summary-filter {{ $infoStatus === 'sent' ? 'is-active' : '' }}" wire:click="filterInfoStatus('sent')" aria-pressed="{{ $infoStatus === 'sent' ? 'true' : 'false' }}">
                    <strong>{{ number_format($infoMessageCounts['sent']) }}/{{ number_format($infoCampaign->total) }}</strong><small>Enviados</small>
                </button>
                <button type="button" class="registry-info-summary-filter {{ $infoStatus === 'pending' ? 'is-active' : '' }}" wire:click="filterInfoStatus('pending')" aria-pressed="{{ $infoStatus === 'pending' ? 'true' : 'false' }}">
                    <strong>{{ number_format($infoMessageCounts['pending']) }}</strong><small>Pendientes</small>
                </button>
                <button type="button" class="registry-info-summary-filter {{ $infoStatus === 'failed' ? 'is-active' : '' }}" wire:click="filterInfoStatus('failed')" aria-pressed="{{ $infoStatus === 'failed' ? 'true' : 'false' }}">
                    <strong>{{ number_format($infoMessageCounts['failed']) }}</strong><small>Fallidos</small>
                </button>
            </div>
            @php($infoMessages = $this->infoMessages)
            <div class="registry-table-wrap"><table class="registry-table"><thead><tr><th>{{ $infoCampaign->channel === 'email' ? 'Correo electrónico' : 'Guía' }}</th>@if($infoCampaign->channel !== 'email')<th>Teléfono</th>@endif<th>Mensaje</th><th>Estado / error</th><th>{{ $infoCampaign->channel === 'email' ? 'Respuesta' : 'Respondió' }}</th></tr></thead><tbody>
                @forelse($infoMessages as $message)
                    <tr class="registry-message-row" wire:key="registry-message-{{ $message->id }}" @if($infoCampaign->channel !== 'email') wire:click="openCampaignChat({{ $message->id }})" wire:keydown.enter="openCampaignChat({{ $message->id }})" wire:keydown.space.prevent="openCampaignChat({{ $message->id }})" tabindex="0" aria-label="Abrir chat del paquete {{ $message->package?->tracking_number ?? '' }}" @endif>
                        <td>
                            @if($infoCampaign->channel === 'email')
                                @if(trim((string) $message->email) !== '')
                                    {{ trim($message->email) }}
                                @else
                                    <strong class="registry-email-missing">No se envió: Sin correo asignado</strong>
                                    @if($message->package?->tracking_number)
                                        <small class="registry-email-context">Guía: {{ $message->package->tracking_number }}</small>
                                    @endif
                                    @if($message->package?->recipient)
                                        <small class="registry-email-context">Destinatario: {{ $message->package->recipient }}</small>
                                    @endif
                                @endif
                            @else
                                {{ $message->package?->tracking_number ?? '—' }}
                            @endif
                        </td>
                        @if($infoCampaign->channel !== 'email')<td>{{ $message->phone ?: '—' }}</td>@endif
                        <td class="message-cell">
                            @if($infoCampaign->channel === 'email')
                                <strong>{{ $message->email_subject ?: $infoCampaign->email_subject ?: $infoCampaign->name }}</strong>
                                <small>{{ $this->campaignMessagePreview($message) }}</small>
                            @else
                                {{ $message->message }}
                            @endif
                        </td>
                        <td>{{ $this->messageStatusLabel($message->status) }}@if($message->error_message)<small class="registry-message-error">{{ $message->error_message }}</small>@endif</td>
                        <td class="reply-check"><span class="{{ $message->has_reply ? 'registry-replied' : 'registry-no-reply' }}">{{ $infoCampaign->channel === 'email' ? 'No disponible' : ($message->has_reply ? 'Sí · Respondió' : 'No') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $infoCampaign->channel === 'email' ? 4 : 5 }}">No hay mensajes que coincidan con la búsqueda y el estado seleccionados.</td></tr>
                @endforelse
            </tbody></table></div>
            <div class="registry-message-pagination" aria-label="Paginación de mensajes">
                <small>Mostrando {{ $infoMessages->firstItem() ?? 0 }}–{{ $infoMessages->lastItem() ?? 0 }} de {{ $infoMessages->total() }} mensajes</small>
                <div>
                    <button type="button" class="secondary-btn" wire:click="previousInfoPage" @disabled(!$infoMessages->previousPageUrl()) aria-label="Página anterior">Anterior</button>
                    <span>Página {{ $infoMessages->currentPage() }} de {{ $infoMessages->lastPage() }}</span>
                    <button type="button" class="secondary-btn" wire:click="nextInfoPage" @disabled(!$infoMessages->nextPageUrl()) aria-label="Página siguiente">Siguiente</button>
                </div>
            </div>
        </section>
    </div>
@endif
<style>
    .postal-registry-page{gap:20px;padding-top:28px;padding-bottom:38px;color:#18324b}
    .postal-registry-page .welcome{position:relative;overflow:hidden;align-items:center;gap:20px;min-height:150px;margin:0;padding:26px 30px;border:1px solid #d5e0eb;border-left:4px solid #e3aa28;border-radius:18px;background:linear-gradient(115deg,#fff 0%,#f6f9fc 68%,#fff8e6 100%);box-shadow:0 10px 28px #17365d0b}
    .postal-registry-page .welcome:after{position:absolute;top:-95px;right:180px;width:260px;height:260px;border:1px solid #dbe5ef;border-radius:50%;content:"";pointer-events:none}
    .registry-page-heading{position:relative;z-index:1}
    .registry-eyebrow{display:block;margin-bottom:8px;color:#98701a;font-size:10px;font-weight:800;letter-spacing:.14em}
    .postal-registry-page .welcome h1{display:flex;align-items:center;flex-wrap:wrap;gap:12px;margin:0;color:#102a43;font-size:clamp(25px,3vw,34px);letter-spacing:-.04em}
    .postal-registry-page .welcome p{max-width:560px;margin:8px 0 0;color:#64788b;font-size:13px;line-height:1.55}
    .postal-registry-page .registry-create-trigger{position:relative;z-index:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;flex:none;min-height:44px;padding:0 18px;border:1px solid #e1ad2b;border-radius:11px;background:linear-gradient(135deg,#fbd34d,#f3bd30);color:#182a3b;box-shadow:0 5px 12px #c28b1e2b;transition:transform .18s ease,box-shadow .18s ease}
    .postal-registry-page .registry-create-trigger:hover{transform:translateY(-1px);box-shadow:0 8px 18px #c28b1e45}
    .registry-channel-nav{display:flex;gap:8px;padding:6px;border:1px solid #dfe7ef;border-radius:13px;background:#f5f8fb}
    .registry-channel-link{display:flex;flex:1;align-items:center;justify-content:center;min-height:42px;padding:8px 12px;border:1px solid transparent;border-radius:9px;color:#526b80;font-size:12px;font-weight:700;text-align:center;text-decoration:none;transition:background .15s ease,color .15s ease,border-color .15s ease}
    .registry-channel-link:hover{background:#eaf0f5;color:#18324b}
    .registry-channel-link.active{border-color:#e4bd5c;background:#fff;color:#102a43;box-shadow:0 2px 6px #17365d0d}
    .registry-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
    .registry-summary-card{position:relative;min-width:0;padding:18px 19px;border:1px solid #e0e8ef;border-radius:14px;background:#fff;box-shadow:0 5px 16px #17365d08}
    .registry-summary-card:before{position:absolute;inset:0 auto 0 0;width:3px;border-radius:14px 0 0 14px;background:#d9a625;content:""}
    .registry-summary-label{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#60758a;font-size:11px;font-weight:700}
    .registry-summary-label .summary-icon{display:grid;width:31px;height:31px;place-items:center;flex:none;border-radius:10px;background:#edf3f8;color:#284968;font-size:14px;font-style:normal}
    .registry-summary-label .summary-icon.blue{background:#e8f2ff;color:#3478d4}
    .registry-summary-label .summary-icon.yellow{background:#fff5d8;color:#a86f00}
    .registry-summary-card>strong{display:block;margin:11px 0 3px;color:#102a43;font:700 29px 'Space Grotesk',sans-serif;letter-spacing:-.045em}
    .registry-summary-card>small{display:block;overflow:hidden;color:#8191a1;font-size:11px;text-overflow:ellipsis;white-space:nowrap}
    .registry-filters-panel,.registry-table-card{min-width:0;overflow:hidden;border:1px solid #dfe7ef;border-radius:15px;background:#fff;box-shadow:0 7px 22px #17365d09}
    .registry-filters-panel{padding:18px}
    .registry-filters-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:14px}
    .registry-filters-heading>div{display:flex;align-items:center;gap:11px}
    .registry-section-icon{display:grid;width:38px;height:38px;place-items:center;border:1px solid #e5ebf1;border-radius:11px;background:#f5f8fb;color:#506c86;font-size:23px}
    .registry-filters-heading h2,.registry-list-heading h2{margin:0;color:#16324d;font-size:15px}
    .registry-filters-heading p,.registry-list-heading p{margin:4px 0 0;color:#8291a1;font-size:11px}
    .registry-filters-heading .result-count,.registry-list-count{flex:none;padding:7px 10px;border:1px solid #e2eaf1;border-radius:999px;background:#f7f9fb;color:#566c80;font-size:11px;font-weight:700}
    .postal-registry-page .registry-filters{gap:13px;margin:0;padding:0;border:0;border-radius:0;background:transparent}
    .postal-registry-page .registry-filter-main{grid-template-columns:minmax(0,1.8fr) minmax(210px,.8fr);gap:12px}
    .postal-registry-page .registry-filter-main>label,.postal-registry-page .registry-filter-range{color:#576e82;font-size:11px}
    .postal-registry-page .registry-filter-main .input,.postal-registry-page .registry-filter-range .input{height:42px;border:1px solid #dbe4ec;border-radius:9px;background:#fff;color:#17365d;box-shadow:none}
    .postal-registry-page .registry-filter-main .input:focus,.postal-registry-page .registry-filter-range .input:focus{border-color:#d6a11e;box-shadow:0 0 0 3px #f6d56540}
    .postal-registry-page .registry-filter-range>div{gap:9px}
    .postal-registry-page .registry-clear-filters{height:42px;border-color:#d6e0e9;border-radius:9px;color:#48647e;font-size:11px;font-weight:700}
    .registry-table-card{padding:0}
    .registry-list-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 20px;border-bottom:1px solid #e6edf3}
    .registry-table-wrap{max-height:min(65vh,760px);overflow:auto}
    .postal-registry-page .registry-table{width:100%;min-width:1120px;border-collapse:separate;border-spacing:0;color:#284968;font-size:11px}
    .postal-registry-page .registry-table th{position:sticky;top:0;z-index:2;padding:12px 11px;border-bottom:1px solid #dfe7ef;background:#f5f8fb;color:#63788c;font-size:10px;font-weight:800;letter-spacing:.045em;text-transform:uppercase;white-space:nowrap}
    .postal-registry-page .registry-table td{padding:13px 11px;border-bottom:1px solid #edf1f5;background:#fff;color:#36516b;vertical-align:middle}
    .postal-registry-page .registry-table tbody tr:nth-child(even) td{background:#fbfcfd}
    .postal-registry-page .registry-table tbody tr:hover td{background:#f5f9fc}
    .postal-registry-page .registry-table tbody tr:last-child td{border-bottom:0}
    .registry-campaign-name{display:flex;align-items:center;gap:8px;min-width:145px}
    .registry-campaign-name strong{color:#183750;font-size:12px;line-height:1.4}
    .registry-campaign-name>i{display:grid;width:25px;height:25px;place-items:center;flex:none;border:1px solid #dce6ee;border-radius:8px;background:#f4f7fa;color:#617991;font-size:12px;font-style:normal}
    .registry-campaign-name>i.completed{border-color:#ccebdc;background:#eaf8f0;color:#16804b}
    .registry-campaign-promotion{max-width:230px;margin:6px 0 0 33px;color:#0f766e;font-size:10px;line-height:1.45}
    .postal-registry-page .registry-departments{min-width:130px}
    .postal-registry-page .registry-departments small{padding:2px 0;color:#6b8093;font-size:10px}
    .registry-progress{display:block;width:94px;height:7px;margin:0;border-radius:99px;background:#e7edf2}
    .registry-progress i{border-radius:99px;background:linear-gradient(90deg,#d9a522,#1a9b70)}
    .registry-progress-display small{color:#718599;font-size:10px;white-space:nowrap}
    .registry-status-badge{display:inline-flex;align-items:center;gap:6px;padding:5px 8px;border:1px solid #e1e9ef;border-radius:999px;background:#f7f9fb;color:#526b80;font-size:10px;font-weight:700;white-space:nowrap}
    .registry-status-badge i{width:6px;height:6px;border-radius:50%;background:#91a1af}
    .registry-status-badge.status-sending,.registry-status-badge.status-running{border-color:#cbe9dc;background:#effaf4;color:#177647}
    .registry-status-badge.status-sending i,.registry-status-badge.status-running i{background:#20a365;box-shadow:0 0 0 3px #20a36522}
    .registry-status-badge.status-failed{border-color:#f3d4d4;background:#fff5f5;color:#b43e3e}
    .registry-status-badge.status-failed i{background:#d64b4b}
    .registry-state-counts{color:#8191a1;font-size:10px}
    .registry-actions{min-width:260px}
    .registry-action-group{min-width:250px;gap:6px}
    .registry-actions .primary-btn,.registry-actions .secondary-btn{border-radius:8px}
    .registry-table-footer{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:13px 18px;border-top:1px solid #e6edf3;color:#74879a;font-size:10px}
    .registry-pagination{display:flex;align-items:center;gap:9px}
    .registry-pagination .secondary-btn{width:auto;min-height:32px;padding:6px 10px;border-radius:8px;font-size:10px}
    .postal-registry-page .card[role="status"],.postal-registry-page .card[role="alert"]{margin:0;border-radius:11px}
    @media(max-width:1100px){.registry-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.postal-registry-page .registry-filter-dates{grid-template-columns:repeat(2,minmax(0,1fr))}.postal-registry-page .registry-clear-filters{grid-column:1/-1;justify-self:start}}
    @media(max-width:500px){.registry-channel-nav{gap:4px;padding:4px}.registry-channel-link{min-height:40px;padding:6px 4px;font-size:10px}}
    @media(max-width:700px){.postal-registry-page{gap:14px;padding:18px 12px 28px}.postal-registry-page .welcome{align-items:flex-start;flex-direction:column;gap:17px;min-height:0;padding:20px}.postal-registry-page .welcome:after{right:-135px}.postal-registry-page .welcome h1{font-size:26px}.postal-registry-page .registry-create-trigger{width:100%}.registry-summary{gap:9px}.registry-summary-card{padding:14px 13px}.registry-summary-card>strong{font-size:25px}.registry-summary-label{align-items:flex-start;font-size:10px}.registry-summary-label .summary-icon{width:27px;height:27px}.registry-filters-panel{padding:14px}.registry-filters-heading{align-items:flex-start}.registry-filters-heading>div{align-items:flex-start}.registry-section-icon{width:33px;height:33px;flex:none}.registry-filters-heading h2{font-size:14px}.registry-filters-heading .result-count{padding:6px 8px;font-size:10px}.postal-registry-page .registry-filter-main,.postal-registry-page .registry-filter-dates{grid-template-columns:minmax(0,1fr)}.postal-registry-page .registry-filter-dates{gap:12px}.postal-registry-page .registry-clear-filters{grid-column:auto;width:100%}.registry-list-heading{align-items:flex-start;padding:15px}.registry-table-footer{align-items:flex-start;flex-direction:column;padding:13px 15px}.registry-pagination{width:100%;justify-content:space-between}.registry-pagination .secondary-btn{width:auto}}
    @media(max-width:380px){.registry-summary-card{padding:12px 10px}.registry-summary-card>small{font-size:10px}.registry-summary-label .summary-icon{display:none}.registry-filters-heading .result-count{max-width:92px;text-align:center}}
    body.night-mode .postal-registry-page .welcome,body.dark .postal-registry-page .welcome,body.theme-dark .postal-registry-page .welcome{border-color:#334766;border-left-color:#facc15;background:linear-gradient(115deg,#111f30,#18283a 70%,#242c32)}
    body.night-mode .postal-registry-page .welcome h1,body.dark .postal-registry-page .welcome h1,body.theme-dark .postal-registry-page .welcome h1{color:#f8fafc}
    body.night-mode .postal-registry-page .welcome p,body.dark .postal-registry-page .welcome p,body.theme-dark .postal-registry-page .welcome p{color:#aabbd0}
    body.night-mode .registry-channel-nav,body.dark .registry-channel-nav,body.theme-dark .registry-channel-nav{border-color:#263858;background:#111f33}
    body.night-mode .registry-channel-link,body.dark .registry-channel-link,body.theme-dark .registry-channel-link{color:#b4c3d2}
    body.night-mode .registry-channel-link:hover,body.dark .registry-channel-link:hover,body.theme-dark .registry-channel-link:hover{background:#182a40;color:#f1f5f9}
    body.night-mode .registry-channel-link.active,body.dark .registry-channel-link.active,body.theme-dark .registry-channel-link.active{border-color:#8b6a1a;background:#24344a;color:#f8fafc}
    body.night-mode .registry-summary-card,body.dark .registry-summary-card,body.theme-dark .registry-summary-card,body.night-mode .registry-filters-panel,body.dark .registry-filters-panel,body.theme-dark .registry-filters-panel,body.night-mode .registry-table-card,body.dark .registry-table-card,body.theme-dark .registry-table-card{border-color:#263858;background:#0f1b2d}
    body.night-mode .registry-summary-card>strong,body.dark .registry-summary-card>strong,body.theme-dark .registry-summary-card>strong,body.night-mode .registry-filters-heading h2,body.dark .registry-filters-heading h2,body.theme-dark .registry-filters-heading h2,body.night-mode .registry-list-heading h2,body.dark .registry-list-heading h2,body.theme-dark .registry-list-heading h2,body.night-mode .registry-campaign-name strong,body.dark .registry-campaign-name strong,body.theme-dark .registry-campaign-name strong{color:#f1f5f9}
    body.night-mode .registry-summary-label,body.dark .registry-summary-label,body.theme-dark .registry-summary-label,body.night-mode .registry-summary-card>small,body.dark .registry-summary-card>small,body.theme-dark .registry-summary-card>small,body.night-mode .registry-filters-heading p,body.dark .registry-filters-heading p,body.theme-dark .registry-filters-heading p,body.night-mode .registry-list-heading p,body.dark .registry-list-heading p,body.theme-dark .registry-list-heading p{color:#9aafc4}
    body.night-mode .postal-registry-page .registry-filters,body.dark .postal-registry-page .registry-filters,body.theme-dark .postal-registry-page .registry-filters{border:0;background:transparent}
    body.night-mode .postal-registry-page .registry-filter-main>label,body.dark .postal-registry-page .registry-filter-main>label,body.theme-dark .postal-registry-page .registry-filter-main>label,body.night-mode .postal-registry-page .registry-filter-range,body.dark .postal-registry-page .registry-filter-range,body.theme-dark .postal-registry-page .registry-filter-range{color:#b4c3d2}
    body.night-mode .postal-registry-page .registry-filter-main .input,body.dark .postal-registry-page .registry-filter-main .input,body.theme-dark .postal-registry-page .registry-filter-main .input,body.night-mode .postal-registry-page .registry-filter-range .input,body.dark .postal-registry-page .registry-filter-range .input,body.theme-dark .postal-registry-page .registry-filter-range .input{border-color:#405472;background:#111c31;color:#f8fafc}
    body.night-mode .registry-filters-heading .result-count,body.dark .registry-filters-heading .result-count,body.theme-dark .registry-filters-heading .result-count,body.night-mode .registry-list-count,body.dark .registry-list-count,body.theme-dark .registry-list-count{border-color:#334766;background:#18253d;color:#cbd5e1}
    body.night-mode .registry-section-icon,body.dark .registry-section-icon,body.theme-dark .registry-section-icon{border-color:#334766;background:#18253d;color:#cbd5e1}
    body.night-mode .postal-registry-page .registry-table th,body.dark .postal-registry-page .registry-table th,body.theme-dark .postal-registry-page .registry-table th{border-bottom-color:#334766;background:#18253d;color:#aebfd0}
    body.night-mode .postal-registry-page .registry-table td,body.dark .postal-registry-page .registry-table td,body.theme-dark .postal-registry-page .registry-table td{border-bottom-color:#263858;background:#0f1b2d;color:#cbd8e5}
    body.night-mode .postal-registry-page .registry-table tbody tr:nth-child(even) td,body.dark .postal-registry-page .registry-table tbody tr:nth-child(even) td,body.theme-dark .postal-registry-page .registry-table tbody tr:nth-child(even) td{background:#111f33}
    body.night-mode .postal-registry-page .registry-table tbody tr:hover td,body.dark .postal-registry-page .registry-table tbody tr:hover td,body.theme-dark .postal-registry-page .registry-table tbody tr:hover td{background:#182a40}
    body.night-mode .registry-campaign-name>i,body.dark .registry-campaign-name>i,body.theme-dark .registry-campaign-name>i{border-color:#334766;background:#18253d;color:#cbd5e1}
    body.night-mode .registry-list-heading,body.dark .registry-list-heading,body.theme-dark .registry-list-heading,body.night-mode .registry-table-footer,body.dark .registry-table-footer,body.theme-dark .registry-table-footer{border-color:#263858;color:#9aafc4}
    body.night-mode .postal-registry-page .registry-clear-filters,body.dark .postal-registry-page .registry-clear-filters,body.theme-dark .postal-registry-page .registry-clear-filters{border-color:#405472;background:#111c31;color:#dbe5f0}
    @media(prefers-reduced-motion:reduce){.postal-registry-page .registry-create-trigger{transition:none}}
    .registry-state-counts,.registry-message-error{display:block;margin-top:4px;color:#dc2626;font-size:.78rem}
    .registry-campaign-promotion{display:block;margin-top:4px;color:#0f766e;font-size:.78rem}
    .registry-email-missing{display:block;color:#fecaca}
    .registry-email-context{display:block;margin-top:3px;color:#cbd5e1;font-size:.75rem}
    .registry-campaign-row{cursor:pointer}
    .registry-campaign-row:hover{background:rgba(96,165,250,.08)}
    .registry-campaign-row:focus-visible{outline:2px solid #3b82f6;outline-offset:-2px}
    .registry-actions{min-width:330px}
    .registry-action-group{display:flex;align-items:center;flex-wrap:wrap;gap:7px;min-width:280px}
    .registry-progress-display{display:grid;gap:6px;color:inherit;text-align:left}
    .registry-info-summary{display:flex;flex-wrap:wrap;gap:18px;padding:14px 18px;color:#526b87}
    .registry-message-pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 18px;color:#526b87}
    .registry-message-pagination>div{display:flex;align-items:center;gap:10px}
    .registry-message-pagination .secondary-btn{margin:0;padding:7px 10px}
    .registry-message-pagination .secondary-btn:disabled{opacity:.5;cursor:not-allowed}
    .registry-info-summary strong{color:#102a4c}
    .registry-info-overlay{position:fixed;inset:0;z-index:10000;display:grid;place-items:center;padding:16px;background:#02061799}
    .registry-info-panel{position:relative;width:min(1100px,94vw);max-height:calc(100vh - 32px);margin:0;overflow:auto}
    .registry-message-row{animation:registry-message-appear .4s ease-out both}
    .registry-message-row{cursor:pointer}
    .registry-message-row:hover{background:rgba(96,165,250,.08)}
    .registry-message-row:focus-visible{outline:2px solid #3b82f6;outline-offset:-2px}
    .registry-replied{color:#15803d;font-weight:600}
    .registry-no-reply{color:#64748b}
    @keyframes registry-message-appear{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
    @media(prefers-reduced-motion:reduce){.registry-message-row{animation:none}}
    .registry-actions .primary-btn,.registry-actions .secondary-btn{margin:0;padding:8px 11px;font-size:11px;white-space:nowrap}
    .registry-actions .registry-cancel-btn{color:#b45309;border-color:#f59e0b}
    .registry-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-left:auto}
    .registry-header-actions .primary-btn,.registry-header-actions .secondary-btn{margin:0;white-space:nowrap}
    .registry-creator-loading{min-height:180px;display:flex;align-items:center;justify-content:center;gap:12px;padding:24px;color:#526b87}
    .registry-creator-spinner{width:20px;height:20px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;animation:registry-creator-spin .8s linear infinite}
    @keyframes registry-creator-spin{to{transform:rotate(360deg)}}
    @media(prefers-reduced-motion:reduce){.registry-creator-spinner{animation:none}}
    .registry-create-modal{position:fixed;inset:50% auto auto 50%;transform:translate(-50%,-50%);margin:0;width:min(980px,calc(100vw - 32px));height:min(880px,calc(100dvh - 32px));max-height:calc(100dvh - 32px);overflow:hidden;overscroll-behavior:contain}
    .registry-create-modal[open]{display:flex;flex-direction:column}
    @media(max-width:700px){.registry-header-actions{width:100%;margin-left:0}.registry-header-actions>*{flex:1}}
    .registry-create-modal{background:#fff;color:#17365d;border-color:#d5e0eb;color-scheme:light}
    .registry-create-modal .modal-head{position:relative;top:auto;z-index:3;flex:none;background:#f8fafc;border-bottom-color:#e1e8f0}
    .registry-create-modal>.registry-creator-loading{flex:1;min-height:180px}
    .registry-create-modal .modal-head h2{color:#102a4c}
    .registry-create-modal .modal-head p{color:#647d97}
    .registry-create-modal .modal-close{color:#284968}
    .registry-create-modal .postal-campaign-creator{flex:1 1 auto;min-height:0;overflow:hidden;padding:0;color:#284968}
    .registry-create-modal .campaign-modal-form{display:flex;flex-direction:column;height:100%;min-height:0}
    .registry-create-modal .campaign-modal-scroll{flex:1 1 auto;min-height:0;overflow:auto;padding:20px;overscroll-behavior:contain}
    .registry-create-modal .campaign-filters{margin:0 0 14px;background:#f8fafc;border-color:#dbe4ee;color:#284968}
    .registry-create-modal .campaign-filters .card-title h3,.registry-create-modal .campaign-builder h3{color:#102a4c}
    .registry-create-modal .campaign-filter-heading{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);align-items:center;gap:14px;margin-bottom:14px}
    .registry-create-modal .campaign-filter-intro{min-width:0}
    .registry-create-modal .campaign-filter-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:center;gap:8px 12px;min-width:0}
    .registry-create-modal .campaign-package-count,.registry-create-modal .sync-completed-label{display:block;min-width:0;color:#647d97;font-size:12px;line-height:1.45}
    .registry-create-modal .campaign-package-count{font-weight:700}
    .registry-create-modal .sync-completed-label{overflow-wrap:anywhere}
    .registry-create-modal .sync-now-button{grid-column:1/-1;justify-self:start;min-width:0;margin:0;padding:8px 11px;font-size:11px}
    .registry-create-modal .campaign-filters .filter-help{color:#647d97}
    .registry-create-modal .campaign-event-buttons{display:flex;flex-wrap:wrap;align-items:center;gap:7px;margin:12px 0}
    .registry-create-modal .campaign-event-buttons-label{flex-basis:100%;color:#526b87;font-size:12px;font-weight:600}
    .registry-create-modal .campaign-event-button{margin:0;padding:7px 10px;font-size:11px}
    .registry-create-modal .campaign-event-button.is-active{border-color:#d99a00;background:#fffbeb;color:#805b00}
    .registry-create-modal .campaign-builder{padding:16px;background:#f8fafc;border-color:#dbe4ee;color:#284968}
    .registry-create-modal .campaign-builder h3{margin:0 0 14px;font-size:15px}
    .registry-create-modal .campaign-builder-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .registry-create-modal .campaign-builder label{display:grid;grid-template-columns:minmax(0,1fr);align-content:start;gap:7px;min-width:0;line-height:1.4}
    .registry-create-modal .campaign-builder label .input{width:100%;min-width:0;min-height:44px}
    .registry-create-modal .campaign-builder label small{font-size:11px;line-height:1.45}
    .registry-create-modal .campaign-builder .campaign-duration-field{grid-column:2}
    .registry-create-modal .campaign-builder label,.registry-create-modal .campaign-filters label{color:#284968}
    .registry-create-modal .campaign-builder small,.registry-create-modal .campaign-mode-help{color:#526b87}
    .registry-create-modal .input,.registry-create-modal select.input,.registry-create-modal textarea.input{background:#fff;color:#17365d;border-color:#cbd8e5;color-scheme:light}
    .registry-create-modal select.input option{background:#fff;color:#17365d}
    .registry-create-modal .secondary-btn{background:#fff;color:#294866;border-color:#cbd8e5}
    .registry-create-modal .campaign-modal-actions{position:relative;z-index:4;display:flex;flex:none;justify-content:flex-end;gap:8px;margin:0;padding:12px 20px;border-top:1px solid #3a5061;background:#253847}
    .registry-create-modal .campaign-modal-actions .primary-btn,.registry-create-modal .campaign-modal-actions .secondary-btn{margin:0}
    .registry-create-modal .campaign-modal-actions .primary-btn,.registry-create-modal .campaign-modal-actions .secondary-btn{min-height:40px;padding:0 16px}
    body.night-mode .postal-registry-page .registry-create-modal{background:#0d172b;color:#e2e8f0;border-color:#334766;color-scheme:dark}
    body.night-mode .postal-registry-page .registry-create-modal .modal-head{background:#0d172b;border-bottom-color:#263858}
    body.night-mode .postal-registry-page .registry-create-modal .modal-head h2,body.night-mode .postal-registry-page .registry-create-modal .campaign-filters .card-title h3,body.night-mode .postal-registry-page .registry-create-modal .campaign-builder h3{color:#f8fafc}
    body.night-mode .postal-registry-page .registry-create-modal .modal-head p,body.night-mode .postal-registry-page .registry-create-modal .campaign-filters .card-title span,body.night-mode .postal-registry-page .registry-create-modal .campaign-filters .filter-help,body.night-mode .postal-registry-page .registry-create-modal .campaign-builder small{color:#aabbd0}
    body.night-mode .postal-registry-page .registry-create-modal .modal-close,body.night-mode .postal-registry-page .registry-create-modal .campaign-builder label,body.night-mode .postal-registry-page .registry-create-modal .campaign-filters label{color:#dbe5f0}
    body.night-mode .postal-registry-page .registry-create-modal .campaign-event-buttons-label{color:#aabbd0}
    body.night-mode .postal-registry-page .registry-create-modal .campaign-event-button.is-active{border-color:#d99a00;background:#3a2b0b;color:#fde68a}
    body.night-mode .postal-registry-page .registry-create-modal .campaign-filters,body.night-mode .postal-registry-page .registry-create-modal .campaign-builder{background:#111c31;border-color:#263858;color:#e2e8f0}
    body.night-mode .postal-registry-page .registry-create-modal .input,body.night-mode .postal-registry-page .registry-create-modal select.input,body.night-mode .postal-registry-page .registry-create-modal textarea.input{background:#0b1424;color:#f8fafc;border-color:#405472;color-scheme:dark}
    body.night-mode .postal-registry-page .registry-create-modal select.input option{background:#0b1424;color:#f8fafc}
    body.night-mode .postal-registry-page .registry-create-modal .secondary-btn{background:#111c31;color:#dbe5f0;border-color:#405472}
    body.night-mode .postal-registry-page .registry-create-modal .campaign-package-count,body.night-mode .postal-registry-page .registry-create-modal .sync-completed-label{color:#aabbd0}
    body.night-mode .postal-registry-page .registry-info-summary{color:#aabbd0}
    body.night-mode .postal-registry-page .registry-message-pagination{color:#aabbd0}
    body.night-mode .postal-registry-page .registry-info-summary strong{color:#f8fafc}
    body.night-mode .postal-registry-page .registry-replied{color:#86efac}
    body.night-mode .postal-registry-page .registry-no-reply{color:#aabbd0}
    @media(max-width:1100px){.registry-table{min-width:1100px}}
    @media(max-width:900px){.registry-create-modal .campaign-filter-heading{grid-template-columns:minmax(0,1fr)}.registry-create-modal .campaign-filter-meta{grid-template-columns:repeat(2,minmax(0,1fr))}.registry-create-modal .filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:700px){.registry-create-trigger{margin:12px 0 0}.registry-create-modal{width:calc(100vw - 20px);height:calc(100dvh - 20px);max-height:calc(100dvh - 20px)}.registry-create-modal .campaign-modal-scroll{padding:12px}.registry-create-modal .campaign-builder-grid,.registry-create-modal .filter-grid,.registry-create-modal .campaign-filter-meta{grid-template-columns:1fr}.registry-create-modal .campaign-builder .campaign-duration-field{grid-column:auto}.registry-create-modal .campaign-filters,.registry-create-modal .campaign-builder{padding:14px}.registry-create-modal .campaign-modal-actions{padding:12px;flex-wrap:wrap}.registry-message-pagination{align-items:flex-start;flex-direction:column}}
    body.night-mode .registry-state-counts,body.night-mode .registry-message-error{color:#fca5a5}
    body.night-mode .registry-actions .registry-cancel-btn{color:#fcd34d;border-color:#b45309}
</style>
</div>
