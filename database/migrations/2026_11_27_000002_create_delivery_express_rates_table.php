<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('delivery_express_rates', function (Blueprint $table) {
        $table->id(); $table->string('rate_key', 64)->unique();
        $table->string('origin')->nullable()->index(); $table->string('destination')->nullable()->index();
        $table->string('service_mode')->nullable()->index(); $table->decimal('min_weight_kg', 8, 3)->nullable();
        $table->decimal('max_weight_kg', 8, 3)->nullable(); $table->decimal('base_price', 12, 2)->nullable();
        $table->string('currency', 10)->default('BOB'); $table->json('payload'); $table->timestamp('synced_at')->index(); $table->timestamps();
    }); }
    public function down(): void { Schema::dropIfExists('delivery_express_rates'); }
};
