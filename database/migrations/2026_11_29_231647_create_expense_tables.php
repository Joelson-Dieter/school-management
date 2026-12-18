<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('group', 60);
                $table->string('kind', 10)->default('operating');   // operating | capital
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            $groups = [
                'Teaching and learning' => [
                    ['Learning materials and stationery', 'operating'], ['Textbooks and library books', 'operating'],
                    ['Science and practical supplies', 'operating'], ['ICT and digital learning', 'operating'],
                    ['Sports and games equipment', 'operating'], ['Music, art and drama', 'operating'],
                    ['Examinations and printing', 'operating'],
                ],
                'Staff' => [
                    ['Salaries and wages', 'operating'], ['Allowances and reimbursements', 'operating'],
                    ['Staff training', 'operating'], ['Staff welfare', 'operating'],
                ],
                'Premises' => [
                    ['Repairs and maintenance', 'operating'], ['Cleaning and sanitation', 'operating'], ['Security', 'operating'],
                    ['Furniture and equipment', 'capital'], ['Construction and capital works', 'capital'],
                ],
                'Utilities' => [
                    ['Electricity', 'operating'], ['Water', 'operating'], ['Internet and phone', 'operating'], ['Fuel and gas', 'operating'],
                ],
                'Learner welfare' => [
                    ['Feeding programme', 'operating'], ['Health and first aid', 'operating'],
                    ['Transport', 'operating'], ['Trips and events', 'operating'],
                ],
                'Administration' => [
                    ['Office supplies', 'operating'], ['Communication (SMS and email)', 'operating'],
                    ['Bank and M-Pesa charges', 'operating'], ['Insurance', 'operating'],
                    ['Licences, fees and subscriptions', 'operating'], ['Audit and professional fees', 'operating'],
                ],
                'Other' => [['Miscellaneous', 'operating']],
            ];

            $order = 0;

            foreach ($groups as $group => $items) {
                foreach ($items as [$name, $kind]) {
                    DB::table('expense_categories')->insert([
                        'name' => $name, 'group' => $group, 'kind' => $kind, 'sort_order' => ++$order,
                        'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        if (! Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('contact_person', 100)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('pay_details', 200)->nullable();     // till, paybill or bank details
                $table->text('notes')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('requisitions')) {
            Schema::create('requisitions', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title', 200);
                $table->text('reason')->nullable();
                $table->date('needed_by')->nullable();
                $table->string('status', 10)->default('pending');   // pending | approved | rejected | purchased | cancelled
                $table->decimal('estimated_total', 12, 2)->default(0);
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('lesson_plan_id')->nullable()->constrained('lesson_plans')->nullOnDelete();
                $table->foreignId('remedial_group_id')->nullable()->constrained('remedial_groups')->nullOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 300)->nullable();
                $table->timestamps();

                $table->index('status');
            });

            Schema::create('requisition_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('requisition_id')->constrained('requisitions')->cascadeOnDelete();
                $table->string('description', 200);
                $table->decimal('quantity', 10, 2)->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('amount', 12, 2)->default(0);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->date('expense_date');
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $table->string('payee', 150)->nullable();
                $table->string('description', 255);
                $table->text('notes')->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('status', 10)->default('pending');   // pending | approved | paid | rejected | void
                $table->string('method', 10)->nullable();
                $table->string('reference', 40)->nullable();
                $table->date('paid_on')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->string('review_note', 300)->nullable();
                $table->string('void_reason', 300)->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('fee_item_id')->nullable()->constrained('fee_items')->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
                $table->foreignId('remedial_group_id')->nullable()->constrained('remedial_groups')->nullOnDelete();
                $table->foreignId('lesson_plan_id')->nullable()->constrained('lesson_plans')->nullOnDelete();
                $table->foreignId('requisition_id')->nullable()->constrained('requisitions')->nullOnDelete();
                $table->string('source', 10)->nullable();            // sms: created from the notification log
                $table->string('source_key', 30)->nullable();
                $table->timestamps();

                $table->index('expense_date');
                $table->index('status');
                $table->index(['year', 'term']);
                $table->unique(['source', 'source_key']);
            });

            Schema::create('expense_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
                $table->string('description', 200);
                $table->decimal('quantity', 10, 2)->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('amount', 12, 2)->default(0);
            });

            Schema::create('expense_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
                $table->string('path', 255);
                $table->string('thumb_path', 255)->nullable();
                $table->string('original_name', 200);
                $table->string('mime', 80);
                $table->unsignedInteger('size')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('expense_budgets')) {
            Schema::create('expense_budgets', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term');
                $table->foreignId('expense_category_id')->constrained('expense_categories')->cascadeOnDelete();
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamps();

                $table->unique(['year', 'term', 'expense_category_id']);
            });
        }

        if (! Schema::hasTable('finance_accounts')) {
            Schema::create('finance_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('method', 10)->unique();             // cash | mpesa | bank | other
                $table->string('name', 60);
                $table->decimal('opening_balance', 12, 2)->default(0);
                $table->date('opening_date')->nullable();            // movements from this day on are counted
                $table->timestamps();
            });

            foreach (['cash' => 'Cash box', 'mpesa' => 'M-Pesa', 'bank' => 'Bank account', 'other' => 'Other'] as $method => $name) {
                DB::table('finance_accounts')->insert(['method' => $method, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            }

            Schema::create('account_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('from_method', 10);
                $table->string('to_method', 10);
                $table->decimal('amount', 12, 2);
                $table->date('transfer_date');
                $table->string('reference', 40)->nullable();
                $table->string('note', 200)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('transfer_date');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transfers');
        Schema::dropIfExists('finance_accounts');
        Schema::dropIfExists('expense_budgets');
        Schema::dropIfExists('expense_files');
        Schema::dropIfExists('expense_items');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('requisition_items');
        Schema::dropIfExists('requisitions');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('expense_categories');
    }
};