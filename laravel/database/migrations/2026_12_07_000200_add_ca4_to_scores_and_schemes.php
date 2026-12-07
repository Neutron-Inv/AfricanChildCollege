<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marking_schemes', function (Blueprint $table) {
            $table->unsignedTinyInteger('ca4_max')->default(0)->after('ca3_max');
        });

        Schema::table('subject_scores', function (Blueprint $table) {
            $table->decimal('ca4', 6, 2)->default(0)->after('ca3');
        });

        // Existing rows keep ca4 at 0, so the stored total does not change.
        Schema::table('subject_scores', function (Blueprint $table) {
            $table->dropColumn('total');
        });

        DB::statement('ALTER TABLE subject_scores ADD COLUMN total DECIMAL(6,2) GENERATED ALWAYS AS (ca1 + ca2 + ca3 + ca4 + exam_score) STORED');
    }

    public function down(): void
    {
        Schema::table('subject_scores', function (Blueprint $table) {
            $table->dropColumn('total');
        });

        DB::statement('ALTER TABLE subject_scores ADD COLUMN total DECIMAL(6,2) GENERATED ALWAYS AS (ca1 + ca2 + ca3 + exam_score) STORED');

        Schema::table('subject_scores', function (Blueprint $table) {
            $table->dropColumn('ca4');
        });

        Schema::table('marking_schemes', function (Blueprint $table) {
            $table->dropColumn('ca4_max');
        });
    }
};
