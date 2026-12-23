@extends('layouts.crm', ['title' => 'Configuraciones · Conversa OS'])
@php($updates = \App\Models\PostalPackage::whereNotNull('last_synced_at')->latest('last_synced_at')->limit(5)->get())
@php($nationalSync = \App\Models\PostalPackage::where('scope', 'nacional')->whereNotNull('last_synced_at')->latest('last_synced_at')->first())
@php($internationalSync = \App\Models\PostalPackage::where('scope', 'internacional')->whereNotNull('last_synced_at')->latest('last_synced_at')->first())
@php($syncEnabled = (bool) ((int) (\Illuminate\Support\Facades\DB::table('app_settings')->where('key', 'postal_sync_enabled')->value('value') ?? 1)))
@php($syncIsFresh = fn ($package) => $syncEnabled)
@php($campaignCategoryVisibility = app(\App\Services\PostalCampaignCategoryVisibility::class))
@php($campaignCategorySettings = $campaignCategoryVisibility->settings())
@php($campaignChannels = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Correo electrónico'])
@php($campaignScopes = ['nacional' => 'Nacional', 'internacional' => 'Internacional'])
@section('content')
<main class="content settings-page">
<div class="welcome"><div><h1>Configuraciones  </h1><p>Controla el comportamiento del CRM y revisa las actualizaciones de paquetes.</p></div></div>
<div class="settings-grid">
@include('components.system-preferences')
<section class="card settings-card services"><div class="settings-heading"><div class="settings-icon">⌘</div><div><h2>Estado de servicios</h2><p>Conexiones utilizadas por Conversa OS.</p></div></div><div class="service-status-grid"><div class="service-status"><div class="status-ring green">◉</div><strong>Base de datos PostgreSQL</strong><b>– Conectada</b></div><div class="service-status"><div class="status-ring yellow">API</div><strong>Sincronización API</strong><b>– Programada</b></div></div><div class="service-info"><span>Sincronización CRM:</span><strong>cada 5 minutos</strong></div></section>
</div>
@if(session('campaignCategoriesSaved'))<div class="card campaign-category-saved" role="status">{{ session('campaignCategoriesSaved') }}</div>@endif
<section class="card campaign-category-settings">
    <div class="card-title">
        <div>
            <h2>Categorías visibles en campañas</h2>
            <p class="filter-help">Configura por canal y ámbito qué categorías aparecen como filtros en “Nueva campaña”.</p>
        </div>
    </div>
    <p class="campaign-category-help">Las categorías seleccionadas aparecen como botones y pueden filtrar los paquetes incluidos en la campaña. “Todos” sigue incluyendo todos los paquetes elegibles.</p>
    <form method="POST" action="{{ route('settings.campaign-categories') }}">
        @csrf
        <div class="campaign-category-grid">
            @foreach($campaignChannels as $channel => $channelLabel)
                @foreach($campaignScopes as $scope => $scopeLabel)
                    <fieldset class="campaign-category-group">
                        <legend>{{ $channelLabel }} · {{ $scopeLabel }}</legend>
                        <div class="campaign-category-options">
                            @foreach($campaignCategoryVisibility->categoriesForScope($scope) as $category)
                                <label>
                                    <input
                                        type="checkbox"
                                        name="categories[{{ $channel }}][{{ $scope }}][]"
                                        value="{{ $category }}"
                                        @checked(in_array($category, $campaignCategorySettings[$channel][$scope], true))
                                    >
                                    <span>{{ $category }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            @endforeach
        </div>
        @if($errors->has('categories'))
            <p class="campaign-category-error" role="alert">{{ $errors->first('categories') }}</p>
        @endif
        <button class="primary-btn" type="submit">Guardar categorías</button>
    </form>
</section>
<section class="card update-log-card"><div class="card-title"><div><h2>Registro de actualizaciones de paquetes</h2><p class="filter-help">Últimos cambios recibidos desde SIOP y SITRA.</p></div><span class="result-count">{{ $updates->count() }} registros</span></div><div class="update-log-table"><table><thead><tr><th>Guía</th><th>Origen</th><th>Teléfono origen</th><th>Teléfono destino</th><th>Evento</th><th>Actualizado</th></tr></thead><tbody>@forelse($updates as $package)<tr><td>{{ $package->tracking_number ?: '—' }}</td><td>{{ strtoupper($package->source) }}</td><td>{{ $package->origin_phone ?: '—' }}</td><td>{{ $package->phone ?: '—' }}</td><td>{{ $package->current_event ?: 'Sin evento' }}</td><td>{{ optional($package->last_synced_at)->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="6" class="empty-log">Todavía no hay actualizaciones registradas.</td></tr>@endforelse</tbody></table></div></section>
<style>
.settings-page .welcome{margin-bottom:18px}.settings-page .settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.settings-page .card{background:#0d172b;border:1px solid #263858;color:#f8fafc}.settings-card{padding:18px}.settings-heading{display:flex;align-items:center;gap:10px;border-bottom:1px solid #263858;padding-bottom:12px}.settings-heading h2{font-size:15px;margin:0}.settings-heading p{color:#94a3b8;font-size:12px;margin:3px 0 0}.settings-icon{width:28px;height:28px;display:grid;place-items:center;color:#dbeafe}.setting-row{display:flex;align-items:center;gap:10px;padding:9px;margin:8px 0;border:1px solid #263858;border-radius:9px;background:#111c31;cursor:pointer}.setting-icon{width:28px;height:28px;display:grid;place-items:center;background:#263858;border-radius:6px;color:#f8fafc}.setting-copy{flex:1}.setting-copy strong,.setting-copy small{display:block}.setting-copy small{color:#94a3b8;font-size:11px;margin-top:2px}.switch input{display:none}.switch i{display:block;width:38px;height:22px;border-radius:20px;background:#34435d;position:relative}.switch i:after{content:'';position:absolute;width:16px;height:16px;top:3px;left:3px;border-radius:50%;background:#fff;transition:.2s}.switch input:checked+i{background:#c79532}.switch input:checked+i:after{transform:translateX(16px)}.settings-page .primary-btn{background:#f59e0b;color:#111820;padding:10px 15px;margin-top:4px}.saved-message{color:#4ade80;margin-left:10px;font-size:12px}.service-status-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:5px;padding:14px 0;text-align:center}.service-status{display:flex;align-items:center;flex-direction:column;gap:3px;font-size:11px}.service-status strong{font-size:10px}.service-status b{color:#4ade80;font-size:11px}.status-ring{width:66px;height:66px;border:6px solid;border-radius:50%;display:grid;place-items:center;font-size:16px;font-weight:700;margin-bottom:3px}.status-ring.green{border-color:#35c878;color:#70e29a}.status-ring.yellow{border-color:#f2cf38;color:#f2cf38}.service-status:last-child b{color:#f2cf38}.service-info{display:grid;grid-template-columns:1fr auto;gap:5px;background:#111f37;border:1px solid #263858;padding:8px 10px;color:#cbd5e1;font-size:11px}.update-log-card{margin-top:18px;padding:16px}.update-log-card h2{font-size:15px;margin:0}.update-log-table{overflow:auto}.update-log-table table{width:100%;border-collapse:collapse;font-size:12px}.update-log-table th,.update-log-table td{padding:10px;border-bottom:1px solid #263858;text-align:left;white-space:nowrap}.update-log-table th{background:#18253d;color:#94a3b8}.update-log-table td{color:#e2e8f0}.update-log-table tr:nth-child(even) td{background:#14213a}.empty-log{text-align:center!important;color:#94a3b8}@media(max-width:800px){.settings-page .settings-grid{grid-template-columns:1fr}.service-status-grid{grid-template-columns:repeat(2,1fr)}}
</style>
<style>
.campaign-category-settings{padding:18px}
.campaign-category-settings h2{margin:0;font-size:15px}
.campaign-category-help{margin:0 0 14px;color:#cbd5e1;font-size:12px}
.campaign-category-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
.campaign-category-group{min-width:0;margin:0;padding:12px;border:1px solid #405472;border-radius:9px}
.campaign-category-group legend{padding:0 5px;color:#f8fafc;font-size:13px;font-weight:700}
.campaign-category-options{display:grid;gap:7px}
.campaign-category-options label{display:flex;align-items:center;gap:8px;color:#e2e8f0;font-size:12px}
.campaign-category-options input{width:16px;height:16px;margin:0;accent-color:#f59e0b}
.campaign-category-settings .primary-btn{margin-top:0}
.campaign-category-error{color:#f87171;font-size:12px}
.campaign-category-saved{padding:10px 14px;color:#4ade80}
body:not(.night-mode) .campaign-category-settings{background:#fff;color:#172033;border-color:#dbe3ed}
body:not(.night-mode) .campaign-category-help{color:#526b87}
body:not(.night-mode) .campaign-category-group{border-color:#cbd5e1}
body:not(.night-mode) .campaign-category-group legend,body:not(.night-mode) .campaign-category-options label{color:#172033}
@media(max-width:1000px){.campaign-category-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){.campaign-category-grid{grid-template-columns:1fr}}
</style>
<style>
    .settings-page{display:grid;gap:16px}
    .settings-page .welcome{margin-bottom:0}
    .settings-page .settings-grid{grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:start;gap:16px}
    .settings-page .settings-card,.settings-page .custom-sync-card{min-height:100%}
    .settings-page .custom-sync-card{grid-column:1/-1;margin-top:0}
    .settings-page .custom-sync-card .card-title{margin-bottom:14px}
    .settings-page .custom-sync-grid form{background:#f8fafc;border-color:#dbe3ed}
    .settings-page .custom-sync-grid h3{color:#17365d}
    .settings-page .custom-sync-grid label{color:#526b87}
    @media(max-width:800px){.settings-page .settings-grid{grid-template-columns:1fr}.settings-page .custom-sync-card{grid-column:auto}}
</style>
<style>.sync-now-card,.custom-sync-card{margin-top:18px}.sync-now-actions{display:flex;gap:8px;flex-wrap:wrap}.sync-now-actions form{margin:0}.sync-last-text{display:block;margin-top:12px;color:#94a3b8;font-size:11px}.custom-sync-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.custom-sync-grid form{display:grid;gap:8px;padding:14px;border:1px solid #263858;border-radius:9px;background:#111f37}.custom-sync-grid h3{margin:0 0 4px;font-size:14px}.custom-sync-grid label{display:grid;gap:5px;font-size:12px;color:#94a3b8}.custom-sync-grid input{padding:9px;border:1px solid #405472;border-radius:7px;background:#0d172b;color:#f8fafc}.sync-form button{min-width:190px;transition:opacity .2s,transform .2s}.sync-form button.is-loading{opacity:.75;cursor:wait}.sync-form button.is-loading .sync-spinner{display:inline-block}.sync-spinner{display:none;width:14px;height:14px;margin-right:7px;border:2px solid currentColor;border-right-color:transparent;border-radius:50%;vertical-align:-2px;animation:sync-spin .7s linear infinite}@keyframes sync-spin{to{transform:rotate(360deg)}}.sync-success{margin-top:10px;color:#22c55e;font-size:12px}.settings-page .sync-monitor-card,.settings-page .sync-toggle-card,.settings-page .automatic-responses-card,.settings-page .update-log-card{display:none!important}</style>
<style>.sync-monitor-card{margin-top:18px;padding:16px}.sync-monitor-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:12px}.sync-monitor-item{display:flex;flex-direction:column;gap:6px;background:#111f37;border:1px solid #263858;border-radius:9px;padding:12px}.sync-monitor-item strong{font-size:13px}.sync-monitor-item small{color:#94a3b8;font-size:11px}.sync-ok{color:#4ade80;font-weight:600}.sync-off{color:#f87171;font-weight:600}@media(max-width:800px){.sync-monitor-grid{grid-template-columns:1fr}}</style>
<section class="card sync-monitor-card"><div class="card-title"><div><h2>Sincronización automática de paquetes</h2><p class="filter-help">SIOP Nacional y SITRA Internacional se actualizan cada 30 minutos.</p></div><span class="result-count">{{ $syncIsFresh($nationalSync) || $syncIsFresh($internationalSync) ? 'ACTIVA' : 'SIN DATOS RECIENTES' }}</span></div><div class="sync-monitor-grid"><div class="sync-monitor-item"><strong>Nacional · SIOP</strong><span class="{{ $syncIsFresh($nationalSync) ? 'sync-ok' : 'sync-off' }}">{{ $syncIsFresh($nationalSync) ? '● Activa' : '● Inactiva' }}</span><small>Última actualización: {{ $nationalSync?->last_synced_at?->format('d/m/Y H:i') ?? 'Sin sincronización' }}</small></div><div class="sync-monitor-item"><strong>Internacional · SITRA</strong><span class="{{ $syncIsFresh($internationalSync) ? 'sync-ok' : 'sync-off' }}">{{ $syncIsFresh($internationalSync) ? '● Activa' : '● Inactiva' }}</span><small>Última actualización: {{ $internationalSync?->last_synced_at?->format('d/m/Y H:i') ?? 'Sin sincronización' }}</small></div><div class="sync-monitor-item"><strong>Frecuencia</strong><span class="sync-ok">Cada 30 minutos</span><small>Requiere <code>php artisan schedule:work</code> activo.</small></div></div></section>
@if(session('syncNowMessage'))<div class="card" role="status">{{ session('syncNowMessage') }}</div>@endif
@if(session('syncNowError'))<div class="card" role="alert">{{ session('syncNowError') }}</div>@endif
<section class="card sync-now-card"><div class="card-title"><div><h2>Sincronizar paquetes</h2><p class="filter-help">Actualiza SIOP nacional o SITRA internacional ahora.</p></div></div><div class="sync-now-actions"><form class="sync-form" method="POST" action="{{ route('settings.sync-now') }}">@csrf<input type="hidden" name="scope" value="nacional"><button class="secondary-btn" type="submit"><span class="sync-spinner"></span><span class="sync-label">↻ Nacional</span></button></form><form class="sync-form" method="POST" action="{{ route('settings.sync-now') }}">@csrf<input type="hidden" name="scope" value="internacional"><button class="secondary-btn" type="submit"><span class="sync-spinner"></span><span class="sync-label">↻ Internacional</span></button></form></div><small class="sync-last-text">Última sincronización nacional: {{ $nationalSync?->last_synced_at?->format('d/m/Y H:i') ?? 'Sin sincronización' }} · internacional: {{ $internationalSync?->last_synced_at?->format('d/m/Y H:i') ?? 'Sin sincronización' }}</small></section>
<section class="card custom-sync-card"><div class="card-title"><div><h2>Sincronización manual</h2><p class="filter-help">Selecciona el rango de fechas que quieres importar desde cada servicio.</p></div></div><div class="custom-sync-grid"><form class="sync-form" method="POST" action="{{ route('settings.sync-now') }}"><input type="hidden" name="scope" value="nacional">@csrf<h3>🇧🇴 Nacional · SIOP</h3><label>Desde<input type="date" name="from" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required></label><label>Hasta<input type="date" name="to" value="{{ now()->format('Y-m-d') }}" required></label><label class="sync-force"><input type="checkbox" name="force" value="1"> Forzar actualización aunque ya existan datos</label><button class="primary-btn" type="submit"><span class="sync-spinner"></span><span class="sync-label">↻ Sincronizar nacional</span></button></form><form class="sync-form" method="POST" action="{{ route('settings.sync-now') }}"><input type="hidden" name="scope" value="internacional">@csrf<h3>🌎 Internacional · SITRA</h3><label>Desde<input type="date" name="from" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required></label><label>Hasta<input type="date" name="to" value="{{ now()->format('Y-m-d') }}" required></label><label class="sync-force"><input type="checkbox" name="force" value="1"> Forzar actualización aunque ya existan datos</label><button class="primary-btn" type="submit"><span class="sync-spinner"></span><span class="sync-label">↻ Sincronizar internacional</span></button></form></div></section>
<script>document.querySelectorAll('.sync-form').forEach(function(form){form.addEventListener('submit',function(){var button=form.querySelector('button');var label=form.querySelector('.sync-label');if(!button||button.disabled)return;button.disabled=true;button.classList.add('is-loading');label.textContent='⟳ Sincronizando...';});});</script>
<style>
body:not(.night-mode) .settings-page .custom-sync-grid form{background:#f8fafc!important;border-color:#cbd5e1!important}
body:not(.night-mode) .settings-page .sync-now-card,body:not(.night-mode) .settings-page .custom-sync-card{background:#fff!important;border-color:#dbe3ed!important;color:#172033!important}
body:not(.night-mode) .settings-page .sync-now-card .card-title h2,body:not(.night-mode) .settings-page .custom-sync-card .card-title h2{color:#172033!important}
body:not(.night-mode) .settings-page .sync-now-card .filter-help,body:not(.night-mode) .settings-page .custom-sync-card .filter-help{color:#526b87!important}
body:not(.night-mode) .settings-page .custom-sync-grid h3{color:#102a4c!important}
body:not(.night-mode) .settings-page .custom-sync-grid label{color:#334155!important}
body:not(.night-mode) .settings-page .custom-sync-grid input[type=date]{background:#fff!important;border:1px solid #94a3b8!important;color:#172033!important;color-scheme:light}
.settings-page .custom-sync-grid .sync-force{display:flex!important;align-items:center;justify-content:flex-start;gap:8px;font-size:12px}
.settings-page .custom-sync-grid .sync-force input[type=checkbox]{appearance:auto;flex:0 0 16px;width:16px;height:16px;padding:0;margin:0;border:1px solid #64748b;background:#fff;accent-color:#9a5b00;cursor:pointer}
body.night-mode .settings-page .custom-sync-grid form{background:#111f37!important;border-color:#405472!important}
body.night-mode .settings-page .custom-sync-grid h3{color:#f8fafc!important}
body.night-mode .settings-page .custom-sync-grid label{color:#cbd5e1!important}
body.night-mode .settings-page .custom-sync-grid input[type=date]{background:#0d172b!important;border:1px solid #405472!important;color:#f8fafc!important;color-scheme:dark}
</style>
{{-- Las respuestas automáticas se administran desde su módulo independiente. --}}
<section class="card sync-toggle-card"><div class="settings-heading"><div class="settings-icon">API</div><div><h2>Control de sincronización automática</h2><p>Activa o pausa las actualizaciones nacionales e internacionales cada 30 minutos.</p></div></div><form method="POST" action="{{ route('settings.sync') }}" style="display:flex;align-items:center;gap:14px;margin-top:14px">@csrf<input type="hidden" name="enabled" value="0"><label class="setting-row" style="flex:1;margin:0"><span class="setting-copy"><strong>Sincronización automática</strong><small>{{ $syncEnabled ? 'El scheduler puede actualizar SIOP y SITRA.' : 'Las tareas automáticas están pausadas.' }}</small></span><span class="switch"><input type="checkbox" name="enabled" value="1" onchange="this.form.submit()" @checked($syncEnabled)><i></i></span></label></form>@if(session('syncSettingSaved'))<span class="saved-message">{{ session('syncSettingSaved') }}</span>@endif</section>
</main>
@endsection
