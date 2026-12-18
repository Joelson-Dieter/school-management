<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            // Personal and payment details are encrypted in the database
            'national_id'  => 'encrypted',
            'kra_pin'      => 'encrypted',
            'nssf_no'      => 'encrypted',
            'sha_no'       => 'encrypted',
            'bank_account' => 'encrypted',
            'start_date'   => 'date',
            'end_date'     => 'date',
            'disability_exempt' => 'boolean',
            'basic_salary' => 'float',
            'pension' => 'float', 'insurance_premium' => 'float', 'mortgage_interest' => 'float', 'prmf' => 'float',
        ];
    }

    /** Staff who should be paid for a month: a salary, started by month end, and not left before it began */
    public function scopeEligible($query, int $year, int $month)
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end   = $start->copy()->endOfMonth();

        return $query->where('basic_salary', '>', 0)
            ->where(fn ($w) => $w->whereNull('start_date')->orWhereDate('start_date', '<=', $end->toDateString()))
            ->where(fn ($w) => $w
                ->where(fn ($a) => $a->where('status', 'active')->whereNull('end_date'))
                ->orWhere(fn ($b) => $b->whereNotNull('end_date')->whereDate('end_date', '>=', $start->toDateString())));
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function teacher(): BelongsTo { return $this->belongsTo(Teacher::class); }
    public function payItems(): HasMany { return $this->hasMany(EmployeePayItem::class)->with('item'); }
    public function advances(): HasMany { return $this->hasMany(EmployeeAdvance::class); }
    public function payslips(): HasMany { return $this->hasMany(Payslip::class); }
}