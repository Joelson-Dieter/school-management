<?php

namespace App\Http\Controllers;

use App\Models\FeeItem;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\FeeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FeeStructureController extends Controller
{
    public function index(Request $request): View
    {
        $open = fn ($q) => $q->where('status', 'open');

        $structures = FeeStructure::with(['schoolClass', 'items'])
            ->withCount(['invoices' => $open])
            ->withSum(['invoices as billed' => $open], 'total')
            ->withSum(['invoices as collected' => $open], 'paid')
            ->when($request->year, fn ($q, $y) => $q->where('year', (int) $y))
            ->when($request->term, fn ($q, $t) => $q->where('term', (int) $t))
            ->get()
            ->sortBy([
                fn ($a, $b) => $b->year <=> $a->year,
                fn ($a, $b) => $b->term <=> $a->term,
                fn ($a, $b) => strnatcasecmp($a->schoolClass?->name ?? '', $b->schoolClass?->name ?? ''),
            ])
            ->values();

        return view('fees.structures.index', [
            'structures' => $structures,
            'years'      => FeeStructure::select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'stats' => [
                'structures' => $structures->count(),
                'invoices'   => (int) $structures->sum('invoices_count'),
                'billed'     => (float) $structures->sum('billed'),
                'collected'  => (float) $structures->sum('collected'),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $copy = $request->filled('copy')
            ? FeeStructure::with(['items', 'schoolClass'])->find($request->input('copy'))
            : null;

        if ($copy) {
            // A copy defaults to the term after the one it was copied from
            $term = $copy->term + 1;
            $year = $copy->year;

            if ($term > 3) {
                $term = 1;
                $year++;
            }
        }

        return view('fees.structures.create', [
            'classes'  => $this->classes(),
            'feeItems' => FeeItem::where('is_active', true)->orderBy('name')->get(),
            'lines'    => $copy ? $this->linesFrom($copy) : [],
            'term'     => $term,
            'year'     => $year,
            'dueDate'  => null,
            'notes'    => $copy?->notes,
            'copy'     => $copy,
            'taken'    => $this->takenMap(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(true), $this->messages());

        $lines = $this->cleanLines($data['lines']);

        if (collect($lines)->every(fn ($l) => $l['is_optional'])) {
            return back()->withInput()->withErrors(['lines' => 'Add at least one compulsory fee item.']);
        }

        $existing = FeeStructure::with('schoolClass')
            ->where('term', $data['term'])
            ->where('year', $data['year'])
            ->whereIn('school_class_id', $data['class_ids'])
            ->get();

        if ($existing->isNotEmpty()) {
            $names = $existing->map(fn ($s) => $s->schoolClass?->name)->implode(', ');

            return back()->withInput()->withErrors([
                'class_ids' => "Term {$data['term']}, {$data['year']} already has a fee structure for: {$names}. "
                    . 'Untick those grades, or edit the existing structure.',
            ]);
        }

        $created = collect();

        DB::transaction(function () use ($data, $lines, &$created) {
            foreach ($data['class_ids'] as $classId) {
                $structure = FeeStructure::create([
                    'school_class_id' => $classId,
                    'term'            => $data['term'],
                    'year'            => $data['year'],
                    'due_date'        => $data['due_date'] ?? null,
                    'notes'           => $data['notes'] ?? null,
                ]);

                $structure->items()->createMany($lines);
                $created->push($structure);
            }
        });

        if ($created->count() === 1) {
            return redirect()->route('fee-structures.show', $created->first())
                ->with('success', 'Fee structure created. You can now generate invoices for the grade.');
        }

        return redirect()->route('fee-structures.index', ['year' => $data['year'], 'term' => $data['term']])
            ->with('success', "{$created->count()} fee structures created, one for each selected grade.");
    }

    public function show(FeeStructure $feeStructure): View
    {
        $feeStructure->load(['schoolClass.sections', 'items.feeItem']);

        $students = $this->classStudents($feeStructure);
        $invoiced = Invoice::where('fee_structure_id', $feeStructure->id)->pluck('student_id');
        $pending  = $students->reject(fn ($s) => $invoiced->contains($s->id))->values();

        $totals = Invoice::where('fee_structure_id', $feeStructure->id)
            ->where('status', 'open')
            ->selectRaw('count(*) as invoices, coalesce(sum(total), 0) as billed, coalesce(sum(paid), 0) as collected')
            ->first();

        return view('fees.structures.show', [
            'structure' => $feeStructure,
            'students'  => $students,
            'pending'   => $pending,
            'totals'    => $totals,
        ]);
    }

    public function edit(FeeStructure $feeStructure): View
    {
        $feeStructure->load(['schoolClass', 'items']);

        return view('fees.structures.edit', [
            'structure' => $feeStructure,
            'feeItems'  => FeeItem::where('is_active', true)
                ->orWhereIn('id', $feeStructure->items->pluck('fee_item_id'))
                ->orderBy('name')->get(),
            'lines'     => $this->linesFrom($feeStructure),
            'invoices'  => Invoice::where('fee_structure_id', $feeStructure->id)->where('status', 'open')->count(),
        ]);
    }

    public function update(Request $request, FeeStructure $feeStructure): RedirectResponse
    {
        $data  = $request->validate($this->rules(false), $this->messages());
        $lines = $this->cleanLines($data['lines']);

        if (collect($lines)->every(fn ($l) => $l['is_optional'])) {
            return back()->withInput()->withErrors(['lines' => 'Add at least one compulsory fee item.']);
        }

        DB::transaction(function () use ($request, $data, $lines, $feeStructure) {
            $feeStructure->update([
                'due_date' => $data['due_date'] ?? null,
                'notes'    => $data['notes'] ?? null,
            ]);

            $feeStructure->items()->delete();
            $feeStructure->items()->createMany($lines);

            if ($request->boolean('update_due_dates')) {
                Invoice::where('fee_structure_id', $feeStructure->id)
                    ->where('status', 'open')
                    ->update(['due_date' => $data['due_date'] ?? null]);
            }
        });

        return redirect()->route('fee-structures.show', $feeStructure)
            ->with('success', 'Fee structure updated. Invoices already issued keep their original amounts.');
    }

    public function destroy(FeeStructure $feeStructure): RedirectResponse
    {
        if ($feeStructure->invoices()->exists()) {
            return redirect()->route('fee-structures.show', $feeStructure)
                ->with('error', 'Invoices have already been generated from this structure, so it cannot be deleted.');
        }

        $feeStructure->delete();

        return redirect()->route('fee-structures.index')->with('success', 'Fee structure deleted.');
    }

    /**
     * Invoice every active learner in the grade who has no invoice yet.
     */
    public function generate(Request $request, FeeStructure $feeStructure): RedirectResponse
    {
        $request->validate(['section_id' => ['nullable', 'integer']]);

        $feeStructure->load(['schoolClass.sections', 'items.feeItem']);

        if ($feeStructure->items->where('is_optional', false)->isEmpty()) {
            return back()->with('error', 'Add at least one compulsory fee item before generating invoices.');
        }

        $students = $this->classStudents($feeStructure, $request->input('section_id'));
        $invoiced = Invoice::where('fee_structure_id', $feeStructure->id)->pluck('student_id');
        $pending  = $students->reject(fn ($s) => $invoiced->contains($s->id))->values();

        if ($pending->isEmpty()) {
            return back()->with('error', 'Every active learner here already has an invoice for this term.');
        }

        DB::transaction(function () use ($pending, $feeStructure) {
            $sequence = Invoice::nextSequence($feeStructure->year, $feeStructure->term);

            foreach ($pending as $student) {
                FeeBilling::createInvoice($student, $feeStructure, $sequence++);
            }
        });

        return redirect()->route('fee-structures.show', $feeStructure)
            ->with('success', "{$pending->count()} " . ($pending->count() === 1 ? 'invoice' : 'invoices') . ' generated.');
    }

    /* ---------------------------------------------------------------- */

    private function rules(bool $creating): array
    {
        $rules = [
            'due_date'                => ['nullable', 'date'],
            'notes'                   => ['nullable', 'string', 'max:500'],
            'lines'                   => ['required', 'array', 'min:1'],
            'lines.*.fee_item_id'     => ['required', 'distinct', 'exists:fee_items,id'],
            'lines.*.amount'          => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.is_optional'     => ['nullable'],
        ];

        if ($creating) {
            $rules += [
                'term'        => ['required', 'integer', 'between:1,3'],
                'year'        => ['required', 'integer', 'between:2020,2100'],
                'class_ids'   => ['required', 'array', 'min:1'],
                'class_ids.*' => ['exists:school_classes,id'],
            ];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'lines.required'                => 'Add at least one fee item.',
            'lines.*.fee_item_id.required'  => 'Choose a fee item for every row.',
            'lines.*.fee_item_id.distinct'  => 'Each fee item can only be used once in a structure.',
            'lines.*.amount.required'       => 'Enter an amount for every fee item.',
            'class_ids.required'            => 'Select at least one grade.',
        ];
    }

    private function cleanLines(array $lines): array
    {
        return collect($lines)->map(fn ($row) => [
            'fee_item_id' => (int) $row['fee_item_id'],
            'amount'      => round((float) $row['amount'], 2),
            'is_optional' => ! empty($row['is_optional']),
        ])->values()->all();
    }

    private function linesFrom(FeeStructure $structure): array
    {
        return $structure->items->map(fn ($i) => [
            'fee_item_id' => $i->fee_item_id,
            'amount'      => $i->amount,
            'is_optional' => $i->is_optional,
        ])->values()->all();
    }

    private function classes()
    {
        return SchoolClass::all()->sortBy('name', SORT_NATURAL)->values();
    }

    /**
     * "year-term" => [class ids that already have a structure]
     */
    private function takenMap(): array
    {
        return FeeStructure::get(['school_class_id', 'term', 'year'])
            ->groupBy(fn ($s) => $s->year . '-' . $s->term)
            ->map(fn ($group) => $group->pluck('school_class_id')->values())
            ->all();
    }

    private function classStudents(FeeStructure $structure, $sectionId = null)
    {
        $structure->loadMissing('schoolClass.sections');

        return Student::with('section')
            ->whereIn('section_id', $structure->schoolClass->sections->pluck('id'))
            ->when($sectionId, fn ($q, $id) => $q->where('section_id', $id))
            ->where('status', 'active')
            ->orderBy('first_name')->orderBy('last_name')
            ->get();
    }
}