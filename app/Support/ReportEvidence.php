<?php

namespace App\Support;

use App\Models\NotificationMessage;
use App\Models\RemedialMember;
use App\Models\SchoolClass;
use App\Support\Notify\SupportNotices;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The "learning evidence and extra support" section of the report card.
 * Everything here is text, and only what parents are allowed to see.
 */
class ReportEvidence
{
    /** Most extra support lines printed on one card */
    public const MAX_SUPPORT = 3;

    /**
     * Evidence highlights and completed support for every learner of a class, in a few queries.
     *
     * @return array<int, array{evidence: ?array, support: array}> keyed by learner id
     */
    public static function forStudents(SchoolClass $class, Collection $students, int $term, int $year): array
    {
        if (! config('lessons.report.show', true) || $students->isEmpty()) {
            return [];
        }

        $ids = $students->pluck('id')->map(fn ($i) => (int) $i)->all();

        $evidence = self::evidence($class, $ids, $term, $year);
        $support  = SupportNotices::enabled() ? self::support($ids, $term, $year) : [];

        $out = [];

        foreach ($ids as $id) {
            $out[$id] = [
                'evidence' => $evidence[$id] ?? null,
                'support'  => $support[$id] ?? [],
            ];
        }

        return $out;
    }

    /* ================================================================
     |  Evidence
     * ================================================================ */

    private static function evidence(SchoolClass $class, array $ids, int $term, int $year): array
    {
        // Parents and learners only ever see what the teacher has shared
        $sharedOnly = config('lessons.report.shared_only', true)
            || (bool) auth()->user()?->hasAnyRole(['parent', 'student']);

        $rows = DB::table('evidence_student as es')
            ->join('evidence_items as ei', 'ei.id', '=', 'es.evidence_item_id')
            ->join('subjects as subj', 'subj.id', '=', 'ei.subject_id')
            ->where('ei.school_class_id', $class->id)
            ->where('ei.term', $term)
            ->where('ei.year', $year)
            ->whereIn('es.student_id', $ids)
            ->when($sharedOnly, fn ($q) => $q->where('ei.shared', true))
            ->get([
                'es.student_id', 'es.level', 'es.comment',
                'ei.id as item_id', 'ei.title', 'ei.evidence_date', 'ei.subject_id',
                'subj.name as subject',
            ]);

        $limit = max(1, (int) config('lessons.report.highlights', 3));
        $out   = [];

        foreach ($rows->groupBy('student_id') as $studentId => $items) {
            $rated = $items->filter(fn ($r) => Remedial::band($r->level) !== null);
            $bands = ['EE' => 0, 'ME' => 0, 'AE' => 0, 'BE' => 0];

            foreach ($rated as $r) {
                $bands[Remedial::band($r->level)]++;
            }

            // Highlights are strengths: the best rated pieces, best first
            $strong = $rated
                ->filter(fn ($r) => in_array(Remedial::band($r->level), ['EE', 'ME'], true))
                ->map(fn ($r) => [
                    'item'       => (int) $r->item_id,
                    'subject_id' => (int) $r->subject_id,
                    'subject'    => $r->subject,
                    'title'      => Str::limit(trim((string) $r->title), 80),
                    'date'       => Carbon::parse($r->evidence_date),
                    'level'      => $r->level,
                    'comment'    => Str::limit(trim((string) $r->comment), 140),
                    'rank'       => (int) Remedial::rank($r->level),
                    'points'     => (int) (Cbc::ratingInfo($r->level)['points'] ?? 0),
                ])
                ->sortBy([['rank', 'desc'], ['points', 'desc'], ['date', 'desc']])
                ->values();

            // One piece from each learning area first, then more from the same areas
            $picked = collect();

            foreach ($strong as $item) {
                if ($picked->count() < $limit && ! $picked->contains('subject_id', $item['subject_id'])) {
                    $picked->push($item);
                }
            }

            foreach ($strong as $item) {
                if ($picked->count() < $limit && ! $picked->contains('item', $item['item'])) {
                    $picked->push($item);
                }
            }

            $out[(int) $studentId] = [
                'count'      => $items->count(),
                'areas'      => $items->pluck('subject_id')->unique()->count(),
                'rated'      => $rated->count(),
                'bands'      => array_filter($bands),
                'highlights' => $picked->all(),
            ];
        }

        return $out;
    }

    /* ================================================================
     |  Completed support groups
     * ================================================================ */

    private static function support(array $ids, int $term, int $year): array
    {
        [$from, $to] = ReportCard::termDates($term, $year);

        $members = RemedialMember::with(['group.subject', 'group.subStrand'])
            ->whereIn('student_id', $ids)
            ->where('status', '!=', 'dropped')
            ->whereHas('group', function ($q) use ($term, $year, $from, $to) {
                $q->where('status', 'completed')
                    ->where('year', $year)
                    ->where(function ($w) use ($term, $from, $to) {
                        // The group's own term decides. With no term, the term it was completed in.
                        $w->where('term', $term)
                          ->orWhere(fn ($n) => $n->whereNull('term')->whereBetween('completed_at', [$from, $to]));
                    });
            })
            ->get()
            ->filter(fn ($m) => $m->group !== null);

        if ($members->isEmpty()) {
            return [];
        }

        $counts = DB::table('remedial_session_student as rs')
            ->join('remedial_sessions as s', 's.id', '=', 'rs.remedial_session_id')
            ->whereIn('s.remedial_group_id', $members->pluck('remedial_group_id')->unique()->all())
            ->whereIn('rs.student_id', $ids)
            ->selectRaw('rs.student_id as sid, s.remedial_group_id as gid, count(*) as total, sum(rs.present) as present')
            ->groupBy('rs.student_id', 's.remedial_group_id')
            ->get()
            ->keyBy(fn ($r) => $r->sid . '-' . $r->gid);

        // Groups finished before the "share on the portal" choice existed: shared only if a note was sent
        $noted = [];

        NotificationMessage::whereIn('student_id', $ids)
            ->where('type', 'support_progress')
            ->whereNotIn('status', ['cancelled', 'skipped'])
            ->get(['student_id', 'dedupe_key'])
            ->each(function ($m) use (&$noted) {
                if (preg_match('/^support_progress:(\d+):/', (string) $m->dedupe_key, $x)) {
                    $noted[$m->student_id . '-' . $x[1]] = true;
                }
            });

        return $members
            ->groupBy('student_id')
            ->map(function ($list) use ($counts, $noted) {
                return $list
                    ->map(function ($m) use ($counts, $noted) {
                        $g   = $m->group;
                        $key = $m->student_id . '-' . $g->id;

                        $explicit = $g->share_progress === null ? null : (bool) $g->share_progress;
                        $shared   = $explicit ?? isset($noted[$key]);
                        $c        = $counts->get($key);

                        return [
                            'title'      => ($g->subject?->name ?: 'Learning area') . ' support group',
                            'topic'      => $g->subStrand?->name,
                            'finished'   => $g->completed_at,
                            'attendance' => $c ? SupportNotices::attendanceText((int) $c->present, (int) $c->total) : '',
                            // The outcome appears only if the teacher chose to share it with parents
                            'outcome'    => $shared ? (SupportNotices::OUTCOMES[$m->status] ?? SupportNotices::OUTCOMES['supported']) : null,
                        ];
                    })
                    ->sortByDesc(fn ($i) => $i['finished']?->timestamp ?? 0)
                    ->take(self::MAX_SUPPORT)
                    ->values()
                    ->all();
            })
            ->all();
    }
}