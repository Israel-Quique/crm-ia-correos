<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('email_drafts', function (Blueprint $table): void {
            $table->string('greeting', 120)->nullable();
            $table->string('action_label', 80)->nullable();
            $table->string('action_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('email_drafts', function (Blueprint $table): void {
            $table->dropColumn(['greeting', 'action_label', 'action_url']);
        });
    }
};
