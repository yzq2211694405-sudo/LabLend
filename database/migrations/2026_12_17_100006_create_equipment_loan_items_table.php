<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('equipment_loans')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->dateTime('checked_out_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->string('condition_on_return')->nullable();
            $table->timestamps();
            $table->unique(['loan_id', 'equipment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_loan_items');
    }
};
