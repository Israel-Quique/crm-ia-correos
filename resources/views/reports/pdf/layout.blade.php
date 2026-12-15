<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 22mm 13mm 18mm; }
        body { color: #172033; font-family: "DejaVu Sans", sans-serif; font-size: 9px; }
        h1 { margin: 0 0 5px; color: #17324d; font-size: 20px; }
        h2 { margin: 16px 0 7px; color: #17324d; font-size: 12px; }
        p { line-height: 1.45; }
        .subtitle { margin: 0 0 10px; color: #536579; font-size: 10px; }
        .metadata { margin: 0 0 15px; padding: 7px 9px; border-left: 3px solid #d5a63b; background: #f1f5f8; color: #334155; }
        .metrics { width: 100%; margin: 0 0 14px; border-collapse: separate; border-spacing: 5px; }
        .metrics td { width: 20%; padding: 9px; border: 1px solid #d8e0e8; background: #f7f9fb; vertical-align: top; }
        .metric-label { display: block; color: #64748b; font-size: 8px; }
        .metric-value { display: block; margin-top: 5px; color: #17324d; font-size: 15px; font-weight: bold; }
        table.data { width: 100%; margin: 0 0 12px; border-collapse: collapse; }
        table.data th { padding: 6px; background: #20394f; color: #fff; font-size: 8px; text-align: left; }
        table.data td { padding: 6px; border-bottom: 1px solid #dbe2e8; color: #263445; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f6f8fa; }
        .muted { color: #64748b; font-size: 8px; }
        .empty { color: #64748b; font-style: italic; }
        .note { margin-top: 10px; padding: 8px; border: 1px solid #d8e0e8; background: #f7f9fb; color: #475569; }
        .footer { position: fixed; right: 0; bottom: -10mm; left: 0; border-top: 1px solid #cbd5e1; padding-top: 4px; color: #64748b; font-size: 8px; text-align: right; }
        .page-number:before { content: counter(page); }
    </style>
</head>
<body>
    <header>
        <h1>{{ $reportTitle }}</h1>
        <p class="subtitle">{{ $reportDescription }}</p>
        <p class="metadata">
            Generado: {{ $generatedAt->format('d/m/Y H:i') }}
            @if (isset($from) && isset($to))
                &nbsp; | &nbsp; Periodo: {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}
            @endif
            @isset($staleDays)
                &nbsp; | &nbsp; Umbral: {{ $staleDays }} días
            @endisset
        </p>
    </header>
    @yield('content')
    <footer class="footer">Reporte del sistema · Página <span class="page-number"></span></footer>
</body>
</html>
