<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_payment_verifications', function (Blueprint $table): void {
            $table->string('customer_request_status', 20)->nullable()->after('status');
            $table->string('customer_request_code')->nullable()->index();
            $table->decimal('customer_request_price', 10, 2)->nullable();
            $table->text('customer_request_error')->nullable();
            $table->timestamp('customer_request_attempted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_payment_verifications', function (Blueprint $table): void {
            $table->dropIndex(['customer_request_code']);
            $table->dropColumn([
                'customer_request_status',
                'customer_request_code',
                'customer_request_price',
                'customer_request_error',
                'customer_request_attempted_at',
            ]);
        });
    }
};
