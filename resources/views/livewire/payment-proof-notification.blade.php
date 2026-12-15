<a
    class="payment-proof-notification"
    href="{{ route('payment-verifications.index') }}"
    aria-label="Comprobantes pendientes de revisión: {{ $pendingCount }}"
    title="Comprobantes por revisar"
    wire:poll.15s
>
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M6 3.5h12v17l-3-1.8-3 1.8-3-1.8-3 1.8v-17Z"/>
        <path d="M9 8h6M9 11.5h6M9 15h3"/>
    </svg>
    @if ($pendingCount > 0)
        <strong class="payment-proof-badge" aria-label="{{ $pendingCount }} comprobantes pendientes">
            {{ $pendingCount > 99 ? '99+' : $pendingCount }}
        </strong>
    @endif
</a>

<style>
    .payment-proof-notification{position:relative;display:grid;place-items:center;flex:none;width:40px;height:40px;border:1px solid #b7791f;border-radius:12px;background:#172640;color:#facc15;text-decoration:none;transition:background .15s ease,border-color .15s ease}
    .payment-proof-notification:hover{background:#3a2b0b;border-color:#facc15}
    .payment-proof-notification svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .payment-proof-notification .payment-proof-badge{position:absolute;top:-5px;right:-5px;display:grid;min-width:18px;height:18px;place-items:center;padding:0 4px;border:2px solid #0b192c;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;line-height:1}
    @media(max-width:560px){.payment-proof-notification{width:36px;height:36px}}
</style>
