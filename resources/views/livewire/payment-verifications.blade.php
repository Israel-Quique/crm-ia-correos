<section class="card" wire:poll.15s>
    <style>
        .payment-review{display:grid;gap:16px}
        .payment-review-tabs{display:flex;flex-wrap:wrap;gap:8px}
        .payment-review-tab{border:1px solid #cbd5e1;border-radius:8px;padding:8px 12px;background:#fff;color:#334155;cursor:pointer}
        .payment-review-tab.active{border-color:#ca8a04;background:#fff8df;color:#713f12;font-weight:700}
        .payment-review-alert{padding:10px 12px;border-radius:8px;background:#dcfce7;color:#166534}
        .payment-review-error{padding:10px 12px;border-radius:8px;background:#fee2e2;color:#991b1b}
        .payment-review-list{display:grid;gap:12px}
        .payment-review-item{display:grid;grid-template-columns:minmax(180px,260px) minmax(0,1fr);gap:16px;padding:16px;border:1px solid #d5deea;border-radius:12px;background:#fff}
        .payment-review-media{display:grid;place-items:center;min-height:180px;border-radius:8px;background:#f1f5f9;overflow:hidden}
        .payment-review-media img{display:block;max-width:100%;max-height:300px;object-fit:contain}
        .payment-review-details{display:grid;align-content:start;gap:9px;min-width:0}
        .payment-review-details h2{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0;font-size:16px}
        .payment-review-details p{margin:0;color:#475569;overflow-wrap:anywhere}
        .payment-review-meta{color:#64748b;font-size:12px}
        .payment-review-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
        .payment-review-actions button{min-height:38px}
        .payment-review-status{display:inline-flex;align-items:center;border-radius:999px;padding:4px 9px;font-size:11px;font-weight:700}
        .payment-review-status.pending{background:#fef3c7;color:#92400e}
        .payment-review-status.verified{background:#dcfce7;color:#166534}
        .payment-review-status.not_payment{background:#fee2e2;color:#991b1b}
        .payment-review-amount{width:fit-content;border-radius:8px;padding:8px 11px;background:#eff6ff;color:#1e3a8a!important;font-size:14px;font-weight:700}
        .payment-review-empty{padding:32px;text-align:center;color:#64748b}
        .customer-request-status{display:grid;gap:8px;padding:10px 12px;border-radius:8px;background:#f1f5f9;color:#334155}
        .customer-request-status strong{color:#0f172a}
        .customer-request-error{color:#b91c1c!important}
        .customer-request-modal{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:#0f172a99}
        .customer-request-dialog{width:min(760px,100%);max-height:90vh;overflow:auto;padding:22px;border-radius:14px;background:#fff;box-shadow:0 20px 60px #0f172a55}
        .customer-request-dialog h2{margin:0 0 6px}
        .customer-request-dialog p{margin:0 0 16px;color:#64748b}
        .customer-request-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .customer-request-fields label{display:grid;gap:5px;color:#334155;font-size:13px;font-weight:600}
        .customer-request-fields .wide{grid-column:1/-1}
        .customer-request-error{margin:10px 0;color:#b91c1c}
        .customer-request-modal-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
        @media(max-width:700px){.payment-review-item{grid-template-columns:1fr}.payment-review-media{min-height:140px}}
        @media(max-width:520px){.customer-request-fields{grid-template-columns:1fr}.customer-request-fields .wide{grid-column:auto}}
    </style>

    <div class="payment-review">
        <div class="payment-review-tabs" role="tablist" aria-label="Estado de comprobantes">
            <button type="button" class="payment-review-tab {{ $tab === 'pending' ? 'active' : '' }}" wire:click="setTab('pending')">
                Pendientes ({{ $counts['pending'] }})
            </button>
            <button type="button" class="payment-review-tab {{ $tab === 'verified' ? 'active' : '' }}" wire:click="setTab('verified')">
                Verificados ({{ $counts['verified'] }})
            </button>
            <button type="button" class="payment-review-tab {{ $tab === 'not_payment' ? 'active' : '' }}" wire:click="setTab('not_payment')">
                No son comprobantes ({{ $counts['not_payment'] }})
            </button>
        </div>

        @if (session()->has('paymentVerificationMessage'))
            <div class="payment-review-alert" role="status">{{ session('paymentVerificationMessage') }}</div>
        @endif
        @if (session()->has('paymentVerificationError'))
            <div class="payment-review-error" role="alert">{{ session('paymentVerificationError') }}</div>
        @endif

        <div class="payment-review-list">
            @forelse ($messages as $chatMessage)
                @php
                    $mediaPath = (string) data_get($chatMessage->raw_payload, $chatMessage->message_type.'.local_path', '');
                    $mediaReady = str_starts_with($mediaPath, 'whatsapp-media/') && \Illuminate\Support\Facades\Storage::disk('local')->exists($mediaPath);
                    $verification = $chatMessage->paymentVerification;
                @endphp
                <article class="payment-review-item" wire:key="payment-proof-{{ $chatMessage->id }}">
                    <div class="payment-review-media">
                        @if ($mediaReady && $chatMessage->message_type === 'image')
                            <a href="{{ route('whatsapp.media', $chatMessage) }}" target="_blank" rel="noopener">
                                <img src="{{ route('whatsapp.media', $chatMessage) }}" alt="Imagen enviada como comprobante">
                            </a>
                        @elseif ($mediaReady)
                            <a href="{{ route('whatsapp.media', $chatMessage) }}" target="_blank" rel="noopener">📎 Abrir documento enviado</a>
                        @else
                            <span class="payment-review-meta">Descargando archivo…</span>
                        @endif
                    </div>

                    <div class="payment-review-details">
                        <h2>
                            {{ $chatMessage->contact_name ?: $chatMessage->phone }}
                            <span class="payment-review-status {{ $tab }}">
                                {{ ['pending' => 'Pendiente', 'verified' => 'Verificado', 'not_payment' => 'No es comprobante'][$tab] }}
                            </span>
                        </h2>
                        <p>WhatsApp: {{ $chatMessage->phone }}</p>
                        <p class="payment-review-amount">
                            Costo del envío:
                            {{ $expectedAmounts[$chatMessage->id] ?? 'No registrado en el historial' }}
                        </p>
                        @if (filled($chatMessage->message))
                            <p>{{ $chatMessage->message }}</p>
                        @endif
                        <p class="payment-review-meta">
                            Recibido {{ optional($chatMessage->received_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }}
                            · {{ $chatMessage->message_type === 'image' ? 'Imagen' : 'Documento' }}
                        </p>

                        @if ($tab === 'pending')
                            <div class="payment-review-actions">
                                @if (auth()->user()?->hasPermission('confirmar-pagos-en-yape'))
                                    <button
                                        type="button"
                                        class="primary-btn"
                                        wire:click="confirmPayment({{ $chatMessage->id }})"
                                        wire:confirm="Confirma solo si revisaste Yape y comprobaste que el abono de este cliente llegó por el monto correspondiente. ¿Marcar pago verificado?"
                                        @disabled(! $mediaReady)
                                    >Confirmar pago en Yape</button>
                                @endif
                                @if (auth()->user()?->hasPermission('descartar-comprobantes'))
                                    <button
                                        type="button"
                                        class="secondary-btn"
                                        wire:click="markNotPayment({{ $chatMessage->id }})"
                                        wire:confirm="¿Marcar este archivo como algo que no es un comprobante de pago?"
                                        @disabled(! $mediaReady)
                                    >No es comprobante</button>
                                @endif
                            </div>
                        @else
                            <p class="payment-review-meta">
                                {{ $verification?->status === 'verified' ? 'Pago verificado en Yape' : 'Marcado como no comprobante' }}
                                @if ($verification?->reviewer)
                                    por {{ $verification->reviewer->name }}
                                @endif
                                @if ($verification?->reviewed_at)
                                    · {{ $verification->reviewed_at->timezone('America/La_Paz')->format('d/m/Y H:i') }}
                                @endif
                            </p>
                            @if ($verification?->status === 'verified')
                                @if ($verification->customer_package_data)
                                    <div class="customer-request-status" role="status">
                                        <strong>Datos del paquete recibidos por WhatsApp.</strong>
                                        <span>El formulario de creación se abrirá con los datos del cliente completados.</span>
                                    </div>
                                    @if ($verification->customer_request_status === 'created')
                                        <div class="customer-request-status" role="status">
                                            <strong>Solicitud creada: {{ $verification->customer_request_code }}</strong>
                                            @if ($verification->customer_request_price !== null)
                                                <span>Precio: Bs {{ $verification->customer_request_price }}</span>
                                            @endif
                                        </div>
                                    @elseif ($verification->customer_request_status === 'unknown')
                                        <div class="customer-request-status" role="alert">
                                            <strong>No se pudo confirmar el resultado de la API.</strong>
                                            <span>{{ $verification->customer_request_error }}</span>
                                            <span>Verifica la solicitud en Correos antes de intentar otra vez para evitar duplicados.</span>
                                        </div>
                                    @elseif ($verification->customer_request_status === 'creating')
                                        <div class="customer-request-status" role="status">
                                            <strong>Solicitud en proceso.</strong>
                                            <span>Si esta pantalla quedó así tras un error, verifica el resultado en Correos antes de reintentar.</span>
                                        </div>
                                    @else
                                        @if ($verification->customer_request_status === 'failed')
                                            <div class="customer-request-status" role="alert">
                                                <strong>No se creó la solicitud.</strong>
                                                <span class="customer-request-error">{{ $verification->customer_request_error }}</span>
                                            </div>
                                        @endif
                                        @if (auth()->user()?->hasPermission('confirmar-pagos-en-yape'))
                                            <div class="payment-review-actions">
                                                <button type="button" class="primary-btn" wire:click="openCustomerRequestForm({{ $chatMessage->id }})">
                                                    {{ $verification->customer_request_status === 'failed' ? 'Corregir e intentar de nuevo' : 'Ingresar datos y crear solicitud' }}
                                                </button>
                                            </div>
                                        @endif
                                    @endif
                                @else
                                    <div class="customer-request-status" role="status">
                                        <strong>Esperando todos los datos del cliente.</strong>
                                        <span>La guía solo podrá crearse cuando el cliente complete los ocho campos solicitados por WhatsApp.</span>
                                    </div>
                                @endif
                            @endif
                        @endif

                        @if (filled($chatMessage->phone) && auth()->user()?->hasPermission('ver-chat'))
                            <div class="payment-review-actions">
                                <a
                                    class="secondary-btn"
                                    href="{{ route('chat', ['phone' => $chatMessage->phone]) }}"
                                    aria-label="Abrir chat con {{ $chatMessage->contact_name ?: $chatMessage->phone }}"
                                >Ir al chat</a>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="payment-review-empty">
                    {{ $tab === 'pending' ? 'No hay comprobantes pendientes de revisión.' : 'No hay registros en esta categoría.' }}
                </div>
            @endforelse
        </div>

        {{ $messages->links() }}

        @if ($showCustomerRequestForm)
            <div class="customer-request-modal" role="presentation">
                <section class="customer-request-dialog" role="dialog" aria-modal="true" aria-labelledby="customer-request-title">
                    <h2 id="customer-request-title">Crear solicitud de paquete</h2>
                    <p>Pago verificado de {{ $requestCustomerLabel }}. Revisa los datos antes de enviarlos a Correos.</p>
                    @if ($requestServiceLabel)
                        <p>Servicio cotizado: {{ $requestServiceLabel }}. El ID de servicio debe ingresarlo el operador.</p>
                    @endif

                    <form wire:submit="createCustomerRequest">
                        <div class="customer-request-fields">
                            <label>ID del cliente
                                <input class="input" type="number" min="1" wire:model="clientId">
                                @error('clientId')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>ID de servicio extra
                                <input class="input" type="number" min="1" wire:model="extraServiceId">
                                @error('extraServiceId')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Origen
                                <input class="input" type="text" wire:model="origin">
                                @error('origin')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>ID de destino
                                <input class="input" type="number" min="1" wire:model="destinationId">
                                @error('destinationId')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Peso de cotización (referencia)
                                <input class="input" type="text" wire:model="weight" readonly>
                            </label>
                            <label>Cantidad
                                <input class="input" type="number" min="1" wire:model="quantity">
                                @error('quantity')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Precio (opcional; vacío usa la tarifa configurada)
                                <input class="input" type="number" min="0" step="0.01" wire:model="price">
                                @error('price')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="wide">Contenido
                                <input class="input" type="text" wire:model="content">
                                @error('content')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Nombre del remitente
                                <input class="input" type="text" wire:model="senderName">
                                @error('senderName')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Carnet del remitente
                                <input class="input" type="text" wire:model="senderCarnet">
                                @error('senderCarnet')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Teléfono del remitente
                                <input class="input" type="text" wire:model="senderPhone">
                                @error('senderPhone')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Nombre del destinatario
                                <input class="input" type="text" wire:model="recipientName">
                                @error('recipientName')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label>Teléfono del destinatario
                                <input class="input" type="text" wire:model="recipientPhone">
                                @error('recipientPhone')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="wide">Dirección de recojo
                                <input class="input" type="text" wire:model="pickupAddress">
                                @error('pickupAddress')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="wide">Dirección de entrega
                                <input class="input" type="text" wire:model="deliveryAddress">
                                @error('deliveryAddress')<small class="customer-request-error">{{ $message }}</small>@enderror
                            </label>
                        </div>

                        @error('customerRequest')
                            <p class="customer-request-error" role="alert">{{ $message }}</p>
                        @enderror

                        <div class="customer-request-modal-actions">
                            <button type="button" class="secondary-btn" wire:click="closeCustomerRequestForm">Cancelar</button>
                            <button type="submit" class="primary-btn" wire:loading.attr="disabled">
                                Crear solicitud
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        @endif
    </div>
</section>
