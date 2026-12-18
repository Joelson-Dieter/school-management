<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\NotificationMessage;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Teacher;
use App\Support\Notify\AnnouncementReview;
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

        // Leaders see everything except other people's unsent drafts
        $visible = fn ($q) => $q->when(
            $ctx['full'],
            fn ($w) => $w->where(fn ($x) => $x->where('created_by', auth()->id())->orWhere('status', '!=', 'draft')),
            fn ($w) => $w->where('created_by', auth()->id())
        );

        $announcements = Announcement::with('author')
            ->withCount([
                'messages as sent_count'   => fn ($q) => $q->whereIn('status', ['sent', 'delivered']),
                'messages as failed_count' => fn ($q) => $q->where('status', 'failed'),
                'messages as queued_count' => fn ($q) => $q->whereIn('status', ['queued', 'sending']),
            ])
            ->tap($visible)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = Announcement::query()->tap($visible)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('announcements.index', [
            'announcements' => $announcements,
            'ctx'           => $ctx,
            'counts'        => $counts,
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
            ->with('success', AnnouncementReview::needsApproval()
                ? 'Saved as a draft. Check the preview, then submit it for approval.'
                : 'Saved as a draft. Check the preview, then send.');
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $ctx = $this->context();
        $this->authorizeAnnouncement($announcement, $ctx);

        $announcement->load(['author', 'reviewer']);

        $owner   = $this->isOwner($announcement);
        $preview = in_array($announcement->status, ['draft', 'returned', 'pending'], true);

        $common = [
            'announcement'  => $announcement,
            'ctx'           => $ctx,
            'owner'         => $owner,
            'needsApproval' => AnnouncementReview::needsApproval(),
            'canEdit'       => $owner && in_array($announcement->status, ['draft', 'returned'], true),
            'canWithdraw'   => $owner && $announcement->status === 'pending',
            'canReview'     => $ctx['full'] && ! $owner && $announcement->status === 'pending',
        ];

        if ($preview) {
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

            return view('announcements.show', $common + [
                'draft'        => true,
                'plan'         => $plan,
                'sampleSms'    => $announcement->usesChannel('sms') ? $sample('sms') : null,
                'sampleEmail'  => $announcement->usesChannel('email') ? $sample('email') : null,
                'cost'         => $cost,
                'driver'       => SmsGateway::driver(),
                'held'         => ! $announcement->urgent && Notifier::quiet($announcement->send_at ?? now()),
                'limitReached' => $owner && $this->limitReached($announcement, $ctx),
            ]);
        }

        return view('announcements.show', $common + [
            'draft'    => false,
            'progress' => Announcer::progress($announcement),
            'messages' => $announcement->messages()->with('student')->orderBy('id')->paginate(25)->withQueryString(),
            'alive'    => NotifySettings::schedulerAlive(),
        ]);
    }

    public function edit(Announcement $announcement): View|RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeOwner($announcement);

        if (! in_array($announcement->status, ['draft', 'returned'], true)) {
            return redirect()->route('announce.show', $announcement)
                ->with('error', $announcement->status === 'pending'
                    ? 'This announcement is waiting for approval. Withdraw it first if you want to change it.'
                    : 'Only drafts can be edited. Use it as a template for a new announcement instead.');
        }

        return view('announcements.form', compact('announcement', 'ctx'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeOwner($announcement);

        if (! in_array($announcement->status, ['draft', 'returned'], true)) {
            return redirect()->route('announce.show', $announcement)->with('error', 'This announcement can no longer be edited.');
        }

        $announcement->update($this->validated($request, $ctx));

        return redirect()->route('announce.show', $announcement)
            ->with('success', AnnouncementReview::needsApproval()
                ? 'Saved. Check the preview, then submit it for approval.'
                : 'Draft updated. Check the preview, then send.');
    }

    /* ================================================================
     |  Sending directly (administrators, the headteacher, or approval switched off)
     * ================================================================ */

    public function send(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeOwner($announcement);

        if (! in_array($announcement->status, ['draft', 'returned'], true)) {
            return redirect()->route('announce.show', $announcement)->with('error', 'This announcement has already been sent or submitted.');
        }

        if (AnnouncementReview::needsApproval()) {
            return back()->with('error', 'Announcements from class teachers are checked by the headteacher first. Use Submit for Approval.');
        }

        if ($this->limitReached($announcement, $ctx)) {
            return back()->with('error', $this->limitMessage());
        }

        if (! $this->reachable($announcement)) {
            return back()->with('error', $this->unreachableMessage());
        }

        // Counts towards a class teacher's daily limit
        if (! $ctx['full'] && ! $announcement->submitted_at?->isToday()) {
            $announcement->update(['submitted_at' => now()]);
        }

        $result = Announcer::publish($announcement);

        if ($result['already']) {
            return redirect()->route('announce.show', $announcement);
        }

        $this->flushFirst($result);

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Announcement ' . $this->sentMessage($announcement->refresh(), $result));
    }

    /* ================================================================
     |  Approval
     * ================================================================ */

    public function submit(Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        $this->authorizeOwner($announcement);

        if (! AnnouncementReview::needsApproval()) {
            return back()->with('error', 'Announcements do not need approval. Use Send instead.');
        }

        if (! in_array($announcement->status, ['draft', 'returned'], true)) {
            return redirect()->route('announce.show', $announcement)->with('error', 'This announcement has already been submitted.');
        }

        if ($this->limitReached($announcement, $ctx)) {
            return back()->with('error', $this->limitMessage());
        }

        if (! $this->reachable($announcement)) {
            return back()->with('error', $this->unreachableMessage());
        }

        AnnouncementReview::submit($announcement);

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Submitted to the headteacher for approval. You will be told when it is decided. Parents see nothing until it is approved.');
    }

    public function withdraw(Announcement $announcement): RedirectResponse
    {
        $this->context();
        $this->authorizeOwner($announcement);

        if ($announcement->status !== 'pending') {
            return back()->with('error', 'This announcement is no longer waiting for approval.');
        }

        AnnouncementReview::withdraw($announcement);

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Withdrawn. It is a draft again, so you can edit it and submit it when you are ready.');
    }

    public function approve(Request $request, Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        abort_unless($ctx['full'] && ! $this->isOwner($announcement), 403);

        $data = $request->validate([
            'title'   => ['nullable', 'string', 'max:150'],
            'body'    => ['nullable', 'string', 'max:1000'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        if ($announcement->status !== 'pending') {
            return redirect()->route('announce.show', $announcement)
                ->with('error', 'This announcement is no longer waiting for approval. Someone else may have decided it.');
        }

        // Optional corrections to the wording
        $edits = [];

        if (filled($data['title'] ?? null) && trim($data['title']) !== $announcement->title) {
            $edits['title'] = trim($data['title']);
        }

        if (filled($data['body'] ?? null) && trim($data['body']) !== $announcement->body) {
            $edits['body'] = trim($data['body']);
        }

        if ($edits) {
            $this->checkText($edits['title'] ?? $announcement->title, $edits['body'] ?? $announcement->body);
        }

        if (! $this->reachable($announcement)) {
            return back()->with('error', 'Nobody can be reached by SMS or email any more. Return it to the teacher, or add phone numbers and emails first.');
        }

        $outcome = AnnouncementReview::approve($announcement, $request->user(), $edits, $data['comment'] ?? null);

        if (! $outcome['ok']) {
            return redirect()->route('announce.show', $announcement)->with('error', $outcome['reason']);
        }

        $this->flushFirst($outcome['result']);

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Approved and ' . $this->sentMessage($outcome['announcement'], $outcome['result']) . ' The teacher has been told.');
    }

    public function giveBack(Request $request, Announcement $announcement): RedirectResponse
    {
        $ctx = $this->context();
        abort_unless($ctx['full'] && ! $this->isOwner($announcement), 403);

        $data = $request->validate([
            'comment' => ['required', 'string', 'max:500'],
        ], ['comment.required' => 'Tell the teacher what to change.']);

        if (! AnnouncementReview::giveBack($announcement, $request->user(), $data['comment'])) {
            return redirect()->route('announce.show', $announcement)
                ->with('error', 'This announcement is no longer waiting for approval. Someone else may have decided it.');
        }

        return redirect()->route('announce.show', $announcement)
            ->with('success', 'Returned to the teacher with your comment. Nothing was sent to parents.');
    }

    /* ================================================================
     |  After sending
     * ================================================================ */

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
        $this->context();
        $this->authorizeOwner($announcement);

        if (! in_array($announcement->status, ['draft', 'returned'], true)) {
            return back()->with('error', $announcement->status === 'pending'
                ? 'Withdraw it first, then you can delete the draft.'
                : 'Only drafts can be deleted. A sent announcement can be cancelled instead.');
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

    private function isOwner(Announcement $announcement): bool
    {
        return (int) $announcement->created_by === (int) auth()->id();
    }

    /**
     * Owners see their own announcements. Leaders see everything except other people's unsent drafts.
     */
    private function mayOpen(Announcement $announcement, array $ctx): bool
    {
        return $this->isOwner($announcement) || ($ctx['full'] && $announcement->status !== 'draft');
    }

    private function authorizeAnnouncement(Announcement $announcement, array $ctx): void
    {
        abort_unless($this->mayOpen($announcement, $ctx), 403);
    }

    private function authorizeOwner(Announcement $announcement): void
    {
        abort_unless($this->isOwner($announcement), 403, 'Only the person who wrote this announcement can do that.');
    }

    /**
     * Class teachers may send or submit a limited number each day. A resubmission is not counted twice.
     */
    private function submittedToday(): int
    {
        return Announcement::where('created_by', auth()->id())->whereDate('submitted_at', today())->count();
    }

    private function limitReached(Announcement $announcement, array $ctx): bool
    {
        return ! $ctx['full']
            && ! $announcement->submitted_at?->isToday()
            && $this->submittedToday() >= Announcer::TEACHER_DAILY_LIMIT;
    }

    private function limitMessage(): string
    {
        return 'You have reached today\'s limit of ' . Announcer::TEACHER_DAILY_LIMIT . ' announcements. Please try again tomorrow, or ask the headteacher to send it.';
    }

    /**
     * Somebody can receive it: by SMS or email, or it is for the notice board only.
     */
    private function reachable(Announcement $announcement): bool
    {
        $portalOnly = ! $announcement->usesChannel('sms') && ! $announcement->usesChannel('email');

        if ($portalOnly) {
            return true;
        }

        $plan = Announcer::plan($announcement);

        return $plan['sms']->isNotEmpty() || $plan['email']->isNotEmpty();
    }

    private function unreachableMessage(): string
    {
        return 'Nobody can be reached by SMS or email. Add the notice board as a channel, or add phone numbers and emails for the parents first.';
    }

    /**
     * A few go out straight away so the sender sees it working. The scheduler sends the rest.
     */
    private function flushFirst(array $result): void
    {
        Notifier::flushLater(
            $result['messages']->filter(fn ($m) => ! $m->send_after || $m->send_after->lte(now()))->take(30)
        );
    }

    private function sentMessage(Announcement $announcement, array $result): string
    {
        $parts = [];

        if ($result['sms']) {
            $parts[] = $result['sms'] . ' SMS';
        }

        if ($result['email']) {
            $parts[] = $result['email'] . ' email';
        }

        if ($announcement->usesChannel('portal')) {
            $parts[] = 'the notice board';
        }

        $when = $announcement->send_at && $announcement->send_at->isFuture()
            ? ' Scheduled for ' . $announcement->send_at->format('d M, H:i') . '.'
            : '';

        return 'published to ' . (implode(', ', $parts) ?: 'nobody') . '.' . $when
            . ($result['messages']->count() > 30 ? ' The rest go out over the next few minutes.' : '');
    }

    /**
     * Only known placeholders, and no [bracketed] gaps left from a quick-start draft.
     */
    private function checkText(string $title, string $body): void
    {
        $text = $title . ' ' . $body;

        preg_match_all('/\{(\w+)\}/', $text, $found);
        $unknown = array_diff(array_unique($found[1]), Announcer::PLACEHOLDERS);

        if ($unknown) {
            throw ValidationException::withMessages([
                'body' => 'Unknown placeholder {' . implode('}, {', $unknown) . '}. You can use {parent}, {learners} and {school}.',
            ]);
        }

        if (preg_match('/\[[^\]]+\]/', $text, $gap)) {
            throw ValidationException::withMessages([
                'body' => "Replace {$gap[0]} with the real detail before saving. Square brackets mark parts you still need to fill in.",
            ]);
        }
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
            'channels.required'   => 'Choose at least one way to send it.',
            'channels.min'        => 'Choose at least one way to send it.',
            'send_at.required_if' => 'Pick the date and time to send it.',
            'send_at.after'       => 'The scheduled time must be in the future.',
        ]);

        $this->checkText($data['title'], $data['body']);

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