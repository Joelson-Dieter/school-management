<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_freezes')) {
            return;
        }

        Schema::create('report_freezes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $t->unsignedTinyInteger('term');
            $t->unsignedSmallInteger('year');
            $t->string('source', 10)->default('publish');          // publish | manual
            $t->timestamp('frozen_at');
            $t->foreignId('frozen_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('data_through');                               // attendance up to this day is frozen
            $t->string('fingerprint', 64);
            $t->unsignedSmallInteger('revision')->default(1);
            $t->unsignedInteger('learners')->default(0);
            $t->boolean('integrity_ok')->default(true);
            $t->timestamp('last_changed_at')->nullable();
            $t->timestamp('last_verified_at')->nullable();
            $t->timestamp('lifted_at')->nullable();
            $t->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('lift_reason', 300)->nullable();
            $t->timestamps();

            $t->unique(['school_class_id', 'term', 'year']);
        });

        Schema::create('report_freeze_students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_freeze_id')->constrained('report_freezes')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            $t->unique(['report_freeze_id', 'student_id']);
            $t->index('student_id');
        });

        Schema::create('report_overrides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_freeze_id')->constrained('report_freezes')->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();   // one learner, or empty for the whole grade
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reason');
            $t->boolean('scope_marks')->default(false);
            $t->boolean('scope_comments')->default(false);
            $t->boolean('scope_attendance')->default(false);
            $t->unsignedTinyInteger('days')->default(3);
            $t->string('status', 10)->default('requested');         // requested | approved | rejected | cancelled | closed | expired
            $t->timestamp('requested_at');
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->string('decision_note', 300)->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('integrity_ok')->nullable();                // was the data intact when the window opened
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('close_note', 500)->nullable();
            $t->unsignedInteger('changes_count')->default(0);
            $t->unsignedInteger('learners_count')->default(0);
            $t->timestamps();

            $t->index('status');
        });

        Schema::create('report_freeze_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_override_id')->constrained('report_overrides')->cascadeOnDelete();
            $t->foreignId('report_freeze_id')->constrained('report_freezes')->cascadeOnDelete();
            $t->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $t->string('kind', 12);                                  // marks | comments | attendance
            $t->string('action', 8);                                 // created | updated | deleted
            $t->string('summary', 300);
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();

            $t->index('report_override_id');
        });
    }

    public function down(): void
    {
        foreach (['report_freeze_changes', 'report_overrides', 'report_freeze_students', 'report_freezes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};