<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('additional_facilities', function (Blueprint $table) {
            $table->string('slug', 100)->primary();
            $table->string('name', 150);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('additional_facilities');
    }
};
