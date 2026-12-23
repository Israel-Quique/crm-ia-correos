<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Conversa OS' }}</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @stack('styles')
    <style>
        .app-shell .topbar{gap:16px}
        .app-shell .topbar-tools{display:flex;align-items:center;gap:14px;margin-left:auto;flex:none}
        .app-shell .topbar-tools>.profile{flex:none}
        .global-search-container{position:relative;width:min(280px,38vw);flex:none}
        .global-search-control{position:relative;display:block}
        .app-shell .topbar .global-search-input{width:100%!important;padding-left:34px!important}
        .global-search-control>span{position:absolute;z-index:1;top:50%;left:13px;transform:translateY(-50%);color:inherit;pointer-events:none}
        .global-search-results{position:absolute;top:calc(100% + 10px);left:0;z-index:1200;width:min(440px,80vw);max-height:min(70vh,560px);overflow-y:auto;border:1px solid #455767;border-radius:12px;background:#243744;color:#f1f5f9;box-shadow:0 16px 38px #0005}
        .global-search-results-heading{position:sticky;top:0;padding:9px 13px;background:#1a2a35;color:#e5b64a;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .global-search-result{display:flex;align-items:center;gap:10px;padding:10px 13px;color:inherit;text-decoration:none}
        .global-search-result:hover,.global-search-result:focus-visible{background:#304654;outline:0}
        .global-search-result-icon{display:grid;width:30px;height:30px;flex:none;place-items:center;border:1px solid #455767;border-radius:8px;color:#e5b64a}
        .global-search-result-copy{display:grid;min-width:0;gap:3px}
        .global-search-result-copy strong,.global-search-result-copy small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .global-search-result-copy strong{font-size:12px}
        .global-search-result-copy small,.global-search-empty{color:#bac6d0;font-size:11px}
        .global-search-empty{margin:0;padding:10px 13px}
        /* La navegación de campañas se muestra únicamente por canal. */
        .sidebar-nav > span.nav-icon, .sidebar-nav > em { display:none }
        .sidebar-nav .nav-item-disabled{opacity:.55;cursor:default;pointer-events:none}
        .sidebar-nav .nav-item-disabled small{display:block;font-size:9px;color:#9aa9b9;line-height:1.1}
        @media(max-width:700px){.app-shell .topbar-tools{gap:8px}}
    </style>
</head>
<body>
<div class="app-shell">
    @php($topUser=auth()->user())
    @php($isPaymentOperator=$topUser?->isPaymentOperator() ?? false)
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">CB</span>
            <span><small>CORREOS TRACKING</small>Conversa OS</span>
        </div>
        <svg class="sidebar-icon-library" aria-hidden="true" focusable="false">
            <symbol id="nav-home" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></symbol>
            <symbol id="nav-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5a6.5 6.5 0 0 1 13 0V20zM16 5a3.5 3.5 0 0 1 0 6.8M18 14a5 5 0 0 1 3.5 4.8V20h-3"/></symbol>
            <symbol id="nav-phone" viewBox="0 0 24 24"><rect x="6" y="2.5" width="12" height="19" rx="2"/><path d="M10 18.5h4"/></symbol>
            <symbol id="nav-shield" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6z"/><path d="m9 12 2 2 4-4"/></symbol>
            <symbol id="nav-send" viewBox="0 0 24 24"><path d="m3 11 18-8-8 18-2.5-7.5zM10.5 13.5 21 3"/></symbol>
            <symbol id="nav-file" viewBox="0 0 24 24"><path d="M6 3h8l5 5v13H6zM14 3v5h5M9 13h7M9 17h7"/></symbol>
            <symbol id="nav-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></symbol>
            <symbol id="nav-chart" viewBox="0 0 24 24"><path d="M4 20V4M4 20h17M8 16v-4h3v4M14 16V8h3v8"/></symbol>
            <symbol id="nav-route" viewBox="0 0 24 24"><circle cx="6" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 18h3a3 3 0 0 0 3-3v-4a3 3 0 0 1 3-3h1"/></symbol>
            <symbol id="nav-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 10-13h-7z"/></symbol>
            <symbol id="nav-flow" viewBox="0 0 24 24"><rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 12h12M6 12v4M18 12v4"/></symbol>
            <symbol id="nav-chat" viewBox="0 0 24 24"><path d="M4 4h16v13H9l-5 4z"/><path d="M8 9h8M8 13h5"/></symbol>
            <symbol id="nav-settings" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="18" r="2"/></symbol>
            <symbol id="nav-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
            <symbol id="nav-list" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></symbol>
            <symbol id="nav-logout" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></symbol>
        </svg>
        <nav class="sidebar-nav" aria-label="Navegación principal">
            @if($isPaymentOperator)
                @if($topUser?->hasPermission('ver-chat'))
                <a class="nav-item {{ request()->routeIs('chat')?'active':'' }}" href="{{ route('chat') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-chat"></use></svg></span><em>Ver conversaciones</em>
                </a>
                @endif
                @if($topUser?->hasPermission('ver-comprobantes'))
                <a class="nav-item {{ request()->routeIs('payment-verifications.*')?'active':'' }}" href="{{ route('payment-verifications.index') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-check"></use></svg></span><em>Comprobantes de pago</em>
                </a>
                @endif
                @if($topUser?->hasPermission('ver-rastreo'))
                <a class="nav-item {{ request()->routeIs('tracking.*')?'active':'' }}" href="{{ route('tracking.national') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-route"></use></svg></span><em>Guías y rastreo</em>
                </a>
                @endif
            @else
            @if($topUser?->hasPermission('ver-dashboard'))
            <a class="nav-item {{ request()->routeIs('dashboard')?'active':'' }}" href="{{ route('dashboard') }}" aria-label="Panel principal">
                <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-home"></use></svg></span><em>Panel principal</em>
            </a>
            @endif
            @if($topUser?->hasPermission('gestionar-campanas'))
            <details class="nav-group" data-compact="CA" {{ request()->routeIs('postal-campaign-templates*', 'promotions')?'open':'' }}>
                <summary class="nav-label">CAMPAÑAS POSTALES</summary>
                <a class="nav-item {{ request()->routeIs('promotions')?'active':'' }}" href="{{ route('promotions') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-bolt"></use></svg></span><em>Promociones</em>
                </a>
                <a class="nav-item {{ request()->routeIs('postal-campaign-templates.national')?'active':'' }}" href="{{ route('postal-campaign-templates.national') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Mensajes predeterminados · Nacional</em>
                </a>
                <a class="nav-item {{ request()->routeIs('postal-campaign-templates.international')?'active':'' }}" href="{{ route('postal-campaign-templates.international') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Mensajes predeterminados · Internacional</em>
                </a>
            </details>
            <details class="nav-group" data-compact="WA" {{ request()->routeIs('postal-campaigns.whatsapp')?'open':'' }}>
                <summary class="nav-label">WHATSAPP</summary>
                <a class="nav-item {{ request()->routeIs('postal-campaigns.whatsapp')?'active':'' }}" href="{{ route('postal-campaigns.whatsapp') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-send"></use></svg></span><em>Campañas WhatsApp</em>
                </a>
            </details>
            <details class="nav-group" data-compact="SM" {{ request()->routeIs('postal-campaigns.sms')?'open':'' }}>
                <summary class="nav-label">SMS</summary>
                <a class="nav-item {{ request()->routeIs('postal-campaigns.sms')?'active':'' }}" href="{{ route('postal-campaigns.sms') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-send"></use></svg></span><em>Campañas SMS</em>
                </a>
            </details>
            <details class="nav-group" data-compact="CO" {{ request()->routeIs('postal-campaigns.email', 'email.*')?'open':'' }}>
                <summary class="nav-label">CORREO</summary>
                <a class="nav-item {{ request()->routeIs('postal-campaigns.email')?'active':'' }}" href="{{ route('postal-campaigns.email') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-send"></use></svg></span><em>Campañas de correo</em>
                </a>
                <a class="nav-item {{ request()->routeIs('email.inbox')?'active':'' }}" href="{{ route('email.inbox') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-chat"></use></svg></span><em>Bandeja de correo</em>
                </a>
                <a class="nav-item {{ request()->routeIs('email.test')?'active':'' }}" href="{{ route('email.test') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-check"></use></svg></span><em>Redactar correo</em>
                </a>
                <a class="nav-item {{ request()->routeIs('email.event-templates')?'active':'' }}" href="{{ route('email.event-templates') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Correos personalizados</em>
                </a>
            </details>
            @endif
            @if($topUser?->hasPermission('consultar-tarifas') || $topUser?->hasPermission('ver-rastreo'))
            <details class="nav-group" data-compact="OP" {{ request()->routeIs('tariffs','tracking.*')?'open':'' }}>
                <summary class="nav-label">OPERACIONES POSTALES</summary>
                @if($topUser?->hasPermission('consultar-tarifas'))
                <a class="nav-item {{ request()->routeIs('tariffs')?'active':'' }}" href="{{ route('tariffs') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-chart"></use></svg></span><em>Delivery Express · Tarifas</em></a>
                @endif
                @if($topUser?->hasPermission('ver-rastreo'))
                <a class="nav-item {{ request()->routeIs('tracking.*')?'active':'' }}" href="{{ route('tracking.national') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-route"></use></svg></span><em>Guías y rastreo</em></a>
                @endif
            </details>
            @endif
            @if($topUser?->hasPermission('gestionar-reclamos'))
            <details class="nav-group" data-compact="RC" {{ request()->routeIs('postal-claims*')?'open':'' }}>
                <summary class="nav-label">RECLAMOS POSTALES</summary>
                <a class="nav-item {{ request()->routeIs('postal-claims')?'active':'' }}" href="{{ route('postal-claims') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-list"></use></svg></span><em>Tabla de reclamos</em></a>
            </details>
            @endif
            @if($topUser?->hasPermission('gestionar-respuestas-automaticas') || $topUser?->hasPermission('gestionar-flujos'))
            <details class="nav-group" data-compact="AU" {{ request()->routeIs('automatic-responses','automation')?'open':'' }}>
                <summary class="nav-label">AUTOMATIZACIÓN</summary>
                @if($topUser?->hasPermission('gestionar-respuestas-automaticas'))
                <a class="nav-item {{ request()->routeIs('automatic-responses')?'active':'' }}" href="{{ route('automatic-responses') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-bolt"></use></svg></span><em>Respuestas automáticas</em></a>
                @endif
                @if($topUser?->hasPermission('gestionar-flujos'))
                <a class="nav-item {{ request()->routeIs('automation')?'active':'' }}" href="{{ route('automation') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-flow"></use></svg></span><em>Árbol de decisión</em></a>
                @endif
            </details>
            @endif
            @if($topUser?->hasPermission('ver-chat') || $topUser?->hasPermission('gestionar-plantillas-meta'))
            <details class="nav-group" data-compact="ME" {{ request()->routeIs('chat', 'meta-message-templates')?'open':'' }}>
                <summary class="nav-label">MENSAJERÍA</summary>
                @if($topUser?->hasPermission('ver-chat'))
                <a class="nav-item {{ request()->routeIs('chat')?'active':'' }}" href="{{ route('chat') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-chat"></use></svg></span><em>Chat</em></a>
                @endif
                @if($topUser?->hasPermission('gestionar-plantillas-meta'))
                <a class="nav-item {{ request()->routeIs('meta-message-templates')?'active':'' }}" href="{{ route('meta-message-templates') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Plantillas Meta</em>
                </a>
                @endif
            </details>
            @endif
            @if($topUser?->hasPermission('ver-auditoria'))
            <details class="nav-group" data-compact="RP" {{ request()->routeIs('reports*')?'open':'' }}>
                <summary class="nav-label">REPORTES</summary>
                <a class="nav-item {{ request()->routeIs('reports')?'active':'' }}" href="{{ route('reports') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-chart"></use></svg></span><em>Gráficas de reportes</em>
                </a>
                <a class="nav-item {{ request()->routeIs('reports.claims')?'active':'' }}" href="{{ route('reports.claims') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Reclamos y resolución</em>
                </a>
                <a class="nav-item {{ request()->routeIs('reports.campaigns')?'active':'' }}" href="{{ route('reports.campaigns') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-send"></use></svg></span><em>Envíos de campañas</em>
                </a>
                <a class="nav-item {{ request()->routeIs('reports.stagnation')?'active':'' }}" href="{{ route('reports.stagnation') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-route"></use></svg></span><em>Antigüedad de envíos</em>
                </a>
                <a class="nav-item {{ request()->routeIs('reports.audit')?'active':'' }}" href="{{ route('reports.audit') }}">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-shield"></use></svg></span><em>Auditoría operativa</em>
                </a>
            </details>
            @endif
            @if($topUser?->hasPermission('ver-usuarios') || $topUser?->hasPermission('gestionar-roles') || $topUser?->hasPermission('ver-pagos-y-qr') || $topUser?->hasPermission('gestionar-qr-de-pago'))
            <details class="nav-group" data-compact="AD" {{ request()->routeIs('users.*','roles.*','whatsapp.test-numbers','payments.*','payment-verifications.*')?'open':'' }}>
                <summary class="nav-label">ADMINISTRACIÓN</summary>
                @if($topUser?->hasPermission('ver-usuarios'))
                <a class="nav-item {{ request()->routeIs('users.index')?'active':'' }}" href="{{ route('users.index') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-users"></use></svg></span><em>Usuarios</em></a>
                @endif
                @if($topUser?->hasPermission('gestionar-configuracion'))
                <a class="nav-item {{ request()->routeIs('whatsapp.test-numbers')?'active':'' }}" href="{{ route('whatsapp.test-numbers') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-phone"></use></svg></span><em>Números de prueba</em></a>
                @endif
                @if($topUser?->hasPermission('gestionar-roles'))
                <a class="nav-item {{ request()->routeIs('roles.index')?'active':'' }}" href="{{ route('roles.index') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-shield"></use></svg></span><em>Roles</em></a>
                @endif
                @if($topUser?->hasPermission('ver-pagos-y-qr'))
                <a class="nav-item {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-file"></use></svg></span><em>Pagos y QR</em></a>
                @endif
                @if($topUser?->hasPermission('ver-comprobantes'))
                    <a class="nav-item {{ request()->routeIs('payment-verifications.*') ? 'active' : '' }}" href="{{ route('payment-verifications.index') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-check"></use></svg></span><em>Comprobantes de pago</em></a>
                @endif
            </details>
            @endif
            @if($topUser?->hasPermission('gestionar-configuracion'))
            <details class="nav-group" data-compact="SI" {{ request()->routeIs('settings','tests','audit-log')?'open':'' }}>
                <summary class="nav-label">SISTEMA</summary>
                <a class="nav-item {{ request()->routeIs('settings')?'active':'' }}" href="{{ route('settings') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-settings"></use></svg></span><em>Configuraciones</em></a>
                <a class="nav-item {{ request()->routeIs('tests')?'active':'' }}" href="{{ route('tests') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-check"></use></svg></span><em>Pruebas del sistema</em></a>
                <a class="nav-item {{ request()->routeIs('audit-log')?'active':'' }}" href="{{ route('audit-log') }}"><span class="nav-icon" aria-hidden="true"><svg><use href="#nav-list"></use></svg></span><em>Historial y auditoría</em></a>
            </details>
            @endif
            @endif
        </nav>
        <div class="sidebar-bottom">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="nav-item" type="submit" aria-label="Cerrar sesión">
                    <span class="nav-icon" aria-hidden="true"><svg><use href="#nav-logout"></use></svg></span><em>Cerrar sesión</em>
                </button>
            </form>
        </div>
    </aside>
    <section class="main">
        <header class="topbar">
            <livewire:global-search />
            <div class="topbar-tools">
                @unless($isPaymentOperator)
                    <livewire:whatsapp-notifications />
                @endunless
                @if($topUser?->hasPermission('ver-comprobantes'))
                    <livewire:payment-proof-notification />
                @endif
                <div class="profile">
                    <div class="avatar purple-bg">{{ $topUser ? collect(explode(' ', trim($topUser->name)))->filter()->take(2)->map(fn($part)=>mb_strtoupper(mb_substr($part,0,1)))->join('') : '—' }}</div>
                    <div><strong>{{ $topUser?->name ?? 'Sin sesión' }}</strong><small>{{ $topUser?->email ?? 'Conversa OS' }}</small></div>
                </div>
            </div>
        </header>
        @yield('content')
    </section>
</div>
</body>
</html>
