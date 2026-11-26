<?php

namespace App\Support;

class Cbc
{
    public const LEVELS = [
        'pre_primary'   => 'Pre-Primary (PP1-PP2)',
        'lower_primary' => 'Lower Primary (Grades 1-3)',
        'upper_primary' => 'Upper Primary (Grades 4-6)',
        'junior'        => 'Junior School (Grades 7-9)',
        'senior'        => 'Senior School (Grades 10-12)',
    ];

    public const SHORT_LEVELS = [
        'pre_primary'   => 'Pre-Primary',
        'lower_primary' => 'Lower Primary',
        'upper_primary' => 'Upper Primary',
        'junior'        => 'Junior School',
        'senior'        => 'Senior School',
    ];

    public const PATHWAYS = [
        'stem'            => 'STEM',
        'social_sciences' => 'Social Sciences',
        'arts_sports'     => 'Arts & Sports Science',
    ];

    /**
     * Eight-point scale (Junior and Senior School). "min" is the lowest percentage in the band.
     */
    public const RATINGS_8 = [
        'EE1' => ['label' => 'Exceeding Expectations 1', 'points' => 8, 'min' => 90, 'range' => '90-100%'],
        'EE2' => ['label' => 'Exceeding Expectations 2', 'points' => 7, 'min' => 75, 'range' => '75-89%'],
        'ME1' => ['label' => 'Meeting Expectations 1',   'points' => 6, 'min' => 58, 'range' => '58-74%'],
        'ME2' => ['label' => 'Meeting Expectations 2',   'points' => 5, 'min' => 41, 'range' => '41-57%'],
        'AE1' => ['label' => 'Approaching Expectations 1', 'points' => 4, 'min' => 31, 'range' => '31-40%'],
        'AE2' => ['label' => 'Approaching Expectations 2', 'points' => 3, 'min' => 21, 'range' => '21-30%'],
        'BE1' => ['label' => 'Below Expectations 1',     'points' => 2, 'min' => 11, 'range' => '11-20%'],
        'BE2' => ['label' => 'Below Expectations 2',     'points' => 1, 'min' => 0,  'range' => '0-10%'],
    ];

    /**
     * Four-level scale (Pre-Primary to Grade 6). Percentage bands are the two sub-bands combined.
     */
    public const RATINGS_4 = [
        'EE' => ['label' => 'Exceeding Expectations',   'points' => 4, 'min' => 75, 'range' => '75-100%'],
        'ME' => ['label' => 'Meeting Expectations',     'points' => 3, 'min' => 41, 'range' => '41-74%'],
        'AE' => ['label' => 'Approaching Expectations', 'points' => 2, 'min' => 21, 'range' => '21-40%'],
        'BE' => ['label' => 'Below Expectations',       'points' => 1, 'min' => 0,  'range' => '0-20%'],
    ];

    public static function ratings(int $scale): array
    {
        return $scale === 8 ? self::RATINGS_8 : self::RATINGS_4;
    }

    public static function scaleForLevel(?string $level): int
    {
        return in_array($level, ['junior', 'senior'], true) ? 8 : 4;
    }

    public static function ratingFromPercentage(float $percentage, int $scale): string
    {
        $ratings = self::ratings($scale);

        foreach ($ratings as $code => $rating) {
            if ($percentage >= $rating['min']) {
                return $code;
            }
        }

        return array_key_last($ratings);
    }

    public static function ratingInfo(?string $code): ?array
    {
        if (! $code) {
            return null;
        }

        return self::RATINGS_8[$code] ?? self::RATINGS_4[$code] ?? null;
    }

    /**
     * CSS badge class for a rating code (EE / ME / AE / BE family).
     */
    public static function badgeClass(?string $code): string
    {
        return match (substr((string) $code, 0, 2)) {
            'EE'    => 'sm-badge-active',
            'ME'    => 'sm-badge-graduated',
            'AE'    => 'sm-badge-transferred',
            default => 'sm-badge-suspended',
        };
    }

    /**
     * Work out the CBC level from a class name such as "PP1", "Grade 4" or "Grade 7 Blue".
     */
    public static function levelFromGradeName(?string $name): ?string
    {
        if (! $name) {
            return null;
        }

        $n = strtolower(trim($name));

        if (preg_match('/\b(pp|pre[\s-]?primary)\s*-?\s*[12]\b/', $n)) {
            return 'pre_primary';
        }

        if (preg_match('/(?:grade|gr\.?|class)\s*-?\s*(\d{1,2})/', $n, $m)) {
            $grade = (int) $m[1];

            return match (true) {
                $grade >= 1 && $grade <= 3   => 'lower_primary',
                $grade >= 4 && $grade <= 6   => 'upper_primary',
                $grade >= 7 && $grade <= 9   => 'junior',
                $grade >= 10 && $grade <= 12 => 'senior',
                default                      => null,
            };
        }

        return null;
    }
}