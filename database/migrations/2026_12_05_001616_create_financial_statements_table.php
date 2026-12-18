<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('financial_statements')) {
            Schema::create('financial_statements', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('version')->default(0);    // 0 is the working draft, 1 and up are approved versions
                $table->string('status', 8)->default('draft');           // draft | final
                $table->text('commentary')->nullable();
                $table->text('notes')->nullable();
                $table->date('as_at')->nullable();
                $table->json('data')->nullable();                        // the figures, frozen when approved
                $table->string('pdf_path', 255)->nullable();
                $table->string('pdf_hash', 64)->nullable();
                $table->unsignedInteger('pdf_bytes')->nullable();
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('requested_at')->nullable();           // asked the headteacher to approve
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('finalised_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('finalised_at')->nullable();
                $table->timestamps();

                $table->unique(['year', 'term', 'version']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_statements');
    }
};