<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('employee_number', 30)->index();
            $table->string('full_name', 100);
            $table->foreignUuid('department_id')->constrained('departments');
            $table->enum('level', ['STAFF', 'SUPERVISOR', 'MANAGER'])->default('STAFF');
            $table->boolean('self_approve')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('role_id')->constrained('roles');
            $table->primary(['user_id', 'role_id']);
        });

        Schema::create('employee_approvers', function (Blueprint $table): void {
            $table->foreignUuid('employee_id')->constrained('employees');
            $table->foreignUuid('approver_id')->constrained('employees');
            $table->primary(['employee_id', 'approver_id']);
        });

        DB::statement("ALTER TABLE employees ADD CONSTRAINT chk_employees_self_approve
            CHECK (self_approve = 0 OR level = 'SUPERVISOR')");

        DB::statement('ALTER TABLE employee_approvers ADD CONSTRAINT chk_employee_approvers_self
            CHECK (employee_id <> approver_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_approvers');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('employees');
    }
};
