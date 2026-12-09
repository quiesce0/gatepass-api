<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("permissions", function (Blueprint $table): void {
            $table->uuid("id")->nullable(false);
            $table->string("code", 60)->nullable(false);
            $table->string("description", 255)->nullable()->default(null);
            $table->primary("id");
            $table->unique("code", "uq_permissions_code");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("permissions");
    }
};
