<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\Reminders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeReminderController extends Controller
{
    public function index(Request $request): View
    {
        $filters    = $this->filters($request);
        $candidates = Reminders::candidates($filters);

        return view('notifications.reminders', [
            'candidates' => $candidates,
            'filters'    => $filters,
            'classes'    => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(),
            'settings'   => NotifySettings::all(),
            'stats'      => [
                'learners' => $candidates->count(),
                'owed'     => round($candidates->sum('balance'), 2),
                'overdue'  => $candidates->where('overdue', true)->count(),
                'no_reach' => $candidates->filter(fn ($c) => $c['sms'] + $c['email'] === 0)->count(),
            ],
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'students'   => ['required', 'array', 'min:1'],
            'students.*' => ['integer'],
        ], [
            'students.required' => 'Tick at least one learner.',
            'students.min'      => 'Tick at least one learner.',
        ]);

        // Work out the list again on the server. Ticked boxes can only narrow it.
        $chosen = Reminders::candidates($this->filters($request))
            ->filter(fn ($c) => in_array($c['student']->id, array_map('intval', $data['students']), true))
            ->values();

        if ($chosen->isEmpty()) {
            return back()->with('error', 'Those learners no longer need a reminder.');
        }

        $queued = Reminders::queue($chosen, auth()->id());

        if ($queued['messages']->isEmpty()) {
            return back()->with('error', 'Nobody could be reached. The selected learners have no usable phone number or email.');
        }

        Notifier::flushLater($queued['messages']->take(100));

        $held = Notifier::sendAfterFor('fee_reminder');

        return redirect()->route('notify.reminders', $this->filters($request))
            ->with('success', "Reminders queued for {$queued['learners']} " . ($queued['learners'] === 1 ? 'learner' : 'learners')
                . " ({$queued['messages']->count()} messages)."
                . ($held ? ' They are held until ' . $held->format('H:i') . ' because of quiet hours.' : ' Sending now.'));
    }

    private function filters(Request $request): array
    {
        return array_filter([
            'school_class_id' => $request->input('school_class_id'),
            'min_balance'     => $request->input('min_balance'),
            'overdue'         => $request->boolean('overdue') ? 1 : null,
            'force'           => $request->boolean('force') ? 1 : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}