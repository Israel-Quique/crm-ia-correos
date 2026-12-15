@extends('layouts.crm', ['title' => 'Reclamos · Reportes'])
@include('reports.partials.styles')

@section('content')
<main class="content reports-page">
    @include('reports.partials.header', [
        'reportTitle' => 'Reclamos y resolución',
        'reportDescription' => 'Motivos, estado de resolución, vínculo con paquetes y último evento postal anterior al reclamo.',
        'pdfRoute' => 'reports.claims.pdf',
        'pdfParameters' => request()->only(['from', 'to']),
    ])
    @include('reports.partials.date-filters', ['filterRoute' => route('reports.claims')])

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div>
                <h2>Resumen de reclamos</h2>
                <p>Reclamos creados entre {{ $from->format('d/m/Y') }} y {{ $to->format('d/m/Y') }}. El tiempo de resolución se calcula para registros cerrados con fecha válida.</p>
            </div>
            <a class="reports-link" href="{{ route('postal-claims') }}">Ver reclamos</a>
        </div>
        <div class="reports-kpis">
            <div class="reports-stat"><span>Reclamos registrados</span><strong>{{ number_format($claimsReport['total']) }}</strong></div>
            <div class="reports-stat"><span>Abiertos o en curso</span><strong>{{ number_format($claimsReport['open']) }}</strong></div>
            <div class="reports-stat"><span>Resueltos o cerrados</span><strong>{{ number_format($claimsReport['resolved']) }}</strong></div>
            <div class="reports-stat">
                <span>Vinculados a paquete</span>
                <strong>{{ $claimsReport['linkedPercentage'] === null ? '—' : number_format($claimsReport['linkedPercentage'], 1).'%' }}</strong>
                <small>{{ number_format($claimsReport['linked']) }} de {{ number_format($claimsReport['total']) }} reclamos</small>
            </div>
            <div class="reports-stat">
                <span>Tiempo promedio de resolución</span>
                <strong>{{ $claimsReport['averageResolutionHours'] === null ? '—' : number_format($claimsReport['averageResolutionHours'], 1) }}</strong>
                <small>{{ $claimsReport['averageResolutionHours'] === null ? 'Sin resoluciones con duración válida' : 'Horas' }}</small>
            </div>
        </div>
        @php
            $claimStatusMax = (int) $claimsReport['byStatus']->max('total');
            $claimCategoryMax = (int) $claimsReport['byCategory']->max('total');
            $claimBranchMax = (int) $claimsReport['byBranch']->max('total');
        @endphp
        <div class="reports-chart-grid">
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>¿En qué estado están los reclamos?</h2>
                        <p>Distribución de los {{ number_format($claimsReport['total']) }} reclamos del periodo.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de reclamos por estado">
                    @forelse ($claimsReport['byStatus'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ $claimStatusLabels[$row->status] ?? ucfirst(str_replace('_', ' ', $row->status)) }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill {{ in_array($row->status, ['resolved', 'closed'], true) ? 'good' : (in_array($row->status, ['open', 'in_progress'], true) ? 'gold' : 'muted') }}" style="width:{{ $claimStatusMax ? ($row->total / $claimStatusMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay reclamos en estas fechas.</p>
                    @endforelse
                </div>
            </section>
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Motivos más frecuentes</h2>
                        <p>Comparación por categoría de reclamo.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de reclamos por categoría">
                    @forelse ($claimsReport['byCategory'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ $categoryLabels[$row->category] ?? str_replace('_', ' ', ucfirst($row->category)) }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill blue" style="width:{{ $claimCategoryMax ? ($row->total / $claimCategoryMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay reclamos en estas fechas.</p>
                    @endforelse
                </div>
            </section>
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Sucursales con más reclamos</h2>
                        <p>Hasta 10 sucursales, ordenadas de mayor a menor.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de reclamos por sucursal de destino">
                    @forelse ($claimsReport['byBranch'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ $row->branch }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill purple" style="width:{{ $claimBranchMax ? ($row->total / $claimBranchMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay datos de sucursal para este periodo.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="reports-columns">
            <div class="reports-subpanel">
                <h3>Reclamos por categoría</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Categoría</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($claimsReport['byCategory'] as $row)
                        <tr><td>{{ $categoryLabels[$row->category] ?? str_replace('_', ' ', ucfirst($row->category)) }}</td><td>{{ number_format($row->total) }}</td></tr>
                    @empty
                        <tr><td class="reports-empty" colspan="2">No hay reclamos en este periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="reports-subpanel">
                <h3>Reclamos por sucursal de destino</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Sucursal</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($claimsReport['byBranch'] as $row)
                        <tr><td>{{ $row->branch }}</td><td>{{ number_format($row->total) }}</td></tr>
                    @empty
                        <tr><td class="reports-empty" colspan="2">No hay datos de sucursal para este periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
        <p class="reports-note">
            No se calcula la tasa por cada 1.000 paquetes porque aún debe definirse una cohorte de envíos consistente. El porcentaje de vinculación muestra qué tan completa está la relación reclamo-paquete.
            No se incluye tiempo de primera respuesta: el sistema no vincula cada respuesta de WhatsApp a un reclamo concreto.
        </p>
        <div class="reports-subpanel" style="margin-top:14px">
            <h3>Últimos reclamos del periodo y evento previo</h3>
            <div class="reports-table-wrap"><table class="reports-table">
                <thead><tr><th>Número</th><th>Categoría / estado</th><th>Sucursal</th><th>Último evento antes del reclamo</th><th>Creado</th></tr></thead>
                <tbody>
                @forelse ($claimsReport['recent'] as $claim)
                    <tr>
                        <td>{{ $claim->claim_number }}</td>
                        <td>{{ $categoryLabels[$claim->category] ?? str_replace('_', ' ', ucfirst($claim->category)) }}<small>{{ $claimStatusLabels[$claim->status] ?? $claim->status }}</small></td>
                        <td>{{ $claim->package?->destination_branch ?: 'Sin paquete vinculado' }}</td>
                        <td>{{ $claim->previous_event_name ?: 'Sin evento previo disponible' }}<small>{{ $claim->previous_event_at ? \Illuminate\Support\Carbon::parse($claim->previous_event_at)->format('d/m/Y H:i') : '' }}</small></td>
                        <td>{{ $claim->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td class="reports-empty" colspan="5">No hay reclamos en este periodo.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </section>
</main>
@endsection
