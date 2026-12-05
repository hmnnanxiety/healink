<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('facility_accreditations', function (Blueprint $t) {
            $t->string('facility')->primary();
            $t->string('rating');
            $t->date('valid_from');
            $t->date('valid_until');
            $t->string('source');
            $t->foreignId('verified_by')->constrained('users');
        });
        Schema::create('nutrition_reports', function (Blueprint $t) {
            $t->id();
            $t->string('facility');
            $t->string('period', 7);
            $t->unsignedInteger('measured');
            $t->unsignedInteger('stunted');
            $t->string('source');
            $t->foreignId('verified_by')->constrained('users');
            $t->unique(['facility', 'period']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('nutrition_reports');
        Schema::dropIfExists('facility_accreditations');
    }
};
