<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_settings', function (Blueprint $table) {
            $table->id();

            // Default borrowing rules for students.
            $table->unsignedInteger('student_max_books')->default(2);
            $table->unsignedInteger('student_loan_days')->default(14);

            // Default borrowing rules for teachers.
            $table->unsignedInteger('teacher_max_books')->default(5);
            $table->unsignedInteger('teacher_loan_days')->default(30);

            // Fine charged per overdue day.
            $table->decimal('fine_per_day', 10, 2)->default(0);

            // Whether overdue fines are enabled.
            $table->boolean('fines_enabled')->default(false);

            // Whether barcode scanning is enabled.
            $table->boolean('barcode_enabled')->default(true);

            // Allow renewal of borrowed books.
            $table->boolean('allow_renewals')->default(true);
            $table->unsignedInteger('max_renewals')->default(1);
            $table->unsignedInteger('renewal_days')->default(7);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_settings');
    }
};
