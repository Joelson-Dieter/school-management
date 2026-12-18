<?php

namespace App\Support\Payroll;

/**
 * Kenyan statutory payroll calculation for one employee for one month.
 * Pure arithmetic: every rate comes from the rate set, nothing is hard-coded here.
 */
class Tax
{
    /**
     * @param array $in  gross, reimbursements, pension, other_deductions, mortgage, prmf, insurance, disability
     * @param array $p   a rate set's params
     */
    public static function compute(array $in, array $p): array
    {
        $gross   = self::r($in['gross'] ?? 0);
        $reimb   = self::r($in['reimbursements'] ?? 0);
        $pension = self::r($in['pension'] ?? 0);
        $other   = self::r($in['other_deductions'] ?? 0);

        // NSSF: Tier I on pay up to the lower limit, Tier II on pay between the lower and upper limits
        $n    = $p['nssf'];
        $t1   = self::r($n['rate'] * min($gross, $n['lel']));
        $t2   = $gross > $n['lel'] ? self::r($n['rate'] * (min($gross, $n['uel']) - $n['lel'])) : 0.0;
        $nssf = self::r($t1 + $t2);

        // SHIF and the Housing Levy are charged on gross pay, with no ceiling
        $shif  = $gross > 0 ? max(self::r($gross * $p['shif']['rate']), (float) $p['shif']['minimum']) : 0.0;
        $ahlEe = self::r($gross * $p['ahl']['employee_rate']);
        $ahlEr = self::r($gross * $p['ahl']['employer_rate']);
        $nita  = $gross > 0 ? (float) $p['nita']['amount'] : 0.0;

        // What reduces taxable pay
        $a          = $p['allowances'];
        $retirement = self::r(min($nssf + $pension, $gross * $a['retirement_pct'], $a['retirement_cap']));
        $mortgage   = self::r(min(max(0, (float) ($in['mortgage'] ?? 0)), $a['mortgage_cap']));
        $prmf       = self::r(min(max(0, (float) ($in['prmf'] ?? 0)), $a['prmf_cap']));
        $allowable  = self::r($retirement + $shif + $ahlEe + $mortgage + $prmf);

        $taxable    = self::r(max(0, $gross - $allowable));
        $chargeable = ! empty($in['disability']) ? max(0, $taxable - (float) $a['disability_exempt']) : $taxable;

        $before    = self::incomeTax($chargeable, $p['paye']['bands']);
        $personal  = (float) $p['paye']['personal_relief'];
        $insurance = self::r(min(max(0, (float) ($in['insurance'] ?? 0)) * $p['paye']['insurance_rate'], $p['paye']['insurance_cap']));
        $paye      = self::r(max(0, $before - $personal - $insurance));

        return [
            'gross'              => $gross,
            'nssf_tier1'         => $t1,
            'nssf_tier2'         => $t2,
            'nssf_employee'      => $nssf,
            'nssf_employer'      => $nssf,
            'shif'               => $shif,
            'ahl_employee'       => $ahlEe,
            'ahl_employer'       => $ahlEr,
            'nita'               => $nita,
            'pension'            => $pension,
            'allowable'          => $allowable,
            'taxable_pay'        => $taxable,
            'chargeable_pay'     => self::r($chargeable),
            'tax_before_relief'  => $before,
            'personal_relief'    => $personal,
            'insurance_relief'   => $insurance,
            'paye'               => $paye,
            'net_before_advance' => self::r($gross + $reimb - $nssf - $shif - $ahlEe - $pension - $paye - $other),
        ];
    }

    /**
     * Income tax on a monthly amount from the bands: each band is [width, rate], the last has no width.
     */
    public static function incomeTax(float $chargeable, array $bands): float
    {
        $left = $chargeable;
        $tax  = 0.0;

        foreach ($bands as [$width, $rate]) {
            if ($left <= 0) {
                break;
            }

            $part = $width === null ? $left : min($left, (float) $width);
            $tax += $part * (float) $rate;
            $left -= $part;
        }

        return self::r($tax);
    }

    public static function r($value): float
    {
        return round((float) $value, 2);
    }
}