<div class="global-search-container" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <label class="global-search-control">
        <span aria-hidden="true">⌕</span>
        <input
            class="search global-search-input"
            type="search"
            wire:model.live.debounce.300ms="query"
            x-on:focus="open = true"
            placeholder="Buscar paquetes, correos o teléfonos..."
            aria-label="Buscar paquetes, correos electrónicos y números de teléfono"
            autocomplete="off"
        >
    </label>

    @if(mb_strlen(trim($query)) >= 2)
        @php($results = $this->results)
        <section class="global-search-results" x-show="open" x-transition role="region" aria-label="Resultados de búsqueda">
            <div class="global-search-results-heading">Paquetes</div>
            @forelse($results['packages'] as $package)
                <a class="global-search-result" href="{{ route($package->scope === 'internacional' ? 'tracking.international' : 'tracking.national', ['tracking' => $package->tracking_number]) }}">
                    <span class="global-search-result-icon" aria-hidden="true">▱</span>
                    <span class="global-search-result-copy">
                        <strong>{{ $package->tracking_number }}</strong>
                        <small>{{ $package->recipient ?: $package->sender ?: 'Paquete postal' }} · {{ $package->current_event ?: 'Sin evento' }}</small>
                    </span>
                </a>
            @empty
                <p class="global-search-empty">No se encontraron paquetes.</p>
            @endforelse

            <div class="global-search-results-heading">Correos electrónicos</div>
            @forelse($results['emails'] as $email)
                <a class="global-search-result" href="{{ route('email.inbox', ['folder' => $email->direction, 'search' => $query]) }}">
                    <span class="global-search-result-icon" aria-hidden="true">✉</span>
                    <span class="global-search-result-copy">
                        <strong>{{ $email->subject }}</strong>
                        <small>{{ $email->direction === 'received' ? $email->sender : $email->recipient }}</small>
                    </span>
                </a>
            @empty
                <p class="global-search-empty">No se encontraron correos.</p>
            @endforelse

            <div class="global-search-results-heading">Números de teléfono</div>
            @forelse($results['conversations'] as $conversation)
                <a class="global-search-result" href="{{ route('chat', ['phone' => $conversation->phone]) }}">
                    <span class="global-search-result-icon" aria-hidden="true">☎</span>
                    <span class="global-search-result-copy">
                        <strong>{{ $conversation->phone }}</strong>
                        <small>{{ $conversation->contact_name ?: 'Conversación de WhatsApp' }}</small>
                    </span>
                </a>
            @empty
                @forelse($results['phonePackages'] as $package)
                    <a class="global-search-result" href="{{ route($package->scope === 'internacional' ? 'tracking.international' : 'tracking.national', ['tracking' => $package->tracking_number]) }}">
                        <span class="global-search-result-icon" aria-hidden="true">☎</span>
                        <span class="global-search-result-copy">
                            <strong>{{ $package->phone ?: $package->cds_phone ?: $package->origin_phone }}</strong>
                            <small>{{ $package->recipient ?: 'Paquete '.$package->tracking_number }}</small>
                        </span>
                    </a>
                @empty
                    <p class="global-search-empty">No se encontraron teléfonos.</p>
                @endforelse
            @endforelse
        </section>
    @endif
</div>
