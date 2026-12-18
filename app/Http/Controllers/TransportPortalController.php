<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\TransportEnrolment;
use App\Models\TransportSkip;
use App\Support\Transport\Transport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TransportPortalController extends Controller
{
    private function child(Request $request, int $studentId): Student
    {
        return Student::with('section.schoolClass')->whereHas('guardians', fn ($q) => $q->where('users.id', $request->user()->id))->findOrFail($studentId);
    }

    public function apply(Request $request, int $student): View
    {
        $s = $this->child($request, $student);

        return view('portal.transport', ['student' => $s, 'card' => Transport::childCard($s)]);
    }

    public function applyStore(Request $request, int $student): RedirectResponse
    {
        $s = $this->child($request, $student);

        $d = $request->validate(['mode' => ['required', Rule::in(array_keys(TransportEnrolment::MODES))], 'days' => ['nullable', 'array'], 'days.*' => ['integer', 'between:1,7'],
            'note' => ['required', 'string', 'min:5', 'max:300'], 'start_date' => ['nullable', 'date', 'after_or_equal:today']], ['note.required' => 'Tell us where the learner should be picked up and dropped off.']);

        try {
            Transport::apply($s, $d, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('dashboard')->with('success', 'Thank you. Your application was sent. The school will confirm the route and stop.');
    }

    public function skip(Request $request, int $student): RedirectResponse
    {
        $s = $this->child($request, $student);

        $d = $request->validate(['date' => ['required', 'date'], 'direction' => ['required', 'in:am,pm,both'], 'reason' => ['nullable', 'string', 'max:150']]);

        try {
            Transport::skip($s, Carbon::parse($d['date']), $d['direction'], $d['reason'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Thank you. The driver will not wait for {$s->first_name}.");
    }

    public function unskip(Request $request, int $student, TransportSkip $skip): RedirectResponse
    {
        $s = $this->child($request, $student);

        abort_unless($skip->student_id === $s->id, 404);

        try {
            Transport::unskip($skip);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$s->first_name} is back on the bus list.");
    }
}