<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function(Blueprint $t){ $t->string('role')->default('petugas'); $t->string('facility')->nullable(); });
        Schema::create('reports', function(Blueprint $t){ $t->id(); $t->string('facility'); $t->string('period',7); $t->unique(['facility','period']); });
        Schema::create('report_versions', function(Blueprint $t){ $t->id(); $t->foreignId('report_id')->constrained(); $t->string('checksum',64); $t->string('status'); $t->unsignedInteger('visits')->nullable(); $t->text('note')->nullable(); $t->timestamps(); $t->unique(['report_id','checksum']); });
    }
    public function down(): void { Schema::dropIfExists('report_versions'); Schema::dropIfExists('reports'); Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['facility','role'])); }
};
