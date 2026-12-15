<header class="reports-hero">
    <div>
        <h1>{{ $reportTitle }}</h1>
        <p>{{ $reportDescription }}</p>
    </div>
    <div class="reports-hero-actions">
        <a class="reports-download" href="{{ route($pdfRoute, $pdfParameters) }}">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
                <path d="M7 3.75h7l4.25 4.5v12H7a2 2 0 0 1-2-2v-12a2.5 2.5 0 0 1 2-2.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                <path d="M14 4v5h4M12 11v6m-2.5-2.5L12 17l2.5-2.5M9 20.25h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Descargar PDF</span>
        </a>
        <a class="reports-link" href="{{ route('reports') }}">← Todos los reportes</a>
    </div>
</header>
