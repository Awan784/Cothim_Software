<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50)->nullable();
            $table->string('unit', 30)->default('kg');
            $table->decimal('quantity', 14, 3)->default(0);
            $table->decimal('alert_quantity', 14, 3)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'name']);
        });

        Schema::create('raw_material_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('transfer_no', 40);
            $table->string('type', 20); // send, receive
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->date('transfer_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'transfer_no']);
            $table->index(['vendor_id', 'transfer_date']);
            $table->index(['type', 'transfer_date']);
        });

        Schema::create('raw_material_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('raw_material_transfer_id')->constrained('raw_material_transfers')->cascadeOnDelete();
            $table->foreignId('raw_material_id')->constrained('raw_materials')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->timestamps();

            $table->index(['raw_material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_material_transfer_lines');
        Schema::dropIfExists('raw_material_transfers');
        Schema::dropIfExists('raw_materials');
    }
};
