<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_settings')) {
            \DB::table('app_settings')->updateOrInsert(['key' => 'payment_qr_path'], ['value' => '', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_settings')) {
            \DB::table('app_settings')->where('key', 'payment_qr_path')->delete();
        }
    }
};
