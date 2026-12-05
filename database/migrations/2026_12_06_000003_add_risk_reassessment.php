<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quality_risks', function (Blueprint $table) {
            $table->string('rca_method')->nullable();
            $table->text('rca_analysis')->nullable();
            $table->unsignedTinyInteger('residual_severity')->nullable();
            $table->unsignedTinyInteger('residual_occurrence')->nullable();
            $table->unsignedTinyInteger('residual_detection')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quality_risks', function (Blueprint $table) {
            $table->dropColumn(['rca_method','rca_analysis','residual_severity','residual_occurrence','residual_detection']);
        });
    }
};
