<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('remedial_groups')) {
            Schema::create('remedial_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
                $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
                $table->foreignId('strand_id')->nullable()->constrained('strands')->nullOnDelete();
                $table->foreignId('sub_strand_id')->nullable()->constrained('sub_strands')->nullOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term')->nullable();
                $table->text('goal')->nullable();
                $table->string('schedule', 200)->nullable();
                $table->date('start_date')->nullable();
                $table->date('review_date')->nullable();
                $table->string('status', 10)->default('planned');   // planned | active | completed | cancelled
                $table->timestamp('completed_at')->nullable();
                $table->text('closing_note')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
                $table->index(['school_class_id', 'subject_id']);
            });
        }

        if (! Schema::hasTable('remedial_members')) {
            Schema::create('remedial_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('remedial_group_id')->constrained('remedial_groups')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('priority', 6)->default('medium');
                $table->string('reason', 500)->nullable();
                $table->string('baseline_level', 3)->nullable();
                $table->string('status', 10)->default('supported');   // supported | improved | same | needs_more | dropped
                $table->string('outcome_level', 3)->nullable();
                $table->string('outcome_note', 300)->nullable();
                $table->timestamps();

                $table->unique(['remedial_group_id', 'student_id']);
                $table->index('student_id');
            });
        }

        if (! Schema::hasTable('remedial_sessions')) {
            Schema::create('remedial_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('remedial_group_id')->constrained('remedial_groups')->cascadeOnDelete();
                $table->date('session_date');
                $table->unsignedSmallInteger('minutes')->default(40);
                $table->text('activity')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['remedial_group_id', 'session_date']);
            });
        }

        if (! Schema::hasTable('remedial_session_student')) {
            Schema::create('remedial_session_student', function (Blueprint $table) {
                $table->id();
                $table->foreignId('remedial_session_id')->constrained('remedial_sessions')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->boolean('present')->default(true);

                $table->unique(['remedial_session_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remedial_session_student');
        Schema::dropIfExists('remedial_sessions');
        Schema::dropIfExists('remedial_members');
        Schema::dropIfExists('remedial_groups');
    }
};