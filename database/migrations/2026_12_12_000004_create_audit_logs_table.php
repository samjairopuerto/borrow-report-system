<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            /** The actor. NULL means the system (scheduled jobs). */
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action', 60)->index();
            $table->string('target_type', 40);
            $table->unsignedBigInteger('target_id')->nullable();
            /** {"before": {...}, "after": {...}, "notes": "..."} */
            $table->json('metadata_json')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['target_type', 'target_id']);
        });

        // Append-only is enforced by the database, not just by the application.
        foreach (['UPDATE', 'DELETE'] as $op) {
            $name = 'audit_logs_no_'.strtolower($op);

            match (DB::getDriverName()) {
                'sqlite' => DB::unprepared("CREATE TRIGGER {$name} BEFORE {$op} ON audit_logs BEGIN SELECT RAISE(ABORT, 'audit_logs is append-only'); END"),
                'mysql', 'mariadb' => DB::unprepared("CREATE TRIGGER {$name} BEFORE {$op} ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only'"),
                'pgsql' => DB::unprepared("CREATE OR REPLACE FUNCTION audit_logs_block() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'audit_logs is append-only'; END \$\$ LANGUAGE plpgsql; CREATE TRIGGER {$name} BEFORE {$op} ON audit_logs FOR EACH ROW EXECUTE FUNCTION audit_logs_block()"),
                default => null,
            };
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
