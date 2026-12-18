<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockTake;
use App\Models\StockTakeLine;
use App\Support\Stores\Stock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockTakeController extends Controller
{
    public function index(): View
    {
        return view('stores.takes', ['takes' => StockTake::with('creator')->orderByDesc('taken_on')->orderByDesc('id')->paginate(15)]);
    }

    public function create(Request $request): View
    {
        return view('stores.take_form', [
            'items' => StockItem::with('category')->where('active', true)->when($request->input('category'), fn ($q, $c) => $q->where('stock_category_id', $c))->orderBy('name')->get(),
            'categories' => \App\Models\StockCategory::orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Apply a count. Anything not counted is left alone.
     */
    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'taken_on'    => ['required', 'date', 'before_or_equal:today'],
            'note'        => ['nullable', 'string', 'max:255'],
            'counted'     => ['required', 'array'],
            'counted.*'   => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $counted = collect($d['counted'])->filter(fn ($v) => $v !== null && $v !== '');

        if ($counted->isEmpty()) {
            return back()->with('error', 'Enter at least one counted quantity.');
        }

        $take = DB::transaction(function () use ($d, $counted, $request) {
            $take  = StockTake::create(['taken_on' => $d['taken_on'], 'note' => $d['note'] ?? null, 'created_by' => $request->user()->id]);
            $diff  = 0;
            $value = 0.0;

            foreach ($counted as $itemId => $qty) {
                $item = StockItem::lockForUpdate()->find($itemId);

                if (! $item) {
                    continue;
                }

                $system   = round((float) $item->qty, 3);
                $count    = round((float) $qty, 3);
                $variance = round($count - $system, 3);
                $worth    = 0.0;

                if (abs($variance) > 0.0005) {
                    $diff++;
                    $meta = ['moved_on' => $d['taken_on'], 'stock_take_id' => $take->id, 'reason' => 'Stock take', 'note' => $d['note'] ?? null];

                    $m     = $variance > 0 ? Stock::addFound($item, $variance, $meta, $request->user()) : Stock::consume($item, abs($variance), 'adjustment', $meta, $request->user());
                    $worth = (float) $m->value;
                    $value += $worth;
                }

                StockTakeLine::create(['stock_take_id' => $take->id, 'stock_item_id' => $item->id, 'system_qty' => $system, 'counted_qty' => $count, 'variance_qty' => $variance, 'variance_value' => $worth]);
            }

            $take->update(['items_counted' => $counted->count(), 'items_differing' => $diff, 'variance_value' => round($value, 2)]);

            return $take;
        });

        return redirect()->route('stores.take', $take)->with('success', "Stock take saved: {$take->items_counted} counted, {$take->items_differing} differed, net variance KES " . number_format($take->variance_value, 2) . '.');
    }

    public function show(StockTake $take): View
    {
        return view('stores.take', ['take' => $take->load(['creator', 'lines'])]);
    }
}