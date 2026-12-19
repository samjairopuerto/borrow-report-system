<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('borrower')->index();
            $table->string('department')->nullable();
            /** Student or employee number, checked against the physical ID at handover. */
            $table->string('id_number', 50)->nullable()->unique();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('is_trusted')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_number']);
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);
            $table->dropColumn(['role', 'department', 'id_number', 'status', 'is_trusted']);
        });
    }
};
