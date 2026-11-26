<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_category_id')
                ->nullable()
                ->constrained('book_categories')
                ->restrictOnDelete();

            $table->string('title');
            $table->string('isbn', 30)->nullable()->unique();
            $table->string('author');
            $table->string('publisher')->nullable();
            $table->string('edition', 50)->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();

            $table->string('language', 50)->default('English');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('title');
            $table->index('author');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
