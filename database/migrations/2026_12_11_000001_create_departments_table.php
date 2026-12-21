<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->uuid('id')->nullable(false);
            $table->string('name', 100)->nullable(false);
            $table->boolean('is_active')->nullable(false)->default('1');
            $table->dateTime('created_at')->nullable(false)->default(DB::raw('CURRENT_TIMESTAMP'));
            $table
                ->dateTime('updated_at')
                ->nullable(false)
                ->default(DB::raw('CURRENT_TIMESTAMP'))
                ->useCurrentOnUpdate();
            $table->softDeletes();
            $table->primary('id');
            $table->index('name', 'idx_departments_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
