<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['nutrition_reports', 'maternal_reports'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->json('daily_counts')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['nutrition_reports', 'maternal_reports'] as $table) {
            Schema::table($table, fn (Blueprint $columns) => $columns->dropColumn('daily_counts'));
        }
    }
};
