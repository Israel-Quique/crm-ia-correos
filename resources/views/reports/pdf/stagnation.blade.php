@extends('reports.pdf.layout', [
    'reportTitle' => 'Reporte de antigüedad de envíos',
    'reportDescription' => 'Paquetes sin eventos recientes, agrupados por sucursal y fuente de información.',
])

@section('content')
@include('reports.pdf.partials.metrics', ['metrics' => [
    ['label' => 'Sin nuevo evento', 'value' => number_format($stagnationReport['stale'])],
    ['label' => 'Sin fecha de evento', 'value' => number_format($stagnationReport['missingEventDate'])],
    ['label' => 'Sin sincronización reciente', 'value' => number_format($stagnationReport['staleSync'])],
    ['label' => 'Umbral (días)', 'value' => $staleDays],
    ['label' => 'Último evento antes de', 'value' => $stagnationReport['cutoff']->format('d/m/Y')],
]])

<h2>Paquetes sin evento reciente por sucursal / fuente</h2>
<table class="data">
    <thead><tr><th>Sucursal</th><th>Fuente</th><th>Ámbito</th><th>Total</th></tr></thead>
    <tbody>
    @forelse ($stagnationReport['byBranch'] as $row)
        <tr><td>{{ $row->branch }}</td><td>{{ strtoupper($row->source) }}</td><td>{{ ucfirst($row->scope) }}</td><td>{{ number_format($row->total) }}</td></tr>
    @empty
        <tr><td class="empty" colspan="4">No hay paquetes que superen el umbral.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>Última sincronización por fuente</h2>
<table class="data">
    <thead><tr><th>Fuente</th><th>Paquetes</th><th>Sincronización más reciente</th></tr></thead>
    <tbody>
    @forelse ($stagnationReport['syncBySource'] as $row)
        <tr><td>{{ strtoupper($row->source) }}</td><td>{{ number_format($row->total) }}</td><td>{{ $row->latest_sync ? \Illuminate\Support\Carbon::parse($row->latest_sync)->format('d/m/Y H:i') : 'Sin registro' }}</td></tr>
    @empty
        <tr><td class="empty" colspan="3">No hay paquetes sincronizados.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>Paquetes con mayor antigüedad</h2>
<table class="data">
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
        <tr><td class="empty" colspan="6">No hay paquetes para mostrar.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="note">La antigüedad indica que no hay un evento nuevo registrado; por sí sola no prueba un incumplimiento de SLA ni que el paquete esté detenido físicamente.</p>
@endsection
