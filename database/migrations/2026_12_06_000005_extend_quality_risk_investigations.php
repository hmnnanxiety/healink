<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('quality_risks', function (Blueprint $t) {
            $t->string('process')->nullable();
            $t->text('impact')->nullable();
            $t->text('controls')->nullable();
            $t->text('evidence')->nullable();
            $t->text('chronology')->nullable();
            $t->text('contributors')->nullable();
            $t->date('completed_on')->nullable();
            $t->string('score_basis')->nullable();
            foreach (['severity','occurrence','detection'] as $field) $t->unsignedTinyInteger($field)->nullable()->change();
        });
        Schema::create('quality_risk_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('risk_id')->constrained('quality_risks');
            $t->foreignId('user_id')->constrained('users');
            $t->json('changes');
            $t->timestamp('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('quality_risk_events');
        Schema::table('quality_risks', fn(Blueprint $t) => $t->dropColumn(['process','impact','controls','evidence','chronology','contributors','completed_on','score_basis']));
    }
};
