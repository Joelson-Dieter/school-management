<?php

namespace App\Support\Payroll;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Support\Finance;

class PayrollExport
{
    public const TYPES = [
        'paye' => 'PAYE schedule', 'nssf' => 'NSSF schedule', 'shif' => 'SHIF schedule', 'housing' => 'Housing Levy schedule',
        'pay'  => 'Payment schedule (bank and M-Pesa)', 'register' => 'Full payroll register',
    ];

    /**
     * @return array{0: string, 1: array, 2: array} filename, header, rows
     */
    public static function schedule(PayrollRun $run, string $type): array
    {
        $slips = $run->payslips()->with('employee')->orderBy('employee_name')->get();
        $f     = fn ($v) => number_format((float) $v, 2, '.', '');
        $e     = fn ($s, $field) => $s->employee?->{$field};
        $base  = 'payroll-' . $type . '-' . $run->year . '-' . str_pad((string) $run->month, 2, '0', STR_PAD_LEFT) . '.csv';

        return match ($type) {
            'paye' => [$base, ['Employee', 'KRA PIN', 'ID number', 'Gross pay', 'Allowable deductions', 'Taxable pay', 'Tax before relief', 'Personal relief', 'Insurance relief', 'PAYE'],
                $slips->map(fn ($s) => [$s->employee_name, $e($s, 'kra_pin'), $e($s, 'national_id'), $f($s->gross_pay), $f($s->allowable_deductions), $f($s->taxable_pay),
                    $f($s->tax_before_relief), $f($s->personal_relief), $f($s->insurance_relief), $f($s->paye)])->all()],
            'nssf' => [$base, ['Employee', 'ID number', 'NSSF number', 'Gross pay', 'Tier I (employee)', 'Tier II (employee)', 'Employee total', 'Employer total', 'Total'],
                $slips->map(fn ($s) => [$s->employee_name, $e($s, 'national_id'), $e($s, 'nssf_no'), $f($s->gross_pay), $f($s->nssf_tier1), $f($s->nssf_tier2),
                    $f($s->nssf_employee), $f($s->nssf_employer), $f($s->nssf_employee + $s->nssf_employer)])->all()],
            'shif' => [$base, ['Employee', 'ID number', 'SHA number', 'Gross pay', 'SHIF'],
                $slips->map(fn ($s) => [$s->employee_name, $e($s, 'national_id'), $e($s, 'sha_no'), $f($s->gross_pay), $f($s->shif)])->all()],
            'housing' => [$base, ['Employee', 'ID number', 'KRA PIN', 'Gross pay', 'Employee levy', 'Employer levy', 'Total'],
                $slips->map(fn ($s) => [$s->employee_name, $e($s, 'national_id'), $e($s, 'kra_pin'), $f($s->gross_pay), $f($s->ahl_employee), $f($s->ahl_employer), $f($s->ahl_employee + $s->ahl_employer)])->all()],
            'pay' => [$base, ['Employee', 'Pay by', 'Bank', 'Account', 'M-Pesa phone', 'Net pay'],
                $slips->map(fn ($s) => [$s->employee_name, Finance::METHODS[$e($s, 'pay_method')] ?? $e($s, 'pay_method'), $e($s, 'bank_name'), $e($s, 'bank_account'), $e($s, 'mpesa_phone'), $f($s->net_pay)])->all()],
            default => [$base, ['Employee', 'Staff no', 'Days', 'Basic', 'Other taxable', 'Gross', 'Reimbursements', 'NSSF', 'SHIF', 'Housing levy', 'Pension', 'PAYE',
                'Other deductions', 'Advance recovery', 'Net pay', 'Employer NSSF', 'Employer levy', 'NITA', 'Employer cost'],
                $slips->map(fn ($s) => [$s->employee_name, $s->staff_no, $s->days_worked . '/' . $s->days_in_month, $f($s->basic_pay), $f($s->taxable_earnings), $f($s->gross_pay),
                    $f($s->reimbursements), $f($s->nssf_employee), $f($s->shif), $f($s->ahl_employee), $f($s->pension), $f($s->paye), $f($s->other_deductions),
                    $f($s->advance_recovery), $f($s->net_pay), $f($s->nssf_employer), $f($s->ahl_employer), $f($s->nita), $f($s->employer_cost)])->all()],
        };
    }

    /**
     * One employee's pay for a calendar year, month by month (approved and paid payrolls).
     */
    public static function annual(Employee $employee, int $year): array
    {
        $rows = $employee->payslips()->with('run')
            ->whereHas('run', fn ($q) => $q->where('year', $year)->whereIn('status', ['approved', 'paid']))
            ->get()->sortBy(fn ($s) => $s->run->month)->values();

        $sum = fn (string $col) => round((float) $rows->sum($col), 2);

        return ['rows' => $rows, 'totals' => [
            'gross' => $sum('gross_pay'), 'allowable' => $sum('allowable_deductions'), 'taxable' => $sum('taxable_pay'), 'before' => $sum('tax_before_relief'),
            'personal' => $sum('personal_relief'), 'insurance' => $sum('insurance_relief'), 'paye' => $sum('paye'), 'nssf' => $sum('nssf_employee'),
            'shif' => $sum('shif'), 'ahl' => $sum('ahl_employee'), 'net' => $sum('net_pay'),
        ]];
    }
}