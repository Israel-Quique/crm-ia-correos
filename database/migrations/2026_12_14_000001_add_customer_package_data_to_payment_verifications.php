<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_payment_verifications', function (Blueprint $table): void {
            $table->json('customer_package_data')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_payment_verifications', function (Blueprint $table): void {
            $table->dropColumn('customer_package_data');
        });
    }
};
