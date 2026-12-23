<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\WhatsAppMediaController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MetaTemplatePreviewController;
use App\Http\Controllers\AutomaticResponsesExportController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\EmailAttachmentController;

Route::get('/', fn () => redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive']);
// Ruta compatible con la configuración de Meta y con el CRM anterior.
Route::get('/api/integrations/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify']);
Route::post('/api/integrations/whatsapp/webhook', [WhatsAppWebhookController::class, 'receive']);
Route::middleware('local.admin')->group(function () {
    Route::get('/auditoria', function () {
        return view('audit-log-real', [
            'events' => \App\Models\AuditLog::with('user')->latest()->paginate(13),
            'legacyEvents' => collect([
                ['action' => 'Configuración modificada', 'detail' => 'Preferencias del sistema', 'actor' => 'Sistema', 'at' => now()],
                ['action' => 'IA activada o desactivada', 'detail' => 'Estado del agente local', 'actor' => 'Sistema', 'at' => now()],
                ['action' => 'Respuesta editada', 'detail' => 'Respuestas automáticas', 'actor' => 'Sistema', 'at' => now()],
                ['action' => 'Campaña creada', 'detail' => 'Registro de campañas postales', 'actor' => 'Sistema', 'at' => now()],
                ['action' => 'Mensaje enviado manualmente', 'detail' => 'Desde el módulo de chat', 'actor' => 'Sistema', 'at' => now()],
                ['action' => 'Campaña reintentada', 'detail' => 'Reenvío de mensajes fallidos', 'actor' => 'Sistema', 'at' => now()],
            ]),
        ]);
    })->middleware('permission:ver-auditoria')->name('audit-log');
    Route::get('/dashboard', function (\App\Services\DashboardKpiService $dashboardKpis) {
        $period = request()->query('period', 'today');
        $since = match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->startOfDay(),
        };
        $monthStart = now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();
        $messages = \App\Models\WhatsAppMessage::query();
        $unreadMessages = (clone $messages)
            ->where('direction', 'inbound')
            ->whereNull('read_at');
        $activeMessages = (clone $messages)->where('created_at', '>=', $since);
        $sentMessages = (clone $messages)
            ->where('direction', 'outbound')
            ->whereIn('status', ['sent', 'delivered', 'read', 'replied'])
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonthStart);
        $runningCampaignQuery = \App\Models\PostalCampaign::whereIn('status', ['running', 'active', 'en curso']);
        $packages = \App\Models\PostalPackage::query()->where(function ($query) use ($since) {
            $query->where('updated_at_api', '>=', $since)
                ->orWhere('last_synced_at', '>=', $since)
                ->orWhere('created_at', '>=', $since);
        });
        $packageStatus = fn (string $needle) => (clone $packages)->where('current_event', 'like', '%'.$needle.'%')->count();
        $deliveredPackages = $packageStatus('Entregado');
        $customsPackages = $packageStatus('Aduana');
        $returnedPackages = $packageStatus('Devuelto');
        $inTransitPackages = max(0, (clone $packages)->count() - $deliveredPackages - $customsPackages - $returnedPackages);
        $destinationName = static function ($package): ?string {
            $payload = is_array($package->raw_payload) ? $package->raw_payload : [];
            $name = $package->destination_branch
                ?: data_get($payload, 'destino.departamento')
                ?: data_get($payload, 'destino.nombre_destino')
                ?: data_get($payload, 'destino.nombre')
                ?: data_get($payload, 'destino.ciudad')
                ?: (is_string(data_get($payload, 'destino')) ? data_get($payload, 'destino') : null);
            return $name ? trim((string) $name) : null;
        };
        $topNationalDestinations = (clone $packages)->where('scope', 'nacional')->get(['destination_branch', 'raw_payload'])->map(fn ($package) => $destinationName($package))->filter()->countBy()->sortDesc()->take(3)->map(fn ($total, $destination) => (object) ['destination_branch' => $destination, 'total' => $total])->values();
        $topInternationalDestinations = (clone $packages)->where('scope', 'internacional')->get(['destination_branch', 'raw_payload'])->map(fn ($package) => $destinationName($package))->filter()->countBy()->sortDesc()->take(3)->map(fn ($total, $destination) => (object) ['destination_branch' => $destination, 'total' => $total])->values();
        return view('dashboard', [
            'unanswered' => (clone $unreadMessages)->count(),
            'unreadMessageDetails' => (clone $unreadMessages)->latest('created_at')->limit(5)->get(['contact_name', 'phone', 'message', 'created_at']),
            'activeConversations' => (clone $activeMessages)->distinct('phone')->count('phone'),
            'activeInboundCount' => (clone $activeMessages)->where('direction', 'inbound')->count(),
            'activeOutboundCount' => (clone $activeMessages)->where('direction', 'outbound')->count(),
            'activeContactDetails' => (clone $activeMessages)
                ->select('phone')
                ->selectRaw('MAX(created_at) as last_activity')
                ->groupBy('phone')
                ->orderByDesc('last_activity')
                ->limit(5)
                ->get(),
            'sentThisMonth' => (clone $sentMessages)->count(),
            'sentStatusBreakdown' => (clone $sentMessages)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'runningCampaigns' => (clone $runningCampaignQuery)->count(),
            'runningCampaignDetails' => (clone $runningCampaignQuery)->latest('updated_at')->limit(5)->get(['name', 'status', 'total', 'sent', 'failed', 'pending', 'campaign_type']),
            'availablePackages' => \App\Models\PostalPackage::count(),
            'packageSourceBreakdown' => \App\Models\PostalPackage::query()
                ->selectRaw('source, COUNT(*) as total')
                ->groupBy('source')
                ->orderBy('source')
                ->get(),
            'lastPackageSync' => \App\Models\PostalPackage::max('last_synced_at'),
            'apiErrors' => \App\Models\ApiRecord::whereIn('status', ['error', 'failed', 'failure'])->count(),
            'activities' => (clone $messages)->where('created_at', '>=', $since)->latest('created_at')->limit(5)->get(),
            'period' => $period,
            'deliveredPackages' => $deliveredPackages,
            'inTransitPackages' => $inTransitPackages,
            'customsPackages' => $customsPackages,
            'returnedPackages' => $returnedPackages,
            'topNationalDestinations' => $topNationalDestinations,
            'topInternationalDestinations' => $topInternationalDestinations,
            'kpis' => $dashboardKpis->forPeriod($since),
        ]);
    })->middleware('permission:ver-dashboard')->name('dashboard');
    Route::get('/reportes', ReportsController::class)->middleware('permission:ver-auditoria')->name('reports');
    Route::get('/reportes/reclamos/pdf', [ReportsController::class, 'claimsPdf'])->middleware('permission:ver-auditoria')->name('reports.claims.pdf');
    Route::get('/reportes/reclamos', [ReportsController::class, 'claims'])->middleware('permission:ver-auditoria')->name('reports.claims');
    Route::get('/reportes/campanas/pdf', [ReportsController::class, 'campaignsPdf'])->middleware('permission:ver-auditoria')->name('reports.campaigns.pdf');
    Route::get('/reportes/campanas', [ReportsController::class, 'campaigns'])->middleware('permission:ver-auditoria')->name('reports.campaigns');
    Route::get('/reportes/antiguedad/pdf', [ReportsController::class, 'stagnationPdf'])->middleware('permission:ver-auditoria')->name('reports.stagnation.pdf');
    Route::get('/reportes/antiguedad', [ReportsController::class, 'stagnation'])->middleware('permission:ver-auditoria')->name('reports.stagnation');
    Route::get('/reportes/auditoria/pdf', [ReportsController::class, 'auditPdf'])->middleware('permission:ver-auditoria')->name('reports.audit.pdf');
    Route::get('/reportes/auditoria', [ReportsController::class, 'audit'])->middleware('permission:ver-auditoria')->name('reports.audit');
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');
    Route::get('/usuarios-roles', [UserRoleController::class, 'index'])->middleware('permission:ver-usuarios')->name('users-roles');
    Route::get('/usuarios', [UserRoleController::class, 'users'])->middleware('permission:ver-usuarios')->name('users.index');
    Route::get('/roles', [UserRoleController::class, 'roles'])->middleware('permission:gestionar-roles')->name('roles.index');
    Route::post('/usuarios', [UserRoleController::class, 'storeUser'])->middleware('permission:crear-usuarios')->name('users.store');
    Route::put('/usuarios/{user}', [UserRoleController::class, 'updateUser'])->middleware('permission:editar-usuarios')->name('users.update');
    Route::delete('/usuarios/{user}', [UserRoleController::class, 'destroyUser'])->middleware('permission:editar-usuarios')->name('users.destroy');
    Route::post('/roles', [UserRoleController::class, 'storeRole'])->middleware('permission:gestionar-roles')->name('roles.store');
    Route::put('/roles/{role}', [UserRoleController::class, 'updateRole'])->middleware('permission:gestionar-roles')->name('roles.update');
    Route::delete('/roles/{role}', [UserRoleController::class, 'destroyRole'])->middleware('permission:gestionar-roles')->name('roles.destroy');
    Route::redirect('/chat-automatizado', '/automatizacion');
    Route::view('/tarifas', 'tariffs')->middleware('permission:consultar-tarifas')->name('tariffs');
    Route::view('/rastreo/nacional', 'postal-tracking', ['scope' => 'nacional'])->middleware('permission:ver-rastreo')->name('tracking.national');
    Route::view('/rastreo/internacional', 'postal-tracking', ['scope' => 'internacional'])->middleware('permission:ver-rastreo')->name('tracking.international');
    Route::view('/reclamos-postales', 'postal-claims', ['mode' => 'table'])->middleware('permission:gestionar-reclamos')->name('postal-claims');
    Route::view('/chat', 'chat')->middleware('permission:ver-chat')->name('chat');
    Route::get('/chat/media/{message}', [WhatsAppMediaController::class, 'show'])->middleware('permission:ver-chat')->name('whatsapp.media');
    Route::view('/automatizacion', 'automation')->middleware('permission:gestionar-flujos')->name('automation');
    Route::get('/respuestas-automaticas/exportar-word', AutomaticResponsesExportController::class)->middleware('permission:gestionar-respuestas-automaticas')->name('automatic-responses.export');
    Route::view('/respuestas-automaticas', 'automatic-responses')->middleware('permission:gestionar-respuestas-automaticas')->name('automatic-responses');
    Route::view('/configuraciones', 'settings')->middleware('permission:gestionar-configuracion')->name('settings');
    Route::view('/pagos/comprobantes', 'payment-verifications')->middleware('permission:ver-comprobantes')->name('payment-verifications.index');
    Route::get('/pagos', function () {
        return view('payments');
    })->middleware('permission:ver-pagos-y-qr')->name('payments.index');
    Route::get('/pagos/qr', function () {
        $path = (string) DB::table('app_settings')->where('key', 'payment_qr_path')->value('value');
        abort_if($path === '' || ! \Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);
        return response()->file(\Illuminate\Support\Facades\Storage::disk('public')->path($path));
    })->middleware('permission:gestionar-qr-de-pago')->name('payments.qr');
    Route::post('/configuraciones/pagos/qr', function () {
        $data = request()->validate(['payment_qr' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $oldPath = (string) DB::table('app_settings')->where('key', 'payment_qr_path')->value('value');
        $path = $data['payment_qr']->store('payment-qr', 'public');
        DB::table('app_settings')->updateOrInsert(['key' => 'payment_qr_path'], ['value' => $path, 'updated_at' => now()]);
        if ($oldPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) { \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath); }
        return back()->with('paymentQrSaved', 'Imagen QR de pagos actualizada correctamente.');
    })->middleware('permission:gestionar-qr-de-pago')->name('settings.payment-qr');
    Route::view('/numeros-prueba', 'test-numbers')->middleware('permission:gestionar-configuracion')->name('whatsapp.test-numbers');
    Route::post('/configuraciones/preferencias', function () {
        $preferences = request()->validate([
            'test_mode' => ['required', 'boolean'],
            'automatic_responses_enabled' => ['required', 'boolean'],
            'confirm_actions' => ['required', 'boolean'],
        ]);

        foreach ($preferences as $key => $value) {
            DB::table('app_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value ? '1' : '0', 'updated_at' => now()],
            );
            \App\Models\AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'Configuración modificada',
                'category' => 'configuracion',
                'description' => 'Se modificó la preferencia '.$key.'.',
                'metadata' => ['setting' => $key, 'value' => (bool) $value],
                'ip_address' => request()->ip(),
            ]);
        }

        return response()->json(['saved' => true]);
    })->middleware('permission:gestionar-configuracion')->name('settings.preferences');
    Route::post('/configuraciones/sincronizacion', function () { DB::table('app_settings')->updateOrInsert(['key'=>'postal_sync_enabled'], ['value'=>request()->boolean('enabled') ? '1' : '0', 'updated_at'=>now()]); return back()->with('syncSettingSaved', 'Estado de sincronización actualizado.'); })->middleware('permission:gestionar-configuracion')->name('settings.sync');
    Route::post('/configuraciones/sincronizar-ahora', function (\App\Services\PostalApiSyncService $sync) { $data = request()->validate(['scope' => ['required', 'in:nacional,internacional'], 'from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from'], 'force' => ['sometimes', 'boolean']]); try { $result = $sync->sync($data['scope'], 1, $data['from'], $data['to'], $data['force'] ?? false); if ($result['skipped'] ?? false) return back()->with('syncNowMessage', 'Ya hay datos locales para todos los días del rango; no se consultó nuevamente a la API. Activa “Forzar actualización” si necesitas volver a consultar.'); return back()->with('syncNowMessage', 'Sincronización '.($data['scope'] === 'nacional' ? 'nacional' : 'internacional').' completada: '.($result['received'] ?? 0).' paquetes recibidos.'); } catch (\Throwable $e) { report($e); return back()->with('syncNowError', 'No se pudo sincronizar: '.$e->getMessage()); } })->middleware('permission:gestionar-configuracion')->name('settings.sync-now');
    Route::view('/pruebas', 'tests')->middleware('permission:gestionar-configuracion')->name('tests');
    Route::redirect('/campanas-postales', '/campanas/whatsapp')->middleware('permission:gestionar-campanas')->name('postal-campaigns');
    Route::view('/campanas/whatsapp', 'postal-campaign-registry', ['scope' => 'all', 'channel' => 'whatsapp'])->middleware('permission:gestionar-campanas')->name('postal-campaigns.whatsapp');
    Route::view('/campanas/sms', 'postal-campaign-registry', ['scope' => 'all', 'channel' => 'sms'])->middleware('permission:gestionar-campanas')->name('postal-campaigns.sms');
    Route::view('/campanas/correo-electronico', 'postal-campaign-registry', ['scope' => 'all', 'channel' => 'email'])->middleware('permission:gestionar-campanas')->name('postal-campaigns.email');
    Route::view('/correo-electronico/pruebas', 'email-test')->name('email.test');
    Route::view('/correo-electronico/bandeja', 'email-inbox')->name('email.inbox');
    Route::view('/correo-electronico/personalizados', 'email-event-templates')->name('email.event-templates');
    Route::get('/correo-electronico/borradores/{draft}/adjuntos/{index}', [EmailAttachmentController::class, 'showDraftImage'])->whereNumber('draft')->whereNumber('index')->name('email.drafts.attachments.show');
    Route::get('/correo-electronico/{emailMessage}/adjuntos/{index}', [EmailAttachmentController::class, 'show'])->whereNumber('emailMessage')->whereNumber('index')->name('email.attachments.show');
    Route::get('/correo-electronico/{emailMessage}/adjuntos/{index}/descargar', [EmailAttachmentController::class, 'download'])->whereNumber('emailMessage')->whereNumber('index')->name('email.attachments.download');
    Route::view('/promociones', 'promotions')->middleware('permission:gestionar-campanas')->name('promotions');
    Route::redirect('/campanas-postales/nacional/registro', '/campanas-postales')->middleware('permission:gestionar-campanas')->name('postal-campaigns.national.registry');
    Route::redirect('/campanas-postales/internacional/registro', '/campanas-postales')->middleware('permission:gestionar-campanas')->name('postal-campaigns.international.registry');
    Route::redirect('/campanas-postales/nacional', '/campanas-postales')->middleware('permission:gestionar-campanas')->name('postal-campaigns.national');
    Route::redirect('/campanas-postales/internacional', '/campanas-postales')->middleware('permission:gestionar-campanas')->name('postal-campaigns.international');
    Route::view('/mensajes-predeterminados/nacional', 'postal-campaign-templates', ['scope' => 'nacional'])->middleware('permission:gestionar-campanas')->name('postal-campaign-templates.national');
    Route::view('/mensajes-predeterminados/internacional', 'postal-campaign-templates', ['scope' => 'internacional'])->middleware('permission:gestionar-campanas')->name('postal-campaign-templates.international');
    Route::redirect('/mensajes-predeterminados', '/mensajes-predeterminados/nacional')->middleware('permission:gestionar-campanas')->name('postal-campaign-templates');
    Route::get('/meta-plantillas/{templateId}/imagen', [MetaTemplatePreviewController::class, 'show'])
        ->where('templateId', '[A-Za-z0-9_-]+')
        ->middleware('permission:gestionar-plantillas-meta')
        ->name('meta-template-previews.show');
    Route::view('/plantillas-meta', 'meta-message-templates')->middleware('permission:gestionar-plantillas-meta')->name('meta-message-templates');
});
