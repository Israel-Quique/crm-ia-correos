<?php

namespace Tests\Feature;

use App\Livewire\GlobalSearch;
use App\Models\EmailMessage;
use App\Models\PostalPackage;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    public function test_topbar_search_finds_packages_emails_and_phone_conversations(): void
    {
        PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'global-search-package',
            'tracking_number' => 'BO-847291',
            'recipient' => 'Alicia Prueba',
            'email' => 'alicia@example.test',
            'phone' => '70365149',
            'current_event' => 'Paquete recibido del cliente.',
            'updated_at_api' => now(),
        ]);
        EmailMessage::create([
            'direction' => 'received',
            'sender' => 'alicia@example.test',
            'recipient' => 'equipo@example.test',
            'subject' => 'Consulta de envío',
            'body' => 'Consulta por una guía postal.',
        ]);
        WhatsAppMessage::create([
            'phone' => '70365149',
            'contact_name' => 'Alicia Prueba',
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Consulta por paquete.',
            'received_at' => now(),
        ]);

        Livewire::test(GlobalSearch::class)
            ->set('query', 'BO-847291')
            ->assertSee('Alicia Prueba')
            ->assertSee(route('tracking.national', ['tracking' => 'BO-847291']), false)
            ->set('query', 'alicia@example.test')
            ->assertSee('Consulta de envío')
            ->assertSee('folder=received&amp;search=alicia%40example.test', false)
            ->set('query', '+591 703 651 49')
            ->assertSee('70365149')
            ->assertSee(route('chat', ['phone' => '70365149']), false);
    }

    public function test_tracking_and_email_pages_accept_search_result_filters(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());
        PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'global-search-route-package',
            'tracking_number' => 'BO-847292',
            'recipient' => 'Destinatario de prueba',
            'updated_at_api' => now(),
        ]);
        EmailMessage::create([
            'direction' => 'received',
            'sender' => 'remitente@example.test',
            'recipient' => 'equipo@example.test',
            'subject' => 'Correo de prueba global',
            'body' => 'Contenido',
        ]);

        $this->get(route('tracking.national', ['tracking' => 'BO-847292']))
            ->assertOk()
            ->assertSee('BO-847292');
        $this->get(route('email.inbox', ['folder' => 'received', 'search' => 'remitente@example.test']))
            ->assertOk()
            ->assertSee('remitente@example.test');
    }
}
