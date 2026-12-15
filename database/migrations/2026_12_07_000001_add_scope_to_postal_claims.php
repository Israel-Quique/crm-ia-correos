<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('postal_claims', function (Blueprint $table): void {
            $table->string('scope')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('postal_claims', function (Blueprint $table): void {
            $table->dropColumn('scope');
        });
    }
};
