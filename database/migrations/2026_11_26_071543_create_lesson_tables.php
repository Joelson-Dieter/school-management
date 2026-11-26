<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lesson_plans')) {
            Schema::create('lesson_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->foreignId('strand_id')->nullable()->constrained('strands')->nullOnDelete();
                $table->foreignId('sub_strand_id')->nullable()->constrained('sub_strands')->nullOnDelete();
                $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
                $table->string('title', 200);
                $table->date('lesson_date');
                $table->unsignedSmallInteger('duration')->default(40);
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->text('learning_outcomes')->nullable();
                $table->text('key_inquiry_questions')->nullable();
                $table->json('competencies')->nullable();
                $table->json('learning_values')->nullable();
                $table->json('pcis')->nullable();
                $table->text('resources')->nullable();
                $table->text('organisation')->nullable();
                $table->text('introduction')->nullable();
                $table->unsignedSmallInteger('introduction_minutes')->default(5);
                $table->json('development')->nullable();
                $table->text('conclusion')->nullable();
                $table->unsignedSmallInteger('conclusion_minutes')->default(5);
                $table->text('assessment')->nullable();
                $table->text('extended_activities')->nullable();
                $table->string('status', 10)->default('draft'); // draft | submitted | approved | returned
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_comment', 500)->nullable();
                $table->unsignedBigInteger('copied_from_id')->nullable();
                $table->timestamps();

                $table->index(['teacher_id', 'lesson_date']);
                $table->index('status');
            });
        }

        if (! Schema::hasTable('lesson_records')) {
            Schema::create('lesson_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
                $table->foreignId('lesson_plan_id')->nullable()->constrained('lesson_plans')->nullOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->foreignId('strand_id')->nullable()->constrained('strands')->nullOnDelete();
                $table->foreignId('sub_strand_id')->nullable()->constrained('sub_strands')->nullOnDelete();
                $table->foreignId('time_slot_id')->nullable()->constrained('time_slots')->nullOnDelete();
                $table->date('lesson_date');
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->string('status', 14);                       // delivered | partial | not_delivered
                $table->string('reason', 20)->nullable();
                $table->unsignedTinyInteger('coverage')->default(100);
                $table->text('covered')->nullable();
                $table->text('resources_used')->nullable();
                $table->text('went_well')->nullable();
                $table->text('challenges')->nullable();
                $table->text('follow_up')->nullable();
                $table->boolean('follow_up_needed')->default(false);
                $table->unsignedSmallInteger('learners_present')->nullable();
                $table->unsignedSmallInteger('learners_total')->nullable();
                $table->timestamps();

                $table->index(['teacher_id', 'lesson_date']);
                $table->index(['subject_id', 'school_class_id', 'year']);
            });
        }

        if (! Schema::hasTable('evidence_items')) {
            Schema::create('evidence_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->foreignId('strand_id')->nullable()->constrained('strands')->nullOnDelete();
                $table->foreignId('sub_strand_id')->nullable()->constrained('sub_strands')->nullOnDelete();
                $table->foreignId('lesson_record_id')->nullable()->constrained('lesson_records')->nullOnDelete();
                $table->foreignId('assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
                $table->string('type', 15);
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('evidence_date');
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->boolean('shared')->default(false);          // visible to parents and the learner
                $table->timestamps();

                $table->index(['school_class_id', 'evidence_date']);
                $table->index('teacher_id');
            });
        }

        if (! Schema::hasTable('evidence_student')) {
            Schema::create('evidence_student', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evidence_item_id')->constrained('evidence_items')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('level', 3)->nullable();
                $table->string('comment', 500)->nullable();
                $table->timestamps();

                $table->unique(['evidence_item_id', 'student_id']);
                $table->index('student_id');
            });
        }

        if (! Schema::hasTable('evidence_files')) {
            Schema::create('evidence_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('evidence_item_id')->constrained('evidence_items')->cascadeOnDelete();
                $table->string('path', 255);
                $table->string('thumb_path', 255)->nullable();
                $table->string('original_name', 200);
                $table->string('mime', 80);
                $table->unsignedInteger('size')->default(0);
                $table->timestamps();
            });
        }

        // null = not recorded, true = photos allowed, false = photos not allowed
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'media_consent')) {
                $table->boolean('media_consent')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidence_files');
        Schema::dropIfExists('evidence_student');
        Schema::dropIfExists('evidence_items');
        Schema::dropIfExists('lesson_records');
        Schema::dropIfExists('lesson_plans');

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'media_consent')) {
                $table->dropColumn('media_consent');
            }
        });
    }
};