<?php

namespace App\Support\Stores;

use App\Models\ExpenseCategory;
use App\Models\StockBatch;
use App\Models\StockConsumption;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Every change to stock goes through here, so the quantity on hand, the batches and the costs can never disagree.
 * Stock is used earliest expiry first, then oldest first (FEFO), and each use is costed from the batches it came from.
 */
class Stock
{
    private const EPS = 0.0005;

    /* ================================================================
     |  Coming in
     * ================================================================ */

    /**
     * Receive a delivery. $lines: stock_item_id, qty, unit_cost, expiry (optional).
     */
    public static function receive(array $lines, array $meta, User $by): StockReceipt
    {
        return DB::transaction(function () use ($lines, $meta, $by) {
            $receipt = StockReceipt::create([
                'vendor_id' => $meta['vendor_id'] ?? null, 'supplier' => $meta['supplier'] ?? null, 'received_on' => $meta['received_on'],
                'reference' => $meta['reference'] ?? null, 'notes' => $meta['notes'] ?? null, 'received_by' => $by->id, 'status' => 'posted',
            ]);

            $receipt->update(['number' => 'GRN-' . $receipt->received_on->year . '-' . str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT)]);

            $total = 0.0;

            foreach ($lines as $l) {
                $item = StockItem::lockForUpdate()->findOrFail($l['stock_item_id']);
                $qty  = round((float) $l['qty'], 3);
                $cost = round((float) $l['unit_cost'], 4);

                if ($qty <= 0) {
                    continue;
                }

                $batch = StockBatch::create([
                    'stock_item_id' => $item->id, 'receipt_id' => $receipt->id, 'received_on' => $meta['received_on'],
                    'expiry_date' => $l['expiry'] ?? null, 'unit_cost' => $cost, 'qty_in' => $qty, 'qty_left' => $qty, 'source' => 'receipt',
                ]);

                StockMovement::create([
                    'stock_item_id' => $item->id, 'type' => 'receipt', 'quantity' => $qty, 'unit_cost' => $cost, 'value' => round($qty * $cost, 2),
                    'moved_on' => $meta['received_on'], 'batch_id' => $batch->id, 'receipt_id' => $receipt->id, 'created_by' => $by->id,
                ]);

                $item->update(['qty' => round((float) $item->qty + $qty, 3), 'last_cost' => $cost]);
                $total += $qty * $cost;
            }

            $receipt->update(['total' => round($total, 2)]);

            return $receipt->refresh();
        });
    }

    /** Stock found in a count that the system did not know about. It is costed at the last price paid. */
    public static function addFound(StockItem $item, float $qty, array $meta, User $by): StockMovement
    {
        $item = StockItem::lockForUpdate()->findOrFail($item->id);
        $qty  = round($qty, 3);

        $batch = StockBatch::create([
            'stock_item_id' => $item->id, 'received_on' => $meta['moved_on'] ?? today(), 'unit_cost' => $item->last_cost,
            'qty_in' => $qty, 'qty_left' => $qty, 'source' => 'adjustment',
        ]);

        $item->update(['qty' => round((float) $item->qty + $qty, 3)]);

        return StockMovement::create([
            'stock_item_id' => $item->id, 'type' => 'adjustment', 'quantity' => $qty, 'unit_cost' => $item->last_cost, 'value' => round($qty * (float) $item->last_cost, 2),
            'moved_on' => $meta['moved_on'] ?? today(), 'batch_id' => $batch->id, 'stock_take_id' => $meta['stock_take_id'] ?? null,
            'reason' => $meta['reason'] ?? null, 'note' => $meta['note'] ?? null, 'created_by' => $by->id,
        ]);
    }

    /* ================================================================
     |  Going out
     * ================================================================ */

    /**
     * Use stock, earliest expiry first. Throws InsufficientStock if there is not enough.
     *
     * @param string $type issue | meal | wastage | adjustment
     */
    public static function consume(StockItem $item, float $qty, string $type, array $meta, User $by): StockMovement
    {
        $qty  = round($qty, 3);
        $item = StockItem::lockForUpdate()->findOrFail($item->id);

        $batches = StockBatch::where('stock_item_id', $item->id)->where('qty_left', '>', 0)
            ->orderByRaw('expiry_date is null')->orderBy('expiry_date')->orderBy('received_on')->orderBy('id')->lockForUpdate()->get();

        $available = round((float) $batches->sum('qty_left'), 3);

        if ($available + self::EPS < $qty) {
            throw new InsufficientStock($item, $qty, $available);
        }

        $left  = $qty;
        $cost  = 0.0;
        $taken = [];

        foreach ($batches as $b) {
            if ($left <= self::EPS) {
                break;
            }

            $take = min($left, (float) $b->qty_left);
            $b->update(['qty_left' => round((float) $b->qty_left - $take, 3)]);

            $taken[] = [$b->id, $take, (float) $b->unit_cost];
            $cost   += $take * (float) $b->unit_cost;
            $left    = round($left - $take, 3);
        }

        $movement = StockMovement::create([
            'stock_item_id' => $item->id, 'type' => $type, 'quantity' => -$qty, 'unit_cost' => $qty > 0 ? round($cost / $qty, 4) : 0, 'value' => -round($cost, 2),
            'moved_on' => $meta['moved_on'] ?? today(), 'meal_service_id' => $meta['meal_service_id'] ?? null, 'stock_take_id' => $meta['stock_take_id'] ?? null,
            'issued_to' => $meta['issued_to'] ?? null, 'reason' => $meta['reason'] ?? null, 'note' => $meta['note'] ?? null, 'created_by' => $by->id,
        ]);

        foreach ($taken as [$batchId, $q, $c]) {
            StockConsumption::create(['movement_id' => $movement->id, 'batch_id' => $batchId, 'qty' => $q, 'unit_cost' => $c]);
        }

        $item->update(['qty' => round((float) $item->qty - $qty, 3)]);

        return $movement;
    }

    /* ================================================================
     |  Undoing
     * ================================================================ */

    /**
     * Reverse a movement. Stock goes back to exactly the batches it came from.
     * A delivery can only be reversed while none of it has been used.
     */
    public static function reverse(StockMovement $m, User $by, string $reason): StockMovement
    {
        return DB::transaction(function () use ($m, $by, $reason) {
            if (StockMovement::where('reverses_id', $m->id)->exists()) {
                throw new RuntimeException('This has already been reversed.');
            }

            $item = StockItem::lockForUpdate()->findOrFail($m->stock_item_id);
            $qty  = abs((float) $m->quantity);

            if ((float) $m->quantity < 0) {
                foreach (StockConsumption::where('movement_id', $m->id)->get() as $c) {
                    StockBatch::where('id', $c->batch_id)->lockForUpdate()->increment('qty_left', (float) $c->qty);
                }

                $item->update(['qty' => round((float) $item->qty + $qty, 3)]);
                $sign = 1;
            } else {
                $batch = StockBatch::lockForUpdate()->find($m->batch_id);

                if (! $batch || abs((float) $batch->qty_left - (float) $batch->qty_in) > self::EPS) {
                    throw new RuntimeException("Some of the {$item->name} has already been used, so this cannot be reversed. Record the difference as an adjustment instead.");
                }

                $batch->update(['qty_left' => 0]);
                $item->update(['qty' => round((float) $item->qty - $qty, 3)]);
                $sign = -1;
            }

            return StockMovement::create([
                'stock_item_id' => $item->id, 'type' => 'reversal', 'quantity' => $sign * $qty, 'unit_cost' => $m->unit_cost, 'value' => $sign * abs((float) $m->value),
                'moved_on' => today(), 'reverses_id' => $m->id, 'reason' => 'Reversal: ' . $reason, 'created_by' => $by->id,
            ]);
        });
    }

    /** Void a whole delivery: every line is reversed, and the expense it created is voided if it is still unpaid */
    public static function voidReceipt(StockReceipt $receipt, string $reason, User $by): void
    {
        DB::transaction(function () use ($receipt, $reason, $by) {
            $receipt = StockReceipt::lockForUpdate()->findOrFail($receipt->id);

            if ($receipt->isVoid()) {
                throw new RuntimeException('This delivery is already void.');
            }

            foreach (StockMovement::where('receipt_id', $receipt->id)->where('type', 'receipt')->get() as $m) {
                self::reverse($m, $by, $reason);
            }

            $receipt->update(['status' => 'void', 'void_reason' => $reason, 'voided_by' => $by->id, 'voided_at' => now()]);

            $expense = $receipt->expense;

            if ($expense && $expense->source === 'stock' && in_array($expense->status, ['pending', 'approved'], true)) {
                $expense->update(['status' => 'void', 'void_reason' => 'Stock delivery ' . $receipt->number . ' voided: ' . $reason, 'voided_by' => $by->id, 'voided_at' => now()]);
            }
        });
    }

    /* ================================================================
     |  Looking at stock
     * ================================================================ */

    public static function value(): float
    {
        return round((float) StockBatch::where('qty_left', '>', 0)->selectRaw('sum(qty_left * unit_cost) as v')->value('v'), 2);
    }

    /** Items at or below their reorder level */
    public static function low(): Collection
    {
        return StockItem::with('category')->where('active', true)->where('reorder_level', '>', 0)->whereColumn('qty', '<=', 'reorder_level')->orderBy('name')->get();
    }

    /** Batches with stock left that expire soon, or already have */
    public static function expiring(?int $days = null): Collection
    {
        return StockBatch::with('item')->where('qty_left', '>', 0)->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', today()->addDays($days ?? (int) config('stores.expiry_warn_days', 14)))
            ->orderBy('expiry_date')->get();
    }

    public static function snapshot(): array
    {
        return [
            'value'    => self::value(),
            'low'      => self::low()->count(),
            'expiring' => self::expiring()->count(),
            'items'    => StockItem::where('active', true)->count(),
        ];
    }

    /** Which expense category a delivery belongs to, from the first item in it */
    public static function expenseCategoryFor(StockItem $item): ?int
    {
        return $item->category?->expense_category_id ?: ExpenseCategory::where('name', 'Miscellaneous')->value('id');
    }
}