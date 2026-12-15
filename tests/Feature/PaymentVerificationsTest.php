<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\PaymentProofNotification;
use App\Livewire\PaymentVerifications;
use App\Models\AuditLog;
use App\Models\PaymentVerification;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WhatsAppDecisionTreeSession;
use App\Models\WhatsAppMessage;
use Database\Seeders\PaymentOperatorRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentVerificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PaymentOperatorRoleSeeder::class);
        Storage::fake('local');
    }

    public function test_payment_operator_role_has_chat_payment_and_tracking_permissions_only(): void
    {
        $this->seed(PaymentOperatorRoleSeeder::class);

        $role = Role::with('permissions.module')->where('slug', 'operario')->sole();
        $permissions = $role->permissions
            ->map(fn ($permission) => $permission->module->slug.'/'.$permission->slug)
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            'clientes-y-chat/ver-chat',
            'operaciones-postales/ver-rastreo',
            'pagos/confirmar-pagos-en-yape',
            'pagos/descartar-comprobantes',
            'pagos/ver-comprobantes',
        ], $permissions);
        $this->assertSame(1, Role::where('slug', 'operario')->count());
    }

    public function test_operator_can_review_payment_proofs_but_is_blocked_from_admin_pages(): void
    {
        $operator = $this->createOperator();

        $this->actingAs($operator)
            ->get(route('payment-verifications.index'))
            ->assertOk();

        $this->get(route('chat'))->assertOk();
        $this->get(route('settings'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_only_inbound_images_and_documents_are_listed_as_pending_proofs(): void
    {
        $operator = $this->createOperator();
        $unrelatedImage = $this->createInboundMedia('image');
        $unrelatedImage->forceFill(['received_at' => now()->subMinutes(2)])->save();
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-qr',
            'phone' => '59170000001',
            'direction' => 'outbound',
            'message_type' => 'image',
            'message' => 'QR oficial para realizar el pago',
            'source' => 'payment_qr',
            'received_at' => now()->subMinute(),
        ]);
        $receipt = $this->createInboundMedia('image');
        $this->createInboundMedia('video');
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-proof',
            'phone' => '59170000001',
            'direction' => 'outbound',
            'message_type' => 'image',
            'message' => '',
            'received_at' => now(),
        ]);
        Storage::disk('local')->put('whatsapp-media/receipt.jpg', 'image');
        $receipt->forceFill([
            'raw_payload' => ['image' => ['local_path' => 'whatsapp-media/receipt.jpg']],
        ])->save();

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->assertSee('Pendientes (1)')
            ->assertSee('59170000001');

        Livewire::test(PaymentProofNotification::class)
            ->assertSee('aria-label="Comprobantes pendientes de revisión: 1"', false)
            ->assertSee('<svg', false)
            ->assertSee('1');
    }

    public function test_payment_proof_links_to_the_matching_chat_conversation(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('image');
        $this->createPaymentQr($receipt->phone);

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->assertSee('Ir al chat')
            ->assertSee(route('chat', ['phone' => $receipt->phone]), false);

        $this->get(route('chat', ['phone' => $receipt->phone]))
            ->assertOk()
            ->assertSee($receipt->phone);
    }

    public function test_payment_proof_shows_the_requested_shipment_cost_and_pending_color(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('image');
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-instruction-'.uniqid(),
            'phone' => $receipt->phone,
            'direction' => 'outbound',
            'message_type' => 'text',
            'message' => 'Solicitud de pago registrada para Bs 12.50. Te envío el QR oficial.',
            'status' => 'sent',
            'received_at' => now()->subMinutes(2),
        ]);
        $this->createPaymentQr($receipt->phone);

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->assertSee('Costo del envío:')
            ->assertSee('Bs 12.50')
            ->assertSee('class="payment-review-status pending"', false);
    }

    public function test_operator_can_confirm_a_payment_only_after_the_media_is_available(): void
    {
        config([
            'services.whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.api_version' => 'v23.0',
            'services.whatsapp.graph_url' => 'https://graph.test',
            'services.whatsapp.ca_bundle' => null,
        ]);
        Http::fake([
            'graph.test/*' => Http::response(['messages' => [['id' => 'wamid.out.package-data-request']]]),
        ]);
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('image');
        Storage::disk('local')->put('whatsapp-media/receipt.jpg', 'image');
        $receipt->forceFill([
            'raw_payload' => ['image' => ['local_path' => 'whatsapp-media/receipt.jpg']],
        ])->save();
        $this->createPaymentQr($receipt->phone);
        WhatsAppDecisionTreeSession::create([
            'phone' => $receipt->phone,
            'flow_key' => 'quote',
            'step' => 'quote_payment',
            'context' => [
                'service' => 'ems',
                'origin_name' => 'La Paz',
                'destination_name' => 'Cochabamba',
                'weight' => 2,
                'verified_quote' => ['service' => 'EMS', 'price' => 25.75, 'currency' => 'BOB'],
            ],
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->call('confirmPayment', $receipt->id)
            ->assertSee('Pago verificado y solicitud de datos enviada al cliente por WhatsApp.');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'status' => 'verified',
            'reviewed_by' => $operator->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $operator->id,
            'action' => 'Pago verificado en Yape',
            'category' => 'pagos',
        ]);
        $this->assertSame(1, PaymentVerification::count());
        $this->assertSame(1, AuditLog::where('category', 'pagos')->count());
        $requestMessage = WhatsAppMessage::query()
            ->where('source', 'payment_data_request')
            ->where('phone', $receipt->phone)
            ->firstOrFail();
        $this->assertStringContainsString('guía de EMS', $requestMessage->message);
        $this->assertStringContainsString('Carnet/CI remitente', $requestMessage->message);
        $this->assertStringContainsString('dirección de entrega', mb_strtolower($requestMessage->message));
        $this->assertStringContainsString('peso: 2.00 kg', $requestMessage->message);
        $this->assertDatabaseHas('whatsapp_decision_tree_sessions', [
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://graph.test/v23.0/test-phone-id/messages'
            && data_get($request->data(), 'to') === $receipt->phone
            && str_contains(data_get($request->data(), 'text.body'), 'Nombre destinatario:'));

        $reply = app(\App\Services\WhatsAppDecisionTreeService::class)->replyTo(
            $receipt->phone,
            "Nombre del remitente: Ana Pérez\nCédula de identidad del remitente: 1234567\nCelular del remitente: 59170000002\n"
                ."Nombre del destinatario: Luis Rojas\nCelular del destinatario: 59170000003\nContenido: Documentos\n"
                ."Dirección para recojo: Zona Central\nDirección para entrega: Avenida Principal",
        );
        $this->assertStringContainsString('recibimos tus datos', mb_strtolower($reply));
        $this->assertSame(
            'Ana Pérez',
            PaymentVerification::where('whatsapp_message_id', $receipt->id)->firstOrFail()->customer_package_data['sender_name'],
        );

        Livewire::test(PaymentVerifications::class)
            ->call('openCustomerRequestForm', $receipt->id)
            ->assertSet('senderName', 'Ana Pérez')
            ->assertSet('senderCarnet', '1234567')
            ->assertSet('senderPhone', '59170000002')
            ->assertSet('recipientName', 'Luis Rojas')
            ->assertSet('recipientPhone', '59170000003')
            ->assertSet('content', 'Documentos')
            ->assertSet('pickupAddress', 'Zona Central')
            ->assertSet('deliveryAddress', 'Avenida Principal')
            ->assertSet('origin', 'La Paz')
            ->assertSet('weight', '2.00')
            ->assertSet('price', '25.75')
            ->assertSet('requestServiceLabel', 'EMS')
            ->assertSee('Crear solicitud de paquete');
    }

    public function test_customer_must_send_all_package_fields_before_data_is_saved(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator, false);
        WhatsAppDecisionTreeSession::create([
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
            'context' => [
                'payment_verification_id' => PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('id'),
                'quote' => [],
            ],
            'expires_at' => now()->addMinutes(30),
        ]);

        $reply = app(\App\Services\WhatsAppDecisionTreeService::class)->replyTo(
            $receipt->phone,
            'Remitente: Ana; CI: 123; destinatario: Luis; contenido: documentos',
        );

        $this->assertStringContainsString('pude identificar y guardar parte', mb_strtolower($reply));
        $this->assertDatabaseHas('whatsapp_decision_tree_sessions', [
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
        ]);
        $this->assertNull(PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('customer_package_data'));
    }

    public function test_customer_package_data_accepts_natural_language_and_only_requests_missing_field(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator, false);
        WhatsAppDecisionTreeSession::create([
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
            'context' => [
                'payment_verification_id' => PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('id'),
                'quote' => [],
            ],
            'expires_at' => now()->addMinutes(30),
        ]);
        $flow = app(\App\Services\WhatsAppDecisionTreeService::class);
        $reply = $flow->replyTo(
            $receipt->phone,
            "Mi nombre es Carmen Sanjines\nCarnet 38593927274\nNúmero de remitente766637288\n"
                ."Va hacia Juan Pérez\nNúmero de Juan Pérez 483828474\nContiene peluches\n"
                ."Agencia de correos santa cruz",
        );

        $this->assertStringContainsString('solo me falta: dirección de recojo', mb_strtolower($reply));
        $this->assertStringNotContainsString('Carnet/CI', $reply);
        $this->assertDatabaseHas('whatsapp_decision_tree_sessions', [
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
        ]);
        $this->assertNull(PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('customer_package_data'));

        $reply = $flow->replyTo($receipt->phone, 'Av. Banzer, Santa Cruz');

        $this->assertStringContainsString('recibimos tus datos', mb_strtolower($reply));
        $this->assertDatabaseMissing('whatsapp_decision_tree_sessions', [
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
        ]);
        $this->assertSame([
            'sender_name' => 'Carmen Sanjines',
            'sender_carnet' => '38593927274',
            'sender_phone' => '766637288',
            'recipient_name' => 'Juan Pérez',
            'recipient_phone' => '483828474',
            'content' => 'peluches',
            'delivery_address' => 'Agencia de Correos Santa Cruz',
            'pickup_address' => 'Av. Banzer, Santa Cruz',
            'quote' => [],
        ], PaymentVerification::where('whatsapp_message_id', $receipt->id)->firstOrFail()->customer_package_data);
    }

    public function test_customer_package_data_recognizes_my_phone_and_package_for_phrases(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator, false);
        WhatsAppDecisionTreeSession::create([
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
            'context' => [
                'payment_verification_id' => PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('id'),
                'quote' => [],
            ],
            'expires_at' => now()->addMinutes(30),
        ]);
        $flow = app(\App\Services\WhatsAppDecisionTreeService::class);
        $reply = $flow->replyTo(
            $receipt->phone,
            "Mi nombre es Carmen\nMi carnet es 474828273\nMi teléfono es 77736737\n"
                ."El paquete es para Carlos\nSu teléfono es 66283848\nContiene peluches\nSucursal de santa cruz",
        );

        $this->assertStringContainsString('solo me falta: dirección de recojo', mb_strtolower($reply));
        $session = WhatsAppDecisionTreeSession::where('phone', $receipt->phone)->firstOrFail();
        $this->assertSame([
            'sender_name' => 'Carmen',
            'sender_carnet' => '474828273',
            'sender_phone' => '77736737',
            'recipient_name' => 'Carlos',
            'recipient_phone' => '66283848',
            'content' => 'peluches',
            'delivery_address' => 'Sucursal de Correos Santa Cruz',
        ], $session->context['collected_details']);
    }

    public function test_package_data_parser_accepts_compact_semicolon_and_comma_separated_answers(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator, false);
        WhatsAppDecisionTreeSession::create([
            'phone' => $receipt->phone,
            'flow_key' => 'package_data',
            'step' => 'awaiting_details',
            'context' => [
                'payment_verification_id' => PaymentVerification::where('whatsapp_message_id', $receipt->id)->value('id'),
                'quote' => [],
            ],
            'expires_at' => now()->addMinutes(30),
        ]);

        $reply = app(\App\Services\WhatsAppDecisionTreeService::class)->replyTo(
            $receipt->phone,
            'Me llamo Elena, mi CI es 1234567; mi celular es 77712345; el paquete es para Rosa; '
                .'su teléfono es 77812345; contiene libros; recoger en Av. Aroma 10; '
                .'entregar en Sucursal de Cochabamba',
        );

        $this->assertStringContainsString('recibimos tus datos', mb_strtolower($reply));
        $this->assertSame([
            'sender_name' => 'Elena',
            'sender_carnet' => '1234567',
            'sender_phone' => '77712345',
            'recipient_name' => 'Rosa',
            'recipient_phone' => '77812345',
            'content' => 'libros',
            'pickup_address' => 'Av. Aroma 10',
            'delivery_address' => 'Sucursal de Cochabamba',
            'quote' => [],
        ], PaymentVerification::where('whatsapp_message_id', $receipt->id)->firstOrFail()->customer_package_data);
    }

    public function test_verified_payment_can_create_a_delivery_request_and_save_the_returned_code(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator);
        config([
            'services.customer_requests.url' => 'https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => 'test-integration-token',
            'services.customer_requests.timeout' => 30,
            'services.customer_requests.verify_ssl' => true,
        ]);
        config([
            'services.whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.graph_url' => 'https://graph.test',
            'services.whatsapp.api_version' => 'v23.0',
        ]);
        Http::fake([
            'dev.correos.gob.bo:18100/*' => Http::response([
                'message' => 'Solicitud registrada correctamente.',
                'solicitud' => [
                    'codigo_solicitud' => 'SL00000001LP',
                    'precio' => '25.75',
                ],
            ]),
            'graph.test/*' => Http::response(['messages' => [['id' => 'wamid.out.created-guide']]]),
        ]);

        $this->actingAs($operator);
        $component = Livewire::test(PaymentVerifications::class)
            ->call('setTab', 'verified')
            ->call('openCustomerRequestForm', $receipt->id);
        $this->fillCustomerRequestForm($component)
            ->call('createCustomerRequest')
            ->assertHasNoErrors()
            ->assertSee('Solicitud creada: SL00000001LP')
            ->assertSee('código de la guía enviado correctamente por WhatsApp');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'customer_request_status' => 'created',
            'customer_request_code' => 'SL00000001LP',
            'customer_request_price' => '25.75',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $operator->id,
            'action' => 'Solicitud de paquete creada',
            'category' => 'operaciones-postales',
        ]);
        $this->assertDatabaseHas('whatsapp_messages', [
            'provider_message_id' => 'wamid.out.created-guide',
            'phone' => $receipt->phone,
            'direction' => 'outbound',
            'message_type' => 'text',
            'source' => 'customer_request_created',
            'message' => 'Tu solicitud para la guía se registró correctamente. Código de solicitud: SL00000001LP. Este código no es el número de seguimiento.',
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://graph.test/v23.0/test-phone-id/messages'
            && data_get($request->data(), 'to') === $receipt->phone
            && data_get($request->data(), 'text.body') === 'Tu solicitud para la guía se registró correctamente. Código de solicitud: SL00000001LP. Este código no es el número de seguimiento.');
        $request = Http::recorded()->first()[0];
        $this->assertSame('https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes', $request->url());
        $this->assertSame(['Bearer test-integration-token'], $request->header('Authorization'));
        $this->assertSame(['application/json'], $request->header('Accept'));
        $this->assertSame([
            'cliente_id' => 123,
            'servicio_extra_id' => 4,
            'origen' => 'LA PAZ',
            'destino_id' => 2,
            'cantidad' => 1,
            'contenido' => 'Documentos',
            'nombre_remitente' => 'Cliente',
            'carnet' => '1234567',
            'telefono_remitente' => '59170000001',
            'nombre_destinatario' => 'Destinatario Demo',
            'telefono_destinatario' => '59171111111',
            'direccion_recojo' => 'Zona Central',
            'direccion_entrega' => 'Avenida Principal',
            'precio' => 25.75,
        ], $request->data());
    }

    public function test_customer_request_cannot_be_created_until_all_customer_data_is_received(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator, false);
        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->call('openCustomerRequestForm', $receipt->id)
            ->assertStatus(409);

        config([
            'services.customer_requests.url' => 'https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => 'test-integration-token',
        ]);
        $component = Livewire::test(PaymentVerifications::class)
            ->set('requestMessageId', $receipt->id);
        $this->fillCustomerRequestForm($component)
            ->call('createCustomerRequest')
            ->assertStatus(409);

        Http::assertNothingSent();
    }

    public function test_created_guide_stays_created_when_whatsapp_notification_fails(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator);
        config([
            'services.customer_requests.url' => 'https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => 'test-integration-token',
            'services.whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.graph_url' => 'https://graph.test',
            'services.whatsapp.api_version' => 'v23.0',
        ]);
        Http::fake([
            'dev.correos.gob.bo:18100/*' => Http::response([
                'solicitud' => ['codigo_solicitud' => 'SL00000002LP'],
            ]),
            'graph.test/*' => Http::response([
                'error' => ['message' => 'Servicio temporalmente no disponible.'],
            ], 500),
        ]);

        $this->actingAs($operator);
        $component = Livewire::test(PaymentVerifications::class)
            ->call('setTab', 'verified')
            ->call('openCustomerRequestForm', $receipt->id);
        $this->fillCustomerRequestForm($component)
            ->call('createCustomerRequest')
            ->assertHasNoErrors()
            ->assertSee('Solicitud creada correctamente: SL00000002LP.')
            ->assertSee('no se pudo enviar el código al cliente por WhatsApp');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'customer_request_status' => 'created',
            'customer_request_code' => 'SL00000002LP',
        ]);
        $this->assertDatabaseMissing('whatsapp_messages', [
            'phone' => $receipt->phone,
            'source' => 'customer_request_created',
        ]);
    }

    public function test_rejected_customer_request_is_reported_and_can_be_corrected(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator);
        config([
            'services.customer_requests.url' => 'https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => 'test-integration-token',
        ]);
        Http::fake([
            'dev.correos.gob.bo:18100/*' => Http::response([
                'message' => 'El cliente indicado no existe.',
            ], 422),
        ]);

        $this->actingAs($operator);
        $component = Livewire::test(PaymentVerifications::class)
            ->call('setTab', 'verified')
            ->call('openCustomerRequestForm', $receipt->id);
        $this->fillCustomerRequestForm($component)
            ->call('createCustomerRequest')
            ->assertHasErrors('customerRequest')
            ->assertSee('El cliente indicado no existe.');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'status' => 'verified',
            'customer_request_status' => 'failed',
            'customer_request_code' => null,
        ]);
        Http::assertSentCount(1);
    }

    public function test_uncertain_customer_request_result_is_not_retried_automatically(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createVerifiedPayment($operator);
        config([
            'services.customer_requests.url' => 'https://dev.correos.gob.bo:18100/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => 'test-integration-token',
        ]);
        Http::fake([
            'dev.correos.gob.bo:18100/*' => Http::response(['message' => 'Error interno.'], 500),
        ]);

        $this->actingAs($operator);
        $component = Livewire::test(PaymentVerifications::class)
            ->call('setTab', 'verified')
            ->call('openCustomerRequestForm', $receipt->id);
        $this->fillCustomerRequestForm($component)
            ->call('createCustomerRequest')
            ->assertHasErrors('customerRequest')
            ->assertSee('Verifica en el sistema de Correos antes de volver a intentarlo.');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'customer_request_status' => 'unknown',
            'customer_request_code' => null,
        ]);

        Livewire::test(PaymentVerifications::class)
            ->call('setTab', 'verified')
            ->call('openCustomerRequestForm', $receipt->id)
            ->assertStatus(409);

        Http::assertSentCount(1);
    }

    public function test_customer_request_cannot_be_created_before_payment_is_verified(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('image');
        $this->createPaymentQr($receipt->phone);
        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->call('openCustomerRequestForm', $receipt->id)
            ->assertStatus(409);

        Http::assertNothingSent();
    }

    public function test_inbound_media_cannot_be_confirmed_unless_a_payment_qr_was_sent_first(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('image');
        Storage::disk('local')->put('whatsapp-media/unrelated.jpg', 'image');
        $receipt->forceFill([
            'raw_payload' => ['image' => ['local_path' => 'whatsapp-media/unrelated.jpg']],
        ])->save();

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->call('confirmPayment', $receipt->id)
            ->assertNotFound();

        $this->assertDatabaseMissing('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
        ]);
    }

    public function test_operator_can_mark_an_inbound_file_as_not_a_payment_receipt(): void
    {
        $operator = $this->createOperator();
        $receipt = $this->createInboundMedia('document');
        Storage::disk('local')->put('whatsapp-media/other.pdf', 'document');
        $receipt->forceFill([
            'raw_payload' => ['document' => ['local_path' => 'whatsapp-media/other.pdf']],
        ])->save();
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-qr-for-document',
            'phone' => $receipt->phone,
            'direction' => 'outbound',
            'message_type' => 'image',
            'message' => 'QR oficial para realizar el pago',
            'source' => 'payment_qr',
            'received_at' => now()->subMinute(),
        ]);

        $this->actingAs($operator);

        Livewire::test(PaymentVerifications::class)
            ->call('markNotPayment', $receipt->id)
            ->assertSee('Archivo marcado como no comprobante.');

        $this->assertDatabaseHas('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
            'status' => 'not_payment',
            'reviewed_by' => $operator->id,
        ]);
    }

    public function test_user_without_payment_review_permission_cannot_open_the_queue_or_confirm_a_payment(): void
    {
        $user = User::factory()->create();
        $receipt = $this->createInboundMedia('image');

        $this->actingAs($user)
            ->get(route('payment-verifications.index'))
            ->assertForbidden();

        $this->actingAs($user);
        Livewire::test(PaymentVerifications::class)
            ->assertForbidden();

        $this->assertDatabaseMissing('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
        ]);
    }

    public function test_view_only_role_cannot_confirm_a_payment(): void
    {
        $role = Role::create(['name' => 'Solo lectura', 'slug' => 'solo-lectura']);
        $role->permissions()->attach(Permission::where('slug', 'ver-comprobantes')->sole());
        $user = User::factory()->create();
        $user->roles()->attach($role);
        $receipt = $this->createInboundMedia('image');
        $this->createPaymentQr($receipt->phone);
        Storage::disk('local')->put('whatsapp-media/receipt-view-only.jpg', 'image');
        $receipt->forceFill([
            'raw_payload' => ['image' => ['local_path' => 'whatsapp-media/receipt-view-only.jpg']],
        ])->save();
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-qr-view-only',
            'phone' => $receipt->phone,
            'direction' => 'outbound',
            'message_type' => 'image',
            'message' => 'QR oficial para realizar el pago',
            'source' => 'payment_qr',
            'received_at' => now()->subMinute(),
        ]);

        $this->actingAs($user);
        Livewire::test(PaymentVerifications::class)
            ->assertDontSee('Ir al chat')
            ->call('confirmPayment', $receipt->id)
            ->assertForbidden();

        $this->assertDatabaseMissing('whatsapp_payment_verifications', [
            'whatsapp_message_id' => $receipt->id,
        ]);
    }

    public function test_operator_cannot_send_or_delete_chat_messages(): void
    {
        $operator = $this->createOperator();
        $message = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.operator.read-only',
            'phone' => '59170000001',
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Consulta',
            'received_at' => now(),
        ]);

        $this->actingAs($operator);

        Livewire::test(Chat::class)
            ->call('deleteMessage', $message->id)
            ->assertForbidden();

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $message->id]);
    }

    private function createOperator(): User
    {
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('slug', 'operario')->sole());

        return $operator;
    }

    private function createInboundMedia(string $type): WhatsAppMessage
    {
        return WhatsAppMessage::create([
            'provider_message_id' => 'wamid.in.payment-'.$type.'-'.uniqid(),
            'phone' => '59170000001',
            'contact_name' => 'Cliente',
            'direction' => 'inbound',
            'message_type' => $type,
            'message' => '[Archivo]',
            'status' => 'received',
            'raw_payload' => [$type => []],
            'received_at' => now(),
        ]);
    }

    private function createPaymentQr(string $phone): WhatsAppMessage
    {
        return WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.payment-qr-'.uniqid(),
            'phone' => $phone,
            'direction' => 'outbound',
            'message_type' => 'image',
            'message' => 'QR oficial para realizar el pago',
            'source' => 'payment_qr',
            'received_at' => now()->subMinute(),
        ]);
    }

    private function createVerifiedPayment(User $reviewer, bool $includePackageData = true): WhatsAppMessage
    {
        $receipt = $this->createInboundMedia('image');
        Storage::disk('local')->put('whatsapp-media/verified-request.jpg', 'image');
        $receipt->forceFill([
            'raw_payload' => ['image' => ['local_path' => 'whatsapp-media/verified-request.jpg']],
        ])->save();
        $this->createPaymentQr($receipt->phone);

        PaymentVerification::create([
            'whatsapp_message_id' => $receipt->id,
            'status' => 'verified',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'customer_package_data' => $includePackageData ? [
                'sender_name' => 'Cliente',
                'sender_carnet' => '1234567',
                'sender_phone' => '59170000001',
                'recipient_name' => 'Destinatario Demo',
                'recipient_phone' => '59171111111',
                'content' => 'Documentos',
                'pickup_address' => 'Zona Central',
                'delivery_address' => 'Avenida Principal',
            ] : null,
        ]);

        return $receipt;
    }

    private function fillCustomerRequestForm($component)
    {
        foreach ([
            'clientId' => '123',
            'extraServiceId' => '4',
            'origin' => 'LA PAZ',
            'destinationId' => '2',
            'quantity' => '1',
            'price' => '25.75',
            'content' => 'Documentos',
            'senderName' => 'Cliente',
            'senderCarnet' => '1234567',
            'senderPhone' => '59170000001',
            'recipientName' => 'Destinatario Demo',
            'recipientPhone' => '59171111111',
            'pickupAddress' => 'Zona Central',
            'deliveryAddress' => 'Avenida Principal',
        ] as $property => $value) {
            $component->set($property, $value);
        }

        return $component;
    }
}
