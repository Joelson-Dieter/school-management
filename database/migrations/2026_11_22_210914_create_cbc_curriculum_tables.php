<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Subjects (learning areas): add CBC columns
        if (! Schema::hasTable('subjects')) {
            Schema::create('subjects', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->timestamps();
            });
        }

        Schema::table('subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('subjects', 'level')) {
                $table->string('level', 20)->default('upper_primary');
            }
            if (! Schema::hasColumn('subjects', 'pathway')) {
                $table->string('pathway', 30)->nullable();
            }
            if (! Schema::hasColumn('subjects', 'is_core')) {
                $table->boolean('is_core')->default(true);
            }
            if (! Schema::hasColumn('subjects', 'lessons_per_week')) {
                $table->unsignedTinyInteger('lessons_per_week')->default(3);
            }
            if (! Schema::hasColumn('subjects', 'description')) {
                $table->text('description')->nullable();
            }
        });

        if (! Schema::hasTable('strands')) {
            Schema::create('strands', function (Blueprint $table) {
                $table->id();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->nullable()
                    ->constrained('school_classes')->nullOnDelete();
                $table->string('number', 10)->nullable();
                $table->string('name');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sub_strands')) {
            Schema::create('sub_strands', function (Blueprint $table) {
                $table->id();
                $table->foreignId('strand_id')->constrained()->cascadeOnDelete();
                $table->string('code', 10)->nullable();
                $table->string('name');
                $table->unsignedSmallInteger('suggested_lessons')->default(0);
                $table->text('learning_outcomes')->nullable();
                $table->text('key_inquiry_questions')->nullable();
                $table->text('learning_experiences')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('teacher_assignments')) {
            Schema::create('teacher_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignments');
        Schema::dropIfExists('sub_strands');
        Schema::dropIfExists('strands');

        Schema::table('subjects', function (Blueprint $table) {
            foreach (['level', 'pathway', 'is_core', 'lessons_per_week', 'description'] as $column) {
                if (Schema::hasColumn('subjects', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};