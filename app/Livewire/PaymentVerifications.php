<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\PaymentVerification;
use App\Models\WhatsAppMessage;
use App\Services\CustomerRequestsApiException;
use App\Services\CustomerRequestsApiService;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppDecisionTreeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;
use UnexpectedValueException;

class PaymentVerifications extends Component
{
    use WithPagination;

    public string $tab = 'pending';

    public bool $showCustomerRequestForm = false;

    public ?int $requestMessageId = null;

    public string $requestCustomerLabel = '';

    public string $requestServiceLabel = '';

    public string $clientId = '';

    public string $extraServiceId = '';

    public string $origin = '';

    public string $destinationId = '';

    public string $quantity = '1';

    public string $price = '';

    public string $weight = '';

    public string $content = '';

    public string $senderName = '';

    public string $senderCarnet = '';

    public string $senderPhone = '';

    public string $recipientName = '';

    public string $recipientPhone = '';

    public string $pickupAddress = '';

    public string $deliveryAddress = '';

    public function mount(): void
    {
        $this->authorizeView();
    }

    private function hasCompleteCustomerPackageData(PaymentVerification $verification): bool
    {
        $packageData = $verification->customer_package_data;
        if (! is_array($packageData)) {
            return false;
        }

        foreach ([
            'sender_name',
            'sender_carnet',
            'sender_phone',
            'recipient_name',
            'recipient_phone',
            'content',
            'pickup_address',
            'delivery_address',
        ] as $field) {
            if (! is_string($packageData[$field] ?? null) || trim($packageData[$field]) === '') {
                return false;
            }
        }

        return true;
    }

    public function setTab(string $tab): void
    {
        $this->authorizeView();
        abort_unless(in_array($tab, ['pending', 'verified', 'not_payment'], true), 422);

        $this->tab = $tab;
        $this->resetPage();
    }

    public function confirmPayment(
        int $messageId,
        WhatsAppCloudApiService $whatsapp,
        WhatsAppDecisionTreeService $decisionTree,
    ): void
    {
        $message = $this->reviewMessage($messageId, 'verified');
        if ($message === null) {
            return;
        }

        try {
            $requestMessage = $decisionTree->packageDataRequestMessage($message->phone);
            $result = $whatsapp->sendText($message->phone, $requestMessage, false);
            WhatsAppMessage::create([
                'provider_message_id' => data_get($result, 'messages.0.id'),
                'phone' => $message->phone,
                'contact_name' => $message->contact_name,
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => $requestMessage,
                'status' => 'sent',
                'source' => 'payment_data_request',
                'raw_payload' => $result,
                'received_at' => now(),
            ]);
            $verificationId = PaymentVerification::query()
                ->where('whatsapp_message_id', $message->id)
                ->firstOrFail()
                ->id;
            $decisionTree->beginPackageDataRequest($message->phone, $verificationId);
            session()->flash(
                'paymentVerificationMessage',
                'Pago verificado y solicitud de datos enviada al cliente por WhatsApp.',
            );
        } catch (\RuntimeException $exception) {
            report($exception);
            session()->flash(
                'paymentVerificationError',
                'El pago quedó verificado, pero no se pudo solicitar los datos por WhatsApp: '.$exception->getMessage(),
            );
        }
    }

    public function markNotPayment(int $messageId): void
    {
        $this->reviewMessage($messageId, 'not_payment');
    }

    public function openCustomerRequestForm(int $messageId): void
    {
        $this->authorizeAction('confirmar-pagos-en-yape');

        $message = $this->eligibleMessagesQuery()
            ->with('paymentVerification')
            ->whereKey($messageId)
            ->firstOrFail();
        $verification = $message->paymentVerification;

        abort_unless($verification?->status === 'verified', 409, 'Primero debes verificar el pago.');
        abort_unless(
            $verification !== null && $this->hasCompleteCustomerPackageData($verification),
            409,
            'El cliente debe enviar todos los datos requeridos por WhatsApp antes de crear la guía.',
        );
        abort_if(
            in_array($verification->customer_request_status, ['creating', 'created', 'unknown'], true),
            409,
            'Esta solicitud ya fue creada o necesita revisión antes de otro intento.',
        );

        $this->clientId = '';
        $this->extraServiceId = '';
        $this->destinationId = '';
        $this->quantity = '1';
        $this->resetValidation();
        $this->requestMessageId = $message->id;
        $this->requestCustomerLabel = $message->contact_name ?: $message->phone;
        $packageData = $verification->customer_package_data ?? [];
        $quote = data_get($packageData, 'quote', []);
        $this->requestServiceLabel = (string) (data_get($quote, 'verified_quote.service') ?? '');
        $this->origin = (string) (data_get($quote, 'origin_name') ?? '');
        $this->weight = is_numeric(data_get($quote, 'weight'))
            ? number_format((float) data_get($quote, 'weight'), 2, '.', '')
            : '';
        $this->price = is_numeric(data_get($quote, 'verified_quote.price'))
            ? number_format((float) data_get($quote, 'verified_quote.price'), 2, '.', '')
            : '';
        $this->senderName = (string) ($packageData['sender_name'] ?? $message->contact_name ?? '');
        $this->senderCarnet = (string) ($packageData['sender_carnet'] ?? '');
        $this->senderPhone = (string) ($packageData['sender_phone'] ?? $message->phone);
        $this->recipientName = (string) ($packageData['recipient_name'] ?? '');
        $this->recipientPhone = (string) ($packageData['recipient_phone'] ?? '');
        $this->content = (string) ($packageData['content'] ?? '');
        $this->pickupAddress = (string) ($packageData['pickup_address'] ?? '');
        $this->deliveryAddress = (string) ($packageData['delivery_address'] ?? '');
        $this->showCustomerRequestForm = true;
        $this->tab = 'verified';
    }

    public function closeCustomerRequestForm(): void
    {
        $this->showCustomerRequestForm = false;
        $this->resetValidation();
    }

    public function createCustomerRequest(
        CustomerRequestsApiService $customerRequests,
        WhatsAppCloudApiService $whatsapp,
    ): void
    {
        $this->authorizeAction('confirmar-pagos-en-yape');
        abort_if($this->requestMessageId === null, 404);

        $this->validate([
            'clientId' => ['required', 'integer', 'min:1'],
            'extraServiceId' => ['required', 'integer', 'min:1'],
            'origin' => ['required', 'string', 'max:120'],
            'destinationId' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'content' => ['required', 'string', 'max:500'],
            'senderName' => ['required', 'string', 'max:150'],
            'senderCarnet' => ['required', 'string', 'max:40'],
            'senderPhone' => ['required', 'string', 'max:40'],
            'recipientName' => ['required', 'string', 'max:150'],
            'recipientPhone' => ['required', 'string', 'max:40'],
            'pickupAddress' => ['required', 'string', 'max:500'],
            'deliveryAddress' => ['required', 'string', 'max:500'],
        ]);

        if (! $customerRequests->isConfigured()) {
            $this->addError('customerRequest', 'Configura la URL y el token de la API de solicitudes en .env.');

            return;
        }

        $payload = [
            'cliente_id' => (int) $this->clientId,
            'servicio_extra_id' => (int) $this->extraServiceId,
            'origen' => trim($this->origin),
            'destino_id' => (int) $this->destinationId,
            'cantidad' => (int) $this->quantity,
            'contenido' => trim($this->content),
            'nombre_remitente' => trim($this->senderName),
            'carnet' => trim($this->senderCarnet),
            'telefono_remitente' => trim($this->senderPhone),
            'nombre_destinatario' => trim($this->recipientName),
            'telefono_destinatario' => trim($this->recipientPhone),
            'direccion_recojo' => trim($this->pickupAddress),
            'direccion_entrega' => trim($this->deliveryAddress),
        ];

        if (filled($this->price)) {
            $payload['precio'] = (float) $this->price;
        }

        $verificationId = DB::transaction(function (): int {
            $message = $this->eligibleMessagesQuery()
                ->whereKey($this->requestMessageId)
                ->firstOrFail();
            $verification = PaymentVerification::query()
                ->where('whatsapp_message_id', $message->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($verification->status === 'verified', 409, 'Primero debes verificar el pago.');
            abort_unless(
                $this->hasCompleteCustomerPackageData($verification),
                409,
                'El cliente debe enviar todos los datos requeridos por WhatsApp antes de crear la guía.',
            );
            abort_if(
                in_array($verification->customer_request_status, ['creating', 'created', 'unknown'], true),
                409,
                'Esta solicitud ya fue creada o necesita revisión antes de otro intento.',
            );

            $verification->forceFill([
                'customer_request_status' => 'creating',
                'customer_request_error' => null,
                'customer_request_attempted_at' => now(),
            ])->save();

            return $verification->id;
        });

        try {
            $result = $customerRequests->create($payload);
        } catch (CustomerRequestsApiException $exception) {
            $status = $exception->mayHaveCreatedRequest ? 'unknown' : 'failed';
            $this->updateCustomerRequestStatus($verificationId, $status, $exception->getMessage());
            $this->addError(
                'customerRequest',
                $status === 'unknown'
                    ? $exception->getMessage().' Verifica en el sistema de Correos antes de volver a intentarlo.'
                    : $exception->getMessage(),
            );

            return;
        } catch (ConnectionException) {
            $message = 'No se pudo confirmar la respuesta de Correos. Verifica si la solicitud fue creada antes de reintentar.';
            $this->updateCustomerRequestStatus($verificationId, 'unknown', $message);
            $this->addError('customerRequest', $message);

            return;
        } catch (UnexpectedValueException $exception) {
            $message = $exception->getMessage().' Verifica en el sistema de Correos antes de volver a intentarlo.';
            $this->updateCustomerRequestStatus($verificationId, 'unknown', $message);
            $this->addError('customerRequest', $message);

            return;
        }

        DB::transaction(function () use ($verificationId, $result): void {
            $verification = PaymentVerification::query()->lockForUpdate()->findOrFail($verificationId);
            abort_unless(
                $verification->customer_request_status === 'creating',
                409,
                'El estado de la solicitud cambió durante la operación.',
            );

            $verification->forceFill([
                'customer_request_status' => 'created',
                'customer_request_code' => $result['code'],
                'customer_request_price' => $result['price'],
                'customer_request_error' => null,
            ])->save();

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Solicitud de paquete creada',
                'category' => 'operaciones-postales',
                'description' => 'Se creó la solicitud '.$result['code'].' para un pago verificado.',
                'metadata' => [
                    'whatsapp_message_id' => $this->requestMessageId,
                    'payment_verification_id' => $verification->id,
                    'customer_request_code' => $result['code'],
                    'customer_request_price' => $result['price'],
                ],
                'ip_address' => request()->ip(),
            ]);
        });

        $message = WhatsAppMessage::query()->findOrFail($this->requestMessageId);
        $guideMessage = "Tu solicitud para la guía se registró correctamente. Código de solicitud: {$result['code']}. Este código no es el número de seguimiento.";
        $this->showCustomerRequestForm = false;
        $this->resetValidation();

        try {
            $whatsappResult = $whatsapp->sendText($message->phone, $guideMessage, false);
        } catch (\RuntimeException $exception) {
            report($exception);
            session()->flash(
                'paymentVerificationMessage',
                'Solicitud creada correctamente: '.$result['code'].'.',
            );
            session()->flash(
                'paymentVerificationError',
                'La guía se creó correctamente ('.$result['code'].'), pero no se pudo enviar el código al cliente por WhatsApp: '.$exception->getMessage(),
            );

            return;
        }

        WhatsAppMessage::create([
            'provider_message_id' => data_get($whatsappResult, 'messages.0.id'),
            'phone' => $message->phone,
            'contact_name' => $message->contact_name,
            'direction' => 'outbound',
            'message_type' => 'text',
            'message' => $guideMessage,
            'status' => 'sent',
            'source' => 'customer_request_created',
            'raw_payload' => $whatsappResult,
            'received_at' => now(),
        ]);
        session()->flash(
            'paymentVerificationMessage',
            'Solicitud creada y código de la guía enviado correctamente por WhatsApp: '.$result['code'].'.',
        );
    }

    private function reviewMessage(int $messageId, string $decision): ?WhatsAppMessage
    {
        $this->authorizeAction($decision === 'verified' ? 'confirmar-pagos-en-yape' : 'descartar-comprobantes');

        $message = DB::transaction(function () use ($messageId, $decision): WhatsAppMessage {
            $message = $this->eligibleMessagesQuery()
                ->whereKey($messageId)
                ->lockForUpdate()
                ->firstOrFail();

            $path = (string) data_get($message->raw_payload, $message->message_type.'.local_path', '');
            abort_unless(
                str_starts_with($path, 'whatsapp-media/') && Storage::disk('local')->exists($path),
                409,
                'El archivo aún no está disponible para revisar.',
            );

            $verification = PaymentVerification::query()
                ->where('whatsapp_message_id', $message->id)
                ->lockForUpdate()
                ->first();

            abort_if(
                $verification?->status === 'verified',
                409,
                'Este pago ya fue confirmado y no se puede volver a modificar.',
            );
            abort_if(
                $verification?->status === $decision,
                409,
                'Este comprobante ya fue revisado.',
            );

            $verification ??= new PaymentVerification(['whatsapp_message_id' => $message->id]);
            $verification->fill([
                'status' => $decision,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ])->save();

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => $decision === 'verified' ? 'Pago verificado en Yape' : 'Comprobante descartado',
                'category' => 'pagos',
                'description' => ($decision === 'verified' ? 'Se verificó el abono en Yape para ' : 'Se descartó un archivo recibido de ')
                    .$message->phone.'.',
                'metadata' => [
                    'whatsapp_message_id' => $message->id,
                    'payment_verification_id' => $verification->id,
                    'decision' => $decision,
                ],
                'ip_address' => request()->ip(),
            ]);

            return $message;
        });

        $this->tab = $decision;
        $this->resetPage();
        session()->flash(
            'paymentVerificationMessage',
            $decision === 'verified'
                ? 'Pago marcado como verificado en Yape.'
                : 'Archivo marcado como no comprobante.',
        );

        return $decision === 'verified' ? $message : null;
    }

    private function authorizeView(): void
    {
        abort_unless(auth()->user()?->hasPermission('ver-comprobantes'), 403);
    }

    private function authorizeAction(string $permission): void
    {
        $this->authorizeView();
        abort_unless(auth()->user()?->hasPermission($permission), 403);
    }

    private function updateCustomerRequestStatus(int $verificationId, string $status, string $error): void
    {
        DB::transaction(function () use ($verificationId, $status, $error): void {
            $verification = PaymentVerification::query()->lockForUpdate()->findOrFail($verificationId);
            $verification->forceFill([
                'customer_request_status' => $status,
                'customer_request_error' => $error,
            ])->save();
        });
    }

    private function messagesQuery(string $tab): Builder
    {
        $query = $this->eligibleMessagesQuery()
            ->with(['paymentVerification.reviewer']);

        if ($tab === 'pending') {
            return $query->whereDoesntHave('paymentVerification');
        }

        return $query->whereHas('paymentVerification', fn (Builder $verification) => $verification->where('status', $tab));
    }

    private function eligibleMessagesQuery(): Builder
    {
        return WhatsAppMessage::query()->paymentProofCandidate();
    }

    private function expectedShipmentAmount(WhatsAppMessage $proof): ?string
    {
        $qr = $this->messagesBefore(
            WhatsAppMessage::query()
                ->where('phone', $proof->phone)
                ->where('direction', 'outbound')
                ->where('source', 'payment_qr'),
            $proof,
        )
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->first(['id', 'received_at']);

        if ($qr === null) {
            return null;
        }

        $previousQr = $this->messagesBefore(
            WhatsAppMessage::query()
                ->where('phone', $proof->phone)
                ->where('direction', 'outbound')
                ->where('source', 'payment_qr'),
            $qr,
        )
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->first(['id', 'received_at']);

        $paymentInstructionQuery = $this->messagesBefore(
            WhatsAppMessage::query()
                ->where('phone', $proof->phone)
                ->where('direction', 'outbound')
                ->where('message_type', 'text')
                ->where('message', 'like', '%Solicitud de pago registrada para%'),
            $qr,
        );

        if ($previousQr !== null) {
            $paymentInstructionQuery = $this->messagesAfter($paymentInstructionQuery, $previousQr);
        }

        $instruction = $paymentInstructionQuery
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->value('message');

        if (! is_string($instruction)
            || preg_match('/Solicitud de pago registrada para\s+(\S+)\s+([0-9]+(?:[.,][0-9]{1,2})?)/iu', $instruction, $matches) !== 1) {
            return null;
        }

        $currency = strtoupper($matches[1]) === 'BOB' ? 'Bs' : rtrim($matches[1], '.');
        $amount = number_format((float) str_replace(',', '.', $matches[2]), 2, '.', '');

        return $currency.' '.$amount;
    }

    private function messagesBefore(Builder $query, WhatsAppMessage $message): Builder
    {
        return $query->where(function (Builder $before) use ($message): void {
            $before->where('received_at', '<', $message->received_at)
                ->orWhere(function (Builder $sameTime) use ($message): void {
                    $sameTime->where('received_at', $message->received_at)
                        ->where('id', '<', $message->id);
                });
        });
    }

    private function messagesAfter(Builder $query, WhatsAppMessage $message): Builder
    {
        return $query->where(function (Builder $after) use ($message): void {
            $after->where('received_at', '>', $message->received_at)
                ->orWhere(function (Builder $sameTime) use ($message): void {
                    $sameTime->where('received_at', $message->received_at)
                        ->where('id', '>', $message->id);
                });
        });
    }

    public function render()
    {
        $this->authorizeView();

        $messages = $this->messagesQuery($this->tab)->latest('received_at')->paginate(15);

        return view('livewire.payment-verifications', [
            'messages' => $messages,
            'expectedAmounts' => $messages->getCollection()
                ->mapWithKeys(fn (WhatsAppMessage $message): array => [
                    $message->id => $this->expectedShipmentAmount($message),
                ]),
            'counts' => [
                'pending' => $this->messagesQuery('pending')->count(),
                'verified' => $this->messagesQuery('verified')->count(),
                'not_payment' => $this->messagesQuery('not_payment')->count(),
            ],
        ]);
    }
}
