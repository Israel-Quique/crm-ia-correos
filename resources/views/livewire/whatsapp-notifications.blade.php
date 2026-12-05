<div
    class="whatsapp-notifications"
    wire:poll.5s="checkForNewMessages"
    x-data="{
        open: false,
        claimsOpen: false,
        audioContext: null,
        activateSound() {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (!AudioContextClass) {
                console.warn('Este navegador no admite notificaciones de audio.');
                return;
            }
            this.audioContext ??= new AudioContextClass();
            if (this.audioContext.state === 'suspended') {
                this.audioContext.resume().catch(error => console.warn('No se pudo activar el sonido de notificaciones.', error));
            }
        },
        playNotificationSound() {
            if (!this.audioContext) return;
            if (this.audioContext.state === 'suspended') {
                this.audioContext.resume()
                    .then(() => this.playNotificationTone())
                    .catch(error => console.warn('No se pudo reproducir el sonido de notificación.', error));
                return;
            }
            this.playNotificationTone();
        },
        playNotificationTone() {
            if (!this.audioContext || this.audioContext.state !== 'running') return;
            const start = this.audioContext.currentTime;
            [[880, 0, 0.13], [660, 0.17, 0.2]].forEach(([frequency, offset, duration]) => {
                const oscillator = this.audioContext.createOscillator();
                const gain = this.audioContext.createGain();
                const noteStart = start + offset;
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(frequency, noteStart);
                gain.gain.setValueAtTime(0.0001, noteStart);
                gain.gain.exponentialRampToValueAtTime(0.12, noteStart + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, noteStart + duration);
                oscillator.connect(gain);
                gain.connect(this.audioContext.destination);
                oscillator.start(noteStart);
                oscillator.stop(noteStart + duration);
            });
        }
    }"
    x-init="
        window.addEventListener('pointerdown', () => activateSound(), { once: true });
        window.addEventListener('keydown', () => activateSound(), { once: true });
    "
    x-on:whatsapp-message-received.window="playNotificationSound()"
    x-on:keydown.escape.window="open = false; claimsOpen = false"
    x-on:click.outside="open = false; claimsOpen = false"
>
    <style>
        .whatsapp-notifications{position:relative;display:flex;align-items:center;gap:10px}
        .notification-bell{position:relative;display:grid;place-items:center;width:40px;height:40px;border:1px solid #405472;border-radius:12px;background:#172640;color:#e2e8f0;cursor:pointer;transition:background .15s ease,border-color .15s ease}
        .notification-bell:hover,.notification-bell[aria-expanded="true"]{background:#263858;border-color:#eab308}
        .notification-bell svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .notification-badge{position:absolute;top:-5px;right:-5px;display:grid;place-items:center;min-width:18px;height:18px;padding:0 4px;border:2px solid #0b192c;border-radius:999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;line-height:1}
        .claim-bell{border-color:#b7791f;color:#facc15}.claim-bell:hover,.claim-bell[aria-expanded="true"]{background:#3a2b0b;border-color:#facc15}.claim-badge{background:#f59e0b;color:#17202b}
        .notification-dropdown{position:absolute;z-index:30;top:calc(100% + 10px);right:0;width:min(350px,calc(100vw - 24px));overflow:hidden;border:1px solid #405472;border-radius:14px;background:#172640;color:#f8fafc;box-shadow:0 14px 35px #02061766}
        .notification-dropdown[x-cloak]{display:none}
        .notification-heading{display:flex;align-items:center;justify-content:space-between;padding:13px 15px;border-bottom:1px solid #334766;font-size:13px;font-weight:800}
        .notification-heading small{color:#aabbd1;font-size:11px;font-weight:600}
        .notification-item{display:flex;gap:10px;padding:12px 14px;border-bottom:1px solid #263858;color:inherit;text-decoration:none;transition:background .15s ease}
        .notification-item:last-child{border-bottom:0}
        .notification-item:hover{background:#263858}
        .notification-dot{width:8px;height:8px;flex:none;margin-top:5px;border-radius:50%;background:#64748b}
        .notification-dot.unread{background:#facc15;box-shadow:0 0 0 3px #facc1526}
        .notification-copy{min-width:0;flex:1}
        .notification-copy strong{display:block;overflow:hidden;font-size:12px;text-overflow:ellipsis;white-space:nowrap}
        .notification-copy span{display:block;overflow:hidden;margin-top:3px;color:#cbd5e1;font-size:11px;text-overflow:ellipsis;white-space:nowrap}
        .notification-copy time{display:block;margin-top:5px;color:#94a3b8;font-size:10px}
        .notification-empty{padding:24px 16px;color:#aabbd1;text-align:center;font-size:12px}
        .claims-dropdown{right:0}.notification-claims-heading{background:#241b0a;color:#fde68a}
        @media(max-width:560px){.notification-bell{width:36px;height:36px}.notification-dropdown{right:-55px}}
    </style>
    <button
        type="button"
        class="notification-bell"
        aria-label="Notificaciones de WhatsApp"
        title="Notificaciones de WhatsApp"
        x-bind:aria-expanded="open.toString()"
        x-on:click.stop="open = !open; claimsOpen = false; activateSound()"
    >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
        @if($unreadCount > 0)
            <span class="notification-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
        @endif
    </button>
    <button
        type="button"
        class="notification-bell claim-bell"
        aria-label="Alertas de reclamos"
        title="Alertas de reclamos"
        x-bind:aria-expanded="claimsOpen.toString()"
        x-on:click.stop="claimsOpen = !claimsOpen; open = false; activateSound()"
    >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v5M12 17h.01"/></svg>
        @if($openClaims->count() > 0)
            <span class="notification-badge claim-badge">{{ $openClaims->count() > 99 ? '99+' : $openClaims->count() }}</span>
        @endif
    </button>
    <div class="notification-dropdown" x-cloak x-show="open" x-transition>
        <div class="notification-heading">
            <span>Mensajes de WhatsApp</span>
            <small>{{ $unreadCount }} sin leer</small>
        </div>
        @if($openClaims->isNotEmpty())
            <div class="notification-heading notification-claims-heading"><span>⚠ Reclamos pendientes</span><small>{{ $openClaims->count() }}</small></div>
            @foreach($openClaims as $claim)
                <a class="notification-item notification-claim" href="{{ route('chat', ['phone' => $claim->customer_phone]) }}" wire:key="whatsapp-claim-notification-{{ $claim->id }}">
                    <span class="notification-dot unread" aria-hidden="true"></span>
                    <span class="notification-copy">
                        <strong>{{ $claim->claim_number }} · {{ $claim->tracking_number ?: 'Sin guía' }}</strong>
                        <span>{{ $claim->customer_name }} · {{ $claim->customer_phone ?: 'Sin teléfono' }}</span>
                        <time>{{ $claim->description }}</time>
                    </span>
                </a>
            @endforeach
        @endif
        @forelse($recentMessages as $notification)
            <a class="notification-item" href="{{ route('chat', ['phone' => $notification->phone]) }}" wire:key="whatsapp-notification-{{ $notification->id }}">
                <span class="notification-dot {{ $notification->read_at ? '' : 'unread' }}" aria-hidden="true"></span>
                <span class="notification-copy">
                    <strong>{{ $notification->contact_name ?: $notification->phone }}</strong>
                    <span>{{ $notification->message ?: '['.$notification->message_type.']' }}</span>
                    <time>{{ optional($notification->received_at)->timezone('America/La_Paz')->diffForHumans() }}</time>
                </span>
            </a>
        @empty
            <div class="notification-empty">Todavía no hay mensajes entrantes.</div>
        @endforelse
    </div>
    <div class="notification-dropdown claims-dropdown" x-cloak x-show="claimsOpen" x-transition>
        <div class="notification-heading"><span>⚠ Reclamos pendientes</span><small>{{ $openClaims->count() }} abiertos</small></div>
        @forelse($openClaims as $claim)
            <a class="notification-item notification-claim" href="{{ route('chat', ['phone' => $claim->customer_phone]) }}" wire:key="claim-alert-{{ $claim->id }}">
                <span class="notification-dot unread" aria-hidden="true"></span>
                <span class="notification-copy">
                    <strong>{{ $claim->claim_number }} · {{ $claim->tracking_number ?: 'Sin guía' }}</strong>
                    <span>{{ $claim->customer_name }} · {{ $claim->customer_phone ?: 'Sin teléfono' }}</span>
                    <time>{{ $claim->description }}</time>
                </span>
            </a>
        @empty
            <div class="notification-empty">No hay reclamos pendientes.</div>
        @endforelse
    </div>
</div>
