<?php

namespace App\Console\Commands;

use App\Support\Payroll\Rates;
use App\Support\Payroll\Tax;
use Illuminate\Console\Command;

class PayrollSelfTest extends Command
{
    protected $signature = 'payroll:selftest {--rates= : Test the rate set in force for this month instead (YYYY-MM)}';

    protected $description = 'Check the payroll calculator against worked examples';

    public function handle(): int
    {
        $p = Rates::defaults();

        if ($this->option('rates')) {
            [$y, $m] = array_map('intval', explode('-', $this->option('rates')));
            $set = \App\Models\PayrollRateSet::forMonth($y, $m);

            if (! $set) {
                $this->error('No rates are set for that month.');

                return self::FAILURE;
            }

            $p = $set->params;
            $this->line('Testing the rate set: ' . $set->name . ' (from ' . $set->effective_from->format('d M Y') . ')');
        }

        // gross, extras, then expected: nssf, shif, housing levy, taxable pay, PAYE, net pay
        $cases = [
            ['50,000 (published example)',               ['gross' => 50000],  3000, 1375, 750, 44875, 5845.85, 39029.15],
            ['120,000 (published example)',              ['gross' => 120000], 6480, 3300, 1800, 108420, 24909.35, 83510.65],
            ['150,000 (published example)',              ['gross' => 150000], 6480, 4125, 2250, 137145, 33526.85, 103618.15],
            ['100,000',                                  ['gross' => 100000], 6000, 2750, 1500, 89750, 19308.35, 70441.65],
            ['30,000',                                   ['gross' => 30000],  1800, 825, 450, 26925, 731.25, 26193.75],
            ['20,000 (no PAYE after relief)',            ['gross' => 20000],  1200, 550, 300, 17950, 0, 17950],
            ['10,000 (SHIF minimum applies)',            ['gross' => 10000],  600, 300, 150, 8950, 0, 8950],
            ['500,000',                                  ['gross' => 500000], 6480, 13750, 7500, 472270, 134064.35, 338205.65],
            ['900,000 (top two bands)',                  ['gross' => 900000], 6480, 24750, 13500, 855270, 259227.85, 596042.15],
            ['100,000 + insurance premium 40,000',       ['gross' => 100000, 'insurance' => 40000], 6000, 2750, 1500, 89750, 14308.35, 75441.65],
            ['100,000 + pension 10,000',                 ['gross' => 100000, 'pension' => 10000], 6000, 2750, 1500, 79750, 16308.35, 63441.65],
            ['100,000 + disability exemption',           ['gross' => 100000, 'disability' => true], 6000, 2750, 1500, 89750, 0, 89750],
            ['60,000 + reimbursement 5,000 + other 1,000', ['gross' => 60000, 'reimbursements' => 5000, 'other_deductions' => 1000], 3600, 1650, 900, 53850, 8538.35, 49311.65],
            ['45,500.50 (cents)',                        ['gross' => 45500.50], 2730.03, 1251.26, 682.51, 40836.70, 4634.36, 36202.34],
            ['100,000 + mortgage 40,000 + PRMF 20,000',  ['gross' => 100000, 'mortgage' => 40000, 'prmf' => 20000], 6000, 2750, 1500, 44750, 5808.35, 83941.65],
        ];

        $failed = 0;

        foreach ($cases as [$label, $in, $nssf, $shif, $ahl, $taxable, $paye, $net]) {
            $r = Tax::compute($in, $p);

            $actual = [$r['nssf_employee'], $r['shif'], $r['ahl_employee'], $r['taxable_pay'], $r['paye'], $r['net_before_advance']];
            $expect = [$nssf, $shif, $ahl, $taxable, $paye, $net];
            $ok     = true;

            foreach ($actual as $i => $a) {
                if (abs($a - $expect[$i]) > 0.005) {
                    $ok = false;
                }
            }

            if ($ok) {
                $this->line("<info>PASS</info>  {$label}");
            } else {
                $failed++;
                $this->line("<error>FAIL</error>  {$label}");
                $this->line('       expected ' . implode(', ', $expect));
                $this->line('       got      ' . implode(', ', $actual));
            }
        }

        $this->newLine();
        $failed === 0
            ? $this->info('All ' . count($cases) . ' checks passed.')
            : $this->error("{$failed} of " . count($cases) . ' checks failed. Do not run payroll until this is fixed.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}