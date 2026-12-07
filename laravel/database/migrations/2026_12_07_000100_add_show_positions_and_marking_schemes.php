<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('show_positions')->default(true)->after('second_signature_label');
        });

        Schema::create('marking_schemes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('school_id');
            $table->string('name');
            $table->unsignedTinyInteger('ca1_max');
            $table->unsignedTinyInteger('ca2_max');
            $table->unsignedTinyInteger('ca3_max');
            $table->unsignedTinyInteger('exam_max');
            $table->timestamps();
            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('marking_scheme_class', function (Blueprint $table) {
            $table->ulid('marking_scheme_id');
            $table->ulid('class_id');
            $table->primary(['marking_scheme_id', 'class_id']);
            $table->unique('class_id');
            $table->foreign('marking_scheme_id')->references('id')->on('marking_schemes')->cascadeOnDelete();
            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marking_scheme_class');
        Schema::dropIfExists('marking_schemes');
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('show_positions');
        });
    }
};
