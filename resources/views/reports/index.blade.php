@extends('layouts.crm', ['title' => 'Reportes · Conversa OS'])
@include('reports.partials.styles')

@section('content')
<main class="content reports-page">
    <header class="reports-hero">
        <div>
            <h1>Estadísticas del periodo</h1>
            <p>Gráficas de reclamos, campañas, envíos y actividad. Cambia las fechas para comparar otro periodo.</p>
        </div>
        <a class="reports-link" href="{{ route('dashboard') }}">Volver al panel principal</a>
    </header>

    @php
        $claimCategories = $overview['claims']['topCategories'];
        $claimCategoryColors = ['#e5ad3f', '#65a9ff', '#20c997', '#ff7582', '#a78bfa', '#fb923c'];
        $claimTotal = (int) $claimCategories->sum('total');
        $claimPieStops = [];
        $claimPieOffset = 0;

        foreach ($claimCategories->values() as $index => $category) {
            $share = $claimTotal === 0 ? 0 : ((int) $category->total / $claimTotal) * 100;
            $claimPieStops[] = $claimCategoryColors[$index % count($claimCategoryColors)]
                .' '.$claimPieOffset.'% '.($claimPieOffset + $share).'%';
            $claimPieOffset += $share;
        }

        $claimPieBackground = $claimPieStops === []
            ? 'conic-gradient(#3a5061 0% 100%)'
            : 'conic-gradient('.implode(', ', $claimPieStops).')';

        $campaignStatuses = [
            ['label' => 'Enviados', 'total' => $overview['campaigns']['sent'], 'color' => 'blue'],
            ['label' => 'Entregados', 'total' => $overview['campaigns']['deliveredOnly'], 'color' => 'good'],
            ['label' => 'Leídos', 'total' => $overview['campaigns']['read'], 'color' => 'gold'],
            ['label' => 'No se enviaron', 'total' => $overview['campaigns']['failed'], 'color' => 'bad'],
            ['label' => 'Pendientes', 'total' => $overview['campaigns']['pending'], 'color' => 'muted'],
            ['label' => 'Otros estados', 'total' => $overview['campaigns']['other'], 'color' => 'purple'],
        ];
    @endphp

    <form class="reports-filters" method="GET" action="{{ route('reports') }}">
        <label>Desde
            <input type="date" name="from" value="{{ $from->toDateString() }}" required>
        </label>
        <label>Hasta
            <input type="date" name="to" value="{{ $to->toDateString() }}" required>
        </label>
        <label>Antigüedad desde
            <select name="stale_days">
                @foreach ([1, 3, 7, 14, 30] as $days)
                    <option value="{{ $days }}" @selected($staleDays === $days)>{{ $days }} días</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Actualizar gráficas</button>
    </form>

    <div class="reports-chart-grid">
        <section class="reports-chart-panel">
            <header class="reports-chart-head">
                <div>
                    <h2>Motivos de reclamo</h2>
                    <p>De todos los reclamos del periodo, ¿cuál fue el motivo?</p>
                </div>
                <a class="reports-link" href="{{ route('reports.claims', request()->only(['from', 'to'])) }}">Ver reclamos</a>
            </header>
            <div class="reports-donut-layout">
                <div class="reports-donut" role="img" aria-label="Distribución de {{ number_format($claimTotal) }} reclamos por motivo" style="background:{{ $claimPieBackground }}">
                    <div class="reports-donut-center">
                        <strong>{{ number_format($claimTotal) }}</strong>
                        <span>reclamos</span>
                    </div>
                </div>
                <div class="reports-chart-legend">
                    @forelse ($claimCategories as $index => $category)
                        @php($share = $claimTotal ? ($category->total / $claimTotal) * 100 : 0)
                        <div class="reports-chart-legend-item">
                            <i style="background:{{ $claimCategoryColors[$index % count($claimCategoryColors)] }}"></i>
                            <span>{{ $categoryLabels[$category->category] ?? str_replace('_', ' ', ucfirst($category->category)) }}</span>
                            <strong>{{ number_format($category->total) }} · {{ number_format($share, 0) }}%</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay reclamos en estas fechas.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="reports-chart-panel">
            <header class="reports-chart-head">
                <div>
                    <h2>¿Qué pasó con los avisos enviados?</h2>
                    <p>{{ number_format($overview['campaigns']['total']) }} mensajes de campaña en el periodo.</p>
                </div>
                <a class="reports-link" href="{{ route('reports.campaigns', request()->only(['from', 'to'])) }}">Ver campañas</a>
            </header>
            <div class="reports-chart-bars" role="img" aria-label="Resultados de mensajes de campaña">
                @foreach ($campaignStatuses as $status)
                    <div class="reports-chart-bar-row">
                        <span>{{ $status['label'] }}</span>
                        <span class="reports-chart-track"><i class="reports-chart-fill {{ $status['color'] }}" style="width:{{ $overview['campaigns']['total'] ? ($status['total'] / $overview['campaigns']['total']) * 100 : 0 }}%"></i></span>
                        <strong>{{ number_format($status['total']) }}</strong>
                    </div>
                @endforeach
            </div>
            <p class="reports-chart-note">“Entregados” y “Leídos” son avisos con confirmación de WhatsApp.</p>
        </section>

        <section class="reports-chart-panel">
            <header class="reports-chart-head">
                <div>
                    <h2>Envíos con y sin novedades</h2>
                    <p>Guías sin actualización en {{ $staleDays }} días o más frente al total registrado.</p>
                </div>
                <a class="reports-link" href="{{ route('reports.stagnation', request()->only(['stale_days'])) }}">Ver guías</a>
            </header>
            <div class="reports-chart-bars" role="img" aria-label="Guías con actualización reciente y guías sin actualización reciente">
                <div class="reports-chart-bar-row">
                    <span>Con novedades</span>
                    <span class="reports-chart-track"><i class="reports-chart-fill good" style="width:{{ $overview['stagnation']['total'] ? ($overview['stagnation']['recent'] / $overview['stagnation']['total']) * 100 : 0 }}%"></i></span>
                    <strong>{{ number_format($overview['stagnation']['recent']) }}</strong>
                </div>
                <div class="reports-chart-bar-row">
                    <span>Sin novedades</span>
                    <span class="reports-chart-track"><i class="reports-chart-fill bad" style="width:{{ $overview['stagnation']['total'] ? ($overview['stagnation']['stale'] / $overview['stagnation']['total']) * 100 : 0 }}%"></i></span>
                    <strong>{{ number_format($overview['stagnation']['stale']) }}</strong>
                </div>
            </div>
            <p class="reports-chart-note">{{ number_format($overview['stagnation']['total']) }} guías registradas. Una guía sin actualización no necesariamente significa que esté detenida.</p>
        </section>

        <section class="reports-chart-panel">
            <header class="reports-chart-head">
                <div>
                    <h2>Actividad registrada</h2>
                    <p>Acciones anotadas en el sistema, agrupadas por tipo.</p>
                </div>
                <a class="reports-link" href="{{ route('reports.audit', request()->only(['from', 'to'])) }}">Ver actividad</a>
            </header>
            <div class="reports-chart-bars" role="img" aria-label="Acciones registradas por tipo">
                @forelse ($overview['audit']['byCategory'] as $category)
                    <div class="reports-chart-bar-row">
                        <span>{{ $category->category }}</span>
                        <span class="reports-chart-track"><i class="reports-chart-fill purple" style="width:{{ $overview['audit']['total'] ? ($category->total / $overview['audit']['total']) * 100 : 0 }}%"></i></span>
                        <strong>{{ number_format($category->total) }}</strong>
                    </div>
                @empty
                    <p class="reports-chart-empty">No hay actividad registrada en estas fechas.</p>
                @endforelse
            </div>
            <p class="reports-chart-note">{{ number_format($overview['audit']['total']) }} acciones anotadas durante el periodo.</p>
        </section>
    </div>
    <p class="reports-note">Las gráficas usan los datos registrados en el sistema para las fechas seleccionadas. Consulta cada reporte para ver el detalle.</p>
</main>
@endsection
