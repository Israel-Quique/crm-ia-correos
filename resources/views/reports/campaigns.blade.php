@extends('layouts.crm', ['title' => 'Campañas · Reportes'])
@include('reports.partials.styles')

@section('content')
<main class="content reports-page">
    @include('reports.partials.header', [
        'reportTitle' => 'Envíos de campañas',
        'reportDescription' => 'Entrega y lectura de mensajes de campaña según los estados confirmados por el proveedor.',
        'pdfRoute' => 'reports.campaigns.pdf',
        'pdfParameters' => request()->only(['from', 'to']),
    ])
    @include('reports.partials.date-filters', ['filterRoute' => route('reports.campaigns')])

    <section class="reports-panel">
        <div class="reports-panel-head">
            <div>
                <h2>Rendimiento de mensajes</h2>
                <p>Mensajes registrados entre {{ $from->format('d/m/Y') }} y {{ $to->format('d/m/Y') }}. El estado leído/entregado depende de las confirmaciones del proveedor.</p>
            </div>
            <a class="reports-link" href="{{ route('postal-campaigns') }}">Ver campañas</a>
        </div>
        <div class="reports-kpis">
            <div class="reports-stat"><span>Mensajes de campaña</span><strong>{{ number_format($campaignReport['total']) }}</strong></div>
            <div class="reports-stat"><span>Entregados o leídos</span><strong>{{ number_format($campaignReport['delivered']) }}</strong></div>
            <div class="reports-stat"><span>Leídos</span><strong>{{ number_format($campaignReport['read']) }}</strong></div>
            <div class="reports-stat"><span>Fallidos / pendientes</span><strong>{{ number_format($campaignReport['failed']) }} / {{ number_format($campaignReport['pending']) }}</strong></div>
        </div>
        @php
            $campaignStatuses = [
                ['label' => 'Enviados', 'total' => $campaignReport['sent'], 'color' => 'blue'],
                ['label' => 'Entregados', 'total' => $campaignReport['deliveredOnly'], 'color' => 'good'],
                ['label' => 'Leídos', 'total' => $campaignReport['read'], 'color' => 'gold'],
                ['label' => 'Fallidos', 'total' => $campaignReport['failed'], 'color' => 'bad'],
                ['label' => 'Pendientes', 'total' => $campaignReport['pending'], 'color' => 'muted'],
                ['label' => 'Otros estados', 'total' => $campaignReport['other'], 'color' => 'purple'],
            ];
            $campaignDeliveryMax = max(1, (int) collect($campaignReport['campaigns'])->max('total'));
        @endphp
        <div class="reports-chart-grid">
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Resultado de los mensajes</h2>
                        <p>Comparación de estados para {{ number_format($campaignReport['total']) }} mensajes.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de mensajes por estado de campaña">
                    @forelse ($campaignStatuses as $status)
                        <div class="reports-chart-bar-row">
                            <span>{{ $status['label'] }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill {{ $status['color'] }}" style="width:{{ $campaignReport['total'] ? ($status['total'] / $campaignReport['total']) * 100 : 0 }}%"></i></span>
                            <strong>{{ number_format($status['total']) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay mensajes de campaña en estas fechas.</p>
                    @endforelse
                </div>
                <p class="reports-chart-note">Los estados entregado y leído dependen de la confirmación recibida del proveedor.</p>
            </section>
            <section class="reports-chart-panel">
                <header class="reports-chart-head">
                    <div>
                        <h2>Mensajes por campaña</h2>
                        <p>Las barras comparan el volumen enviado en cada campaña.</p>
                    </div>
                </header>
                <div class="reports-chart-bars" role="img" aria-label="Cantidad de mensajes por campaña">
                    @forelse ($campaignReport['campaigns'] as $campaign)
                        <div class="reports-chart-bar-row">
                            <span>{{ $campaign['name'] }}</span>
                            <span class="reports-chart-track"><i class="reports-chart-fill blue" style="width:{{ ($campaign['total'] / $campaignDeliveryMax) * 100 }}%"></i></span>
                            <strong>{{ number_format($campaign['total']) }}</strong>
                        </div>
                    @empty
                        <p class="reports-chart-empty">No hay campañas en estas fechas.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="reports-table-wrap"><table class="reports-table">
            <thead><tr><th>Campaña</th><th>Total</th><th>Enviado</th><th>Entregado</th><th>Leído</th><th>Fallido</th><th>Pendiente</th><th>Entrega*</th></tr></thead>
            <tbody>
            @forelse ($campaignReport['campaigns'] as $campaign)
                <tr>
                    <td>{{ $campaign['name'] }}</td>
                    <td>{{ number_format($campaign['total']) }}</td>
                    <td>{{ number_format($campaign['sent']) }}</td>
                    <td>{{ number_format($campaign['delivered']) }}</td>
                    <td>{{ number_format($campaign['read']) }}</td>
                    <td>{{ number_format($campaign['failed']) }}</td>
                    <td>{{ number_format($campaign['pending']) }}</td>
                    <td>{{ $campaign['deliveryPercentage'] === null ? '—' : number_format($campaign['deliveryPercentage'], 1).'%' }}</td>
                </tr>
            @empty
                <tr><td class="reports-empty" colspan="8">No hay mensajes de campaña en este periodo.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="reports-note">* Entrega = mensajes con estado entregado o leído sobre los mensajes aceptados/enviados. Este reporte mide entrega; no atribuye retiros ni reducción de reclamos a una campaña.</p>
    </section>
</main>
@endsection
