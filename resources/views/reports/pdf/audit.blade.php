@extends('reports.pdf.layout', [
    'reportTitle' => 'Reporte de auditoría operativa',
    'reportDescription' => 'Acciones de auditoría registradas en el sistema dentro del periodo seleccionado.',
])

@section('content')
@include('reports.pdf.partials.metrics', ['metrics' => [
    ['label' => 'Acciones registradas', 'value' => number_format($auditReport['total'])],
    ['label' => 'Categorías con actividad', 'value' => number_format($auditReport['byCategory']->count())],
    ['label' => 'Periodo desde', 'value' => $from->format('d/m/Y')],
    ['label' => 'Periodo hasta', 'value' => $to->format('d/m/Y')],
]])

<h2>Acciones por categoría</h2>
<table class="data">
    <thead><tr><th>Categoría</th><th>Total</th></tr></thead>
    <tbody>
    @forelse ($auditReport['byCategory'] as $row)
        <tr><td>{{ $row->category }}</td><td>{{ number_format($row->total) }}</td></tr>
    @empty
        <tr><td class="empty" colspan="2">No hay acciones registradas en este periodo.</td></tr>
    @endforelse
    </tbody>
</table>

<h2>Actividad reciente</h2>
<table class="data">
    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Categoría</th></tr></thead>
    <tbody>
    @forelse ($auditReport['recent'] as $log)
        <tr>
            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
            <td>{{ $log->user?->name ?: 'Sistema' }}</td>
            <td>{{ $log->action }}<br><span class="muted">{{ \Illuminate\Support\Str::limit($log->description ?: '', 120) }}</span></td>
            <td>{{ $log->category }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="4">No hay acciones registradas en este periodo.</td></tr>
    @endforelse
    </tbody>
</table>
<p class="note">Este informe muestra acciones presentes en audit_logs; no confirma que todas las modificaciones críticas de permisos, tarifas e integraciones estén registradas todavía.</p>
@endsection
