<?php

use App\Enums\AppSettingValueType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("app_settings", function (Blueprint $table): void {
            $table->string("setting_key", 100)->nullable(false);
            $table->string("setting_value", 500)->nullable(false);
            $table
                ->enum("value_type", AppSettingValueType::values())
                ->nullable(false)
                ->default(AppSettingValueType::STRING->value);
            $table->string("description", 255)->nullable()->default(null);
            $table->uuid("updated_by")->nullable()->default(null);
            $table
                ->dateTime("updated_at")
                ->nullable(false)
                ->default(DB::raw("CURRENT_TIMESTAMP"))
                ->useCurrentOnUpdate();
            $table->primary("setting_key");
            $table->index("updated_by", "fk_app_settings_updated_by");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("app_settings");
    }
};
