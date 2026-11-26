<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\NotificationMessage;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Teacher;
use App\Support\Notify\Announcer;
use App\Support\Notify\Notifier;
use App\Support\Notify\NotifySettings;
use App\Support\Notify\SmsGateway;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $ctx = $this->context();

        $announcements = Announcement::with('author')
            ->withCount([
                'messages as sent_count'   => fn ($q) => $q->whereIn('status', ['sent', 'delivered']),
                'messages as failed_count' => fn ($q) => $q->where('status', 'failed'),
                'messages as queued_count' => fn ($q) => $q->whereIn('status', ['queued', 'sending']),
            ])
            ->when(! $ctx['full'], fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'ctx'           => $ctx,
        ]);
    }

    public function create(Request $request): View
    {
        $ctx = $this->context();

        $announcement = new Announcement([
            'audience_type' => $ctx['full'] ? 'all' : 'sections',
            'channels'      => ['sms', 'portal'],
        ]);

        // "Use as template": start from an earlier announcement
        if ($request->filled('from')) {
            $source = Announcement::find($request->input('from'));

            if ($source && $this->mayOpen($source, $ctx)) {
                $announcement->fill([
                    'title'         => $source->title,
                    'body'          => $source->body,
                    'channels'      => $source->channels,
                    'audience_type' => $ctx['full'] ? $source->audience_type : 'sections',
                    'audience_ids'  => $ctx['full'] ? $source->audience_ids : [],
                ]);
            }
        }

        return view('announcements.form', compact('announcement', 'ctx'));
    }

    public function store(Request $request): RedirectResponse
    {
        $ctx  = $this->context();
        $data = $this->validated($request, $ctx);

        $announcement = Announcement::create($data + [
            'status'       => 'draft',
            'created_by'   => auth()->id(),
            'sender_label' => $this->senderLabel($ctx),
        ]);

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Saved as a draft. Check the preview below, then send.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        $announcement->load('author');

        if ($announcement->status === 'draft') {
            $plan = Announcer::plan($announcement);

            $sample = function (string $channel) use ($announcement, $plan) {
                $t = $plan[$channel]->first();

                return Announcer::render(
                    $announcement,
                    $channel,
                    $t['name'] ?? 'Mrs. Wanjiku',
                    isset($t) ? Announcer::names($t['learners']) : 'Amina'
                );
            };

            $cost = config('notify.sms_cost') !== null && config('notify.sms_cost') !== ''
                ? round($plan['parts'] * (float) config('notify.sms_cost'), 2)
                : null;

            return view('announcements.show', [
                'announcement' => $announcement,
                'ctx'          => $ctx,
                'draft'        => true,
                'plan'         => $plan,
                'sampleSms'    => $announcement->usesChannel('sms') ? $sample('sms') : null,
                'sampleEmail'  => $announcement->usesChannel('email') ? $sample('email') : null,
                'cost'         => $cost,
                'driver'       => SmsGateway::driver(),
                'held'         => ! $announcement->urgent && Notifier::quiet($announcement->send_at ?? now()),
                'limit'        => ! $ctx['full'] ? $this->sentToday() : null,
            ]);
        }

        $progress = Announcer::progress($announcement);

        return view('announcements.show', [
            'announcement' => $announcement,
            'ctx'          => $ctx,
            'draft'        => false,
            'progress'     => $progress,
            'messages'     => $announcement->messages()->with('student')->orderBy('id')->paginate(25)->withQueryString(),
            'alive'        => NotifySettings::schedulerAlive(),
        ]);
    }

    public function edit(Announcement $announcement): View|RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        if ($announcement->status !== 'draft') {
            return redirect()->route('announce.show', $announcement)
                ->with('error', 'Only drafts can be edited. Use it as a template for a new announcement instead.');
        }

        return view('announcements.form', compact('announcement', 'ctx'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        if ($announcement->status !== 'draft') {
            return redirect()->route('announce.show', $announcement)->with('error', 'This announcement can no longer be edited.');
        }

        $announcement->update($this->validated($request, $ctx));

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Draft updated. Check the preview, then send.');
    }

    public function send(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        if ($announcement->status !== 'draft') {
            return redirect()->route('announce.show', $announcement)->with('error', 'This announcement has already been sent.');
        }

        if (! $ctx['full'] && $this->sentToday() >= Announcer::TEACHER_DAILY_LIMIT) {
            return back()->with('error', 'You have reached today\'s limit of ' . Announcer::TEACHER_DAILY_LIMIT . ' announcements. Please try again tomorrow, or ask the headteacher to send it.');
        }

        $plan       = Announcer::plan($announcement);
        $portalOnly = ! $announcement->usesChannel('sms') && ! $announcement->usesChannel('email');

        if (! $portalOnly && $plan['sms']->isEmpty() && $plan['email']->isEmpty()) {
            return back()->with('error', 'Nobody can be reached by SMS or email. Add the notice board as a channel, or add phone numbers and emails for the parents first.');
        }

        $result = Announcer::publish($announcement);

        if ($result['already']) {
            return redirect()->route('announce.show', $announcement);
        }

        // A few go out straight away so you see it working. The scheduler sends the rest.
        Notifier::flushLater(
            $result['messages']->filter(fn ($m) => ! $m->send_after || $m->send_after->lte(now()))->take(30)
        );

        $parts = [];
        if ($result['sms'])   { $parts[] = $result['sms'] . ' SMS'; }
        if ($result['email']) { $parts[] = $result['email'] . ' email'; }
        if ($announcement->usesChannel('portal')) { $parts[] = 'the notice board'; }

        $when = $announcement->refresh()->send_at && $announcement->send_at->isFuture()
            ? ' Scheduled for ' . $announcement->send_at->format('d M, H:i') . '.'
            : '';

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Announcement published to ' . (implode(', ', $parts) ?: 'nobody') . '.' . $when
                . ($result['messages']->count() > 30 ? ' The rest go out over the next few minutes.' : ''));
    }

    public function cancel(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        if ($announcement->status !== 'published') {
            return back()->with('error', 'Only a sent announcement can be cancelled.');
        }

        $stopped = Announcer::cancel($announcement);

        return back()->with('success', "Cancelled. {$stopped} unsent " . ($stopped === 1 ? 'message was' : 'messages were')
            . ' stopped, and it is no longer on the notice board. Messages already sent cannot be recalled.');
    }

    public function retry(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        $count = NotificationMessage::where('announcement_id', $announcement->id)
            ->where('status', 'failed')
            ->update(['status' => 'queued', 'attempts' => 0, 'error' => null, 'send_after' => null]);

        if ($count === 0) {
            return back()->with('error', 'There are no failed messages to retry.');
        }

        return back()->with('success', "{$count} failed " . ($count === 1 ? 'message is' : 'messages are') . ' queued again. They go out within a minute.');
    }

    /**
     * Send what is still waiting for this announcement, right now.
     */
    public function deliver(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        @set_time_limit(300);

        $ids = NotificationMessage::where('announcement_id', $announcement->id)
            ->where('status', 'queued')
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', now()))
            ->orderBy('id')
            ->limit(100)
            ->pluck('id');

        $done = 0;

        foreach ($ids as $id) {
            $message = NotificationMessage::find($id);

            if ($message && in_array(Notifier::deliver($message)->status, ['sent', 'delivered'], true)) {
                $done++;
            }
        }

        $left = NotificationMessage::where('announcement_id', $announcement->id)->where('status', 'queued')->count();

        return back()->with('success', "Sent {$done} messages." . ($left ? " {$left} still waiting (held for later or quiet hours)." : ''));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        if ($announcement->status !== 'draft') {
            return back()->with('error', 'Only drafts can be deleted. A sent announcement can be cancelled instead.');
        }

        $announcement->delete();

        return redirect()->route('announce.index')->with('success', 'Draft deleted.');
    }

    /* ---------------------------------------------------------------- */

    /**
     * What this person may do. Administrators and the headteacher can reach everyone.
     * A class teacher can only reach their own section.
     */
    private function context(): array
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['admin', 'headteacher'])) {
            return [
                'full'     => true,
                'role'     => $user->hasRole('admin') ? 'School administration' : 'Headteacher',
                'sections' => Section::with('schoolClass')->get(),
                'classes'  => SchoolClass::with('sections')->get()->sortBy('name', SORT_NATURAL)->values(),
            ];
        }

        $teacher  = Teacher::where('user_id', $user->id)->first();
        $sections = $teacher
            ? Section::with('schoolClass')->where('class_teacher_id', $teacher->id)->get()
            : collect();

        abort_if(
            $sections->isEmpty(),
            403,
            'Only class teachers can send announcements. Ask the administrator to designate you as a class teacher.'
        );

        return ['full' => false, 'role' => 'Class teacher', 'sections' => $sections, 'classes' => collect()];
    }

    private function senderLabel(array $ctx): string
    {
        $name = auth()->user()->name;

        if ($ctx['full']) {
            return "{$name}, {$ctx['role']}";
        }

        $section = $ctx['sections']->first();

        return "{$name}, Class teacher, " . trim(($section->schoolClass?->name ?? '') . ' ' . $section->name);
    }

    private function mayOpen(Announcement $announcement, array $ctx): bool
    {
        return $ctx['full'] || $announcement->created_by === auth()->id();
    }

    private function authorizeAnnouncement(Announcement $announcement, array $ctx): void
    {
        abort_unless($this->mayOpen($announcement, $ctx), 403);
    }

    private function sentToday(): int
    {
        return Announcement::where('created_by', auth()->id())
            ->where('status', '!=', 'draft')
            ->whereDate('published_at', today())
            ->count();
    }

    private function validated(Request $request, array $ctx): array
    {
        $types = $ctx['full'] ? ['all', 'grades', 'sections'] : ['sections'];

        $data = $request->validate([
            'title'         => ['required', 'string', 'max:150'],
            'body'          => ['required', 'string', 'max:1000'],
            'audience_type' => ['required', Rule::in($types)],
            'class_ids'     => ['nullable', 'array'],
            'class_ids.*'   => ['integer', 'exists:school_classes,id'],
            'section_ids'   => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'exists:sections,id'],
            'channels'      => ['required', 'array', 'min:1'],
            'channels.*'    => ['in:sms,email,portal'],
            'when'          => ['required', 'in:now,later'],
            'send_at'       => ['nullable', 'required_if:when,later', 'date', 'after:now'],
        ], [
            'channels.required' => 'Choose at least one way to send it.',
            'channels.min'      => 'Choose at least one way to send it.',
            'send_at.required_if' => 'Pick the date and time to send it.',
            'send_at.after'     => 'The scheduled time must be in the future.',
        ]);

        $text = $data['title'] . ' ' . $data['body'];

        preg_match_all('/\{(\w+)\}/', $text, $found);
        $unknown = array_diff(array_unique($found[1]), Announcer::PLACEHOLDERS);

        if ($unknown) {
            throw ValidationException::withMessages([
                'body' => 'Unknown placeholder {' . implode('}, {', $unknown) . '}. You can use {parent}, {learners} and {school}.',
            ]);
        }

        // Quick-start drafts contain [bracketed] gaps. Never send those to parents.
        if (preg_match('/\[[^\]]+\]/', $text, $gap)) {
            throw ValidationException::withMessages([
                'body' => "Replace {$gap[0]} with the real detail before saving. Square brackets mark parts you still need to fill in.",
            ]);
        }

        $ids = match ($data['audience_type']) {
            'grades'   => array_map('intval', $data['class_ids'] ?? []),
            'sections' => array_map('intval', $data['section_ids'] ?? []),
            default    => [],
        };

        if ($data['audience_type'] !== 'all' && $ids === []) {
            throw ValidationException::withMessages([
                'audience_type' => $data['audience_type'] === 'grades' ? 'Choose at least one grade.' : 'Choose at least one section.',
            ]);
        }

        // A class teacher can only ever reach their own section
        if (! $ctx['full']) {
            abort_if(array_diff($ids, $ctx['sections']->pluck('id')->all()) !== [], 403);
        }

        return [
            'title'          => trim($data['title']),
            'body'           => trim($data['body']),
            'audience_type'  => $data['audience_type'],
            'audience_ids'   => $ids ?: null,
            'audience_label' => Announcer::label($data['audience_type'], $ids),
            'channels'       => array_values(array_intersect(['sms', 'email', 'portal'], $data['channels'])),
            'urgent'         => $ctx['full'] && $request->boolean('urgent'),
            'send_at'        => $data['when'] === 'later' ? Carbon::parse($data['send_at']) : null,
        ];
    }
}