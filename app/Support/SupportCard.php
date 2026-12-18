<?php

namespace App\Support;

use App\Models\NotificationMessage;
use App\Models\RemedialMember;
use App\Models\Student;
use App\Support\Notify\SupportNotices;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What a parent may see about their child's support groups.
 * It deliberately leaves out the group's name, any marks or levels, the reason the
 * learner was chosen, the notes teachers keep, and every other learner.
 */
class SupportCard
{
    /** A finished group stays on the child's page card for this many days */
    public const KEEP_DAYS = 180;

    /** state => [label, badge class] */
    public const STATES = [
        'running'  => ['Running', 'sm-badge-transferred'],
        'starting' => ['Starting soon', 'sm-badge-transferred'],
        'finished' => ['Finished', 'sm-badge-graduated'],
    ];

    public static function enabled(): bool
    {
        return SupportNotices::enabled();
    }

    /**
     * @param  bool $all true for the details page: older finished groups and the session list
     * @return Collection<int, array>
     */
    public static function forStudent(Student $student, bool $all = false): Collection
    {
        if (! self::enabled()) {
            return collect();
        }

        $members = RemedialMember::with(['group.subject', 'group.subStrand', 'group.teacher.user'])
            ->where('student_id', $student->id)
            ->where('status', '!=', 'dropped')
            ->get()
            ->filter(fn ($m) => $m->group !== null);

        if ($members->isEmpty()) {
            return collect();
        }

        // Which groups the parents have been told about, and sent a progress note for
        $told  = [];
        $noted = [];

        $messages = NotificationMessage::where('student_id', $student->id)
            ->whereIn('type', ['support_joined', 'support_progress'])
            ->whereNotIn('status', ['cancelled', 'skipped'])
            ->get(['dedupe_key']);

        foreach ($messages as $message) {
            if (preg_match('/^support_(joined|progress):(\d+):/', (string) $message->dedupe_key, $m)) {
                if ($m[1] === 'joined') {
                    $told[(int) $m[2]] = true;
                } else {
                    $noted[(int) $m[2]] = true;
                }
            }
        }

        // Only this child's own sessions and attendance
        $sessions = DB::table('remedial_session_student as rs')
            ->join('remedial_sessions as s', 's.id', '=', 'rs.remedial_session_id')
            ->whereIn('s.remedial_group_id', $members->pluck('remedial_group_id'))
            ->where('rs.student_id', $student->id)
            ->orderBy('s.session_date')
            ->get(['s.remedial_group_id as gid', 's.session_date', 's.minutes', 'rs.present'])
            ->groupBy('gid');

        $rank = ['running' => 0, 'starting' => 1, 'finished' => 2];

        return $members
            ->map(function ($m) use ($student, $all, $told, $noted, $sessions) {
                $g = $m->group;

                $state = match (true) {
                    $g->status === 'completed'                       => 'finished',
                    $g->status === 'active'                          => 'running',
                    $g->status === 'planned' && isset($told[$g->id]) => 'starting',
                    default                                          => null,   // planned and not announced, or cancelled
                };

                if ($state === null) {
                    return null;
                }

                if ($state === 'finished' && ! $all && $g->completed_at
                    && $g->completed_at->lt(now()->subDays(self::KEEP_DAYS))) {
                    return null;
                }

                $rows    = $sessions->get($g->id, collect());
                $present = (int) $rows->sum(fn ($r) => (int) $r->present);
                $total   = $rows->count();

                $explicit = $g->share_progress === null ? null : (bool) $g->share_progress;
                $shared   = $state === 'finished' && ($explicit ?? isset($noted[$g->id]));

                $subject = $g->subject?->name ?: 'Learning area';
                $phrase  = SupportNotices::OUTCOMES[$m->status] ?? SupportNotices::OUTCOMES['supported'];

                return [
                    'id'          => $g->id,
                    'state'       => $state,
                    'label'       => self::STATES[$state][0],
                    'badge'       => self::STATES[$state][1],
                    'title'       => $subject . ' support group',
                    'topic'       => $g->subStrand?->name,
                    'teacher'     => $g->teacher?->user?->name,
                    'schedule'    => $state === 'finished' ? null : SupportNotices::schedule($g),
                    'started'     => $g->start_date,
                    'finished'    => $g->completed_at,
                    'attended'    => $present,
                    'total'       => $total,
                    'attendance'  => SupportNotices::attendanceText($present, $total),
                    'shared'      => $shared,
                    'note'        => $shared ? $student->full_name . ' ' . $phrase . '.' : null,
                    'parent_note' => $shared ? trim((string) $g->parent_note) : '',
                    'sessions'    => $all
                        ? $rows->map(fn ($r) => [
                            'date'    => Carbon::parse($r->session_date),
                            'minutes' => (int) $r->minutes,
                            'present' => (int) $r->present === 1,
                        ])->values()->all()
                        : [],
                ];
            })
            ->filter()
            ->sortBy([
                fn ($a, $b) => $rank[$a['state']] <=> $rank[$b['state']],
                fn ($a, $b) => ($b['finished']?->timestamp ?? 0) <=> ($a['finished']?->timestamp ?? 0),
            ])
            ->values();
    }
}