<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('income_sources')) {
            Schema::create('income_sources', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('group', 60);
                $table->string('kind', 12);          // capitation | grant | donation | hire | sales | other
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            $groups = [
                'Government'              => [['Government capitation', 'capitation'], ['Bursaries and CDF support', 'grant']],
                'Grants and donations'    => [['Grant from a partner or NGO', 'grant'], ['Donation', 'donation'], ['Fundraising event', 'donation']],
                'Facilities and services' => [['Hire of facilities', 'hire']],
                'Projects and sales'      => [['School farm or project sales', 'sales'], ['Canteen or uniform shop', 'sales']],
                'Other'                   => [['Interest earned', 'other'], ['Miscellaneous income', 'other']],
            ];

            $order = 0;

            foreach ($groups as $group => $items) {
                foreach ($items as [$name, $kind]) {
                    DB::table('income_sources')->insert([
                        'name' => $name, 'group' => $group, 'kind' => $kind, 'sort_order' => ++$order,
                        'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        if (! Schema::hasTable('income_payers')) {
            Schema::create('income_payers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('type', 14)->default('organisation');   // government | organisation | company | church | individual | other
                $table->string('contact_person', 100)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('incomes')) {
            Schema::create('incomes', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('income_source_id')->constrained('income_sources')->restrictOnDelete();
                $table->foreignId('income_payer_id')->nullable()->constrained('income_payers')->nullOnDelete();
                $table->string('payer_name', 150)->nullable();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('income_date');                       // agreed, pledged, booked or received
                $table->date('due_date')->nullable();              // when it is expected
                $table->unsignedTinyInteger('term');
                $table->unsignedSmallInteger('year');
                $table->decimal('amount', 12, 2);
                $table->boolean('in_kind')->default(false);
                $table->string('status', 10)->default('expected'); // expected | partial | received | cancelled
                $table->boolean('restricted')->default(false);
                $table->string('purpose', 255)->nullable();
                $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
                $table->foreignId('remedial_group_id')->nullable()->constrained('remedial_groups')->nullOnDelete();
                $table->string('facility', 100)->nullable();
                $table->date('hire_from')->nullable();
                $table->date('hire_to')->nullable();
                $table->text('notes')->nullable();
                $table->string('cancel_reason', 300)->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
                $table->index('income_date');
                $table->index('due_date');
                $table->index(['year', 'term']);
            });

            Schema::create('income_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('income_id')->constrained('incomes')->cascadeOnDelete();
                $table->string('number', 20)->nullable()->unique();
                $table->decimal('amount', 12, 2);
                $table->date('received_on');
                $table->string('method', 10);
                $table->string('reference', 40)->nullable();
                $table->string('note', 200)->nullable();
                $table->string('status', 10)->default('valid');     // valid | void
                $table->string('void_reason', 300)->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('mpesa_transaction_id')->nullable()->constrained('mpesa_transactions')->nullOnDelete();
                $table->timestamps();

                $table->index('received_on');
            });

            Schema::create('income_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('income_id')->constrained('incomes')->cascadeOnDelete();
                $table->string('path', 255);
                $table->string('thumb_path', 255)->nullable();
                $table->string('original_name', 200);
                $table->string('mime', 80);
                $table->unsignedInteger('size')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('capitation_rates')) {
            Schema::create('capitation_rates', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term');
                $table->decimal('rate', 12, 2);                    // per learner, for the term
                $table->unsignedInteger('learners')->nullable();   // empty: count the active learners
                $table->string('note', 200)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['year', 'term']);
            });
        }

        // Spending paid from a restricted fund
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'income_id')) {
                $table->foreignId('income_id')->nullable()->constrained('incomes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'income_id')) {
                $table->dropConstrainedForeignId('income_id');
            }
        });

        Schema::dropIfExists('capitation_rates');
        Schema::dropIfExists('income_files');
        Schema::dropIfExists('income_receipts');
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('income_payers');
        Schema::dropIfExists('income_sources');
    }
};