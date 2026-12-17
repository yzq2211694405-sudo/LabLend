<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('building', 100);
            $table->unsignedInteger('capacity');
            $table->time('opening_time');
            $table->time('closing_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['building', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labs');
    }
};
