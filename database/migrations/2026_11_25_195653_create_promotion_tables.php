<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('promotion_batches')) {
            Schema::create('promotion_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');                    // the year that was closed
                $table->string('status', 10)->default('applied');        // applied | undone
                $table->unsignedInteger('promoted')->default(0);
                $table->unsignedInteger('repeated')->default(0);
                $table->unsignedInteger('graduated')->default(0);
                $table->unsignedInteger('leavers')->default(0);
                $table->unsignedInteger('held')->default(0);
                $table->unsignedInteger('invoices')->default(0);
                $table->decimal('carried', 12, 2)->default(0);           // owed by learners who continue
                $table->decimal('left_owing', 12, 2)->default(0);        // owed by learners who graduate or leave
                $table->json('options')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('undone_at')->nullable();
                $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('undo_note', 255)->nullable();
                $table->timestamps();

                $table->index('year');
            });
        }

        if (! Schema::hasTable('student_promotions')) {
            Schema::create('student_promotions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('batch_id')->constrained('promotion_batches')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->string('action', 10);                            // promote | repeat | graduate | leave

                // Plain columns, not foreign keys: the history must survive a class being renamed or removed
                $table->unsignedBigInteger('from_section_id');
                $table->unsignedBigInteger('from_class_id');
                $table->unsignedBigInteger('to_section_id')->nullable();
                $table->unsignedBigInteger('to_class_id')->nullable();

                $table->string('from_status', 12);
                $table->string('to_status', 12);
                $table->decimal('balance', 12, 2)->default(0);           // owed when the learner was moved
                $table->timestamps();

                // A learner is processed once per year
                $table->unique(['student_id', 'year']);
                $table->index('batch_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('promotion_batches');
    }
};