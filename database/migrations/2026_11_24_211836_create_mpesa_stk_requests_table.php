<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mpesa_stk_requests')) {
            Schema::create('mpesa_stk_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('phone', 15);
                $table->unsignedInteger('amount');
                $table->string('account_ref', 20)->nullable()->index();
                $table->string('merchant_request_id', 60)->nullable();
                $table->string('checkout_request_id', 80)->nullable()->unique();
                $table->string('status', 12)->default('pending'); // pending | confirming | paid | cancelled | failed | timeout
                $table->integer('result_code')->nullable();
                $table->string('result_desc', 255)->nullable();
                $table->string('mpesa_receipt', 30)->nullable();
                $table->foreignId('mpesa_transaction_id')->nullable()->constrained('mpesa_transactions')->nullOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->timestamp('last_queried_at')->nullable();
                $table->timestamp('callback_at')->nullable();
                $table->timestamps();

                $table->index('status');
                $table->index(['student_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_stk_requests');
    }
};