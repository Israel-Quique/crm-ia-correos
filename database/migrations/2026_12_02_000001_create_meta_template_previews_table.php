<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('meta_template_previews', function (Blueprint $table) {
            $table->id();
            $table->string('template_id')->unique();
            $table->string('template_name', 512);
            $table->string('image_path');
            $table->string('mime_type', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_template_previews');
    }
};
