<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::create('postal_claims', function (Blueprint $table) { $table->id(); $table->foreignId('postal_package_id')->nullable()->constrained('postal_packages')->nullOnDelete(); $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); $table->string('claim_number')->unique(); $table->string('customer_name'); $table->string('customer_phone')->nullable(); $table->string('customer_email')->nullable(); $table->string('tracking_number')->nullable()->index(); $table->string('category'); $table->string('priority')->default('normal'); $table->string('status')->default('open'); $table->text('description'); $table->text('resolution')->nullable(); $table->timestamp('resolved_at')->nullable(); $table->timestamps(); }); }
    public function down(): void { Schema::dropIfExists('postal_claims'); }
};
