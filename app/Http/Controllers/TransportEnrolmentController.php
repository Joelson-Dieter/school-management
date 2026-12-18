<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TransportBilling;
use App\Models\TransportEnrolment;
use App\Models\TransportPicker;
use App\Models\TransportRoute;
use App\Models\TransportSkip;
use App\Support\FeeBilling;
use App\Support\Transport\Transport;
use App\Support\Transport\TransportFees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransportEnrolmentController extends Controller
{
    public function index(Request $request): View
    {
        $rows = TransportEnrolment::with(['student.section.schoolClass', 'route', 'pickup', 'drop', 'requester'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s), fn ($q) => $q->whereIn('status', ['pending', 'active', 'paused']))
            ->when($request->input('route'), fn ($q, $r) => $q->where('route_id', $r))
            ->when($request->input('q'), fn ($q, $s) => $q->whereHas('student', fn ($st) => $st->where('first_name', 'like', "%{$s}%")->orWhere('last_name', 'like', "%{$s}%")->orWhere('admission_no', 'like', "%{$s}%")))
            ->orderByRaw("field(status, 'pending', 'active', 'paused', 'ended', 'declined')")->latest('id')->paginate(25)->withQueryString();

        return view('transport.enrolments', ['rows' => $rows, 'routes' => TransportRoute::orderBy('name')->get(), 'canManage' => $request->user()->hasAnyRole(['admin', 'transport']),
            'pending' => TransportEnrolment::where('status', 'pending')->count()]);
    }

    /** Quick enrol: a route and stop, then tick the learners */
    public function create(Request $request): View
    {
        $classId = (int) $request->input('class');

        $students = $classId ? Student::with('section.schoolClass')->where('status', 'active')->whereHas('section', fn ($q) => $q->where('school_class_id', $classId))->orderBy('first_name')->get() : collect();

        $on = TransportEnrolment::whereIn('student_id', $students->pluck('id'))->whereIn('status', ['pending', 'active', 'paused'])->pluck('route_id', 'student_id');

        return view('transport.enrol_form', [
            'routes' => TransportRoute::with('routeStops')->where('active', true)->orderBy('name')->get(), 'classes' => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'classId' => $classId, 'students' => $students, 'on' => $on, 'routeId' => (int) $request->input('route'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'route_id' => ['required', 'exists:transport_routes,id'], 'pickup_stop_id' => ['required', 'exists:transport_stops,id'], 'drop_stop_id' => ['nullable', 'exists:transport_stops,id'],
            'mode' => ['required', Rule::in(array_keys(TransportEnrolment::MODES))], 'days' => ['nullable', 'array'], 'days.*' => ['integer', 'between:1,7'], 'fee' => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'], 'students' => ['required', 'array', 'min:1'], 'students.*' => ['exists:students,id'],
        ], ['students.required' => 'Tick at least one learner.', 'pickup_stop_id.required' => 'Choose the stop.']);

        $ok = 0;
        $problems = [];

        foreach ($d['students'] as $id) {
            try {
                Transport::enrol($d + ['student_id' => $id], $request->user());
                $ok++;
            } catch (RuntimeException $e) {
                $problems[] = $e->getMessage();
            }
        }

        return redirect()->route('transport.enrolments')->with($ok ? 'success' : 'error', ($ok ? "{$ok} " . ($ok === 1 ? 'learner was' : 'learners were') . ' enrolled. ' : '') . implode(' ', array_slice($problems, 0, 4)));
    }

    public function edit(TransportEnrolment $enrolment): View
    {
        $enrolment->load(['student.section.schoolClass', 'student.guardians']);

        return view('transport.enrolment', [
            'e' => $enrolment, 'routes' => TransportRoute::with('routeStops')->where('active', true)->orderBy('name')->get(), 'pickers' => TransportPicker::where('student_id', $enrolment->student_id)->orderBy('name')->get(),
            'skips' => TransportSkip::where('student_id', $enrolment->student_id)->whereDate('skip_date', '>=', today())->orderBy('skip_date')->get(),
            'billings' => TransportBilling::where('enrolment_id', $enrolment->id)->orderByDesc('year')->orderByDesc('term')->get(),
        ]);
    }

    public function update(Request $request, TransportEnrolment $enrolment): RedirectResponse
    {
        $d = $this->details($request);

        try {
            if ($enrolment->status === 'pending') {
                Transport::approve($enrolment, $d + ['note' => $request->input('note')], $request->user());
                $message = 'Approved. The family has been told.';
            } else {
                Transport::checkStop($d['route_id'], $d['pickup_stop_id'] ?? null);
                Transport::checkStop($d['route_id'], $d['drop_stop_id'] ?? null);

                $enrolment->update(['route_id' => $d['route_id'], 'pickup_stop_id' => $d['pickup_stop_id'] ?? null, 'drop_stop_id' => $d['drop_stop_id'] ?? ($d['pickup_stop_id'] ?? null), 'mode' => $d['mode'],
                    'days' => Transport::days($d['days'] ?? null), 'fee' => $d['fee'] ?? $enrolment->fee, 'fee_note' => $request->input('fee_note')]);

                $message = 'Updated. Trips that have not started will use the new stops.';

                foreach (\App\Models\TransportTrip::whereDate('trip_date', '>=', today())->where('status', 'scheduled')->where('route_id', $enrolment->route_id)->get() as $trip) {
                    Transport::syncBoardings($trip);
                }
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('transport.enrolments')->with('success', $message);
    }

    public function decline(Request $request, TransportEnrolment $enrolment): RedirectResponse
    {
        $d = $request->validate(['note' => ['required', 'string', 'max:200']], ['note.required' => 'Tell the family why, so they can plan.']);

        Transport::decline($enrolment, $d['note'], $request->user());

        return redirect()->route('transport.enrolments')->with('success', 'Declined. The family has been told.');
    }

    public function status(Request $request, TransportEnrolment $enrolment): RedirectResponse
    {
        $d = $request->validate(['status' => ['required', 'in:active,paused,ended']]);

        Transport::setStatus($enrolment, $d['status']);

        return back()->with('success', ['active' => 'Resumed.', 'paused' => 'Paused. The learner is left off new trips until you resume.', 'ended' => 'Ended. The learner has left the school bus.'][$d['status']]);
    }

    /* ================================================================
     |  People who may collect a learner
     * ================================================================ */

    public function pickerStore(Request $request, Student $student): RedirectResponse
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30'], 'relationship' => ['nullable', 'string', 'max:60'], 'note' => ['nullable', 'string', 'max:150']]);

        TransportPicker::create($d + ['student_id' => $student->id, 'active' => true]);

        return back()->with('success', 'Added. They appear on the driver\'s list.');
    }

    public function pickerDestroy(TransportPicker $picker): RedirectResponse
    {
        $picker->delete();

        return back()->with('success', 'Removed.');
    }

    /* ================================================================
     |  Billing
     * ================================================================ */

    public function billing(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        return view('transport.billing', ['rows' => TransportFees::preview($term, $year), 'term' => $term, 'year' => $year, 'item' => TransportFees::feeItem()]);
    }

    public function billingPost(Request $request): RedirectResponse
    {
        $d = $request->validate(['term' => ['required', 'integer', 'between:1,3'], 'year' => ['required', 'integer', 'between:2020,2100'], 'amount' => ['required', 'array'], 'amount.*' => ['nullable', 'numeric', 'min:0'], 'pick' => ['required', 'array', 'min:1']],
            ['pick.required' => 'Tick at least one learner to bill.']);

        $amounts = collect($d['pick'])->mapWithKeys(fn ($on, $id) => [(int) $id => (float) ($d['amount'][$id] ?? 0)])->all();

        try {
            $r = TransportFees::post((int) $d['term'], (int) $d['year'], $amounts, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$r['billed']} " . ($r['billed'] === 1 ? 'learner was' : 'learners were') . ' billed. The transport fee is now on their term invoice.');
    }

    public function billingUndo(TransportBilling $billing): RedirectResponse
    {
        try {
            TransportFees::undo($billing);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The charge was taken off the invoice.');
    }

    private function details(Request $request): array
    {
        return $request->validate([
            'route_id' => ['required', 'exists:transport_routes,id'], 'pickup_stop_id' => ['nullable', 'exists:transport_stops,id'], 'drop_stop_id' => ['nullable', 'exists:transport_stops,id'],
            'mode' => ['required', Rule::in(array_keys(TransportEnrolment::MODES))], 'days' => ['nullable', 'array'], 'days.*' => ['integer', 'between:1,7'], 'fee' => ['nullable', 'numeric', 'min:0'], 'start_date' => ['nullable', 'date'],
        ]);
    }
}