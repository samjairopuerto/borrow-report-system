<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrow_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->boolean('auto_approved')->default(false);
            $table->timestamp('requested_at');
            $table->date('pickup_date');
            $table->date('due_date');
            $table->text('purpose');
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['borrower_id', 'status']);
            $table->index(['status', 'due_date']);
            $table->index(['status', 'pickup_date']);
        });

        Schema::create('borrow_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);

            $table->timestamp('checked_out_at')->nullable();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('checkout_condition')->nullable();
            $table->json('checkout_checklist')->nullable();

            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('return_condition')->nullable();
            $table->json('return_checklist')->nullable();

            /** Set when a line will never be handed over (cancelled, rejected, expired, released). */
            $table->timestamp('released_at')->nullable();

            $table->boolean('is_overdue')->default(false);
            $table->boolean('is_damaged')->default(false);
            $table->boolean('has_missing_accessories')->default(false);
            $table->unsignedInteger('quantity_written_off')->default(0);

            /**
             * Database-level guard against double check-out: holds item_id while a
             * serialized asset is physically out, NULL otherwise. Unique works the
             * same on SQLite, MySQL/MariaDB and PostgreSQL (NULLs never collide).
             */
            $table->unsignedBigInteger('active_asset_id')->nullable()->unique();
            $table->timestamps();

            $table->unique(['borrow_request_id', 'item_id']);
            $table->index(['item_id', 'returned_at', 'released_at']);
            $table->index(['checked_out_at', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_items');
        Schema::dropIfExists('borrow_requests');
    }
};
