<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('quality_team')->default(false));
        Schema::create('maternal_reports', function (Blueprint $table) {
            $table->id();
            $table->string('facility');
            $table->string('period', 7);
            $table->unsignedInteger('target');
            $table->unsignedInteger('served');
            $table->string('source');
            $table->foreignId('verified_by')->constrained('users');
            $table->unique(['facility', 'period']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('maternal_reports');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('quality_team'));
    }
};
