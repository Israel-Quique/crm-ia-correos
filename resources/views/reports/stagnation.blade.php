@extends('layouts.crm', ['title' => 'Antigüedad de envíos · Reportes'])
@include('reports.partials.styles')

@section('content')
<main class="content reports-page">
    @include('reports.partials.header', [
        'reportTitle' => 'Antigüedad y cuellos de botella',
        'reportDescription' => 'Identifica paquetes sin eventos recientes y contrasta la antigüedad con su última sincronización.',
        'pdfRoute' => 'reports.stagnation.pdf',
        'pdfParameters' => request()->only(['stale_days']),
    ])
    @include('reports.partials.stale-filter')

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div>
                <h2>Paquetes sin actualización reciente</h2>
                <p>Paquetes cuyo último evento registrado tiene {{ $staleDays }} días o más, o no tiene fecha de evento.</p>
            </div>
            <span class="reports-badge">Umbral: {{ $staleDays }} días</span>
        </div>
        <div class="reports-kpis">
            <div class="reports-stat"><span>Sin nuevo evento</span><strong>{{ number_format($stagnationReport['stale']) }}</strong></div>
            <div class="reports-stat"><span>Sin fecha de evento</span><strong>{{ number_format($stagnationReport['missingEventDate']) }}</strong></div>
            <div class="reports-stat"><span>Sin sincronización reciente</span><strong>{{ number_format($stagnationReport['staleSync']) }}</strong><small>Según el mismo umbral de {{ $staleDays }} días</small></div>
            <div class="reports-stat"><span>Último evento antes de</span><strong>{{ $stagnationReport['cutoff']->format('d/m/Y') }}</strong></div>
        </div>
        @php($staleBranchMax = (int) $stagnationReport['byBranch']->max('total'))
        <div class="reports-chart-grid">
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Guías con y sin novedades</h2>
                        <p>Comparación respecto a {{ number_format($stagnationReport['total']) }} paquetes registrados.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Guías con novedades y sin novedades recientes">
                    @foreach ([
                        ['label' => 'Con novedades recientes', 'total' => $stagnationReport['recent'], 'color' => 'good'],
                        ['label' => 'Sin novedades recientes', 'total' => $stagnationReport['stale'], 'color' => 'bad'],
                    ] as $status)
                        <div class="reports-chart-bar-row">
                            <span>{{ $status['label'] }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill {{ $status['color'] }}" style="width:{{ $stagnationReport['total'] ? ($status['total'] / $stagnationReport['total']) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($status['total']) }}</strong>
                        </div>
                    @endforeach
                </div>
                <p class="reports-chart-note">“Sin novedades” incluye paquetes sin fecha de evento. No significa por sí solo que el paquete esté detenido.</p>
            </section>
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Sin novedades por sucursal y fuente</h2>
                        <p>Comparación de los grupos con más paquetes por revisar.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Paquetes sin novedades recientes por sucursal y fuente">
                    @forelse ($stagnationReport['byBranch'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ $row->branch }} · {{ strtoupper($row->source) }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill gold" style="width:{{ $staleBranchMax ? ($row->total / $staleBranchMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay paquetes que superen el umbral.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="reports-columns">
            <div class="reports-subpanel">
                <h3>Paquetes sin evento reciente por sucursal / fuente</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Sucursal</th><th>Fuente</th><th>Ámbito</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($stagnationReport['byBranch'] as $row)
                        <tr><td>{{ $row->branch }}</td><td>{{ strtoupper($row->source) }}</td><td>{{ ucfirst($row->scope) }}</td><td>{{ number_format($row->total) }}</td></tr>
                    @empty
                        <tr><td class="reports-empty" colspan="4">No hay paquetes que superen el umbral.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="reports-subpanel">
                <h3>Última sincronización registrada por fuente</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Fuente</th><th>Paquetes</th><th>Sincronización más reciente</th></tr></thead>
                    <tbody>
                    @forelse ($stagnationReport['syncBySource'] as $row)
                        <tr><td>{{ strtoupper($row->source) }}</td><td>{{ number_format($row->total) }}</td><td>{{ $row->latest_sync ? \Illuminate\Support\Carbon::parse($row->latest_sync)->format('d/m/Y H:i') : 'Sin registro' }}</td></tr>
                    @empty
                        <tr><td class="reports-empty" colspan="3">No hay paquetes sincronizados.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
        <p class="reports-note">La antigüedad indica que no hay un evento nuevo registrado; por sí sola no prueba un incumplimiento de SLA ni que el paquete esté detenido físicamente. Revise también la fecha de sincronización y el estado del paquete.</p>
        <div class="reports-subpanel" style="margin-top:14px">
            <h3>Paquetes con mayor antigüedad de evento</h3>
            <div class="reports-table-wrap"><table class="reports-table">
                <thead><tr><th>Guía</th><th>Estado actual</th><th>Sucursal</th><th>Fuente</th><th>Último evento</th><th>Última sincronización</th></tr></thead>
                <tbody>
                @forelse ($stagnationReport['packages'] as $package)
                    <tr>
                        <td>{{ $package->tracking_number }}</td>
                        <td>{{ $package->current_event ?: 'Sin estado' }}</td>
                        <td>{{ $package->destination_branch ?: 'Sin sucursal' }}</td>
                        <td>{{ strtoupper($package->source) }}</td>
                        <td>{{ $package->updated_at_api?->format('d/m/Y H:i') ?: 'Sin fecha' }}</td>
                        <td>{{ $package->last_synced_at?->format('d/m/Y H:i') ?: 'Sin registro' }}</td>
                    </tr>
                @empty
                    <tr><td class="reports-empty" colspan="6">No hay paquetes para mostrar.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </section>
</main>
@endsection
