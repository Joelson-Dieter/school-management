<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('recurring_templates')) {
            Schema::create('recurring_templates', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 10);                              // expense | income
                $table->string('name', 150);
                $table->string('description_template', 200)->nullable(); // may use {period} {month} {year} {term}
                $table->string('frequency', 12);
                $table->unsignedTinyInteger('weekday')->nullable();      // 0 Sunday to 6 Saturday
                $table->unsignedTinyInteger('day_of_month')->nullable(); // 31 means the last day
                $table->unsignedSmallInteger('term_offset')->default(0); // days after a term starts
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->date('next_due')->nullable();
                $table->unsignedTinyInteger('lead_days')->default(7);
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('amount_mode', 8)->default('fixed');      // fixed | variable

                $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $table->string('payee', 150)->nullable();

                $table->foreignId('income_source_id')->nullable()->constrained('income_sources')->nullOnDelete();
                $table->foreignId('income_payer_id')->nullable()->constrained('income_payers')->nullOnDelete();
                $table->string('payer_name', 150)->nullable();
                $table->string('facility', 100)->nullable();
                $table->unsignedTinyInteger('hire_days')->default(1);

                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('fee_item_id')->nullable()->constrained('fee_items')->nullOnDelete();

                $table->string('default_method', 10)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamp('last_generated_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['active', 'next_due']);
            });

            Schema::create('recurring_occurrences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recurring_template_id')->constrained('recurring_templates')->cascadeOnDelete();
                $table->date('due_date');
                $table->string('period_label', 60);
                $table->decimal('amount', 12, 2)->default(0);            // the estimate, or what you confirmed
                $table->string('status', 10)->default('pending');         // pending | confirmed | skipped
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->string('skip_reason', 200)->nullable();
                $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $table->foreignId('income_id')->nullable()->constrained('incomes')->nullOnDelete();
                $table->timestamp('notified_at')->nullable();
                $table->timestamps();

                $table->unique(['recurring_template_id', 'due_date']);
                $table->index(['status', 'due_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_occurrences');
        Schema::dropIfExists('recurring_templates');
    }
};