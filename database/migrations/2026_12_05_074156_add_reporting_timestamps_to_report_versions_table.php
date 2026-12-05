
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_versions', function (Blueprint $table) {

            $table->timestamp('submitted_at')
                ->nullable();

            $table->timestamp('accepted_at')
                ->nullable();

            $table->timestamp('revision_requested_at')
                ->nullable();

            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

        });
    }

    public function down(): void
    {
        Schema::table('report_versions', function (Blueprint $table) {

            $table->dropConstrainedForeignId('submitted_by');

            $table->dropConstrainedForeignId('reviewed_by');

            $table->dropColumn([
                'submitted_at',
                'accepted_at',
                'revision_requested_at',
            ]);

        });
    }
};
