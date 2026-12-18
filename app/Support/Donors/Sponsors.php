<?php

namespace App\Support\Donors;

use App\Models\FeedingEnrolment;
use App\Models\IncomePayer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Sponsorship;
use App\Models\SponsorshipProgramme;
use App\Models\SponsorshipTerm;
use App\Models\Student;
use App\Models\User;
use App\Support\Finance;
use App\Support\Money;
use App\Support\OtherIncome;
use App\Support\ReportCard;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class Sponsors
{
    /* ================================================================
     |  Approving and ending
     * ================================================================ */

    public static function approve(Sponsorship $s, User $by): void
    {
        if ($s->status !== 'proposed') {
            throw new RuntimeException('Only a proposed sponsorship can be approved.');
        }

        if (! $s->consent_given) {
            throw new RuntimeException('The family\'s agreement has not been recorded. Record it before approving.');
        }

        $programme = $s->programme;

        if ($programme->status !== 'active') {
            throw new RuntimeException('That programme is closed.');
        }

        if ($programme->max_learners && $programme->sponsorships()->where('status', 'active')->count() >= $programme->max_learners) {
            throw new RuntimeException("The programme already supports its maximum of {$programme->max_learners} learners.");
        }

        DB::transaction(function () use ($s, $by) {
            $s->update(['status' => 'active', 'approved_by' => $by->id, 'approved_at' => now()]);
            self::syncFeeding($s, true);
        });
    }

    public static function end(Sponsorship $s, string $reason): void
    {
        DB::transaction(function () use ($s, $reason) {
            $s->update(['status' => 'ended', 'ended_on' => today(), 'end_reason' => $reason]);
            self::syncFeeding($s, false);
        });
    }

    /** A sponsorship that covers meals puts the learner on sponsored meals, and takes it off again when it ends */
    private static function syncFeeding(Sponsorship $s, bool $on): void
    {
        if (! in_array('feeding', array_filter(explode(',', (string) ($s->covers ?: $s->programme->covers))), true)) {
            return;
        }

        $name = $s->programme->sponsor?->name;

        if ($on) {
            FeedingEnrolment::updateOrCreate(['student_id' => $s->student_id], ['status' => 'sponsored', 'sponsor' => $name]);
        } else {
            FeedingEnrolment::where('student_id', $s->student_id)->where('status', 'sponsored')->where('sponsor', $name)->update(['status' => 'paying', 'sponsor' => null]);
        }
    }

    /* ================================================================
     |  What each sponsor owes this term
     * ================================================================ */

    /** A learner's sponsorship covers this term if it has started, and has not ended */
    private static function covers(Sponsorship $s, int $year, int $term): bool
    {
        $at = $year * 10 + $term;

        return $s->from_year * 10 + $s->from_term <= $at && ($s->to_year === null || $s->to_year * 10 + $s->to_term >= $at);
    }

    /**
     * Create the amount each sponsor owes for each sponsored learner this term.
     *
     * @return array{created: int, skipped: array<int, string>}
     */
    public static function generateDues(int $year, int $term): array
    {
        $created = 0;
        $skipped = [];

        $sponsorships = Sponsorship::with(['programme', 'student'])->where('status', 'active')->get()
            ->filter(fn ($s) => $s->programme->status === 'active' && self::covers($s, $year, $term));

        foreach ($sponsorships as $s) {
            if (SponsorshipTerm::where(['sponsorship_id' => $s->id, 'year' => $year, 'term' => $term])->exists()) {
                continue;
            }

            if ($s->fee_percent !== null && (float) $s->fee_percent > 0) {
                $invoice = Invoice::where('student_id', $s->student_id)->where('year', $year)->where('term', $term)->where('status', '!=', 'void')->first();

                if (! $invoice) {
                    $skipped[] = $s->student->full_name . ': no invoice for this term yet, so a percentage cannot be worked out.';

                    continue;
                }

                $due = round((float) $invoice->total * (float) $s->fee_percent / 100, 2);
            } else {
                $due = (float) $s->amount_per_term;
            }

            if ($due <= 0) {
                $skipped[] = $s->student->full_name . ': the amount per term is zero.';

                continue;
            }

            SponsorshipTerm::create(['sponsorship_id' => $s->id, 'year' => $year, 'term' => $term, 'due' => $due, 'status' => 'due']);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** A learner's unpaid fees, oldest first */
    public static function openInvoices(int $studentId)
    {
        return Invoice::where('student_id', $studentId)->where('status', 'open')->orderBy('year')->orderBy('term')->orderBy('id');
    }

    public static function feeBalance(int $studentId): float
    {
        return round((float) self::openInvoices($studentId)->get()->sum(fn ($i) => (Money::cents($i->total) - Money::cents($i->paid)) / 100), 2);
    }

    /* ================================================================
     |  A sponsor pays
     * ================================================================ */

    /**
     * Record a sponsor's payment and apply it to each learner's fees. Everything or nothing is saved.
     *
     * @param array $d total, method, paid_on, reference, rows[sponsorship_term_id => amount]
     * @return Collection<int, Payment>
     */
    public static function applyPayment(IncomePayer $sponsor, array $d, User $by): Collection
    {
        $rows = collect($d['rows'] ?? [])->map(fn ($a) => round((float) $a, 2))->filter(fn ($a) => $a > 0);

        if ($rows->isEmpty()) {
            throw new RuntimeException('Enter an amount for at least one learner.');
        }

        $sum   = round($rows->sum(), 2);
        $total = round((float) $d['total'], 2);

        if (abs($sum - $total) > 0.004) {
            throw new RuntimeException('The amounts for the learners add up to KES ' . number_format($sum, 2) . ', but you received KES ' . number_format($total, 2)
                . '. They must match, so no money is left unrecorded.');
        }

        $reference = strtoupper(trim((string) ($d['reference'] ?? '')));

        if (in_array($d['method'], Finance::NEEDS_REFERENCE, true) && $reference === '') {
            throw new RuntimeException('Enter the transaction code or cheque number.');
        }

        OtherIncome::checkReference($d['method'], $reference);

        return DB::transaction(function () use ($rows, $sponsor, $d, $by, $reference) {
            $payments = collect();

            foreach ($rows as $termId => $amount) {
                $term = SponsorshipTerm::lockForUpdate()->with('sponsorship.student', 'sponsorship.programme')->findOrFail($termId);
                $sp   = $term->sponsorship;

                if ((int) $sp->programme->income_payer_id !== (int) $sponsor->id) {
                    throw new RuntimeException('One of those learners is not sponsored by ' . $sponsor->name . '.');
                }

                if ($amount > $term->outstanding() + 0.004) {
                    throw new RuntimeException($sp->student->full_name . ': that is more than the KES ' . number_format($term->outstanding(), 2) . ' the sponsor owes for the term.');
                }

                $invoices = self::openInvoices($sp->student_id)->lockForUpdate()->get();
                $balance  = $invoices->sum(fn ($i) => Money::cents($i->total) - Money::cents($i->paid));
                $cents    = Money::cents($amount);

                if ($balance <= 0) {
                    throw new RuntimeException($sp->student->full_name . ' has no unpaid invoice. Create the term\'s invoice first.');
                }

                if ($cents > $balance) {
                    throw new RuntimeException($sp->student->full_name . ': that is more than the KES ' . number_format($balance / 100, 2) . ' left on the fee account.');
                }

                $attributes = [
                    'student_id' => $sp->student_id, 'amount' => $amount, 'method' => $d['method'], 'reference' => $reference ?: null,
                    'payer_name' => $sponsor->name, 'payer_phone' => $sponsor->phone, 'paid_on' => $d['paid_on'],
                    'notes' => 'Sponsor payment: ' . $sp->programme->name, 'status' => 'valid',
                ];

                if (Schema::hasColumn('payments', 'received_by')) {
                    $attributes['received_by'] = $by->id;
                }

                $payment = Payment::create($attributes);
                $payment->update(['receipt_number' => 'RCT-' . Carbon::parse($d['paid_on'])->year . '-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

                $remaining = $cents;

                foreach ($invoices as $invoice) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $take = min($remaining, Money::cents($invoice->total) - Money::cents($invoice->paid));

                    if ($take > 0) {
                        PaymentAllocation::create(['payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount' => Money::fromCents($take)]);
                        $invoice->recalculate();
                        $remaining -= $take;
                    }
                }

                DB::table('sponsorship_payments')->insert(['sponsorship_term_id' => $term->id, 'payment_id' => $payment->id, 'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);

                $applied = round($term->applied + $amount, 2);
                $term->update(['applied' => $applied, 'applied_on' => $d['paid_on'], 'status' => $applied + 0.004 >= $term->due ? 'paid' : 'partial']);

                $payments->push($payment);
            }

            return $payments;
        });
    }

    /* ================================================================
     |  Progress shown to a sponsor
     * ================================================================ */

    /**
     * Attendance and performance for a term. Used only for learners whose family agreed to share progress.
     */
    public static function progress(Sponsorship $s, int $year, int $term): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);
        $student     = $s->student;

        $a = DB::table('attendance_records as ar')->join('attendances as at', 'at.id', '=', 'ar.attendance_id')->where('ar.student_id', $student->id)
            ->whereBetween('at.date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("count(*) as total, sum(ar.status in ('present', 'late')) as here")->first();

        $level = null;

        try {
            $class = $student->section?->schoolClass;

            if ($class) {
                $report = ReportCard::build($class, collect([$student]), $term, $year);
                $level  = $report['cards'][$student->id]['level'] ?? null;
            }
        } catch (\Throwable) {
            $level = null;
        }

        return ['days' => (int) ($a->total ?? 0), 'present' => (int) ($a->here ?? 0), 'level' => $level];
    }

    public static function snapshot(): array
    {
        $open = SponsorshipTerm::whereIn('status', ['due', 'partial'])->selectRaw('sum(due - applied) as o, count(*) as n')->first();

        return [
            'proposed'    => Sponsorship::where('status', 'proposed')->count(),
            'active'      => Sponsorship::where('status', 'active')->count(),
            'owed'        => round((float) ($open->o ?? 0), 2),
            'owed_count'  => (int) ($open->n ?? 0),
        ];
    }
}