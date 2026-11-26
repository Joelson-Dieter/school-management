<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One class teacher per section, and a teacher leads at most one section
        Schema::table('sections', function (Blueprint $table) {
            if (! Schema::hasColumn('sections', 'class_teacher_id')) {
                $table->foreignId('class_teacher_id')->nullable()->unique()
                    ->constrained('teachers')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('time_slots')) {
            Schema::create('time_slots', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50);
                $table->time('start_time');
                $table->time('end_time');
                $table->boolean('is_break')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('timetable_entries')) {
            Schema::create('timetable_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('section_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('day');
                $table->foreignId('time_slot_id')->constrained('time_slots')->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
                $table->string('room', 50)->nullable();
                $table->timestamps();

                // A section has one lesson per period, and a teacher can't be in two places at once
                $table->unique(['section_id', 'day', 'time_slot_id']);
                $table->unique(['teacher_id', 'day', 'time_slot_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('time_slots');

        Schema::table('sections', function (Blueprint $table) {
            if (Schema::hasColumn('sections', 'class_teacher_id')) {
                $table->dropConstrainedForeignId('class_teacher_id');
            }
        });
    }
};