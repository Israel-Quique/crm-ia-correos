<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postal_campaigns', function (Blueprint $table): void {
            $table->string('email_subject', 255)->nullable()->after('name');
        });

        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->string('body_format', 10)->default('text')->after('message');
            $table->string('email_subject', 255)->nullable()->after('body_format');
        });
    }

    public function down(): void
    {
        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->dropColumn(['body_format', 'email_subject']);
        });

        Schema::table('postal_campaigns', function (Blueprint $table): void {
            $table->dropColumn('email_subject');
        });
    }
};
