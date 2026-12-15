<?php

namespace Tests\Unit;

use App\Services\WhatsAppCloudApiService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class WhatsAppCloudApiServiceTemplateTest extends TestCase
{
    public function test_it_uploads_an_image_and_creates_a_meta_template(): void
    {
        config([
            'services.whatsapp.graph_url' => 'https://graph.test',
            'services.whatsapp.api_version' => 'v23.0',
            'services.whatsapp.app_id' => 'app-123',
            'services.whatsapp.business_account_id' => 'business-456',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake([
            'https://graph.test/v23.0/app-123/uploads' => Http::response(['id' => 'session/opaque+=.1']),
            'https://graph.test/v23.0/session/opaque+=.1' => Http::response(['h' => '4::image-handle']),
            'https://graph.test/v23.0/business-456/message_templates' => Http::response(['id' => 'template-789']),
        ]);

        $image = UploadedFile::fake()->image('header.png');
        $imageContents = file_get_contents($image->getRealPath());
        $service = app(WhatsAppCloudApiService::class);
        $handle = $service->uploadTemplateMedia(
            $image->getRealPath(),
            $image->getMimeType(),
            $image->getClientOriginalName(),
        );
        $result = $service->createMessageTemplate(
            'delivery_notice',
            'es',
            'UTILITY',
            'Hola, tu pedido está listo.',
            $handle,
            'Correos Tracking',
            'IMAGE',
        );

        $this->assertSame('4::image-handle', $handle);
        $this->assertSame(['id' => 'template-789'], $result);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.test/v23.0/app-123/uploads'
            && $request['file_name'] === 'header.png'
            && $request['file_type'] === 'image/png');
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.test/v23.0/session/opaque+=.1'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->hasHeader('file_offset', '0')
            && $request->hasHeader('Content-Type', 'image/png')
            && $request->body() === $imageContents);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.test/v23.0/business-456/message_templates'
            && $request['components'] === [
                [
                    'type' => 'HEADER',
                    'format' => 'IMAGE',
                    'example' => ['header_handle' => ['4::image-handle']],
                ],
                ['type' => 'BODY', 'text' => 'Hola, tu pedido está listo.'],
                ['type' => 'FOOTER', 'text' => 'Correos Tracking'],
            ]);
        Http::assertSentCount(3);
    }

    public function test_it_requires_the_meta_app_id_before_starting_an_image_upload(): void
    {
        config([
            'services.whatsapp.app_id' => null,
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake();

        $image = UploadedFile::fake()->image('header.png');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Falta configurar WHATSAPP_APP_ID');

        app(WhatsAppCloudApiService::class)->uploadTemplateMedia(
            $image->getRealPath(),
            $image->getMimeType(),
            $image->getClientOriginalName(),
        );
    }

    public function test_it_preserves_the_signature_from_an_encoded_upload_session_id(): void
    {
        config([
            'services.whatsapp.api_version' => 'v26.0',
            'services.whatsapp.app_id' => 'app-123',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake([
            'https://graph.facebook.com/v26.0/app-123/uploads' => Http::response([
                'id' => 'upload:opaque-session%3Fsig%3Dsigned-value',
            ]),
            'https://graph.facebook.com/v26.0/upload:opaque-session%3Fsig%3Dsigned-value' => Http::response([
                'h' => '4::image-handle',
            ]),
        ]);

        $image = UploadedFile::fake()->image('header.png');
        $handle = app(WhatsAppCloudApiService::class)->uploadTemplateMedia(
            $image->getRealPath(),
            $image->getMimeType(),
            $image->getClientOriginalName(),
        );

        $this->assertSame('4::image-handle', $handle);
        Http::assertSent(fn (Request $request): bool => $request->url() ===
            'https://graph.facebook.com/v26.0/upload:opaque-session%3Fsig%3Dsigned-value'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->hasHeader('file_offset', '0'));
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Content-Type', 'image/png'));
        Http::assertSentCount(2);
    }

    public function test_it_does_not_expose_signed_session_data_when_meta_rejects_an_upload(): void
    {
        config([
            'services.whatsapp.api_version' => 'v26.0',
            'services.whatsapp.app_id' => 'app-123',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake([
            'https://graph.facebook.com/v26.0/app-123/uploads' => Http::response([
                'id' => 'upload:opaque-session%3Fsig%3Dsigned-value',
            ]),
            'https://graph.facebook.com/v26.0/upload:opaque-session%3Fsig%3Dsigned-value' => Http::response([
                'error' => [
                    'type' => 'ParameterValidationError',
                    'message' => 'HMAC check failed! sessionId=upload:opaque-session%3Fsig%3Dsigned-value mac=private-mac',
                ],
            ], 400),
        ]);

        $image = UploadedFile::fake()->image('header.png');
        try {
            app(WhatsAppCloudApiService::class)->uploadTemplateMedia(
                $image->getRealPath(),
                $image->getMimeType(),
                $image->getClientOriginalName(),
            );
            $this->fail('The failed Meta response should throw an exception.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('firma de la sesión', $exception->getMessage());
            $this->assertStringNotContainsString('signed-value', $exception->getMessage());
            $this->assertStringNotContainsString('private-mac', $exception->getMessage());
        }
    }

    public function test_it_preserves_the_signature_query_string_in_the_upload_session_url(): void
    {
        config([
            'services.whatsapp.api_version' => 'v23.0',
            'services.whatsapp.app_id' => 'app-123',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake([
            'https://graph.facebook.com/v23.0/app-123/uploads' => Http::response([
                'id' => 'upload:session/opaque?sig=signature-value',
            ]),
            'https://graph.facebook.com/v23.0/upload:session/opaque?sig=signature-value' => Http::response([
                'h' => '4::image-handle',
            ]),
        ]);

        $image = UploadedFile::fake()->image('header.png');
        $handle = app(WhatsAppCloudApiService::class)->uploadTemplateMedia(
            $image->getRealPath(),
            $image->getMimeType(),
            $image->getClientOriginalName(),
        );

        $this->assertSame('4::image-handle', $handle);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://graph.facebook.com/v23.0/upload:session/opaque?sig=signature-value'
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }
}
