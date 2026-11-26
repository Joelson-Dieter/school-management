<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessments')) {
            Schema::create('assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('strand_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('sub_strand_id')->nullable()
                    ->constrained('sub_strands')->nullOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('type', 20)->default('formative');
                $table->string('method', 30)->nullable();
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->date('assessed_on');
                $table->unsignedSmallInteger('max_score')->default(100);
                $table->unsignedTinyInteger('scale')->default(4);
                $table->timestamps();

                $table->index(['school_class_id', 'term', 'year']);
            });
        }

        if (! Schema::hasTable('assessment_results')) {
            Schema::create('assessment_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->decimal('score', 6, 2)->nullable();
                $table->string('level', 3)->nullable();
                $table->string('remarks', 500)->nullable();
                $table->timestamps();

                $table->unique(['assessment_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessments');
    }
};