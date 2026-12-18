<?php

namespace App\Http\Controllers;

use App\Models\LessonPlan;
use App\Models\RemedialGroup;
use App\Models\Requisition;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Support\ExpenseNotices;
use App\Support\Finance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $user   = $request->user();
        $leader = $user->hasAnyRole(['admin', 'headteacher', 'bursar']);

        $mine = fn ($q) => $q->when(! $leader, fn ($w) => $w->where('user_id', $user->id));

        return view('requisitions.index', [
            'requisitions' => Requisition::with('requester')->tap($mine)
                ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
                ->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts'       => Requisition::query()->tap($mine)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'leader'       => $leader,
            'canBuy'       => $user->hasAnyRole(['admin', 'bursar']),
        ]);
    }

    public function create(Request $request): View
    {
        $req = new Requisition();
        $rows = null;

        if ($request->filled('lesson_plan')) {
            $plan = LessonPlan::with('subject', 'schoolClass')->find($request->input('lesson_plan'));

            if ($plan) {
                $req->fill([
                    'title' => 'Resources for: ' . $plan->title, 'subject_id' => $plan->subject_id, 'school_class_id' => $plan->school_class_id,
                    'lesson_plan_id' => $plan->id, 'reason' => $plan->resources ? "Learning resources in the lesson plan:\n" . $plan->resources : null,
                    'needed_by' => $plan->lesson_date->isFuture() ? $plan->lesson_date : null,
                ]);
            }
        }

        if ($request->filled('remedial_group')) {
            $group = RemedialGroup::find($request->input('remedial_group'));

            if ($group) {
                $req->fill(['title' => 'Materials for: ' . $group->name, 'subject_id' => $group->subject_id, 'school_class_id' => $group->school_class_id, 'remedial_group_id' => $group->id]);
            }
        }

        return view('requisitions.form', [
            'requisition' => $req, 'rows' => $rows,
            'subjects'    => Subject::orderBy('name')->get(),
            'classes'     => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user  = $request->user();
        $lines = $this->lines($request);

        $data = $request->validate([
            'title'             => ['required', 'string', 'max:200'],
            'reason'            => ['nullable', 'string', 'max:3000'],
            'needed_by'         => ['nullable', 'date', 'after_or_equal:today'],
            'subject_id'        => ['nullable', 'exists:subjects,id'],
            'school_class_id'   => ['nullable', 'exists:school_classes,id'],
            'lesson_plan_id'    => ['nullable', 'exists:lesson_plans,id'],
            'remedial_group_id' => ['nullable', 'exists:remedial_groups,id'],
        ], ['needed_by.after_or_equal' => 'The date needed cannot be in the past.']);

        if (! $lines) {
            throw ValidationException::withMessages(['items' => 'List at least one item you need.']);
        }

        $requisition = Requisition::create($data + [
            'user_id' => $user->id, 'status' => 'pending', 'estimated_total' => round(array_sum(array_column($lines, 'amount')), 2),
        ]);

        $requisition->update(['number' => 'REQ-' . now()->year . '-' . str_pad((string) $requisition->id, 5, '0', STR_PAD_LEFT)]);

        foreach ($lines as $line) {
            $requisition->items()->create($line);
        }

        ExpenseNotices::email(Finance::approvers(), "Request for materials: {$requisition->number}",
            "{$user->name} has asked for \"{$requisition->title}\" (about KES " . number_format((float) $requisition->estimated_total, 2) . ").\n\nReview it here:\n" . route('requisitions.show', $requisition));

        return redirect()->route('requisitions.show', $requisition)
            ->with('success', "Submitted as {$requisition->number}. The headteacher has been told, and you will hear when it is decided.");
    }

    public function show(Request $request, Requisition $requisition): View
    {
        $user = $request->user();

        abort_unless($user->hasAnyRole(['admin', 'headteacher', 'bursar']) || (int) $requisition->user_id === (int) $user->id, 403);

        $requisition->load(['requester', 'reviewer', 'items', 'subject', 'schoolClass', 'lessonPlan', 'remedialGroup', 'expenses']);

        return view('requisitions.show', [
            'requisition' => $requisition,
            'owner'       => (int) $requisition->user_id === (int) $user->id,
            'canReview'   => $user->hasAnyRole(['admin', 'headteacher']) && ((int) $requisition->user_id !== (int) $user->id || $user->hasRole('admin')),
            'canBuy'      => $user->hasAnyRole(['admin', 'bursar']),
            'leader'      => $user->hasAnyRole(['admin', 'headteacher', 'bursar']),
        ]);
    }

    public function approve(Request $request, Requisition $requisition): RedirectResponse
    {
        if ($requisition->status !== 'pending') {
            return back()->with('error', 'This request is no longer waiting.');
        }

        $user = $request->user();

        if ((int) $requisition->user_id === (int) $user->id && ! $user->hasRole('admin')) {
            return back()->with('error', 'Someone else must approve your own request.');
        }

        $requisition->update(['status' => 'approved', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'review_note' => trim((string) $request->input('note', '')) ?: null]);

        ExpenseNotices::email(ExpenseNotices::to($requisition->requester), "Request approved: {$requisition->number}",
            "{$user->name} approved your request \"{$requisition->title}\". The bursar will buy it." . ($requisition->review_note ? "\n\nComment: {$requisition->review_note}" : ''));

        ExpenseNotices::email(Finance::bursars(), "Approved request to buy: {$requisition->number}",
            "\"{$requisition->title}\" (about KES " . number_format((float) $requisition->estimated_total, 2) . ") is approved and waiting to be bought:\n" . route('requisitions.show', $requisition));

        return back()->with('success', 'Approved. The bursar has been told to buy it.');
    }

    public function reject(Request $request, Requisition $requisition): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:300']], ['note.required' => 'Tell them why, or what to change.']);

        if ($requisition->status !== 'pending') {
            return back()->with('error', 'This request is no longer waiting.');
        }

        $requisition->update(['status' => 'rejected', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'review_note' => $data['note']]);

        ExpenseNotices::email(ExpenseNotices::to($requisition->requester), "Request returned: {$requisition->number}",
            "{$request->user()->name} returned your request \"{$requisition->title}\":\n\n{$data['note']}");

        return back()->with('success', 'Returned to the person who asked, with your comment.');
    }

    public function cancel(Request $request, Requisition $requisition): RedirectResponse
    {
        abort_unless((int) $requisition->user_id === (int) $request->user()->id || $request->user()->hasRole('admin'), 403);

        if (! in_array($requisition->status, ['pending', 'rejected'], true)) {
            return back()->with('error', 'This request cannot be cancelled now.');
        }

        $requisition->update(['status' => 'cancelled']);

        return back()->with('success', 'Request cancelled.');
    }

    /* ---------------------------------------------------------------- */

    private function lines(Request $request): array
    {
        return collect((array) $request->input('items', []))
            ->map(fn ($r) => [
                'description' => trim((string) ($r['description'] ?? '')),
                'quantity'    => max(0.01, (float) ($r['quantity'] ?? 1)),
                'unit_price'  => max(0, (float) ($r['unit_price'] ?? 0)),
            ])
            ->filter(fn ($r) => $r['description'] !== '')
            ->map(fn ($r) => $r + ['amount' => round($r['quantity'] * $r['unit_price'], 2)])
            ->values()->all();
    }
}