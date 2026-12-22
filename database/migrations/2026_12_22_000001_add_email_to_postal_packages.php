<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('postal_packages', function (Blueprint $table): void {
            $table->string('email')->nullable()->index()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('postal_packages', fn (Blueprint $table) => $table->dropColumn('email'));
    }
};
