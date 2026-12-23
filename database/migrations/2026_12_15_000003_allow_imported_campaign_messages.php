<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->foreignId('postal_package_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('postal_campaign_messages')->whereNull('postal_package_id')->exists()) {
            throw new RuntimeException('Imported campaign messages exist; postal_package_id cannot be made required.');
        }

        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->foreignId('postal_package_id')->nullable(false)->change();
        });
    }
};
