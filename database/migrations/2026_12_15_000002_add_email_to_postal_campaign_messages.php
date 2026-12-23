<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->string('email')->nullable()->after('phone')->index();
        });
    }

    public function down(): void
    {
        Schema::table('postal_campaign_messages', fn (Blueprint $table) => $table->dropColumn('email'));
    }
};
