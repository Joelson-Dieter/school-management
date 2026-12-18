<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payroll_rate_sets')) {
            Schema::create('payroll_rate_sets', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->date('effective_from')->unique();
                $table->json('params');
                $table->string('source_note', 300)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            // Statutory rates in force from February 2026 (NSSF Year 4). Bands are [width, rate]; the last has no width.
            DB::table('payroll_rate_sets')->insert([
                'name'           => 'Kenya statutory rates (NSSF Year 4)',
                'effective_from' => '2026-02-01',
                'source_note'    => 'PAYE bands and personal relief unchanged by the Finance Act 2026; NSSF Year 4 from 1 Feb 2026; SHIF 2.75%; Housing Levy 1.5%. Confirm against KRA, NSSF and SHA.',
                'params'         => json_encode([
                    'paye' => [
                        'bands' => [[24000, 0.10], [8333, 0.25], [467667, 0.30], [300000, 0.325], [null, 0.35]],
                        'personal_relief' => 2400, 'insurance_rate' => 0.15, 'insurance_cap' => 5000,
                    ],
                    'nssf' => ['rate' => 0.06, 'lel' => 9000, 'uel' => 108000],
                    'shif' => ['rate' => 0.0275, 'minimum' => 300],
                    'ahl'  => ['employee_rate' => 0.015, 'employer_rate' => 0.015],
                    'nita' => ['amount' => 50],
                    'allowances' => ['retirement_cap' => 30000, 'retirement_pct' => 0.30, 'mortgage_cap' => 30000, 'prmf_cap' => 15000, 'disability_exempt' => 150000],
                    'due_days' => ['paye' => 9, 'nssf' => 9, 'shif' => 9, 'ahl' => 9, 'nita' => 9],
                ]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('pay_items')) {
            Schema::create('pay_items', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('type', 10);                       // earning | deduction
                $table->boolean('taxable')->default(true);        // an earning that is not taxable is a reimbursement
                $table->string('remit_to', 100)->nullable();      // a deduction passed on to someone (a Sacco)
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });

            $items = [
                ['House allowance', 'earning', true, null], ['Transport allowance', 'earning', true, null],
                ['Responsibility allowance', 'earning', true, null], ['Overtime pay', 'earning', true, null],
                ['Bonus', 'earning', true, null], ['Expense reimbursement', 'earning', false, null],
                ['Sacco contribution', 'deduction', false, 'Sacco'], ['Other deduction', 'deduction', false, null],
            ];

            foreach ($items as $i => [$name, $type, $taxable, $remit]) {
                DB::table('pay_items')->insert(['name' => $name, 'type' => $type, 'taxable' => $taxable, 'remit_to' => $remit,
                    'sort_order' => $i + 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->string('staff_no', 30)->nullable()->unique();
                $table->string('name', 150);
                $table->text('national_id')->nullable();          // encrypted
                $table->text('kra_pin')->nullable();              // encrypted
                $table->text('nssf_no')->nullable();              // encrypted
                $table->text('sha_no')->nullable();               // encrypted
                $table->string('job_title', 100)->nullable();
                $table->string('department', 100)->nullable();
                $table->string('employment_type', 12)->default('permanent');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 10)->default('active');
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->string('pay_method', 10)->default('bank');
                $table->string('bank_name', 80)->nullable();
                $table->text('bank_account')->nullable();         // encrypted
                $table->string('mpesa_phone', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('phone', 30)->nullable();
                $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('disability_exempt')->default(false);
                $table->decimal('pension', 12, 2)->default(0);            // employee contribution a month
                $table->decimal('insurance_premium', 12, 2)->default(0);  // premium paid a month, for insurance relief
                $table->decimal('mortgage_interest', 12, 2)->default(0);
                $table->decimal('prmf', 12, 2)->default(0);               // post-retirement medical fund
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index('status');
            });

            Schema::create('employee_pay_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('pay_item_id')->constrained('pay_items')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamps();

                $table->unique(['employee_id', 'pay_item_id']);
            });

            Schema::create('employee_advances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->decimal('installment', 12, 2);
                $table->decimal('balance', 12, 2);
                $table->date('issued_on');
                $table->string('reason', 200)->nullable();
                $table->string('status', 10)->default('active');   // active | cleared | cancelled
                $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('status', 10)->default('draft');    // draft | submitted | approved | paid
                $table->foreignId('rate_set_id')->constrained('payroll_rate_sets')->restrictOnDelete();
                $table->unsignedInteger('employees')->default(0);
                foreach (['gross', 'reimbursements', 'paye', 'nssf_employee', 'nssf_employer', 'shif', 'ahl_employee', 'ahl_employer', 'nita',
                    'pension', 'other_deductions', 'advance_recovery', 'net_pay', 'employer_cost'] as $column) {
                    $table->decimal($column, 14, 2)->default(0);
                }
                $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->string('review_note', 300)->nullable();
                $table->date('paid_on')->nullable();
                $table->string('pay_method', 10)->nullable();
                $table->string('pay_reference', 40)->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['year', 'month']);
            });

            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
                $table->string('employee_name', 150);
                $table->string('staff_no', 30)->nullable();
                $table->string('job_title', 100)->nullable();
                $table->unsignedTinyInteger('days_in_month')->default(30);
                $table->unsignedTinyInteger('days_worked')->default(30);
                $table->unsignedTinyInteger('days_override')->nullable();
                foreach (['basic_pay', 'taxable_earnings', 'gross_pay', 'reimbursements', 'nssf_tier1', 'nssf_tier2', 'nssf_employee', 'nssf_employer',
                    'shif', 'ahl_employee', 'ahl_employer', 'nita', 'pension', 'allowable_deductions', 'taxable_pay', 'chargeable_pay',
                    'tax_before_relief', 'personal_relief', 'insurance_relief', 'paye', 'other_deductions', 'advance_recovery', 'net_pay', 'employer_cost'] as $column) {
                    $table->decimal($column, 12, 2)->default(0);
                }
                $table->timestamps();

                $table->unique(['payroll_run_id', 'employee_id']);
            });

            Schema::create('payslip_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payslip_id')->constrained('payslips')->cascadeOnDelete();
                $table->string('kind', 10);                         // earning | deduction
                $table->string('label', 150);
                $table->decimal('amount', 12, 2);
                $table->boolean('taxable')->default(true);
                $table->string('source', 12);                       // recurring | adjustment | advance | system
                $table->foreignId('pay_item_id')->nullable()->constrained('pay_items')->nullOnDelete();
                $table->string('remit_to', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payslip_lines');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('employee_advances');
        Schema::dropIfExists('employee_pay_items');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('pay_items');
        Schema::dropIfExists('payroll_rate_sets');
    }
};