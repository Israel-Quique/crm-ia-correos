<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_payment_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('whatsapp_message_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_payment_verifications');
    }
};
