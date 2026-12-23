<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('email_drafts', function (Blueprint $table): void {
            $table->string('email_style', 20)->default('branded');
        });
    }

    public function down(): void
    {
        Schema::table('email_drafts', function (Blueprint $table): void {
            $table->dropColumn('email_style');
        });
    }
};
