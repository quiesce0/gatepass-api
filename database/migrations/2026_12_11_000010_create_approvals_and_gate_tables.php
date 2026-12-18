<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_steps', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('permit_id')->constrained('permits');
            $table->unsignedTinyInteger('step_no');
            $table->enum('stage', ['DEPARTMENT', 'HR']);
            $table
                ->enum('status', ['WAITING', 'PENDING', 'APPROVED', 'REJECTED', 'SKIPPED', 'CANCELLED'])
                ->default('WAITING');
            $table->foreignUuid('decided_by')->nullable()->constrained('users');
            $table->dateTime('decided_at')->nullable();
            $table->string('note', 255)->nullable();
            $table->boolean('is_override')->default(false);
            $table->unique(['permit_id', 'step_no']);
        });

        Schema::create('approval_step_approvers', function (Blueprint $table): void {
            $table->foreignUuid('step_id')->constrained('approval_steps')->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained('employees');
            $table->primary(['step_id', 'employee_id']);
            $table->index('employee_id');
        });

        Schema::create('approval_tokens', function (Blueprint $table): void {
            $table->char('token_hash', 64)->primary();
            $table->foreignUuid('step_id')->constrained('approval_steps');
            $table->foreignUuid('user_id')->constrained('users');
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->unique(['step_id', 'user_id']);
        });

        Schema::create('gate_logs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('permit_id')->constrained('permits');
            $table->enum('direction', ['OUT', 'IN']);
            $table->foreignUuid('officer_id')->constrained('users');
            $table->dateTime('logged_at')->useCurrent();
            $table->string('note', 255)->nullable();
            $table->unique(['permit_id', 'direction']);
        });

        Schema::create('permit_counters', function (Blueprint $table): void {
            $table->enum('permit_type', ['EMPLOYEE', 'GOODS']);
            $table->char('period', 6);
            $table->unsignedInteger('last_no');
            $table->primary(['permit_type', 'period']);
        });

        DB::statement("ALTER TABLE approval_steps ADD CONSTRAINT chk_steps_decided
            CHECK (status NOT IN ('APPROVED','REJECTED') OR (decided_by IS NOT NULL AND decided_at IS NOT NULL))");
        DB::statement('ALTER TABLE approval_steps ADD CONSTRAINT chk_steps_override
            CHECK (is_override = 0 OR note IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_counters');
        Schema::dropIfExists('gate_logs');
        Schema::dropIfExists('approval_tokens');
        Schema::dropIfExists('approval_step_approvers');
        Schema::dropIfExists('approval_steps');
    }
};
