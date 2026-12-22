<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;

Schedule::command('queue:work --queue=whatsapp-incoming,whatsapp-media,default --sleep=1 --max-time=50 --timeout=650 --tries=1')
    ->name('Procesar mensajes y trabajos pendientes')
    ->everyMinute()
    ->withoutOverlapping(12);
Schedule::command('crm:sync-api')
    ->name('Sincronizar información del CRM')
    ->everyFiveMinutes()
    ->withoutOverlapping();
Schedule::command('postal:sync nacional --months=12')
    ->name('Actualizar envíos nacionales')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->when(fn () => (bool) ((int) DB::table('app_settings')->where('key', 'postal_sync_enabled')->value('value')));
Schedule::command('postal:sync internacional --months=12')
    ->name('Actualizar envíos internacionales')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->when(fn () => (bool) ((int) DB::table('app_settings')->where('key', 'postal_sync_enabled')->value('value')));
Schedule::command('cds:sync')
    ->name('Sincronizar datos de CDS')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->when(fn () => (bool) ((int) DB::table('app_settings')->where('key', 'postal_sync_enabled')->value('value')));

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
