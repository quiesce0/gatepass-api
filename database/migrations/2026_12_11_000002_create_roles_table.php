<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("roles", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table->string("code", 30)->nullable(false);
            $table->string("name", 100)->nullable(false);
            $table->string("description", 255)->nullable()->default(null);
            $table->dateTime("created_at")->nullable(false)->default(DB::raw("CURRENT_TIMESTAMP"));
            $table->primary("id");
            $table->unique("code", "uq_roles_code");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("roles");
    }
};
