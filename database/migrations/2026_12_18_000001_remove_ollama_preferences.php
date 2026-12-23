<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('whatsapp_conversation_settings')
            ->where('mode', 'ai')
            ->update(['mode' => 'automatic', 'updated_at' => now()]);

        DB::table('app_settings')
            ->where('key', 'ai_enabled')
            ->delete();
    }

    public function down(): void
    {
    }
};
