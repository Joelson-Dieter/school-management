<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
     // students
Schema::create('students', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('section_id')->constrained();
    $table->string('admission_no')->unique();
    $table->string('first_name');
    $table->string('last_name');
    $table->date('date_of_birth');
    $table->enum('gender', ['male', 'female']);
    $table->string('guardian_name');
    $table->string('guardian_phone');
    $table->text('address')->nullable();
    $table->enum('status', ['active', 'graduated', 'transferred', 'suspended'])->default('active');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
