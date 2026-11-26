<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_loans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_copy_id')
                ->constrained('book_copies')
                ->restrictOnDelete();

            // Exactly one borrower must be selected: student or teacher.
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('students')
                ->restrictOnDelete();

            $table->foreignId('teacher_id')
                ->nullable()
                ->constrained('teachers')
                ->restrictOnDelete();

            // Staff member who issued the book.
            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Staff member who processed the return.
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->date('issued_at');
            $table->date('due_date');
            $table->date('returned_at')->nullable();

            $table->enum('status', [
                'borrowed',
                'returned',
                'overdue',
                'lost',
            ])->default('borrowed');

            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->decimal('fine_paid', 10, 2)->default(0);

            $table->text('issue_notes')->nullable();
            $table->text('return_notes')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['teacher_id', 'status']);
            $table->index(['book_copy_id', 'status']);
            $table->index('due_date');
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_loans');
    }
};
