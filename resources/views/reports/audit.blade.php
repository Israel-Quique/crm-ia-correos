@extends('layouts.crm', ['title' => 'Auditoría · Reportes'])
@include('reports.partials.styles')

@section('content')
<main class="content reports-page">
    @include('reports.partials.header', [
        'reportTitle' => 'Auditoría operativa',
        'reportDescription' => 'Consulta las acciones que el sistema registra por categoría, usuario y periodo.',
        'pdfRoute' => 'reports.audit.pdf',
        'pdfParameters' => request()->only(['from', 'to']),
    ])
    @include('reports.partials.date-filters', ['filterRoute' => route('reports.audit')])

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div>
                <h2>Actividad auditada</h2>
                <p>Acciones registradas entre {{ $from->format('d/m/Y') }} y {{ $to->format('d/m/Y') }}. La cobertura depende de qué módulos registran auditoría.</p>
            </div>
            <a class="reports-link" href="{{ route('audit-log') }}">Ver historial completo</a>
        </div>
        <div class="reports-kpis">
            <div class="reports-stat"><span>Acciones registradas</span><strong>{{ number_format($auditReport['total']) }}</strong></div>
            <div class="reports-stat"><span>Categorías con actividad</span><strong>{{ number_format($auditReport['byCategory']->count()) }}</strong></div>
            <div class="reports-stat"><span>Periodo desde</span><strong>{{ $from->format('d/m/Y') }}</strong></div>
            <div class="reports-stat"><span>Periodo hasta</span><strong>{{ $to->format('d/m/Y') }}</strong></div>
        </div>
        @php
            $auditCategoryMax = (int) $auditReport['byCategory']->max('total');
            $auditDayMax = (int) $auditReport['byDay']->max('total');
        @endphp
        <div class="reports-chart-grid">
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Acciones por categoría</h2>
                        <p>Qué tipos de actividad se registraron durante el periodo.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de acciones registradas por categoría">
                    @forelse ($auditReport['byCategory'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ $row->category ?: 'Sin categoría' }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill purple" style="width:{{ $auditCategoryMax ? ($row->total / $auditCategoryMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay actividad registrada en estas fechas.</p>
                    @endforelse
                </div>
            </section>
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Días con más actividad</h2>
                        <p>Hasta 14 días con acciones registradas en el periodo.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de acciones por día">
                    @forelse ($auditReport['byDay'] as $row)
                        <div class="reports-chart-bar-row">
                            <span>{{ \Illuminate\Support\Carbon::parse($row->activity_date)->format('d/m/Y') }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill blue" style="width:{{ $auditDayMax ? ($row->total / $auditDayMax) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($row->total) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay actividad registrada en estas fechas.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="reports-columns">
            <div class="reports-subpanel">
                <h3>Acciones por categoría</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Categoría</th><th>Total</th></tr></thead>
                    <tbody>
                    @forelse ($auditReport['byCategory'] as $row)
                        <tr><td>{{ $row->category }}</td><td>{{ number_format($row->total) }}</td></tr>
                    @empty
                        <tr><td class="reports-empty" colspan="2">No hay acciones registradas en este periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="reports-subpanel">
                <h3>Actividad reciente</h3>
                <div class="reports-table-wrap"><table class="reports-table">
                    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Categoría</th></tr></thead>
                    <tbody>
                    @forelse ($auditReport['recent'] as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $log->user?->name ?: 'Sistema' }}</td>
                            <td>{{ $log->action }}<small>{{ \Illuminate\Support\Str::limit($log->description ?: '', 90) }}</small></td>
                            <td>{{ $log->category }}</td>
                        </tr>
                    @empty
                        <tr><td class="reports-empty" colspan="4">No hay acciones registradas en este periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
        <p class="reports-note">Este informe muestra acciones presentes en audit_logs; no confirma que todas las modificaciones críticas de permisos, tarifas e integraciones estén registradas todavía.</p>
    </section>
</main>
@endsection
