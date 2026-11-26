<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_comments')) {
            Schema::create('report_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->text('class_teacher_comment')->nullable();
                $table->text('head_teacher_comment')->nullable();
                $table->foreignId('class_teacher_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('head_teacher_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['student_id', 'term', 'year']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_comments');
    }
};