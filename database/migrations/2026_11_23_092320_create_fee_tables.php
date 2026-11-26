<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fee_items')) {
            Schema::create('fee_items', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('fee_structures')) {
            Schema::create('fee_structures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->date('due_date')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['school_class_id', 'term', 'year']);
            });
        }

        if (! Schema::hasTable('fee_structure_items')) {
            Schema::create('fee_structure_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_structure_id')->constrained('fee_structures')->cascadeOnDelete();
                $table->foreignId('fee_item_id')->constrained('fee_items')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->boolean('is_optional')->default(false);
                $table->timestamps();

                $table->unique(['fee_structure_id', 'fee_item_id']);
            });
        }

        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->string('number', 30)->unique();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->nullOnDelete();
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->date('issue_date');
                $table->date('due_date')->nullable();
                $table->decimal('total', 12, 2)->default(0);
                $table->decimal('paid', 12, 2)->default(0);
                $table->string('status', 10)->default('open'); // open | void
                $table->string('notes', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['student_id', 'fee_structure_id']);
                $table->index(['year', 'term']);
                $table->index('status');
            });
        }

        if (! Schema::hasTable('invoice_items')) {
            Schema::create('invoice_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->foreignId('fee_item_id')->nullable()->constrained('fee_items')->nullOnDelete();
                $table->string('description', 150);
                $table->decimal('amount', 12, 2); // negative for discounts
                $table->string('type', 10)->default('fee'); // fee | discount
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_number', 30)->nullable()->unique();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('method', 10);
                $table->string('reference', 50)->nullable()->index();
                $table->string('payer_name', 100)->nullable();
                $table->string('payer_phone', 20)->nullable();
                $table->date('paid_on');
                $table->string('notes', 500)->nullable();
                $table->string('status', 10)->default('valid'); // valid | void
                $table->string('void_reason', 255)->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('fee_structure_items');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_items');
    }
};