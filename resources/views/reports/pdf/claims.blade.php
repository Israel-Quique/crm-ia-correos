@extends('reports.pdf.layout', [
    'reportTitle' => 'Reporte de reclamos y resolución',
    'reportDescription' => 'Resumen de motivos, estados, tiempos de resolución y eventos postales asociados.',
])

@section('content')
@include('reports.pdf.partials.metrics', ['metrics' => [
    ['label' => 'Reclamos registrados', 'value' => number_format($claimsReport['total'])],
    ['label' => 'Abiertos o en curso', 'value' => number_format($claimsReport['open'])],
    ['label' => 'Resueltos o cerrados', 'value' => number_format($claimsReport['resolved'])],
    ['label' => 'Vinculados a paquete', 'value' => $claimsReport['linkedPercentage'] === null ? '—' : number_format($claimsReport['linkedPercentage'], 1).'%'],
    ['label' => 'Promedio de resolución (horas)', 'value' => $claimsReport['averageResolutionHours'] === null ? '—' : number_format($claimsReport['averageResolutionHours'], 1)],
]])

<h2>Reclamos por categoría</h2>
<table class="data">
    <thead><tr><th>Categoría</th><th>Total</th></tr></thead>
    <tbody>
    @forelse ($claimsReport['byCategory'] as $row)
        <tr><td>{{ $categoryLabels[$row->category] ?? str_replace('_', ' ', ucfirst($row->category)) }}</td><td>{{ number_format($row->total) }}</td></tr>
    @empty
        <tr><td class="empty" colspan="2">No hay reclamos en este periodo.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>Reclamos por sucursal de destino</h2>
<table class="data">
    <thead><tr><th>Sucursal</th><th>Total</th></tr></thead>
    <tbody>
    @forelse ($claimsReport['byBranch'] as $row)
        <tr><td>{{ $row->branch }}</td><td>{{ number_format($row->total) }}</td></tr>
    @empty
        <tr><td class="empty" colspan="2">No hay datos de sucursal para este periodo.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>Reclamos recientes y evento anterior</h2>
<table class="data">
    <thead><tr><th>Número</th><th>Categoría / estado</th><th>Sucursal</th><th>Último evento previo</th><th>Creado</th></tr></thead>
    <tbody>
    @forelse ($claimsReport['recent'] as $claim)
        <tr>
            <td>{{ $claim->claim_number }}</td>
            <td>{{ $categoryLabels[$claim->category] ?? str_replace('_', ' ', ucfirst($claim->category)) }}<br><span class="muted">{{ $claimStatusLabels[$claim->status] ?? $claim->status }}</span></td>
            <td>{{ $claim->package?->destination_branch ?: 'Sin paquete vinculado' }}</td>
            <td>{{ $claim->previous_event_name ?: 'Sin evento previo disponible' }}<br><span class="muted">{{ $claim->previous_event_at ? \Illuminate\Support\Carbon::parse($claim->previous_event_at)->format('d/m/Y H:i') : '' }}</span></td>
            <td>{{ $claim->created_at?->format('d/m/Y H:i') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="5">No hay reclamos en este periodo.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="note">No se calcula la tasa por cada 1.000 paquetes porque aún debe definirse una cohorte consistente. El tiempo de primera respuesta no está disponible porque WhatsApp no vincula cada respuesta con un reclamo concreto.</p>
@endsection
