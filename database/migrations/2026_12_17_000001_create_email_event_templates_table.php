<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_event_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('scope', 20);
            $table->string('category', 120);
            $table->string('name', 120);
            $table->string('subject', 255);
            $table->longText('body');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['scope', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_event_templates');
    }
};
