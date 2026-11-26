<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('teachers')) {
            Schema::create('teachers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('staff_no')->unique();
                $table->timestamps();
            });
        }

        Schema::table('teachers', function (Blueprint $table) {
            if (! Schema::hasColumn('teachers', 'phone')) {
                $table->string('phone')->nullable();
            }
            if (! Schema::hasColumn('teachers', 'hire_date')) {
                $table->date('hire_date')->nullable();
            }
            if (! Schema::hasColumn('teachers', 'gender')) {
                $table->string('gender', 10)->nullable();
            }
            if (! Schema::hasColumn('teachers', 'qualification')) {
                $table->string('qualification')->nullable();
            }
            if (! Schema::hasColumn('teachers', 'address')) {
                $table->text('address')->nullable();
            }
            if (! Schema::hasColumn('teachers', 'status')) {
                $table->string('status', 20)->default('active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            foreach (['gender', 'qualification', 'address', 'status'] as $column) {
                if (Schema::hasColumn('teachers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};