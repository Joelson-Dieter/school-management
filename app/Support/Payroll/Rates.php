<?php

namespace App\Support\Payroll;

class Rates
{
    /** The rates shipped with this module (Kenya, from February 2026) */
    public static function defaults(): array
    {
        return [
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
        ];
    }

    /**
     * Build a rate set from the form. Percentages are typed as percentages and stored as fractions.
     */
    public static function fromForm(array $d): array
    {
        $pct = fn ($v) => round((float) $v / 100, 6);

        $bands = [];

        foreach (array_values($d['bands']) as $b) {
            $bands[] = [($b['width'] === null || $b['width'] === '') ? null : (float) $b['width'], $pct($b['rate'])];
        }

        return [
            'paye' => ['bands' => $bands, 'personal_relief' => (float) $d['personal_relief'], 'insurance_rate' => $pct($d['insurance_rate']), 'insurance_cap' => (float) $d['insurance_cap']],
            'nssf' => ['rate' => $pct($d['nssf_rate']), 'lel' => (float) $d['nssf_lel'], 'uel' => (float) $d['nssf_uel']],
            'shif' => ['rate' => $pct($d['shif_rate']), 'minimum' => (float) $d['shif_min']],
            'ahl'  => ['employee_rate' => $pct($d['ahl_employee']), 'employer_rate' => $pct($d['ahl_employer'])],
            'nita' => ['amount' => (float) $d['nita']],
            'allowances' => [
                'retirement_cap' => (float) $d['retirement_cap'], 'retirement_pct' => $pct($d['retirement_pct']),
                'mortgage_cap' => (float) $d['mortgage_cap'], 'prmf_cap' => (float) $d['prmf_cap'], 'disability_exempt' => (float) $d['disability_exempt'],
            ],
            'due_days' => array_map('intval', $d['due']),
        ];
    }
}