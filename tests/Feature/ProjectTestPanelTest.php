<?php

namespace Tests\Feature;

use App\Livewire\ProjectTestPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectTestPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_explains_that_a_401_means_siop_rejected_its_configured_token(): void
    {
        $this->configureExternalApis();
        config(['services.postal.siop_token' => 'configured-test-token']);
        $this->fakeExternalApiResponses(['siop.test/*' => Http::response([], 401)]);

        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('SIOP rechazó autenticación')
            ->assertSee('HTTP 401')
            ->assertSee('El servicio rechazó el token configurado.')
            ->assertSee('PAQUETES_EVENTOS_API_TOKEN');
    }

    public function test_it_reports_customer_requests_api_configuration_without_exposing_the_token(): void
    {
        config([
            'services.customer_requests.url' => 'https://requests.test/api/integraciones/solicitudes-clientes',
            'services.customer_requests.token' => '',
            'services.postal.siop_url' => 'https://siop.test',
            'services.postal.sitra_url' => 'https://sitra.test',
        ]);
        Http::fake([
            'siop.test/*' => Http::response([], 200),
            'sitra.test/*' => Http::response([], 200),
        ]);

        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('API de solicitudes de clientes pendiente de configuración')
            ->assertSee('CUSTOMER_REQUESTS_API_TOKEN')
            ->assertDontSee('Ollama');

        config(['services.customer_requests.token' => 'secret-test-token']);
        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('API de solicitudes de clientes configurada')
            ->assertSee('La conexión y el envío de solicitudes aún no se prueban.')
            ->assertDontSee('secret-test-token');
    }

    public function test_it_checks_each_external_api_and_does_not_show_ollama(): void
    {
        $this->configureExternalApis();
        $this->fakeExternalApiResponses();

        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('APIs postales y de seguimiento')
            ->assertSee('APIs de tarifas')
            ->assertSee('Mensajería')
            ->assertSee('SIOP conectado')
            ->assertSee('https://siop.test/api/paquetes-eventos')
            ->assertSee('SITRA conectado')
            ->assertSee('https://sitra.test/api/tracking/paquetes')
            ->assertSee('Postar API responde')
            ->assertSee('https://postar.test/api/calcular')
            ->assertSee('Delivery Express API conectado')
            ->assertSee('https://delivery.test/api/tarifas')
            ->assertSee('CRM API conectado')
            ->assertSee('https://crm-api.test/api/records')
            ->assertSee('API paquetes-contactos conectado')
            ->assertSee('https://contactos.test/api/paquetes-contactos')
            ->assertSee('el certificado del servidor no se valida')
            ->assertSee('CDS API conectado')
            ->assertSee('https://cds.test/api/declarations')
            ->assertSee('Correo saliente sin prueba SMTP')
            ->assertSee('WhatsApp Cloud API conectado')
            ->assertSee('https://graph.facebook.com/v23.0/123456789')
            ->assertDontSee('Ollama');
    }

    public function test_it_reports_an_external_api_as_unavailable_when_it_returns_a_server_error(): void
    {
        $this->configureExternalApis();
        $this->fakeExternalApiResponses(['sitra.test/*' => Http::response([], 503)]);

        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('SITRA no disponible')
            ->assertSee('https://sitra.test/api/tracking/paquetes')
            ->assertSee('HTTP 503');
    }

    public function test_it_shows_the_whatsapp_connection_error_without_exposing_credentials(): void
    {
        $this->configureExternalApis();
        $this->fakeExternalApiResponses([
            'graph.facebook.com/*' => static function () {
                throw new ConnectionException(
                    'cURL error 28: Operation timed out after 5001 milliseconds for https://graph.facebook.com/v23.0/123456789?access_token=whatsapp-test-token',
                );
            },
        ]);

        Livewire::test(ProjectTestPanel::class)
            ->call('runChecks')
            ->assertSee('WhatsApp Cloud API sin conexión')
            ->assertSee('cURL error 28: Operation timed out after 5001 milliseconds')
            ->assertSee('https://graph.facebook.com/v23.0/123456789')
            ->assertDontSee('whatsapp-test-token')
            ->assertDontSee('access_token=');
    }

    private function configureExternalApis(): void
    {
        config([
            'services.postal.siop_url' => 'https://siop.test/api/paquetes-eventos',
            'services.postal.siop_token' => 'siop-test-token',
            'services.postal.sitra_url' => 'https://sitra.test/api/tracking/paquetes',
            'services.postal.sitra_token' => 'sitra-test-token',
            'services.postar.url' => 'https://postar.test/api/calcular',
            'services.delivery_express.url' => 'https://delivery.test/api/tarifas',
            'services.delivery_express.token' => 'delivery-test-token',
            'services.crm_api.url' => 'https://crm-api.test/api/records',
            'services.crm_api.token' => 'crm-test-token',
            'services.crm_api.contacts_url' => 'https://contactos.test/api/paquetes-contactos',
            'services.crm_api.contacts_token' => 'contactos-test-token',
            'services.postal.verify_ssl' => false,
            'services.cds.url' => 'https://cds.test/api/declarations',
            'services.cds.token' => 'cds-test-token',
            'services.whatsapp.api_version' => 'v23.0',
            'services.whatsapp.phone_number_id' => '123456789',
            'services.whatsapp.access_token' => 'whatsapp-test-token',
            'mail.default' => 'log',
        ]);
    }

    private function fakeExternalApiResponses(array $overrides = []): void
    {
        Http::fake(array_merge([
            'siop.test/*' => Http::response([], 200),
            'sitra.test/*' => Http::response([], 200),
            'postar.test/*' => Http::response([], 405),
            'delivery.test/*' => Http::response([], 200),
            'crm-api.test/*' => Http::response(['data' => []], 200),
            'contactos.test/*' => Http::response(['data' => []], 200),
            'cds.test/*' => Http::response(['data' => []], 200),
            'graph.facebook.com/*' => Http::response(['id' => '123456789'], 200),
        ], $overrides));
    }
}
