<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_categories')) {
            Schema::create('stock_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->boolean('is_food')->default(false);
                $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            $categories = [
                ['Grains and flour', true, 'Feeding programme'], ['Legumes and pulses', true, 'Feeding programme'],
                ['Vegetables and fruit', true, 'Feeding programme'], ['Cooking supplies (oil, salt, sugar)', true, 'Feeding programme'],
                ['Milk, meat and eggs', true, 'Feeding programme'], ['Fuel for cooking', false, 'Fuel and gas'],
                ['Stationery and printing', false, 'Learning materials and stationery'], ['Cleaning supplies', false, 'Cleaning and sanitation'],
                ['Sports equipment', false, 'Sports and games equipment'], ['Laboratory supplies', false, 'Science and practical supplies'],
                ['Other supplies', false, 'Miscellaneous'],
            ];

            foreach ($categories as $i => [$name, $food, $expense]) {
                DB::table('stock_categories')->insert([
                    'name' => $name, 'is_food' => $food, 'sort_order' => $i + 1, 'active' => true,
                    'expense_category_id' => Schema::hasTable('expense_categories') ? DB::table('expense_categories')->where('name', $expense)->value('id') : null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            Schema::create('stock_items', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->foreignId('stock_category_id')->constrained('stock_categories')->restrictOnDelete();
                $table->string('unit', 20);
                $table->decimal('reorder_level', 14, 3)->default(0);
                $table->boolean('track_expiry')->default(false);
                $table->decimal('qty', 14, 3)->default(0);             // what is on hand, kept in step with the batches
                $table->decimal('last_cost', 12, 4)->default(0);
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $table->string('notes', 255)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            Schema::create('stock_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $table->string('supplier', 150)->nullable();
                $table->date('received_on');
                $table->string('reference', 60)->nullable();            // delivery note or invoice number
                $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $table->decimal('total', 12, 2)->default(0);
                $table->text('notes')->nullable();
                $table->string('status', 8)->default('posted');          // posted | void
                $table->string('void_reason', 300)->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::create('stock_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
                $table->foreignId('receipt_id')->nullable()->constrained('stock_receipts')->nullOnDelete();
                $table->date('received_on');
                $table->date('expiry_date')->nullable();
                $table->decimal('unit_cost', 12, 4)->default(0);
                $table->decimal('qty_in', 14, 3);
                $table->decimal('qty_left', 14, 3);
                $table->string('source', 12)->default('receipt');        // receipt | adjustment
                $table->timestamps();

                $table->index(['stock_item_id', 'qty_left']);
                $table->index('expiry_date');
            });

            Schema::create('meal_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            foreach (['Porridge' => 1, 'Lunch' => 2] as $name => $order) {
                DB::table('meal_types')->insert(['name' => $name, 'sort_order' => $order, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }

            Schema::create('recipes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->foreignId('meal_type_id')->nullable()->constrained('meal_types')->nullOnDelete();
                $table->string('notes', 255)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            Schema::create('recipe_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
                $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
                $table->decimal('qty_per_100', 12, 3);                    // in the item's own unit, per 100 servings
            });

            Schema::create('menu_plan', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('weekday');                  // 1 Monday to 5 Friday
                $table->foreignId('meal_type_id')->constrained('meal_types')->cascadeOnDelete();
                $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['weekday', 'meal_type_id']);
            });

            Schema::create('meal_services', function (Blueprint $table) {
                $table->id();
                $table->date('served_on');
                $table->foreignId('meal_type_id')->constrained('meal_types')->restrictOnDelete();
                $table->foreignId('recipe_id')->nullable()->constrained('recipes')->nullOnDelete();
                $table->unsignedInteger('servings');
                $table->unsignedInteger('enrolled')->nullable();
                $table->decimal('cost', 12, 2)->default(0);
                $table->decimal('cost_per_serving', 10, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->string('status', 8)->default('posted');          // posted | void
                $table->string('void_reason', 300)->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['served_on', 'meal_type_id']);
            });

            Schema::create('stock_takes', function (Blueprint $table) {
                $table->id();
                $table->date('taken_on');
                $table->string('note', 255)->nullable();
                $table->unsignedInteger('items_counted')->default(0);
                $table->unsignedInteger('items_differing')->default(0);
                $table->decimal('variance_value', 14, 2)->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
                $table->string('type', 12);                              // receipt | issue | meal | adjustment | wastage | reversal
                $table->decimal('quantity', 14, 3);                      // plus in, minus out
                $table->decimal('unit_cost', 12, 4)->default(0);
                $table->decimal('value', 14, 2)->default(0);
                $table->date('moved_on');
                $table->foreignId('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
                $table->foreignId('receipt_id')->nullable()->constrained('stock_receipts')->nullOnDelete();
                $table->foreignId('meal_service_id')->nullable()->constrained('meal_services')->nullOnDelete();
                $table->foreignId('stock_take_id')->nullable()->constrained('stock_takes')->nullOnDelete();
                $table->unsignedBigInteger('reverses_id')->nullable();
                $table->string('issued_to', 120)->nullable();
                $table->string('reason', 120)->nullable();
                $table->string('note', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['stock_item_id', 'moved_on']);
                $table->index('type');
            });

            Schema::create('stock_consumptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('movement_id')->constrained('stock_movements')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('stock_batches')->cascadeOnDelete();
                $table->decimal('qty', 14, 3);
                $table->decimal('unit_cost', 12, 4);
            });

            Schema::create('meal_service_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('meal_service_id')->constrained('meal_services')->cascadeOnDelete();
                $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
                $table->decimal('expected_qty', 14, 3)->default(0);
                $table->decimal('used_qty', 14, 3)->default(0);
                $table->decimal('cost', 12, 2)->default(0);
            });

            Schema::create('stock_take_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_take_id')->constrained('stock_takes')->cascadeOnDelete();
                $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
                $table->decimal('system_qty', 14, 3);
                $table->decimal('counted_qty', 14, 3);
                $table->decimal('variance_qty', 14, 3);
                $table->decimal('variance_value', 14, 2)->default(0);
            });

            Schema::create('feeding_enrolments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();
                $table->string('status', 10);                            // paying | free | sponsored
                $table->string('sponsor', 120)->nullable();
                $table->string('diet_note', 200)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'storekeeper', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        foreach (['feeding_enrolments', 'stock_take_lines', 'meal_service_items', 'stock_consumptions', 'stock_movements', 'stock_takes', 'meal_services',
            'menu_plan', 'recipe_items', 'recipes', 'meal_types', 'stock_batches', 'stock_receipts', 'stock_items', 'stock_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};