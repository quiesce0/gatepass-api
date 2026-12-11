<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("role_permissions", function (Blueprint $table): void {
            $table->uuid("role_id")->nullable(false);
            $table->uuid("permission_id")->nullable(false);
            $table->primary(["role_id", "permission_id"]);
            $table->index("permission_id", "fk_role_permissions_permission");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("role_permissions");
    }
};
