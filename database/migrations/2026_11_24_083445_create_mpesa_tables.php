<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mpesa_transactions')) {
            Schema::create('mpesa_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('trans_id', 30)->unique();
                $table->string('trans_type', 30)->nullable();
                $table->dateTime('trans_time');
                $table->decimal('amount', 12, 2);
                $table->string('shortcode', 20)->nullable();
                $table->string('bill_ref', 100)->nullable();
                $table->string('invoice_ref', 50)->nullable();
                $table->string('org_balance', 30)->nullable();
                $table->string('msisdn', 100)->nullable();
                $table->string('first_name', 60)->nullable();
                $table->string('middle_name', 60)->nullable();
                $table->string('last_name', 60)->nullable();
                $table->string('status', 12)->default('unmatched'); // matched | unmatched | ignored
                $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
                $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
                $table->string('match_method', 20)->nullable();
                $table->string('note', 255)->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();

                $table->index('status');
                $table->index('trans_time');
                $table->index('bill_ref');
            });
        }

        if (! Schema::hasTable('mpesa_callback_logs')) {
            Schema::create('mpesa_callback_logs', function (Blueprint $table) {
                $table->id();
                $table->string('type', 15);
                $table->string('ip', 45)->nullable();
                $table->string('outcome', 15);
                $table->string('detail', 255)->nullable();
                $table->string('trans_id', 30)->nullable();
                $table->text('payload')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mpesa_callback_logs');
        Schema::dropIfExists('mpesa_transactions');
    }
};