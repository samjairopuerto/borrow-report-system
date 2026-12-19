<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('default_loan_days')->default(3);
            $table->boolean('requires_approval')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('tracking', 20)->default('serialized');
            $table->string('asset_tag', 50)->unique();
            $table->string('serial_number', 100)->nullable()->unique();
            $table->string('name')->index();
            $table->string('brand_model')->nullable();
            /** Accessories that travel with the item, e.g. ["Charger", "Bag"]. */
            $table->json('accessories')->nullable();
            $table->text('condition_notes')->nullable();
            /** Units owned. Always 1 for serialized assets. */
            $table->unsignedInteger('quantity_total')->default(1);
            $table->string('status', 20)->default('available')->index();
            $table->string('location')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('items');
        Schema::dropIfExists('categories');
    }
};
