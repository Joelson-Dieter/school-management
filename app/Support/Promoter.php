<?php

namespace App\Support;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PromotionBatch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentPromotion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Promoter
{
    /** action => [label, badge class] */
    public const ACTIONS = [
        'promote'  => ['Promote', 'sm-badge-active'],
        'repeat'   => ['Repeat class', 'sm-badge-transferred'],
        'graduate' => ['Graduate', 'sm-badge-graduated'],
        'leave'    => ['Leaves school', 'sm-badge-suspended'],
        'hold'     => ['Held back', 'sm-badge-transferred'],
        'done'     => ['Already done', 'sm-badge-suspended'],
        'blocked'  => ['No destination', 'sm-badge-suspended'],
    ];

    /* ================================================================
     |  The grade ladder
     * ================================================================ */

    /**
     * The year being closed. From September on it is this year; before that, last year.
     */
    public static function defaultYear(): int
    {
        return now()->month >= 9 ? now()->year : now()->year - 1;
    }

    /**
     * Position in the school: PP1 = 1, PP2 = 2, Grade 1 = 3 ... Grade 12 = 14.
     */
    public static function ordinal(string $name): ?int
    {
        $n = strtolower(trim($name));

        if (preg_match('/\b(?:pp|pre[\s-]?primary)\s*-?\s*([12])\b/', $n, $m)) {
            return (int) $m[1];
        }

        if (preg_match('/(?:grade|gr\.?|class)\s*-?\s*(\d{1,2})/', $n, $m)) {
            $grade = (int) $m[1];

            return $grade >= 1 && $grade <= 12 ? $grade + 2 : null;
        }

        return null;
    }

    /**
     * Every class in school order, with its sections and an "ordinal" attribute.
     */
    public static function ladder(): Collection
    {
        $classes = SchoolClass::with('sections')->get();

        foreach ($classes as $class) {
            $class->setAttribute('ordinal', self::ordinal($class->name));
        }

        return $classes->sort(function ($a, $b) {
            if ($a->ordinal === $b->ordinal) {
                return strnatcasecmp($a->name, $b->name);
            }

            if ($a->ordinal === null) {
                return 1;
            }

            if ($b->ordinal === null) {
                return -1;
            }

            return $a->ordinal <=> $b->ordinal;
        })->values();
    }

    /**
     * Where each class goes if nobody changes anything: the next grade, or graduation at the top.
     *
     * @return array<int, array{dest: string, sections: string}>
     */
    public static function defaults(Collection $ladder): array
    {
        $top = $ladder->pluck('ordinal')->filter()->max();
        $out = [];

        foreach ($ladder as $c) {
            $dest = '';

            if ($c->ordinal !== null) {
                $next = $ladder->first(fn ($x) => $x->ordinal === $c->ordinal + 1);

                if ($next) {
                    $dest = (string) $next->id;
                } elseif ($c->ordinal >= $top) {
                    // Nothing above it: the learners finish school here
                    $dest = 'graduate';
                }
            }

            $out[$c->id] = ['dest' => $dest, 'sections' => 'same'];
        }

        return $out;
    }

    /* ================================================================
     |  Input
     * ================================================================ */

    /**
     * Clean what came from the form so it is safe to store and to plan from.
     */
    public static function normalize(array $in): array
    {
        $ids = SchoolClass::pluck('id')->map(fn ($i) => (string) $i)->all();

        $classes = [];

        foreach (($in['classes'] ?? []) as $id => $row) {
            if (! in_array((string) $id, $ids, true)) {
                continue;
            }

            $dest = (string) ($row['dest'] ?? '');

            if (! in_array($dest, array_merge(['', 'graduate', 'stay'], $ids), true)) {
                $dest = '';
            }

            $classes[(int) $id] = [
                'dest'     => $dest,
                'sections' => ($row['sections'] ?? 'same') === 'spread' ? 'spread' : 'same',
            ];
        }

        $overrides = [];

        foreach (($in['overrides'] ?? []) as $studentId => $value) {
            if (in_array($value, ['repeat', 'leave', 'hold', 'go'], true)) {
                $overrides[(int) $studentId] = $value;
            }
        }

        return [
            'year'      => max(2020, min(2100, (int) ($in['year'] ?? self::defaultYear()))),
            'classes'   => $classes,
            'overrides' => $overrides,
            'hold_over' => max(0, (int) ($in['hold_over'] ?? 0)),
            'invoices'  => ! empty($in['invoices']),
        ];
    }

    /* ================================================================
     |  Planning
     * ================================================================ */

    /**
     * Work out what would happen to every active learner. Saves nothing.
     */
    public static function build(array $input): array
    {
        $in       = self::normalize($input);
        $year     = $in['year'];
        $ladder   = self::ladder();
        $defaults = self::defaults($ladder);
        $byId     = $ladder->keyBy('id');

        $rules = [];

        foreach ($ladder as $c) {
            $rules[$c->id] = [
                'dest'     => $in['classes'][$c->id]['dest'] ?? $defaults[$c->id]['dest'],
                'sections' => $in['classes'][$c->id]['sections'] ?? 'same',
            ];
        }

        $students = Student::with('section')
            ->where('status', 'active')
            ->get()
            ->filter(fn ($s) => $s->section !== null)
            ->sortBy([
                fn ($a, $b) => strnatcasecmp($a->section->name, $b->section->name),
                fn ($a, $b) => strcasecmp($a->first_name . $a->last_name, $b->first_name . $b->last_name),
            ])
            ->values();

        $ids  = $students->pluck('id');
        $done = StudentPromotion::where('year', $year)->whereIn('student_id', $ids)->pluck('student_id')->flip();

        // What each learner owes, and any credit they hold
        $balances = Invoice::where('status', 'open')->whereIn('student_id', $ids)
            ->get(['student_id', 'total', 'paid'])
            ->groupBy('student_id')
            ->map(fn ($g) => round($g->sum(fn ($i) => max(0, (float) $i->total - (float) $i->paid)), 2));

        $credits = Payment::withSum('allocations as allocated', 'amount')
            ->where('status', 'valid')->whereIn('student_id', $ids)
            ->get()
            ->groupBy('student_id')
            ->map(fn ($g) => round($g->sum(fn ($p) => max(0, (float) $p->amount - (float) ($p->allocated ?? 0))), 2));

        $entries    = [];
        $issues     = [];
        $classCount = [];

        foreach ($ladder as $c) {
            $dest      = $rules[$c->id]['dest'];
            $destClass = ctype_digit($dest) ? $byId->get((int) $dest) : null;
            $members   = $students->filter(fn ($s) => (int) $s->section->school_class_id === $c->id);

            $classCount[$c->id] = $members->count();

            $problem = null;

            if ($dest === '') {
                $problem = 'Choose where this class goes.';
            } elseif (ctype_digit($dest) && ! $destClass) {
                $problem = 'The chosen class no longer exists.';
            } elseif ($destClass && $destClass->id !== $c->id && $destClass->sections->isEmpty()) {
                $problem = "{$destClass->name} has no sections yet. Add a section under Classes & Sections first.";
            }

            if ($problem && $members->isNotEmpty()) {
                $issues[$c->id][] = $problem;
            }

            foreach ($members as $s) {
                $override = $in['overrides'][$s->id] ?? '';
                $balance  = (float) ($balances[$s->id] ?? 0);

                $entry = [
                    'student'      => $s,
                    'from_section' => $s->section,
                    'from_class'   => $c,
                    'to_section'   => null,
                    'to_class'     => null,
                    'balance'      => $balance,
                    'credit'       => (float) ($credits[$s->id] ?? 0),
                    'override'     => $override,
                    'action'       => 'blocked',
                    'reason'       => null,
                    'error'        => null,
                ];

                if ($done->has($s->id)) {
                    $entry['action'] = 'done';
                } elseif ($override === 'repeat') {
                    $entry['action'] = 'repeat';
                } elseif ($override === 'leave') {
                    $entry['action'] = 'leave';
                } elseif ($override === 'hold') {
                    $entry['action'] = 'hold';
                    $entry['reason'] = 'Held back by you.';
                } elseif ($problem !== null) {
                    $entry['action'] = 'blocked';
                } elseif ($dest === 'graduate') {
                    $entry['action'] = 'graduate';
                } elseif ($dest === 'stay' || ($destClass && $destClass->id === $c->id)) {
                    $entry['action'] = 'repeat';
                } elseif ($in['hold_over'] > 0 && $balance > $in['hold_over'] && $override !== 'go') {
                    $entry['action'] = 'hold';
                    $entry['reason'] = 'Owes KES ' . number_format($balance, 2) . ', above the limit of KES ' . number_format($in['hold_over']) . '.';
                } else {
                    $entry['action']   = 'promote';
                    $entry['to_class'] = $destClass;
                }

                if ($entry['action'] === 'repeat') {
                    $entry['to_class'] = $c;
                }

                $entries[] = $entry;
            }
        }

        [$entries, $capacity] = self::place($entries, $rules, $byId);

        $totals   = self::totals($entries, $classCount);
        $blocking = array_sum(array_map('count', $issues))
            + count(array_filter($entries, fn ($e) => $e['error'] !== null));

        return [
            'year'     => $year,
            'input'    => $in,
            'ladder'   => $ladder,
            'rules'    => $rules,
            'defaults' => $defaults,
            'entries'  => $entries,
            'groups'   => collect($entries)->groupBy(fn ($e) => $e['from_class']->id),
            'issues'   => $issues,
            'counts'   => $classCount,
            'totals'   => $totals,
            'capacity' => $capacity,
            'blocking' => $blocking,
            'warnings' => self::warnings($ladder, $rules, $entries, $totals, $in),
            'invoices' => $in['invoices'] ? self::invoicePlan($entries, $year) : null,
        ];
    }

    /**
     * Give every promoted learner a section in the new class.
     *
     * @return array{0: array, 1: array} [entries, capacity rows]
     */
    private static function place(array $entries, array $rules, Collection $byId): array
    {
        // Learners who stay behind keep their section occupied
        $stay       = [];
        $stayGender = [];

        foreach ($entries as $e) {
            if (in_array($e['action'], ['promote', 'graduate', 'leave'], true)) {
                continue;
            }

            $sid = $e['from_section']->id;
            $g   = $e['student']->gender;

            $stay[$sid]           = ($stay[$sid] ?? 0) + 1;
            $stayGender[$sid][$g] = ($stayGender[$sid][$g] ?? 0) + 1;
        }

        $arrivals = [];

        foreach ($entries as $k => $e) {
            if ($e['action'] === 'promote') {
                $arrivals[$e['to_class']->id][] = $k;
            }
        }

        $capacity = [];

        foreach ($arrivals as $destId => $keys) {
            $dest     = $byId->get($destId);
            $sections = $dest->sections->sortBy('name', SORT_NATURAL)->values();

            $counts   = [];
            $gc       = [];
            $arriving = [];

            foreach ($sections as $s) {
                $counts[$s->id]   = $stay[$s->id] ?? 0;
                $gc[$s->id]       = $stayGender[$s->id] ?? [];
                $arriving[$s->id] = 0;
            }

            $assign = function (int $k, $section) use (&$entries, &$counts, &$gc, &$arriving) {
                $entries[$k]['to_section'] = $section;
                $counts[$section->id]++;
                $arriving[$section->id]++;

                $g = $entries[$k]['student']->gender;
                $gc[$section->id][$g] = ($gc[$section->id][$g] ?? 0) + 1;
            };

            $spread = [];

            foreach ($keys as $k) {
                $e    = $entries[$k];
                $mode = $rules[$e['from_class']->id]['sections'];

                if ($sections->count() === 1) {
                    $assign($k, $sections->first());
                    continue;
                }

                if ($mode === 'spread') {
                    $spread[] = $k;
                    continue;
                }

                $match = $sections->first(fn ($s) => self::squash($s->name) === self::squash($e['from_section']->name));

                if ($match) {
                    $assign($k, $match);
                } else {
                    $entries[$k]['error'] = "{$dest->name} has no section \"{$e['from_section']->name}\". "
                        . 'Choose "Spread evenly" for this class, or add that section.';
                }
            }

            // Fewest learners first, and the fewest of the same gender, so sections stay balanced
            usort($spread, fn ($a, $b) => [$entries[$a]['student']->gender, strtolower($entries[$a]['student']->first_name)]
                <=> [$entries[$b]['student']->gender, strtolower($entries[$b]['student']->first_name)]);

            foreach ($spread as $k) {
                $g    = $entries[$k]['student']->gender;
                $best = $sections->sortBy(fn ($s) => sprintf('%06d-%06d-%s', $counts[$s->id], $gc[$s->id][$g] ?? 0, $s->name))->first();

                $assign($k, $best);
            }

            foreach ($sections as $s) {
                if ($arriving[$s->id] > 0) {
                    $capacity[] = [
                        'class'    => $dest->name,
                        'section'  => $s,
                        'staying'  => $stay[$s->id] ?? 0,
                        'arriving' => $arriving[$s->id],
                        'after'    => $counts[$s->id],
                        'capacity' => (int) $s->capacity,
                        'over'     => $counts[$s->id] > (int) $s->capacity,
                    ];
                }
            }
        }

        return [$entries, $capacity];
    }

    private static function totals(array $entries, array $classCount): array
    {
        $t = [
            'learners' => array_sum($classCount),
            'promote' => 0, 'repeat' => 0, 'graduate' => 0, 'leave' => 0, 'hold' => 0, 'done' => 0, 'blocked' => 0,
            'carried' => 0.0, 'held' => 0.0, 'left_owing' => 0.0, 'left_owing_count' => 0,
            'credit_leaving' => 0.0, 'credit_leaving_count' => 0,
        ];

        foreach ($entries as $e) {
            $t[$e['action']]++;

            if (in_array($e['action'], ['promote', 'repeat'], true)) {
                $t['carried'] += $e['balance'];
            } elseif ($e['action'] === 'hold') {
                $t['held'] += $e['balance'];
            } elseif (in_array($e['action'], ['graduate', 'leave'], true)) {
                $t['left_owing'] += $e['balance'];

                if ($e['balance'] > 0) {
                    $t['left_owing_count']++;
                }

                if ($e['credit'] > 0) {
                    $t['credit_leaving'] += $e['credit'];
                    $t['credit_leaving_count']++;
                }
            }
        }

        foreach (['carried', 'held', 'left_owing', 'credit_leaving'] as $key) {
            $t[$key] = round($t[$key], 2);
        }

        return $t;
    }

    private static function warnings(Collection $ladder, array $rules, array $entries, array $totals, array $in): array
    {
        $warnings = [];
        $top      = $ladder->pluck('ordinal')->filter()->max();

        foreach ($ladder as $c) {
            if (($rules[$c->id]['dest'] ?? '') === 'graduate' && $c->ordinal !== null && $c->ordinal < $top
                && collect($entries)->contains(fn ($e) => $e['from_class']->id === $c->id)) {
                $warnings[] = "{$c->name} is set to graduate, but you have higher grades. Is that intended?";
            }
        }

        $dupes = $ladder->filter(fn ($c) => $c->ordinal !== null)->groupBy('ordinal')->filter(fn ($g) => $g->count() > 1);

        foreach ($dupes as $group) {
            $warnings[] = $group->pluck('name')->implode(' and ') . ' look like the same grade, so "next grade" may not be what you expect. Check their destinations.';
        }

        if ($totals['done'] > 0) {
            $warnings[] = $totals['done'] . ' ' . ($totals['done'] === 1 ? 'learner was' : 'learners were') . ' already processed for ' . $in['year'] . ' and will be skipped.';
        }

        if ($totals['hold'] > 0) {
            $warnings[] = $totals['hold'] . ' ' . ($totals['hold'] === 1 ? 'learner is' : 'learners are')
                . ' held back and will not change. Run promotion again later to move them.';
        }

        if ($totals['left_owing_count'] > 0) {
            $warnings[] = $totals['left_owing_count'] . ' ' . ($totals['left_owing_count'] === 1 ? 'learner who graduates or leaves owes' : 'learners who graduate or leave owe')
                . ' KES ' . number_format($totals['left_owing'], 2) . ' in total. Their invoices stay open and they remain on the Defaulters report.';
        }

        if ($totals['credit_leaving_count'] > 0) {
            $warnings[] = $totals['credit_leaving_count'] . ' ' . ($totals['credit_leaving_count'] === 1 ? 'learner who is leaving holds' : 'learners who are leaving hold')
                . ' unapplied credit of KES ' . number_format($totals['credit_leaving'], 2) . '. Plan to refund it.';
        }

        return $warnings;
    }

    /**
     * Next year's Term 1 invoices, for learners who continue.
     */
    private static function invoicePlan(array $entries, int $year): array
    {
        $structures = FeeStructure::with('items')
            ->where('term', 1)->where('year', $year + 1)->get()
            ->keyBy('school_class_id');

        $byClass = [];

        foreach ($entries as $e) {
            if (! in_array($e['action'], ['promote', 'repeat'], true) || ! $e['to_class']) {
                continue;
            }

            $classId   = $e['to_class']->id;
            $structure = $structures->get($classId);
            $ready     = $structure && $structure->items->where('is_optional', false)->isNotEmpty();

            $byClass[$classId]['name']     = $e['to_class']->name;
            $byClass[$classId]['learners'] = ($byClass[$classId]['learners'] ?? 0) + 1;
            $byClass[$classId]['ready']    = (bool) $ready;
            $byClass[$classId]['total']    = $ready ? $structure->compulsory_total : null;
        }

        $classes = collect($byClass)->sortBy('name', SORT_NATURAL)->values()->all();

        return [
            'year'    => $year + 1,
            'classes' => $classes,
            'ready'   => collect($classes)->where('ready', true)->sum('learners'),
            'missing' => collect($classes)->where('ready', false)->sum('learners'),
        ];
    }

    /* ================================================================
     |  Saving
     * ================================================================ */

    /**
     * Apply a plan. Everything or nothing.
     *
     * @return array{batch: PromotionBatch, skipped: int}
     */
    public static function commit(array $plan, ?int $userId): array
    {
        return DB::transaction(function () use ($plan, $userId) {
            $year  = $plan['year'];
            $batch = PromotionBatch::create([
                'year'       => $year,
                'status'     => 'applied',
                'options'    => $plan['input'],
                'created_by' => $userId,
            ]);

            $counts     = ['promoted' => 0, 'repeated' => 0, 'graduated' => 0, 'leavers' => 0, 'held' => 0];
            $carried    = 0.0;
            $owing      = 0.0;
            $skipped    = 0;
            $continuing = [];

            foreach ($plan['entries'] as $e) {
                if ($e['action'] === 'hold') {
                    $counts['held']++;
                    continue;
                }

                if (! in_array($e['action'], ['promote', 'repeat', 'graduate', 'leave'], true)) {
                    continue;
                }

                $student = Student::lockForUpdate()->find($e['student']->id);

                // Someone changed this learner since the preview: leave them alone
                if (! $student || $student->status !== 'active' || (int) $student->section_id !== (int) $e['from_section']->id) {
                    $skipped++;
                    continue;
                }

                $promote  = $e['action'] === 'promote';
                $toStatus = match ($e['action']) {
                    'graduate' => 'graduated',
                    'leave'    => 'transferred',
                    default    => 'active',
                };

                StudentPromotion::create([
                    'batch_id'        => $batch->id,
                    'student_id'      => $student->id,
                    'year'            => $year,
                    'action'          => $e['action'],
                    'from_section_id' => $e['from_section']->id,
                    'from_class_id'   => $e['from_class']->id,
                    'to_section_id'   => $promote ? $e['to_section']->id : null,
                    'to_class_id'     => $promote ? $e['to_section']->school_class_id : null,
                    'from_status'     => 'active',
                    'to_status'       => $toStatus,
                    'balance'         => $e['balance'],
                ]);

                if ($promote) {
                    $student->update(['section_id' => $e['to_section']->id]);
                } elseif ($toStatus !== 'active') {
                    $student->update(['status' => $toStatus]);
                }

                match ($e['action']) {
                    'promote'  => $counts['promoted']++,
                    'repeat'   => $counts['repeated']++,
                    'graduate' => $counts['graduated']++,
                    'leave'    => $counts['leavers']++,
                };

                if (in_array($e['action'], ['promote', 'repeat'], true)) {
                    $carried += $e['balance'];
                    $continuing[] = ['student' => $student->refresh(), 'class_id' => $e['to_class']->id];
                } else {
                    $owing += $e['balance'];
                }
            }

            $invoices = 0;

            if ($plan['input']['invoices']) {
                $structures = FeeStructure::with('items.feeItem')
                    ->where('term', 1)->where('year', $year + 1)->get()
                    ->keyBy('school_class_id');

                $sequence = Invoice::nextSequence($year + 1, 1);

                foreach ($continuing as $row) {
                    $structure = $structures->get($row['class_id']);

                    if (! $structure || $structure->items->where('is_optional', false)->isEmpty()) {
                        continue;
                    }

                    if (Invoice::where('student_id', $row['student']->id)->where('fee_structure_id', $structure->id)->exists()) {
                        continue;
                    }

                    FeeBilling::createInvoice($row['student'], $structure, $sequence++);
                    $invoices++;
                }
            }

            $batch->update($counts + [
                'invoices'   => $invoices,
                'carried'    => round($carried, 2),
                'left_owing' => round($owing, 2),
            ]);

            return ['batch' => $batch->refresh(), 'skipped' => $skipped];
        });
    }

    /**
     * Put learners back where they were. Anyone changed since is left alone.
     *
     * @return array{restored: int, skipped: int}
     */
    public static function undo(PromotionBatch $batch, ?int $userId): array
    {
        return DB::transaction(function () use ($batch, $userId) {
            $restored = 0;
            $skipped  = 0;

            foreach ($batch->promotions()->get() as $p) {
                $student = Student::lockForUpdate()->find($p->student_id);

                if (! $student) {
                    $p->delete();
                    continue;
                }

                $expectedSection = $p->to_section_id ?? $p->from_section_id;
                $unchanged = (int) $student->section_id === (int) $expectedSection && $student->status === $p->to_status;

                if ($unchanged) {
                    $student->update(['section_id' => $p->from_section_id, 'status' => $p->from_status]);
                    $p->delete();
                    $restored++;
                } else {
                    $skipped++;
                }
            }

            $batch->update([
                'status'    => 'undone',
                'undone_at' => now(),
                'undone_by' => $userId,
                'undo_note' => "{$restored} restored"
                    . ($skipped ? ", {$skipped} left as they are because they were changed since" : '')
                    . '. Invoices created by the promotion were not removed.',
            ]);

            return ['restored' => $restored, 'skipped' => $skipped];
        });
    }

    private static function squash(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($s));
    }
}