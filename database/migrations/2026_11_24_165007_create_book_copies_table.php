<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();

            $table->foreignId('book_id')
                ->constrained('books')
                ->restrictOnDelete();

            $table->string('accession_number', 50)->unique();
            $table->string('barcode', 100)->nullable()->unique();

            $table->enum('condition', [
                'new',
                'good',
                'fair',
                'poor',
                'damaged',
            ])->default('good');

            $table->enum('status', [
                'available',
                'borrowed',
                'lost',
                'damaged',
                'withdrawn',
            ])->default('available');

            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['book_id', 'status']);
            $table->index('condition');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
