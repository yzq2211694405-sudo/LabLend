<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Plan a matric/staff number backfill before migrating existing users.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 100)->change();
            $table->string('matric_staff_no', 20)->unique();
            $table->string('role', 20)->default('member');
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['matric_staff_no']);
            $table->dropColumn(['matric_staff_no', 'role', 'is_active']);
            $table->string('name')->change();
        });
    }
};
