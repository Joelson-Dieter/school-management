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
        Schema::table('income_payers', function (Blueprint $table) {
            if (! Schema::hasColumn('income_payers', 'is_donor')) {
                $table->boolean('is_donor')->default(false);
                $table->string('address', 200)->nullable();
                $table->string('town', 80)->nullable();
                $table->string('preferred_contact', 10)->default('email');   // email | sms | phone | none
                $table->boolean('updates_consent')->default(false);
                $table->string('recognition', 10)->default('named');         // named | anonymous
                $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('donor_since')->nullable();
                $table->string('tags', 200)->nullable();
                $table->string('source', 80)->nullable();
            }
        });

        // Everyone who has already given a donation or a grant is a donor
        DB::table('income_payers')->whereIn('id',
            DB::table('incomes')->join('income_sources', 'income_sources.id', '=', 'incomes.income_source_id')
                ->whereIn('income_sources.kind', ['donation', 'grant'])->whereNotNull('incomes.income_payer_id')->select('incomes.income_payer_id')
        )->update(['is_donor' => true]);

        if (! Schema::hasTable('donor_campaigns')) {
            Schema::create('donor_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->text('purpose')->nullable();
                $table->decimal('goal', 12, 2)->default(0);
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->string('status', 10)->default('active');         // planned | active | closed
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::create('pledges', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('income_payer_id')->constrained('income_payers')->restrictOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('donor_campaigns')->nullOnDelete();
                $table->foreignId('income_source_id')->constrained('income_sources')->restrictOnDelete();
                $table->string('title', 200);
                $table->decimal('total', 12, 2);
                $table->unsignedSmallInteger('instalments')->default(1);
                $table->string('frequency', 10)->default('once');        // once | monthly | termly | yearly
                $table->date('first_due');
                $table->string('status', 10)->default('active');         // active | fulfilled | cancelled
                $table->boolean('restricted')->default(false);
                $table->string('purpose', 255)->nullable();
                $table->text('notes')->nullable();
                $table->string('cancel_reason', 300)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::table('incomes', function (Blueprint $table) {
                $table->foreignId('pledge_id')->nullable()->constrained('pledges')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('donor_campaigns')->nullOnDelete();
                $table->unsignedSmallInteger('instalment_no')->nullable();
            });

            Schema::create('donor_communications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('income_payer_id')->constrained('income_payers')->cascadeOnDelete();
                $table->string('type', 12);                               // call | email | sms | meeting | visit | letter | thanks | report | other
                $table->date('occurred_on');
                $table->text('summary');
                $table->date('follow_up_on')->nullable();
                $table->boolean('follow_up_done')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['follow_up_done', 'follow_up_on']);
            });

            Schema::create('sponsorship_programmes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->foreignId('income_payer_id')->constrained('income_payers')->restrictOnDelete();   // the sponsor
                $table->text('description')->nullable();
                $table->string('covers', 120)->nullable();                // fees,feeding,uniform,transport,other
                $table->decimal('amount_per_learner', 12, 2)->default(0); // a term
                $table->unsignedSmallInteger('max_learners')->nullable();
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->string('status', 10)->default('active');          // active | closed
                $table->string('reporting', 10)->default('termly');       // none | termly | yearly
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            Schema::create('sponsorships', function (Blueprint $table) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('programme_id')->constrained('sponsorship_programmes')->restrictOnDelete();
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->decimal('amount_per_term', 12, 2)->default(0);
                $table->decimal('fee_percent', 5, 2)->nullable();          // instead of a fixed amount: a share of the term's invoice
                $table->string('covers', 120)->nullable();
                $table->unsignedSmallInteger('from_year');
                $table->unsignedTinyInteger('from_term');
                $table->unsignedSmallInteger('to_year')->nullable();
                $table->unsignedTinyInteger('to_term')->nullable();
                $table->string('status', 10)->default('proposed');        // proposed | active | suspended | ended | declined
                $table->text('selection_note')->nullable();               // encrypted
                $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->date('ended_on')->nullable();
                $table->string('end_reason', 200)->nullable();
                $table->boolean('consent_given')->default(false);
                $table->date('consent_on')->nullable();
                $table->string('consent_by', 120)->nullable();
                $table->boolean('share_progress')->default(false);
                $table->string('identity', 12)->default('code');          // code | initials | first_name
                $table->timestamps();

                $table->index('status');
            });

            Schema::create('sponsorship_terms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sponsorship_id')->constrained('sponsorships')->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term');
                $table->decimal('due', 12, 2);
                $table->decimal('applied', 12, 2)->default(0);
                $table->string('status', 10)->default('due');             // due | partial | paid | waived
                $table->date('applied_on')->nullable();
                $table->string('note', 200)->nullable();
                $table->timestamps();

                $table->unique(['sponsorship_id', 'year', 'term']);
            });

            Schema::create('sponsorship_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sponsorship_term_id')->constrained('sponsorship_terms')->cascadeOnDelete();
                $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamps();
            });

            Schema::create('sponsorship_updates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sponsorship_id')->constrained('sponsorships')->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('term');
                $table->text('note');
                $table->foreignId('written_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['sponsorship_id', 'year', 'term']);
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'fundraiser', 'guard_name' => 'web']);
    }

    public function down(): void
    {
        foreach (['sponsorship_updates', 'sponsorship_payments', 'sponsorship_terms', 'sponsorships', 'sponsorship_programmes', 'donor_communications'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('incomes', function (Blueprint $table) {
            foreach (['pledge_id', 'campaign_id'] as $column) {
                if (Schema::hasColumn('incomes', $column)) {
                    $table->dropConstrainedForeignId($column);
                }
            }

            if (Schema::hasColumn('incomes', 'instalment_no')) {
                $table->dropColumn('instalment_no');
            }
        });

        Schema::dropIfExists('pledges');
        Schema::dropIfExists('donor_campaigns');
    }
};