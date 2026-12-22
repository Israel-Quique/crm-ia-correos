<div class="content">
    <div class="welcome"><div><h1>Pruebas del sistema</h1><p>Verifica que los servicios y APIs externas respondan correctamente.</p></div></div>
    <div class="card" style="margin-top:24px">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
            <div><h2 style="margin:0">Panel de validación</h2><p style="margin:6px 0 0;color:#64748b">Conectividad de correo, mensajería, seguimiento y tarifas.</p></div>
            <button class="primary-btn" wire:click="runChecks" wire:loading.attr="disabled"><span wire:loading.remove>Ejecutar pruebas</span><span wire:loading>Comprobando...</span></button>
        </div>
        <small style="display:block;color:#64748b;margin-top:12px">Estas comprobaciones consultan los servicios externos, pero no envían mensajes ni crean envíos.</small>
        @if($lastRun)<p style="color:#64748b;margin:18px 0 0">Última ejecución: {{ $lastRun }}</p>@endif
    </div>
    @if($checks)
        @foreach($checks as $group => $items)
            <section aria-label="{{ $group }}" style="margin-top:22px">
                <h2 style="margin:0 0 12px">{{ $group }}</h2>
                <div class="cards-grid">
                    @foreach($items as $key => $check)
                        <div class="card" wire:key="test-{{ $key }}" style="border-left:4px solid {{ $check['ok'] ? '#10B981' : '#EF4444' }}">
                            <div style="font-weight:700">{{ $check['ok'] ? '✓' : '!' }} {{ $check['label'] }}</div>
                            <small style="display:block;color:#64748b;margin-top:8px;word-break:break-word">{{ $check['detail'] }}</small>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    @else
        <div class="card" style="margin-top:18px;color:#64748b">Presiona “Ejecutar pruebas” para validar las conexiones externas y los servicios locales.</div>
    @endif
</div>
