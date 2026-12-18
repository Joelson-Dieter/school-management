<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MealService;
use App\Models\StockBatch;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\Vendor;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use App\Support\LessonKit;
use App\Support\Stores\InsufficientStock;
use App\Support\Stores\Stock;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class StockController extends Controller
{
    public function index(): View
    {
        return view('stores.index', [
            'stats'    => Stock::snapshot(),
            'low'      => Stock::low(),
            'expiring' => Stock::expiring(),
            'byCat'    => DB::table('stock_batches as b')->join('stock_items as i', 'i.id', '=', 'b.stock_item_id')->join('stock_categories as c', 'c.id', '=', 'i.stock_category_id')
                ->where('b.qty_left', '>', 0)->selectRaw('c.name, sum(b.qty_left * b.unit_cost) as v')->groupBy('c.id', 'c.name')->orderByDesc('v')->get(),
            'recent'   => StockMovement::with(['item', 'creator'])->orderByDesc('id')->limit(10)->get(),
            'meals'    => MealService::with('mealType')->where('served_on', today())->where('status', 'posted')->get(),
            'canManage' => request()->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    /* ================================================================
     |  Items and categories
     * ================================================================ */

    public function items(Request $request): View
    {
        $items = StockItem::with('category')
            ->when($request->input('q'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->input('category'), fn ($q, $c) => $q->where('stock_category_id', $c))
            ->when($request->boolean('low'), fn ($q) => $q->where('reorder_level', '>', 0)->whereColumn('qty', '<=', 'reorder_level'))
            ->when($request->input('show') !== 'all', fn ($q) => $q->where('active', true))
            ->orderBy('name')->paginate(25)->withQueryString();

        $soonest = StockBatch::where('qty_left', '>', 0)->whereNotNull('expiry_date')->whereIn('stock_item_id', $items->pluck('id'))
            ->selectRaw('stock_item_id, min(expiry_date) as soonest')->groupBy('stock_item_id')->pluck('soonest', 'stock_item_id');

        $value = StockBatch::where('qty_left', '>', 0)->whereIn('stock_item_id', $items->pluck('id'))
            ->selectRaw('stock_item_id, sum(qty_left * unit_cost) as v')->groupBy('stock_item_id')->pluck('v', 'stock_item_id');

        return view('stores.items', [
            'items' => $items, 'soonest' => $soonest, 'value' => $value, 'categories' => StockCategory::orderBy('sort_order')->get(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function itemForm(?StockItem $item = null): View
    {
        return view('stores.item_form', [
            'item' => $item ?? new StockItem(['unit' => 'kg', 'active' => true]), 'editing' => (bool) $item,
            'categories' => StockCategory::where('active', true)->orderBy('sort_order')->get(), 'vendors' => Vendor::where('active', true)->orderBy('name')->get(['id', 'name']),
            'units' => config('stores.units'),
        ]);
    }

    public function itemStore(Request $request): RedirectResponse
    {
        $item = StockItem::create($this->itemData($request) + ['qty' => 0, 'active' => true]);

        return redirect()->route('stores.item', $item)->with('success', "{$item->name} added. Receive stock to put some on the shelf.");
    }

    public function itemUpdate(Request $request, StockItem $item): RedirectResponse
    {
        $item->update($this->itemData($request, $item));

        return redirect()->route('stores.item', $item)->with('success', 'Item updated.');
    }

    public function itemToggle(StockItem $item): RedirectResponse
    {
        if ($item->active && $item->qty > 0) {
            return back()->with('error', 'There is still stock of this item. Use it up or write it off first.');
        }

        $item->update(['active' => ! $item->active]);

        return back()->with('success', $item->active ? 'Item is active again.' : 'Item hidden. Its history is kept.');
    }

    public function show(StockItem $item): View
    {
        $item->load(['category', 'vendor']);

        return view('stores.item', [
            'item'      => $item,
            'batches'   => $item->batches()->where('qty_left', '>', 0)->orderByRaw('expiry_date is null')->orderBy('expiry_date')->orderBy('received_on')->get(),
            'movements' => $item->movements()->with(['creator', 'receipt'])->orderByDesc('id')->paginate(20),
            'value'     => round((float) $item->batches()->where('qty_left', '>', 0)->selectRaw('sum(qty_left * unit_cost) as v')->value('v'), 2),
            'canManage' => request()->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function categories(): View
    {
        return view('stores.categories', ['categories' => StockCategory::withCount('items')->with('expenseCategory')->orderBy('sort_order')->get(), 'expenseCategories' => ExpenseCategory::where('active', true)->orderBy('name')->get()]);
    }

    public function categoryStore(Request $request): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:stock_categories,name'], 'expense_category_id' => ['nullable', 'exists:expense_categories,id']]);

        StockCategory::create($d + ['is_food' => $request->boolean('is_food'), 'sort_order' => (int) StockCategory::max('sort_order') + 1, 'active' => true]);

        return back()->with('success', 'Category added.');
    }

    public function categoryToggle(StockCategory $category): RedirectResponse
    {
        $category->update(['active' => ! $category->active]);

        return back()->with('success', $category->active ? 'Category is active again.' : 'Category hidden from new items.');
    }

    /* ================================================================
     |  Receiving a delivery
     * ================================================================ */

    public function receiveForm(): View
    {
        return view('stores.receive', [
            'items'    => StockItem::with('category')->where('active', true)->orderBy('name')->get(),
            'vendors'  => Vendor::where('active', true)->orderBy('name')->get(['id', 'name']),
            'expenses' => Expense::whereIn('status', ['pending', 'approved', 'paid'])->whereNotIn('id', StockReceipt::whereNotNull('expense_id')->select('expense_id'))
                ->whereDate('expense_date', '>=', today()->subDays(60))->orderByDesc('expense_date')->limit(40)->get(),
            'expenseCategories' => ExpenseCategory::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function receiveStore(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge(['lines' => collect((array) $request->input('lines', []))->filter(fn ($l) => filled($l['stock_item_id'] ?? null))->values()->all()]);

        $d = $request->validate([
            'received_on'           => ['required', 'date', 'before_or_equal:today'],
            'vendor_id'             => ['nullable', 'exists:vendors,id'],
            'supplier'              => ['nullable', 'string', 'max:150'],
            'reference'             => ['nullable', 'string', 'max:60'],
            'notes'                 => ['nullable', 'string', 'max:1000'],
            'lines'                 => ['required', 'array', 'min:1'],
            'lines.*.stock_item_id' => ['required', 'exists:stock_items,id'],
            'lines.*.qty'           => ['required', 'numeric', 'min:0.001', 'max:10000000'],
            'lines.*.unit_cost'     => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.expiry'        => ['nullable', 'date', 'after:received_on'],
            'expense_mode'          => ['required', 'in:create,link,none'],
            'expense_id'            => ['nullable', 'exists:expenses,id'],
            'expense_category_id'   => ['nullable', 'exists:expense_categories,id'],
        ], ['lines.required' => 'Add at least one item.', 'lines.*.expiry.after' => 'The expiry date must be after the day it was received.']);

        foreach ($d['lines'] as $i => $l) {
            $item = StockItem::find($l['stock_item_id']);

            if ($item->track_expiry && blank($l['expiry'] ?? null)) {
                throw ValidationException::withMessages(["lines.{$i}.expiry" => "Enter the expiry date for {$item->name}."]);
            }
        }

        if ($d['expense_mode'] === 'link') {
            if (blank($d['expense_id'] ?? null) || StockReceipt::where('expense_id', $d['expense_id'])->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['expense_id' => 'Choose an expense that has not already been linked to a delivery.']);
            }
        }

        $receipt = DB::transaction(function () use ($d, $user) {
            $receipt = Stock::receive($d['lines'], $d, $user);

            if ($d['expense_mode'] === 'link') {
                $receipt->update(['expense_id' => $d['expense_id']]);
            } elseif ($d['expense_mode'] === 'create') {
                $expense = $this->makeExpense($receipt, $d, $user);
                $receipt->update(['expense_id' => $expense->id]);
            }

            return $receipt;
        });

        $expense = $receipt->expense;

        if ($expense && $expense->status === 'pending') {
            ExpenseNotices::email(Finance::approvers(), "Expense awaiting your approval: {$expense->number}",
                "{$user->name} received a delivery worth KES " . number_format((float) $expense->amount, 2) . " ({$receipt->number}).\n\nIt is above the approval limit. Review it here:\n" . route('expenses.show', $expense));
        }

        return redirect()->route('stores.receipt', $receipt)->with('success', "Delivery {$receipt->number} received: " . count($d['lines']) . ' items, KES ' . number_format((float) $receipt->total, 2) . '.'
            . ($d['expense_mode'] === 'create' ? ' An expense was created for it.' : ''));
    }

    public function receipts(Request $request): View
    {
        return view('stores.receipts', [
            'receipts' => StockReceipt::with(['vendor', 'expense'])->when($request->input('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")))
                ->orderByDesc('received_on')->orderByDesc('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function receipt(StockReceipt $receipt): View
    {
        $receipt->load(['vendor', 'expense', 'receiver']);

        return view('stores.receipt', [
            'receipt' => $receipt,
            'lines'   => StockMovement::with('item')->where('receipt_id', $receipt->id)->where('type', 'receipt')->get()->map(function ($m) {
                $batch = StockBatch::find($m->batch_id);

                return ['movement' => $m, 'batch' => $batch, 'used' => $batch ? round((float) $batch->qty_in - (float) $batch->qty_left, 3) : 0];
            }),
            'canManage' => request()->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function receiptVoid(Request $request, StockReceipt $receipt): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why the delivery is being voided.']);

        try {
            Stock::voidReceipt($receipt, $d['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Delivery voided and the stock removed.' . ($receipt->fresh()->expense?->status === 'void' ? ' Its unpaid expense was voided too.' : ''));
    }

    /* ================================================================
     |  Issuing and wastage
     * ================================================================ */

    public function issueForm(): View
    {
        return view('stores.issue', ['items' => StockItem::with('category')->where('active', true)->where('qty', '>', 0)->orderBy('name')->get()]);
    }

    public function issueStore(Request $request): RedirectResponse
    {
        $request->merge(['lines' => collect((array) $request->input('lines', []))->filter(fn ($l) => filled($l['stock_item_id'] ?? null))->values()->all()]);

        $d = $request->validate([
            'type'                  => ['required', 'in:issue,wastage'],
            'moved_on'              => ['required', 'date', 'before_or_equal:today'],
            'issued_to'             => ['nullable', 'string', 'max:120'],
            'reason'                => ['nullable', 'string', 'max:120'],
            'note'                  => ['nullable', 'string', 'max:255'],
            'lines'                 => ['required', 'array', 'min:1'],
            'lines.*.stock_item_id' => ['required', 'exists:stock_items,id'],
            'lines.*.qty'           => ['required', 'numeric', 'min:0.001'],
        ], ['lines.required' => 'Add at least one item.']);

        if ($d['type'] === 'issue' && blank($d['issued_to'] ?? null)) {
            throw ValidationException::withMessages(['issued_to' => 'Say who the stock was given to, or which department.']);
        }

        if ($d['type'] === 'wastage' && blank($d['reason'] ?? null)) {
            throw ValidationException::withMessages(['reason' => 'Say why it is being written off (expired, spoiled, damaged).']);
        }

        $value = 0.0;

        try {
            DB::transaction(function () use ($d, $request, &$value) {
                foreach ($d['lines'] as $l) {
                    $m      = Stock::consume(StockItem::findOrFail($l['stock_item_id']), (float) $l['qty'], $d['type'], $d, $request->user());
                    $value += abs((float) $m->value);
                }
            });
        } catch (InsufficientStock $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('stores.index')->with('success', ($d['type'] === 'issue' ? 'Issued' : 'Written off') . ' stock worth KES ' . number_format($value, 2) . '.');
    }

    /* ---------------------------------------------------------------- */

    private function itemData(Request $request, ?StockItem $item = null): array
    {
        $d = $request->validate([
            'name'              => ['required', 'string', 'max:120', Rule::unique('stock_items', 'name')->ignore($item?->id)],
            'stock_category_id' => ['required', 'exists:stock_categories,id'],
            'unit'              => ['required', 'string', 'max:20'],
            'reorder_level'     => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'vendor_id'         => ['nullable', 'exists:vendors,id'],
            'notes'             => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'An item with that name already exists.']);

        return [
            'name' => trim($d['name']), 'stock_category_id' => $d['stock_category_id'], 'unit' => trim($d['unit']), 'reorder_level' => (float) ($d['reorder_level'] ?? 0),
            'track_expiry' => $request->boolean('track_expiry'), 'vendor_id' => $d['vendor_id'] ?? null, 'notes' => $d['notes'] ?? null,
        ];
    }

    private function makeExpense(StockReceipt $receipt, array $d, $user): Expense
    {
        $date  = Carbon::parse($d['received_on']);
        $first = StockItem::with('category')->find($d['lines'][0]['stock_item_id']);
        $needs = Finance::needsApproval((float) $receipt->total, $user);
        $lead  = $user->hasAnyRole(['admin', 'headteacher']);

        $expense = Expense::create([
            'expense_date' => $date, 'term' => LessonKit::term($date), 'year' => $date->year,
            'expense_category_id' => $d['expense_category_id'] ?? Stock::expenseCategoryFor($first),
            'vendor_id' => $receipt->vendor_id, 'payee' => $receipt->vendor_id ? null : ($receipt->supplier ?: 'Supplier (stock delivery)'),
            'description' => 'Stock delivery ' . ($receipt->reference ?: $receipt->number), 'notes' => 'Received into stores as ' . $receipt->number,
            'amount' => $receipt->total, 'status' => $needs ? 'pending' : 'approved', 'created_by' => $user->id,
            'approved_by' => $needs ? null : ($lead ? $user->id : null), 'approved_at' => $needs ? null : now(), 'review_note' => $needs ? null : 'Stock delivery ' . $receipt->number,
            'source' => 'stock', 'source_key' => 'grn' . $receipt->id,
        ]);

        $expense->update(['number' => Finance::number($expense)]);

        foreach ($d['lines'] as $l) {
            $item = StockItem::find($l['stock_item_id']);
            $expense->items()->create(['description' => $item->name . ' (' . $item->unit . ')', 'quantity' => $l['qty'], 'unit_price' => $l['unit_cost'], 'amount' => round((float) $l['qty'] * (float) $l['unit_cost'], 2)]);
        }

        return $expense;
    }
}