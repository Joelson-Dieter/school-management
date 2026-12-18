<?php

namespace App\Support\Transport;

use App\Models\FeeItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\TransportBilling;
use App\Models\TransportEnrolment;
use App\Models\User;
use App\Support\ReportCard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Putting the transport fee on each learner's term invoice, so it is paid and receipted like any other fee.
 */
class TransportFees
{
    public static function feeItem(): ?FeeItem
    {
        $id = Transport::setting('fee_item_id');

        return $id ? FeeItem::find($id) : null;
    }

    /** One row for each enrolment that runs in the term */
    public static function preview(int $term, int $year): Collection
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $billed = TransportBilling::where('term', $term)->where('year', $year)->get()->keyBy('enrolment_id');

        return TransportEnrolment::with(['student.section.schoolClass', 'route'])->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $to))->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $from))
            ->get()->sortBy(fn ($e) => $e->student->first_name)->map(function ($e) use ($term, $year, $billed) {
                $invoice = Invoice::where('student_id', $e->student_id)->where('term', $term)->where('year', $year)->where('status', '!=', 'void')->orderBy('id')->first();
                $done    = $billed->get($e->id);

                return ['e' => $e, 'invoice' => $invoice, 'billed' => $done, 'amount' => (float) $e->fee,
                    'state' => $done ? 'billed' : (! $invoice ? 'no_invoice' : ((float) $e->fee <= 0 ? 'no_fee' : 'ready'))];
            })->values();
    }

    /** @param array<int, float> $amounts enrolment id => amount to charge */
    public static function post(int $term, int $year, array $amounts, User $by): array
    {
        $item = self::feeItem();

        if (! $item) {
            throw new RuntimeException('Choose the fee item used for transport under Transport, Settings. Create it first under Fees if it does not exist.');
        }

        $done = $skipped = 0;

        DB::transaction(function () use ($term, $year, $amounts, $by, $item, &$done, &$skipped) {
            foreach (self::preview($term, $year) as $row) {
                if ($row['state'] !== 'ready' || ! isset($amounts[$row['e']->id])) {
                    continue;
                }

                $amount = round((float) $amounts[$row['e']->id], 2);

                if ($amount <= 0) {
                    $skipped++;

                    continue;
                }

                $invoice = Invoice::lockForUpdate()->find($row['invoice']->id);

                $line = InvoiceItem::create(['invoice_id' => $invoice->id, 'fee_item_id' => $item->id, 'description' => 'Transport: ' . ($row['e']->route?->name ?? 'school bus'), 'amount' => $amount, 'type' => 'fee']);

                $invoice->recalculate();

                TransportBilling::create(['enrolment_id' => $row['e']->id, 'student_id' => $row['e']->student_id, 'term' => $term, 'year' => $year, 'amount' => $amount, 'invoice_item_id' => $line->id, 'billed_by' => $by->id]);

                $done++;
            }
        });

        return ['billed' => $done, 'skipped' => $skipped];
    }

    /** Take a charge off again, but only while nothing has been paid on that invoice */
    public static function undo(TransportBilling $b): void
    {
        $line = $b->invoice_item_id ? InvoiceItem::with('invoice')->find($b->invoice_item_id) : null;

        if ($line && (float) $line->invoice->paid > 0) {
            throw new RuntimeException('Money has already been paid on that invoice, so the charge cannot be removed here. Use a fee adjustment instead.');
        }

        DB::transaction(function () use ($b, $line) {
            $invoice = $line?->invoice;

            $line?->delete();
            $b->delete();
            $invoice?->recalculate();
        });
    }
}