<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 100)->index();
            $table->string('description', 255)->nullable();
            $table->char('default_color', 7);
            $table->char('custom_color', 7)->nullable();
            $table->boolean('requires_vehicle')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();
        });

        Schema::create('permits', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('permit_no', 30)->unique();
            $table->enum('permit_type', ['EMPLOYEE', 'GOODS']);
            $table->foreignUuid('requester_id')->constrained('employees');
            $table->foreignUuid('department_id')->constrained('departments');
            $table->foreignUuid('created_by')->constrained('users');
            $table->string('purpose', 500);
            $table->dateTime('planned_out_at');
            $table->dateTime('planned_return_at')->nullable();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'])->default('PENDING');
            $table->char('verify_token', 43)->unique();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes();
            $table->unique(['id', 'permit_type']);
            $table->index(['status', 'planned_out_at']);
            $table->index(['department_id', 'status']);
        });

        Schema::create('employee_permits', function (Blueprint $table): void {
            $table->uuid('permit_id')->primary();
            $table->enum('permit_type', ['EMPLOYEE', 'GOODS'])->default('EMPLOYEE');
            $table->enum('exit_type', ['TEMPORARY', 'GO_HOME']);
            $table->enum('category', ['DUTY', 'PERSONAL']);
            $table->foreign(['permit_id', 'permit_type'])->references(['id', 'permit_type'])->on('permits');
        });

        Schema::create('permit_participants', function (Blueprint $table): void {
            $table->uuid('permit_id');
            $table->foreignUuid('employee_id')->constrained('employees');
            $table->primary(['permit_id', 'employee_id']);
            $table->foreign('permit_id')->references('permit_id')->on('employee_permits');
        });

        Schema::create('goods_permits', function (Blueprint $table): void {
            $table->uuid('permit_id')->primary();
            $table->enum('permit_type', ['EMPLOYEE', 'GOODS'])->default('GOODS');
            $table->foreignUuid('category_id')->constrained('goods_categories');
            $table->enum('ownership_status', ['NONE', 'BORROWED', 'PERSONAL', 'COOPERATIVE'])->default('NONE');
            $table->string('borrow_note', 255)->nullable();
            $table->string('vehicle_plate_no', 20)->nullable();
            $table->string('vehicle_driver', 100)->nullable();
            $table->foreign(['permit_id', 'permit_type'])->references(['id', 'permit_type'])->on('permits');
        });

        Schema::create('goods_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('permit_id');
            $table->string('item_name', 255);
            $table->string('qty', 50);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreign('permit_id')->references('permit_id')->on('goods_permits');
        });

        Schema::create('permit_attachments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('permit_id')->constrained('permits');
            $table->string('path', 255);
            $table->string('original_name', 150);
            $table->string('mime', 50);
            $table->unsignedInteger('size_bytes');
            $table->dateTime('created_at')->useCurrent();
        });

        DB::statement('ALTER TABLE permits ADD CONSTRAINT chk_permits_return
            CHECK (planned_return_at IS NULL OR planned_return_at > planned_out_at)');
        DB::statement("ALTER TABLE employee_permits ADD CONSTRAINT chk_employee_permits_type
            CHECK (permit_type = 'EMPLOYEE')");
        DB::statement("ALTER TABLE goods_permits ADD CONSTRAINT chk_goods_permits_type
            CHECK (permit_type = 'GOODS')");
        DB::statement('ALTER TABLE goods_permits ADD CONSTRAINT chk_goods_permits_vehicle
            CHECK ((vehicle_plate_no IS NULL) = (vehicle_driver IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_attachments');
        Schema::dropIfExists('goods_items');
        Schema::dropIfExists('goods_permits');
        Schema::dropIfExists('permit_participants');
        Schema::dropIfExists('employee_permits');
        Schema::dropIfExists('permits');
        Schema::dropIfExists('goods_categories');
    }
};
