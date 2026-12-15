<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postal_claims', function (Blueprint $table): void {
            $table->index('created_at', 'postal_claims_report_created_idx');
        });

        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->index('created_at', 'postal_campaign_messages_report_created_idx');
            $table->index('sent_at', 'postal_campaign_messages_report_sent_idx');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->index('created_at', 'audit_logs_report_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_report_created_idx');
        });

        Schema::table('postal_campaign_messages', function (Blueprint $table): void {
            $table->dropIndex('postal_campaign_messages_report_sent_idx');
            $table->dropIndex('postal_campaign_messages_report_created_idx');
        });

        Schema::table('postal_claims', function (Blueprint $table): void {
            $table->dropIndex('postal_claims_report_created_idx');
        });
    }
};
