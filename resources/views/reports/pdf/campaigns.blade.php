@extends('reports.pdf.layout', [
    'reportTitle' => 'Reporte de envíos de campañas',
    'reportDescription' => 'Estados de entrega y lectura de mensajes de campaña confirmados por el proveedor.',
])

@section('content')
@include('reports.pdf.partials.metrics', ['metrics' => [
    ['label' => 'Mensajes de campaña', 'value' => number_format($campaignReport['total'])],
    ['label' => 'Entregados o leídos', 'value' => number_format($campaignReport['delivered'])],
    ['label' => 'Leídos', 'value' => number_format($campaignReport['read'])],
    ['label' => 'Fallidos', 'value' => number_format($campaignReport['failed'])],
    ['label' => 'Pendientes', 'value' => number_format($campaignReport['pending'])],
]])

<h2>Resultados por campaña</h2>
<table class="data">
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
        <tr><td class="empty" colspan="8">No hay mensajes de campaña en este periodo.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="note">* Entrega = mensajes con estado entregado o leído sobre los mensajes aceptados/enviados. Este reporte mide entrega; no atribuye retiros ni reducción de reclamos a una campaña.</p>
@endsection
