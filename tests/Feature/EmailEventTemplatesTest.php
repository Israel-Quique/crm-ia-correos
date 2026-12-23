<?php

namespace Tests\Feature;

use App\Livewire\EmailEventTemplates;
use App\Livewire\PostalCampaignManager;
use App\Livewire\PostalCampaignRegistry;
use App\Jobs\SendPostalCampaignMessages;
use App\Models\EmailEventTemplate;
use App\Models\EmailMessage;
use App\Models\PostalEvent;
use App\Models\PostalCampaign;
use App\Models\PostalPackage;
use App\Models\User;
use App\Services\EmailEventEmailRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class EmailEventTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_template_view_saves_sanitized_html_per_scope_and_category(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('email.event-templates'))
            ->assertOk()
            ->assertSee('Correos personalizados por evento')
            ->assertSee('Crear mensaje personalizado')
            ->assertDontSee('Crear campaña con Excel')
            ->assertDontSee('Envíos por API: pendiente')
            ->assertDontSee('La API actual devuelve nombres y teléfonos')
            ->assertDontSee('Puedes usar HTML básico')
            ->assertSee('content email-event-templates', false)
            ->assertDontSee('<th>Asunto</th>', false);

        Livewire::test(EmailEventTemplates::class)
            ->assertSet('scope', 'nacional')
            ->assertSet('selectedCategory', 'Recibido Origen')
            ->assertSet('showEditorModal', false)
            ->call('startNewTemplate')
            ->assertSet('showEditorModal', true)
            ->set('selectedCategory', 'Recibido Origen')
            ->set('name', 'Aviso de admisión')
            ->set('subject', 'Actualización de {tracking_number}')
            ->set('badgeLabel', 'Aviso de envío')
            ->set('headline', 'Actualización de {tracking_number}')
            ->set('greeting', 'Hola {recipient},')
            ->set('messageText', 'Tu paquete {tracking_number} fue recibido en {current_event}.')
            ->set('detailsHeading', 'Datos del envío')
            ->set('closingMessage', 'Consulta el estado de tu paquete {tracking_number}.')
            ->call('setEditorMode', 'html')
            ->assertSet('editorMode', 'html')
            ->call('setEditorMode', 'form')
            ->assertSet('editorMode', 'form')
            ->assertSet('messageText', 'Tu paquete {tracking_number} fue recibido en {current_event}.')
            ->call('showPreview')
            ->assertSet('editorStep', 'preview')
            ->assertSee('Actualización de BO-847291')
            ->assertSee('Hola Juan Pérez,')
            ->assertSee('Tu paquete BO-847291 fue recibido en Recibido Origen.')
            ->assertSee('NOTIFICACIÓN POSTAL')
            ->assertSee('SISTEMA DE RASTREO POSTAL')
            ->assertSee('email-event-content')
            ->call('backToForm')
            ->assertSet('editorStep', 'form')
            ->call('showPreview')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showEditorModal', false)
            ->assertSee('Correo guardado para el evento Recibido Origen.')
            ->set('scope', 'internacional')
            ->set('selectedCategory', 'Aduana')
            ->set('name', 'Aviso de aduana')
            ->set('subject', 'Actualización internacional')
            ->set('headline', 'Actualización de tu envío')
            ->set('greeting', 'Hola {recipient},')
            ->set('messageText', 'Tu envío {tracking_number} está en Aduana.')
            ->call('showPreview')
            ->call('save')
            ->assertHasNoErrors();

        $template = EmailEventTemplate::query()->where('scope', 'nacional')->firstOrFail();
        $this->assertSame('nacional', $template->scope);
        $this->assertSame('Recibido Origen', $template->category);
        $this->assertStringContainsString('Hola {recipient}', $template->body);
        $this->assertStringContainsString('Tu paquete {tracking_number} fue recibido en {current_event}.', $template->body);
        $this->assertDatabaseHas('email_event_templates', [
            'scope' => 'internacional',
            'category' => 'Aduana',
            'name' => 'Aviso de aduana',
        ]);
    }

    public function test_html_editor_sanitizes_custom_markup_before_preview_and_save(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(EmailEventTemplates::class)
            ->call('startNewTemplate')
            ->set('name', 'Aviso HTML')
            ->set('subject', 'Actualización de {tracking_number}')
            ->call('setEditorMode', 'html')
            ->assertSet('editorMode', 'html')
            ->set('body', '<h2 style="color: #06214c">Aviso de envío</h2><p>Hola {recipient}</p><script>window.alert(1)</script>')
            ->call('showPreview')
            ->assertSet('editorStep', 'preview')
            ->assertSee('Hola Juan Pérez')
            ->assertDontSee('window.alert')
            ->call('save')
            ->assertHasNoErrors();

        $template = EmailEventTemplate::query()->where('name', 'Aviso HTML')->firstOrFail();
        $this->assertStringContainsString('<h2', $template->body);
        $this->assertStringNotContainsString('<script', $template->body);
        $this->assertStringNotContainsString('window.alert', $template->body);
    }

    public function test_event_email_preview_uses_light_brand_colors_and_preserves_template_styles(): void
    {
        $html = app(EmailEventEmailRenderer::class)->render(
            'Aviso',
            '<h2 style="color: #06214c">Actualización</h2><p>Estimado/a Juan Pérez:</p><div style="background-color: #f1f4f8; border-left: 6px solid #06214c">Aviso</div><div style="background-color: #fafbfc">Detalle</div>',
            true,
        );

        $this->assertStringContainsString('class="email-event-content"', $html);
        $this->assertStringContainsString('background-color:#f1f5f9;color:#10294d', $html);
        $this->assertStringContainsString('background-color:#ffffff', $html);
        $this->assertStringContainsString('style="color: #06214c"', $html);
        $this->assertStringContainsString('background-color: #f1f4f8', $html);
        $this->assertStringContainsString('border-left: 6px solid #06214c', $html);
        $this->assertStringNotContainsString('#26343f', $html);
        $this->assertStringNotContainsString('#1b2731', $html);
    }

    public function test_saved_templates_can_be_selected_edited_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        EmailEventTemplate::create([
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
            'name' => 'Aviso de admisión',
            'subject' => 'Paquete recibido',
            'body' => '<div><p>AVISO</p><h2>Paquete recibido</h2><p>Hola {recipient}:</p><div>Tu paquete fue recibido.</div><div><h3>Datos del paquete</h3></div><p>Consulta el estado de tu paquete.</p></div>',
        ]);

        $component = Livewire::test(EmailEventTemplates::class)
            ->assertSee('Aviso de admisión')
            ->assertSet('selectedCategory', 'Recibido Origen')
            ->call('editTemplate', 'Recibido Origen')
            ->assertSet('showEditorModal', true)
            ->assertSet('name', 'Aviso de admisión')
            ->assertSet('badgeLabel', 'AVISO')
            ->assertSet('headline', 'Paquete recibido')
            ->assertSet('greeting', 'Hola {recipient}:')
            ->assertSet('messageText', 'Tu paquete fue recibido.')
            ->assertSet('detailsHeading', 'Datos del paquete')
            ->assertSet('closingMessage', 'Consulta el estado de tu paquete.')
            ->set('name', 'Actualización de admisión')
            ->call('showPreview')
            ->assertSet('editorStep', 'preview')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('email_event_templates', [
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
            'name' => 'Actualización de admisión',
        ]);

        $component->call('deleteTemplate', 'Recibido Origen');

        $this->assertDatabaseMissing('email_event_templates', [
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
        ]);
    }

    public function test_clicking_template_row_updates_live_preview(): void
    {
        $this->actingAs(User::factory()->create());

        EmailEventTemplate::create([
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
            'name' => 'Plantilla A',
            'subject' => 'Asunto inicial',
            'body' => '<p>Contenido inicial</p>',
        ]);
        EmailEventTemplate::create([
            'scope' => 'nacional',
            'category' => 'Entregado',
            'name' => 'Plantilla B',
            'subject' => 'Asunto entregado',
            'body' => '<p>Contenido entregado</p>',
        ]);

        Livewire::test(EmailEventTemplates::class)
            ->assertSet('selectedCategory', 'Recibido Origen')
            ->assertSee('wire:click="selectTemplate(\'Entregado\')"', false)
            ->assertSee('Asunto inicial')
            ->call('selectTemplate', 'Entregado')
            ->assertSet('selectedCategory', 'Entregado')
            ->assertSee('Asunto entregado')
            ->assertSee('Entregado');
    }

    public function test_excel_campaign_uses_event_template_and_personalizes_subject_and_html_body(): void
    {
        $this->actingAs(User::factory()->create());

        EmailEventTemplate::create([
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
            'name' => 'Aviso de admisión',
            'subject' => 'Actualización de {tracking_number}',
            'body' => '<p>Hola {recipient}, guía {tracking_number}: {current_event}.</p>',
        ]);

        Livewire::test(PostalCampaignManager::class, [
            'scope' => 'nacional',
            'channel' => 'email',
            'modalMode' => true,
            'importMode' => true,
        ])
            ->assertSet('emailEventMode', true)
            ->set('eventFilter', 'Recibido Origen')
            ->assertSet('emailSubject', 'Actualización de {tracking_number}')
            ->set('campaignName', 'Aviso de admisión nacional')
            ->set('campaignFile', UploadedFile::fake()->createWithContent(
                'destinatarios.csv',
                "Consignee,Email,Tracking Number\nAna Cliente,ana@example.test,BO-123\n",
            ))
            ->assertSet('importEmails', 1)
            ->call('prepareCampaign')
            ->assertHasNoErrors()
            ->assertDispatched('campaign-created', count: 1);

        $campaign = PostalCampaign::query()->where('name', 'Aviso de admisión nacional')->firstOrFail();
        $this->assertSame('nacional', $campaign->filters['scope']);
        $this->assertSame('Recibido Origen', $campaign->filters['event']);
        $this->assertSame('Actualización de {tracking_number}', $campaign->email_subject);

        $message = $campaign->messages()->firstOrFail();
        $this->assertSame('ana@example.test', $message->email);
        $this->assertSame('html', $message->body_format);
        $this->assertSame('Actualización de BO-123', $message->email_subject);
        $this->assertStringContainsString('<p>Hola Ana Cliente, guía BO-123: Recibido Origen.</p>', $message->message);
        $this->assertStringContainsString('NOTIFICACIÓN POSTAL', $message->message);
        $this->assertStringContainsString('SISTEMA DE RASTREO POSTAL', $message->message);
    }

    public function test_package_email_campaign_uses_the_saved_template_for_each_package_event(): void
    {
        $this->actingAs(User::factory()->create());

        $template = EmailEventTemplate::create([
            'scope' => 'nacional',
            'category' => 'Recibido Origen',
            'name' => 'Aviso de admisión',
            'subject' => 'Actualización de {tracking_number}',
            'body' => '<div style="font-family: arial"><p>Hola {recipient},</p><p>Tu paquete está en {current_event}.</p></div>',
        ]);
        $package = PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'package-with-custom-email-template',
            'tracking_number' => 'BO-847291',
            'recipient' => 'Juan Pérez',
            'email' => 'juan@example.test',
            'current_event' => 'Paquete recibido del cliente.',
            'updated_at_api' => now(),
        ]);
        PostalEvent::create([
            'postal_package_id' => $package->id,
            'source_event' => '295',
            'event_name' => 'Paquete recibido del cliente.',
            'event_at' => now()->subMinute(),
        ]);

        Livewire::test(PostalCampaignManager::class, [
            'scope' => 'nacional',
            'channel' => 'email',
            'modalMode' => true,
        ])
            ->set('campaignName', 'Campaña con diseño')
            ->call('applyFilters')
            ->call('prepareCampaign')
            ->assertHasNoErrors()
            ->assertDispatched('campaign-created', count: 1);

        $campaign = PostalCampaign::query()->where('name', 'Campaña con diseño')->firstOrFail();
        $message = $campaign->messages()->firstOrFail();

        $this->assertSame([$template->category], $campaign->events);
        $this->assertTrue($campaign->filters['email_event_template']);
        $this->assertSame('Actualización de BO-847291', $message->email_subject);
        $this->assertSame('html', $message->body_format);
        $this->assertStringContainsString('email-event-content', $message->message);
        $this->assertStringContainsString('Correos de Bolivia', $message->message);
        $this->assertStringContainsString('Hola Juan Pérez,', $message->message);
        $this->assertStringContainsString('Tu paquete está en Paquete recibido del cliente.', $message->message);
        $this->assertStringNotContainsString('{recipient}', $message->message);

        Livewire::test(PostalCampaignRegistry::class, ['channel' => 'email'])
            ->call('openCampaignInfo', $campaign->id)
            ->assertSee('Actualización de BO-847291')
            ->assertSee('Tu paquete está en Paquete recibido del cliente.')
            ->assertDontSee('email-event-content');
    }

    public function test_package_email_campaign_is_blocked_when_an_event_template_is_missing(): void
    {
        $this->actingAs(User::factory()->create());

        $package = PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'package-without-email-template',
            'tracking_number' => 'BO-847292',
            'recipient' => 'Cliente sin plantilla',
            'email' => 'cliente@example.test',
            'current_event' => 'Paquete recibido del cliente.',
            'updated_at_api' => now(),
        ]);
        PostalEvent::create([
            'postal_package_id' => $package->id,
            'source_event' => '295',
            'event_name' => 'Paquete recibido del cliente.',
            'event_at' => now()->subMinute(),
        ]);

        Livewire::test(PostalCampaignManager::class, [
            'scope' => 'nacional',
            'channel' => 'email',
            'modalMode' => true,
        ])
            ->set('campaignName', 'Campaña sin plantilla')
            ->call('applyFilters')
            ->call('prepareCampaign')
            ->assertSee('faltan correos personalizados para estos eventos: Recibido Origen')
            ->assertSee('Configurar correos personalizados');

        $this->assertDatabaseMissing('postal_campaigns', [
            'name' => 'Campaña sin plantilla',
        ]);
    }

    public function test_email_campaign_job_sends_custom_template_as_html_with_personalized_subject(): void
    {
        $user = User::factory()->create();
        $campaign = PostalCampaign::create([
            'user_id' => $user->id,
            'name' => 'Aviso nacional',
            'email_subject' => 'Asunto predeterminado',
            'channel' => 'email',
            'campaign_type' => 'operativa',
            'filters' => ['scope' => 'nacional', 'email_event_template' => true],
            'events' => ['Recibido Origen'],
            'template' => '<p>Hola Ana</p>',
            'interval_seconds' => 30,
            'test_mode' => false,
            'status' => 'sending',
            'total' => 1,
            'pending' => 1,
        ]);
        $campaign->messages()->create([
            'email' => 'ana@example.test',
            'email_subject' => 'Asunto personalizado',
            'message' => app(EmailEventEmailRenderer::class)->render(
                'Asunto personalizado',
                '<p>Hola Ana</p>',
                false,
            ),
            'body_format' => 'html',
        ]);

        $mail = Mockery::mock();
        $mail->shouldReceive('to')->once()->with('ana@example.test')->andReturnSelf();
        $mail->shouldReceive('subject')->once()->with('Asunto personalizado')->andReturnSelf();
        $mail->shouldReceive('embed')->times(4)->andReturn('cid:embedded-image');
        $symfonyMessage = Mockery::mock();
        $symfonyMessage->shouldReceive('html')->once()->withArgs(function (string $body): bool {
            $this->assertStringContainsString('Correos de Bolivia', $body);
            $this->assertStringContainsString('<p>Hola Ana</p>', $body);
            $this->assertStringContainsString('Emitido por: SISTEMA DE RASTREO POSTAL', $body);

            return true;
        })->andReturnSelf();
        $mail->shouldReceive('getSymfonyMessage')->once()->andReturn($symfonyMessage);
        Mail::shouldReceive('html')->once()->withArgs(function (string $body, callable $callback) use ($mail): bool {
            $this->assertStringContainsString('cid:email-logo-header', $body);
            $this->assertStringContainsString('<p>Hola Ana</p>', $body);
            $callback($mail);

            return true;
        });

        app()->call([new SendPostalCampaignMessages($campaign->id), 'handle']);

        $this->assertDatabaseHas('email_messages', [
            'recipient' => 'ana@example.test',
            'subject' => 'Asunto personalizado',
            'body' => $campaign->messages()->firstOrFail()->message,
            'body_format' => 'html',
            'status' => 'sent',
        ]);
        $this->assertSame('sent', $campaign->fresh()->status);
    }
}
