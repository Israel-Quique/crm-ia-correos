<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_messages', function (Blueprint $table): void {
            $table->id();
            $table->enum('direction', ['sent', 'received']);
            $table->string('sender')->nullable();
            $table->string('recipient')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->string('status')->default('sent');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['direction', 'created_at']);
            $table->index(['sender', 'recipient']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_messages');
    }
};
