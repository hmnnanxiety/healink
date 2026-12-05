<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quality_risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_version_id')->constrained('report_versions');
            $table->string('finding');
            $table->text('cause');
            $table->unsignedTinyInteger('severity');
            $table->unsignedTinyInteger('occurrence');
            $table->unsignedTinyInteger('detection');
            $table->text('action');
            $table->string('owner');
            $table->date('deadline');
            $table->string('status')->default('Terbuka');
            $table->text('evaluation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_risks');
    }
};
