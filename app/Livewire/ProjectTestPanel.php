<?php

namespace App\Livewire;

use App\Models\PostalEvent;
use App\Models\PostalPackage;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

class ProjectTestPanel extends Component
{
    public array $checks = [];
    public ?string $lastRun = null;

    public function runChecks(): void
    {
        $this->checks = [
            'Servicios locales' => [
                'database' => $this->checkDatabase(),
                'packages' => $this->checkCounts(),
                'storage' => $this->checkStorage(),
            ],
            'APIs postales y de seguimiento' => [
                'siop' => $this->checkPostalApi('siop'),
                'sitra' => $this->checkPostalApi('sitra'),
                'cds' => $this->checkCdsApi(),
            ],
            'APIs de tarifas' => [
                'postar' => $this->checkPostarApi(),
                'delivery_express' => $this->checkDeliveryExpressApi(),
            ],
            'CRM' => [
                'crm_api' => $this->checkCrmApi(),
                'packages_contacts_api' => $this->checkPackagesContactsApi(),
                'customer_requests' => $this->checkCustomerRequestsApi(),
            ],
            'Mensajería' => [
                'email' => $this->checkEmailTransport(),
                'whatsapp' => $this->checkWhatsAppApi(),
            ],
        ];
        $this->lastRun = now()->format('d/m/Y H:i:s');
    }

    private function checkCustomerRequestsApi(): array
    {
        $url = trim((string) config('services.customer_requests.url'));
        $token = trim((string) config('services.customer_requests.token'));
        $missing = [];

        if ($url === '') {
            $missing[] = 'CUSTOMER_REQUESTS_API_URL';
        }

        if ($token === '') {
            $missing[] = 'CUSTOMER_REQUESTS_API_TOKEN';
        }

        return [
            'ok' => $missing === [],
            'label' => $missing === []
                ? 'API de solicitudes de clientes configurada'
                : 'API de solicitudes de clientes pendiente de configuración',
            'detail' => $missing === []
                ? "Credenciales configuradas para {$url}. La conexión y el envío de solicitudes aún no se prueban."
                : 'Falta configurar: '.implode(', ', $missing).'.',
        ];
    }

    private function checkPostarApi(): array
    {
        $url = (string) config('services.postar.url', 'https://postar.correos.gob.bo/api/calcular');
        if (blank($url)) {
            return $this->notConfigured('Postar API', 'EMS_CALCULATOR_API_URL');
        }

        try {
            $response = Http::timeout(5)
                ->withOptions(['verify' => filter_var(config('services.postar.verify_ssl', true), FILTER_VALIDATE_BOOLEAN)])
                ->head($url);

            if (in_array($response->status(), [405, 501], true)) {
                return [
                    'ok' => true,
                    'label' => 'Postar API responde',
                    'detail' => 'El endpoint está alcanzable (HTTP '.$response->status().'); no se ejecutó una cotización de prueba · '.$this->safeEndpoint($url),
                ];
            }

            return $this->apiResponse('Postar API', $response, 'EMS_CALCULATOR_API_URL', $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('Postar API', $url, $exception);
        }
    }

    private function checkDeliveryExpressApi(): array
    {
        $url = (string) config('services.delivery_express.url');
        if (blank($url)) {
            return $this->notConfigured('Delivery Express API', 'DELIVERY_EXPRESS_TARIFF_API_URL');
        }
        if (blank(config('services.delivery_express.token'))) {
            return $this->notConfigured('Delivery Express API', 'DELIVERY_EXPRESS_TARIFF_API_TOKEN', $url);
        }

        try {
            $response = Http::timeout(5)
                ->withOptions(['verify' => (bool) config('services.delivery_express.verify_ssl', true)])
                ->acceptJson()
                ->withToken((string) config('services.delivery_express.token'))
                ->get($url);

            return $this->apiResponse('Delivery Express API', $response, 'DELIVERY_EXPRESS_TARIFF_API_TOKEN', $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('Delivery Express API', $url, $exception);
        }
    }

    private function checkCrmApi(): array
    {
        $url = (string) config('services.crm_api.url');
        if (blank($url)) {
            return $this->notConfigured('CRM API', 'CRM_API_URL');
        }

        try {
            $request = Http::timeout(5)->acceptJson();
            if ($token = config('services.crm_api.token')) {
                $request = $request->withToken((string) $token);
            }
            $response = $request->get($url, ['limit' => 1, 'per_page' => 1]);

            return $this->apiResponse('CRM API', $response, 'CRM_API_TOKEN', $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('CRM API', $url, $exception);
        }
    }

    private function checkPackagesContactsApi(): array
    {
        $url = (string) config('services.crm_api.contacts_url');
        if (blank($url)) {
            return $this->notConfigured('API paquetes-contactos', 'PAQUETES_CONTACTOS_API_URL');
        }

        $token = (string) (config('services.crm_api.contacts_token') ?: config('services.crm_api.token'));
        $verifySsl = (bool) config('services.postal.verify_ssl', false);

        try {
            $request = Http::timeout(5)
                ->withOptions(['verify' => $verifySsl])
                ->acceptJson();
            if ($token !== '') {
                $request = $request->withToken($token);
            }
            $response = $request->get($url, ['limit' => 1, 'per_page' => 1]);
            $result = $this->apiResponse(
                'API paquetes-contactos',
                $response,
                'PAQUETES_CONTACTOS_API_TOKEN o CRM_API_TOKEN',
                $url,
            );
            if (! $verifySsl) {
                $result['detail'] .= ' · Advertencia: la verificación SSL está desactivada; el certificado del servidor no se valida.';
            }

            return $result;
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('API paquetes-contactos', $url, $exception);
        }
    }

    private function checkCdsApi(): array
    {
        $url = (string) config('services.cds.url');
        if (blank($url)) {
            return $this->notConfigured('CDS API', 'CDS_API_URL');
        }
        if (blank(config('services.cds.token'))) {
            return $this->notConfigured('CDS API', 'CDS_API_TOKEN', $url);
        }

        try {
            $response = Http::timeout(5)
                ->withOptions(['verify' => (bool) config('services.cds.verify_ssl', false)])
                ->acceptJson()
                ->withToken((string) config('services.cds.token'))
                ->post($url, ['codes' => ['RR000000000BO']]);

            return $this->apiResponse('CDS API', $response, 'CDS_API_TOKEN', $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('CDS API', $url, $exception);
        }
    }

    private function checkWhatsAppApi(): array
    {
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $accessToken = (string) config('services.whatsapp.access_token');
        if (blank($phoneNumberId) || blank($accessToken)) {
            $missing = [];
            if (blank($phoneNumberId)) {
                $missing[] = 'WHATSAPP_META_PHONE_NUMBER_ID';
            }
            if (blank($accessToken)) {
                $missing[] = 'WHATSAPP_META_ACCESS_TOKEN';
            }

            $endpoint = 'https://graph.facebook.com/'.trim((string) config('services.whatsapp.api_version'), '/').'/'.($phoneNumberId ?: '{phone_number_id}');

            return [
                'ok' => false,
                'label' => 'WhatsApp Cloud API incompleta',
                'detail' => 'Falta configurar: '.implode(', ', $missing).'. · '.$this->safeEndpoint($endpoint),
            ];
        }

        $url = 'https://graph.facebook.com/'.trim((string) config('services.whatsapp.api_version'), '/').'/'.$phoneNumberId;

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->withToken($accessToken)
                ->get($url, ['fields' => 'id,display_phone_number']);

            return $this->apiResponse('WhatsApp Cloud API', $response, 'WHATSAPP_META_ACCESS_TOKEN', $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed('WhatsApp Cloud API', $url, $exception);
        }
    }

    private function checkEmailTransport(): array
    {
        $mailer = (string) config('mail.default');
        $driver = (string) config("mail.mailers.{$mailer}.transport");
        if ($driver !== 'smtp') {
            return [
                'ok' => false,
                'label' => 'Correo saliente sin prueba SMTP',
                'detail' => "El mailer configurado usa {$driver}; no se realizó ningún envío de prueba.",
            ];
        }

        $host = (string) config("mail.mailers.{$mailer}.host", '');
        $port = (int) config("mail.mailers.{$mailer}.port", 0);
        $displayHost = (string) (parse_url(str_contains($host, '://') ? $host : 'tcp://'.$host, PHP_URL_HOST) ?: 'servidor SMTP');

        try {
            $transport = Mail::mailer($mailer)->getSymfonyTransport();
            if (! $transport instanceof SmtpTransport) {
                return [
                    'ok' => false,
                    'label' => 'Correo saliente sin prueba SMTP',
                    'detail' => 'El transporte configurado no permite verificar SMTP sin enviar un correo.',
                ];
            }

            $stream = $transport->getStream();
            if ($stream instanceof SocketStream) {
                $stream->setTimeout(5);
            }
            $transport->start();
            $transport->stop();

            return [
                'ok' => true,
                'label' => 'SMTP conectado',
                'detail' => "El servidor responde en {$displayHost}:{$port}; no se verificó autenticación ni se envió correo.",
            ];
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'ok' => false,
                'label' => 'SMTP sin conexión',
                'detail' => "No se pudo abrir la conexión SMTP con {$displayHost}:{$port}.",
            ];
        }
    }

    private function checkStorage(): array
    {
        $paths = [storage_path(), storage_path('framework/cache'), storage_path('logs')];
        $unwritable = collect($paths)->filter(fn (string $path): bool => ! is_writable($path));

        return [
            'ok' => $unwritable->isEmpty(),
            'label' => $unwritable->isEmpty() ? 'Almacenamiento disponible' : 'Almacenamiento con error',
            'detail' => $unwritable->isEmpty() ? 'Directorios de Laravel escribibles.' : 'Sin permisos de escritura: '.$unwritable->implode(', '),
        ];
    }

    private function checkDatabase(): array
    {
        try {
            DB::select('select 1');
            return ['ok' => true, 'label' => 'PostgreSQL conectado', 'detail' => 'Conexión disponible'];
        } catch (\Throwable $e) {
            report($e);
            return ['ok' => false, 'label' => 'PostgreSQL con error', 'detail' => 'No se pudo conectar'];
        }
    }

    private function checkPostalApi(string $source): array
    {
        $url = (string) config("services.postal.{$source}_url");
        $token = config("services.postal.{$source}_token");
        $name = strtoupper($source);
        $urlSetting = $source === 'siop' ? 'PAQUETES_EVENTOS_API_URL' : 'TRACKING_API_URL';
        $tokenSetting = $source === 'siop' ? 'PAQUETES_EVENTOS_API_TOKEN' : 'TRACKING_SQLSERVER_TOKEN';
        if (blank($url)) {
            return $this->notConfigured($name, $urlSetting);
        }

        try {
            $request = Http::withOptions([
                'verify' => filter_var(config('services.postal.verify_ssl', false), FILTER_VALIDATE_BOOLEAN),
            ])->timeout(5)->acceptJson();
            if ($token) {
                $request = $request->withToken((string) $token);
            }
            $response = $request->get($url, ['page' => 1, 'per_page' => 1]);
            if (in_array($response->status(), [401, 403], true)) {
                $detail = $token
                    ? "HTTP {$response->status()} · El servicio rechazó el token configurado. Revisa {$tokenSetting}."
                    : "HTTP {$response->status()} · El servicio requiere un token. Configura {$tokenSetting}.";

                return ['ok' => false, 'label' => $name.' rechazó autenticación', 'detail' => $detail.' · '.$this->safeEndpoint($url)];
            }

            return $this->apiResponse($name, $response, $tokenSetting, $url);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->connectionFailed($name, $url, $exception);
        }
    }

    private function apiResponse(string $name, Response $response, string $credentialSetting, string $url): array
    {
        $status = $response->status();

        if ($response->successful()) {
            return ['ok' => true, 'label' => $name.' conectado', 'detail' => "HTTP {$status} · ".$this->safeEndpoint($url)];
        }

        if (in_array($status, [401, 403], true)) {
            return [
                'ok' => false,
                'label' => $name.' rechazó autenticación',
                'detail' => "HTTP {$status} · Revisa las credenciales configuradas ({$credentialSetting}) · ".$this->safeEndpoint($url),
            ];
        }

        $reason = $status === 429
            ? 'El servicio alcanzó su límite de solicitudes.'
            : 'Revisa el estado del servicio y la URL configurada.';

        return [
            'ok' => false,
            'label' => $name.' no disponible',
            'detail' => "HTTP {$status} · {$reason} · ".$this->safeEndpoint($url),
        ];
    }

    private function notConfigured(string $name, string $setting, ?string $url = null): array
    {
        return [
            'ok' => false,
            'label' => $name.' incompleto',
            'detail' => "Falta configurar {$setting}.".($url ? ' · '.$this->safeEndpoint($url) : ''),
        ];
    }

    private function connectionFailed(string $name, string $url, \Throwable $exception): array
    {
        $diagnostic = preg_replace('/\s+for\s+https?:\/\/\S+/i', '', $exception->getMessage()) ?? '';
        $diagnostic = preg_replace('/https?:\/\/\S+/i', '[URL]', $diagnostic) ?? $diagnostic;
        $diagnostic = trim(mb_substr($this->redactCredentials($diagnostic), 0, 180));
        if ($diagnostic === '') {
            $diagnostic = 'Error de conexión ('.class_basename($exception).')';
        }

        return [
            'ok' => false,
            'label' => $name.' sin conexión',
            'detail' => $diagnostic.' · '.$this->safeEndpoint($url),
        ];
    }

    private function redactCredentials(string $value): string
    {
        $credentials = [
            config('services.postal.siop_token'),
            config('services.postal.sitra_token'),
            config('services.delivery_express.token'),
            config('services.crm_api.token'),
            config('services.crm_api.contacts_token'),
            config('services.cds.token'),
            config('services.whatsapp.access_token'),
        ];
        $credentials = array_values(array_filter($credentials, static fn ($item): bool => is_string($item) && $item !== ''));

        return $credentials === [] ? $value : str_replace($credentials, '[credencial oculta]', $value);
    }

    private function safeEndpoint(string $url): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        $path = parse_url($url, PHP_URL_PATH);
        if (! $scheme || ! $host) {
            return 'endpoint configurado';
        }

        return $this->redactCredentials($scheme.'://'.$host.($port ? ':'.$port : '').($path ?: '/'));
    }

    private function checkCounts(): array
    {
        try {
            $national = PostalPackage::where('scope', 'nacional')->count();
            $international = PostalPackage::where('scope', 'internacional')->count();
            $events = PostalEvent::count();
            return ['ok' => true, 'label' => 'Datos postales cargados', 'detail' => "Nacional: {$national} · Internacional: {$international} · Eventos: {$events}"];
        } catch (\Throwable $e) {
            report($e);
            return ['ok' => false, 'label' => 'Tablas postales con error', 'detail' => 'No se pudieron consultar los datos'];
        }
    }

    public function render()
    {
        return view('livewire.project-test-panel');
    }
}
