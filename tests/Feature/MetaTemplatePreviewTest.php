<?php

namespace Tests\Feature;

use App\Http\Controllers\MetaTemplatePreviewController;
use App\Livewire\MetaMessageTemplates;
use App\Models\MetaTemplatePreview;
use Illuminate\Http\Client\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MetaTemplatePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_an_image_for_the_selected_meta_template(): void
    {
        Storage::fake('local');

        Livewire::test(MetaMessageTemplates::class)
            ->set('metaTemplates', [$this->imageTemplate()])
            ->set('selectedName', 'delivery_express')
            ->set('previewImageUpload', UploadedFile::fake()->image('header.png'))
            ->call('saveTemplatePreviewImage', 'meta-template-123')
            ->assertHasNoErrors();

        $preview = MetaTemplatePreview::query()->sole();

        $this->assertSame('meta-template-123', $preview->template_id);
        $this->assertSame('image/png', $preview->mime_type);
        Storage::disk('local')->assertExists($preview->image_path);

        $response = app(MetaTemplatePreviewController::class)->show($preview->template_id);
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_it_rejects_an_image_for_a_template_that_is_not_selected(): void
    {
        Storage::fake('local');

        Livewire::test(MetaMessageTemplates::class)
            ->set('metaTemplates', [$this->imageTemplate()])
            ->set('selectedName', 'delivery_express')
            ->set('previewImageUpload', UploadedFile::fake()->image('header.png'))
            ->call('saveTemplatePreviewImage', 'another-template')
            ->assertHasErrors('previewImageUpload');

        $this->assertDatabaseCount('meta_template_previews', 0);
    }

    public function test_marketing_template_examples_are_preview_only(): void
    {
        Http::fake();

        Livewire::test(MetaMessageTemplates::class)
            ->call('openCreateWizard')
            ->call('selectTemplateCategory', 'MARKETING')
            ->assertSee('Predeterminado')
            ->assertSee('Catálogo')
            ->assertSee('Solicitud de permisos de llamada')
            ->assertSee('Secuencia')
            ->call('selectTemplateType', 'CATALOG')
            ->assertSet('templateType', 'CATALOG')
            ->assertSee('Ver catálogo')
            ->call('nextCreateStep')
            ->assertSet('createStep', 1)
            ->assertHasErrors('templateType')
            ->call('createTemplate')
            ->assertSet('createStep', 1)
            ->assertHasErrors('templateType')
            ->call('selectTemplateType', 'PREDEFINED')
            ->call('nextCreateStep')
            ->assertSet('createStep', 2)
            ->assertHasNoErrors();

        Http::assertNothingSent();
    }

    public function test_it_saves_the_uploaded_header_image_for_a_newly_created_meta_template(): void
    {
        Storage::fake('local');
        config([
            'services.whatsapp.api_version' => 'v26.0',
            'services.whatsapp.app_id' => 'app-123',
            'services.whatsapp.business_account_id' => 'business-456',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake([
            'https://graph.facebook.com/v26.0/app-123/uploads' => Http::response(['id' => 'upload:session-test']),
            'https://graph.facebook.com/v26.0/upload:session-test' => Http::response(['h' => '4::image-handle']),
            'https://graph.facebook.com/v26.0/business-456/message_templates' => Http::response(['id' => 'meta-template-new']),
            'https://graph.facebook.com/v26.0/business-456/message_templates*' => Http::response([
                'data' => [[
                    'id' => 'meta-template-new',
                    'name' => 'delivery_express',
                    'language' => 'es',
                    'status' => 'PENDING',
                    'category' => 'MARKETING',
                    'components' => [
                        ['type' => 'HEADER', 'format' => 'IMAGE'],
                        ['type' => 'BODY', 'text' => 'Tu envío está en camino.'],
                    ],
                ]],
            ]),
        ]);

        Livewire::test(MetaMessageTemplates::class)
            ->set('name', 'delivery_express')
            ->set('language', 'es')
            ->set('category', 'MARKETING')
            ->set('body', 'Tu envío está en camino.')
            ->set('mediaType', 'IMAGE')
            ->set('mediaFile', UploadedFile::fake()->image('header.png'))
            ->call('createTemplate')
            ->assertHasNoErrors()
            ->assertSet('success', 'Solicitud enviada a Meta. Quedará pendiente de revisión.')
            ->assertSet('mediaFile', null);

        $preview = MetaTemplatePreview::query()->where('template_id', 'meta-template-new')->sole();
        $this->assertSame('delivery_express', $preview->template_name);
        $this->assertSame('image/png', $preview->mime_type);
        Storage::disk('local')->assertExists($preview->image_path);
        Http::assertSent(fn (Request $request): bool => $request->url() ===
            'https://graph.facebook.com/v26.0/business-456/message_templates'
            && data_get($request->data(), 'components.0.example.header_handle.0') === '4::image-handle');
    }

    private function imageTemplate(): array
    {
        return [
            'id' => 'meta-template-123',
            'name' => 'delivery_express',
            'language' => 'es',
            'status' => 'APPROVED',
            'category' => 'MARKETING',
            'components' => [
                ['type' => 'HEADER', 'format' => 'IMAGE'],
                ['type' => 'BODY', 'text' => 'Tu envío está en camino.'],
            ],
        ];
    }
}
