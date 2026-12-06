<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_settings', function (Blueprint $table) {
            $table->decimal('oil_change_labor_price', 14, 2)->nullable();
        });
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->string('preset_key', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_jobs', function (Blueprint $table) {
            $table->dropColumn('preset_key');
        });
        Schema::table('workshop_settings', function (Blueprint $table) {
            $table->dropColumn('oil_change_labor_price');
        });
    }
};
