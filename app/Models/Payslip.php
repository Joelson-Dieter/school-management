<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payslip extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        $money = ['basic_pay', 'taxable_earnings', 'gross_pay', 'reimbursements', 'nssf_tier1', 'nssf_tier2', 'nssf_employee', 'nssf_employer',
            'shif', 'ahl_employee', 'ahl_employer', 'nita', 'pension', 'allowable_deductions', 'taxable_pay', 'chargeable_pay',
            'tax_before_relief', 'personal_relief', 'insurance_relief', 'paye', 'other_deductions', 'advance_recovery', 'net_pay', 'employer_cost'];

        return array_fill_keys($money, 'float');
    }

    public function run(): BelongsTo { return $this->belongsTo(PayrollRun::class, 'payroll_run_id'); }
    public function employee(): BelongsTo { return $this->belongsTo(Employee::class); }
    public function lines(): HasMany { return $this->hasMany(PayslipLine::class); }
}