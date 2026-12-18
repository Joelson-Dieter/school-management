<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_publications')) {
            Schema::create('report_publications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->string('status', 10)->default('published');   // published | withdrawn
                $table->unsignedInteger('learners')->default(0);
                $table->timestamp('published_at')->nullable();
                $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('notified_at')->nullable();
                $table->unsignedInteger('notified_sms')->default(0);
                $table->unsignedInteger('notified_email')->default(0);
                $table->timestamp('withdrawn_at')->nullable();
                $table->foreignId('withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['school_class_id', 'term', 'year']);
                $table->index('status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_publications');
    }
};