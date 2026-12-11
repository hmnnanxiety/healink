<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('additional_facilities', function (Blueprint $table) {
            $table->string('district')->nullable();
            $table->boolean('active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('additional_facilities', fn (Blueprint $t) => $t->dropColumn(['district', 'active']));
    }
};
