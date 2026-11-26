<?php

namespace App\Support;

use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class CurriculumCsv
{
    public const MAX_ROWS   = 2000;
    public const MAX_ERRORS = 500;

    public const HEADINGS = [
        'Grade', 'Strand No', 'Strand', 'Sub-strand Code', 'Sub-strand',
        'Suggested Lessons', 'Specific Learning Outcomes', 'Key Inquiry Questions', 'Learning Experiences',
    ];

    /** field => accepted column headings (lower case, punctuation replaced by underscores) */
    private const ALIASES = [
        'grade'         => ['grade', 'class', 'grade_level', 'applies_to'],
        'strand_number' => ['strand_no', 'strand_number', 'strand_num', 'strand_code'],
        'strand_name'   => ['strand', 'strand_name', 'strand_title'],
        'sub_code'      => ['sub_strand_code', 'sub_strand_no', 'sub_strand_number', 'sub_strand_num',
                            'substrand_code', 'substrand_no', 'substrand_number'],
        'sub_name'      => ['sub_strand', 'sub_strand_name', 'sub_strand_title', 'substrand', 'substrand_name'],
        'lessons'       => ['suggested_lessons', 'lessons', 'no_of_lessons', 'number_of_lessons',
                            'suggested_number_of_lessons', 'suggested_no_of_lessons'],
        'outcomes'      => ['specific_learning_outcomes', 'learning_outcomes', 'outcomes', 'slo', 'slos'],
        'kiq'           => ['key_inquiry_questions', 'key_inquiry_question', 'inquiry_questions', 'inquiry_question', 'kiq'],
        'experiences'   => ['suggested_learning_experiences', 'learning_experiences', 'experiences',
                            'learning_activities', 'activities'],
    ];

    private const MULTILINE = ['outcomes', 'kiq', 'experiences'];

    /* ================================================================
     |  Reading and checking a file
     * ================================================================ */

    /**
     * @return array{ok: bool, errors: array, strands: array, rows: int, ignored: array}
     */
    public static function parse(Subject $subject, string $text): array
    {
        $records = self::records($text);

        if (! $records) {
            return self::failed('The file is empty.');
        }

        $header = array_shift($records);
        [$map, $ignored] = self::mapHeaders($header['cells']);

        if (! in_array('strand_name', $map, true)) {
            return self::failed(
                'No "Strand" column was found. The first row must contain column headings such as Strand and Sub-strand. '
                . 'Download the template to see the layout.'
            );
        }

        if (count($records) > self::MAX_ROWS) {
            return self::failed('The file has more than ' . number_format(self::MAX_ROWS) . ' rows. Split it into smaller files, for example one per grade.');
        }

        $classes   = SchoolClass::get();
        $errors    = [];
        $strands   = [];
        $seen      = [];
        $badGrades = [];
        $lastGrade = '';
        $lastName  = null;
        $lastNo    = '';
        $dataRows  = 0;

        $err = function (int $row, string $message) use (&$errors) {
            if (count($errors) < self::MAX_ERRORS) {
                $errors[] = ['row' => $row, 'message' => $message];
            }
        };

        foreach ($records as $rec) {
            $row = $rec['row'];
            $f   = array_fill_keys(array_keys(self::ALIASES), '');

            foreach ($map as $index => $field) {
                $value = (string) ($rec['cells'][$index] ?? '');
                $f[$field] = in_array($field, self::MULTILINE, true) ? self::multiline($value) : self::single($value);
            }

            // A blank grade repeats the grade above
            if ($f['grade'] !== '') {
                $lastGrade = $f['grade'];
            }

            $hasSub = $f['sub_name'] !== '' || $f['sub_code'] !== '' || $f['lessons'] !== ''
                || $f['outcomes'] !== '' || $f['kiq'] !== '' || $f['experiences'] !== '';
            $hasStrand = $f['strand_name'] !== '' || $f['strand_number'] !== '';

            if (! $hasSub && ! $hasStrand) {
                continue;
            }

            $dataRows++;

            // A blank strand repeats the strand above
            if ($f['strand_name'] !== '') {
                $name = $f['strand_name'];
                $no   = $f['strand_number'];
                $lastName = $name;
                $lastNo   = $no;
            } elseif ($lastName !== null) {
                $name = $lastName;
                $no   = $f['strand_number'] !== '' ? $f['strand_number'] : $lastNo;
            } else {
                $err($row, 'The strand name is missing, and there is no strand above to continue from.');
                continue;
            }

            [$classId, $className, $gradeError] = self::resolveGrade($lastGrade, $subject, $classes);

            if ($gradeError) {
                if (! isset($badGrades[$lastGrade])) {
                    $err($row, $gradeError);
                    $badGrades[$lastGrade] = true;
                }
                continue;
            }

            if (mb_strlen($name) > 255) {
                $err($row, 'The strand name is longer than 255 characters.');
                continue;
            }

            if (mb_strlen($no) > 10) {
                $err($row, 'The strand number is longer than 10 characters.');
                continue;
            }

            $key = ($classId ?? '') . '|' . self::fold($name);
            $sub = null;

            if ($hasSub) {
                $problems = [];
                $lessons  = 0;

                if ($f['sub_name'] === '') {
                    $problems[] = 'The sub-strand name is missing.';
                }
                if (mb_strlen($f['sub_name']) > 255) {
                    $problems[] = 'The sub-strand name is longer than 255 characters.';
                }
                if (mb_strlen($f['sub_code']) > 10) {
                    $problems[] = 'The sub-strand code is longer than 10 characters.';
                }
                if ($f['lessons'] !== '') {
                    if (preg_match('/^(\d{1,3})(?!\d)/', $f['lessons'], $m) && (int) $m[1] <= 200) {
                        $lessons = (int) $m[1];
                    } else {
                        $problems[] = 'Suggested lessons must be a whole number from 0 to 200.';
                    }
                }
                if (mb_strlen($f['outcomes']) > 5000) {
                    $problems[] = 'The learning outcomes are longer than 5,000 characters.';
                }
                if (mb_strlen($f['kiq']) > 3000) {
                    $problems[] = 'The key inquiry questions are longer than 3,000 characters.';
                }
                if (mb_strlen($f['experiences']) > 5000) {
                    $problems[] = 'The learning experiences are longer than 5,000 characters.';
                }

                if (! $problems) {
                    $subKey = $key . '|' . ($f['sub_code'] !== ''
                        ? 'c:' . mb_strtolower($f['sub_code'])
                        : 'n:' . self::fold($f['sub_name']));

                    if (isset($seen[$subKey])) {
                        $problems[] = "This sub-strand repeats row {$seen[$subKey]}.";
                    } else {
                        $seen[$subKey] = $row;
                    }
                }

                if ($problems) {
                    foreach ($problems as $problem) {
                        $err($row, $problem);
                    }
                    continue;
                }

                $sub = [
                    'row'         => $row,
                    'code'        => $f['sub_code'],
                    'name'        => $f['sub_name'],
                    'lessons'     => $lessons,
                    'outcomes'    => $f['outcomes'],
                    'kiq'         => $f['kiq'],
                    'experiences' => $f['experiences'],
                ];
            }

            if (! isset($strands[$key])) {
                $strands[$key] = [
                    'key'        => $key,
                    'name'       => $name,
                    'number'     => $no,
                    'class_id'   => $classId,
                    'class_name' => $className,
                    'row'        => $row,
                    'subs'       => [],
                ];
            } elseif ($strands[$key]['number'] === '' && $no !== '') {
                $strands[$key]['number'] = $no;
            }

            if ($sub) {
                $strands[$key]['subs'][] = $sub;
            }
        }

        if (! $strands && ! $errors) {
            $err(1, 'No strand rows were found in the file.');
        }

        return [
            'ok'      => ! $errors,
            'errors'  => $errors,
            'strands' => array_values($strands),
            'rows'    => $dataRows,
            'ignored' => $ignored,
        ];
    }

    /* ================================================================
     |  Comparing with what already exists, and saving
     * ================================================================ */

    /**
     * Work out what would be created, updated or skipped. Saves nothing.
     *
     * @param  string $mode  'skip' keeps existing sub-strands, 'update' fills them from the file
     */
    public static function plan(Subject $subject, array $strands, string $mode): array
    {
        $existing = Strand::with('subStrands')->where('subject_id', $subject->id)->get();
        $byKey    = [];

        foreach ($existing as $strand) {
            $byKey[($strand->school_class_id ?? '') . '|' . self::fold($strand->name)] = $strand;
        }

        $totals = [
            'strands_new' => 0, 'strands_existing' => 0, 'strands_updated' => 0,
            'subs_new' => 0, 'subs_skipped' => 0, 'subs_updated' => 0, 'subs_same' => 0,
        ];

        $items = [];

        foreach ($strands as $s) {
            $db = $byKey[$s['key']] ?? null;

            $numberChange = $db && $mode === 'update' && blank($db->number) && $s['number'] !== '';

            $item = [
                'name'          => $s['name'],
                'number'        => $s['number'],
                'class_id'      => $s['class_id'],
                'class_name'    => $s['class_name'],
                'model'         => $db,
                'is_new'        => $db === null,
                'number_change' => $numberChange,
                'subs'          => [],
            ];

            $db ? $totals['strands_existing']++ : $totals['strands_new']++;

            if ($numberChange) {
                $totals['strands_updated']++;
            }

            foreach ($s['subs'] as $sub) {
                $match = null;

                if ($db) {
                    if ($sub['code'] !== '') {
                        $match = $db->subStrands->first(
                            fn ($x) => filled($x->code) && mb_strtolower($x->code) === mb_strtolower($sub['code'])
                        );
                    }

                    $match ??= $db->subStrands->first(fn ($x) => self::fold($x->name) === self::fold($sub['name']));
                }

                $changes = [];

                if (! $match) {
                    $action = 'create';
                    $totals['subs_new']++;
                } elseif ($mode === 'update') {
                    $changes = self::changes($match, $sub);
                    $action  = $changes ? 'update' : 'same';
                    $totals[$changes ? 'subs_updated' : 'subs_same']++;
                } else {
                    $action = 'skip';
                    $totals['subs_skipped']++;
                }

                $item['subs'][] = $sub + ['action' => $action, 'changes' => $changes, 'model' => $match];
            }

            $items[] = $item;
        }

        return ['items' => $items, 'totals' => $totals, 'mode' => $mode];
    }

    /**
     * Save a plan. Everything or nothing.
     */
    public static function apply(Subject $subject, array $plan): array
    {
        return DB::transaction(function () use ($subject, $plan) {
            $nextStrand = (int) Strand::where('subject_id', $subject->id)->max('sort_order');

            foreach ($plan['items'] as $item) {
                $strand = $item['model'];

                if (! $strand) {
                    $strand = Strand::create([
                        'subject_id'      => $subject->id,
                        'school_class_id' => $item['class_id'],
                        'number'          => $item['number'] !== '' ? $item['number'] : null,
                        'name'            => $item['name'],
                        'sort_order'      => ++$nextStrand,
                    ]);
                } elseif ($item['number_change']) {
                    $strand->update(['number' => $item['number']]);
                }

                $nextSub = (int) SubStrand::where('strand_id', $strand->id)->max('sort_order');

                foreach ($item['subs'] as $sub) {
                    if ($sub['action'] === 'create') {
                        SubStrand::create([
                            'strand_id'             => $strand->id,
                            'code'                  => $sub['code'] !== '' ? $sub['code'] : null,
                            'name'                  => $sub['name'],
                            'suggested_lessons'     => $sub['lessons'],
                            'learning_outcomes'     => $sub['outcomes'] !== '' ? $sub['outcomes'] : null,
                            'key_inquiry_questions' => $sub['kiq'] !== '' ? $sub['kiq'] : null,
                            'learning_experiences'  => $sub['experiences'] !== '' ? $sub['experiences'] : null,
                            'sort_order'            => ++$nextSub,
                        ]);
                    } elseif ($sub['action'] === 'update') {
                        $sub['model']->update($sub['changes']);
                    }
                }
            }

            return $plan['totals'];
        });
    }

    /* ================================================================
     |  Template and export
     * ================================================================ */

    public static function templateRows(): array
    {
        return [
            ['', '1.0', 'Numbers', '1.1', 'Whole numbers', 12,
                "By the end of the sub-strand, the learner should be able to:\na) read and write whole numbers in symbols\nb) order whole numbers",
                'How do we use numbers in our daily lives?',
                'Learners count real objects in groups and write the numbers they have counted.'],
            ['', '1.0', 'Numbers', '1.2', 'Addition', 10,
                "a) add whole numbers with and without regrouping\nb) solve addition problems from daily life",
                'Why do we add numbers?',
                'Learners add the number of items in two groups using counters.'],
            ['', '2.0', 'Measurement', '2.1', 'Length', 10,
                "a) measure length using standard units\nb) estimate and compare lengths",
                'How do we measure how long things are?',
                'Learners measure classroom objects with a ruler and record the results.'],
        ];
    }

    public static function exportRows(Subject $subject): array
    {
        $rows = [];

        foreach ($subject->strands()->with(['subStrands', 'schoolClass'])->get() as $strand) {
            $grade = $strand->schoolClass?->name ?? '';

            if ($strand->subStrands->isEmpty()) {
                $rows[] = [$grade, $strand->number, $strand->name, '', '', '', '', '', ''];
                continue;
            }

            foreach ($strand->subStrands as $sub) {
                $rows[] = [
                    $grade, $strand->number, $strand->name,
                    $sub->code, $sub->name, $sub->suggested_lessons,
                    $sub->learning_outcomes, $sub->key_inquiry_questions, $sub->learning_experiences,
                ];
            }
        }

        return $rows;
    }

    /**
     * Write headings and rows as UTF-8 CSV (with a marker so Excel opens it correctly).
     *
     * @param resource $handle
     */
    public static function write($handle, array $rows): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADINGS, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }
    }

    /* ================================================================
     |  Internals
     * ================================================================ */

    private static function failed(string $message): array
    {
        return [
            'ok'      => false,
            'errors'  => [['row' => null, 'message' => $message]],
            'strands' => [],
            'rows'    => 0,
            'ignored' => [],
        ];
    }

    /**
     * Split the text into records, keeping spreadsheet row numbers.
     */
    private static function records(string $raw): array
    {
        $text      = self::decode($raw);
        $delimiter = self::delimiter($text);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);

        $records = [];
        $n       = 0;

        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $n++;

            if ($cells === [null] || self::emptyRow($cells)) {
                continue;
            }

            $records[] = ['row' => $n, 'cells' => $cells];

            if (count($records) > self::MAX_ROWS + 1) {
                break;
            }
        }

        fclose($handle);

        return $records;
    }

    private static function decode(string $raw): string
    {
        if (str_starts_with($raw, "\xFF\xFE")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($raw, "\xFE\xFF")) {
            $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        } elseif (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        } elseif (! mb_check_encoding($raw, 'UTF-8')) {
            // Older Excel files are saved in Windows-1252
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        return str_replace(["\r\n", "\r"], "\n", $raw);
    }

    private static function delimiter(string $text): string
    {
        $first  = strtok($text, "\n") ?: '';
        $counts = [
            ','  => substr_count($first, ','),
            ';'  => substr_count($first, ';'),
            "\t" => substr_count($first, "\t"),
        ];

        arsort($counts);

        return reset($counts) > 0 ? array_key_first($counts) : ',';
    }

    private static function emptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{0: array<int,string>, 1: array<int,string>} [column index => field, ignored headings]
     */
    private static function mapHeaders(array $cells): array
    {
        $index = [];

        foreach (self::ALIASES as $field => $names) {
            foreach ($names as $name) {
                $index[$name] = $field;
            }
        }

        $map     = [];
        $ignored = [];

        foreach ($cells as $i => $cell) {
            $key = self::slug((string) $cell);

            if ($key === '') {
                continue;
            }

            $field = $index[$key] ?? null;

            if ($field && ! in_array($field, $map, true)) {
                $map[$i] = $field;
            } else {
                $ignored[] = trim((string) $cell);
            }
        }

        return [$map, $ignored];
    }

    /**
     * @return array{0: int|null, 1: string|null, 2: string|null} [class id, class name, error]
     */
    private static function resolveGrade(string $value, Subject $subject, $classes): array
    {
        $v = trim($value);
        $n = self::squash($v);

        if ($v === '' || $v === '*' || in_array($n, ['all', 'allgrades', 'any'], true)) {
            return [null, null, null];
        }

        $match = $classes->first(fn ($c) => self::squash($c->name) === $n);

        if (! $match && preg_match('/^(?:grade|gr|class)?(\d{1,2})$/', $n, $m)) {
            $number = (int) $m[1];

            $match = $classes->first(function ($c) use ($number) {
                return preg_match('/^\s*(?:grade|gr\.?|class)\s*-?\s*(\d{1,2})\s*$/i', $c->name, $mm)
                    && (int) $mm[1] === $number;
            });
        }

        if (! $match) {
            return [null, null, "Grade \"{$v}\" was not found. Use a class name such as Grade 4, or leave the cell blank for all grades."];
        }

        if ($match->level !== $subject->level) {
            return [null, null, "{$match->name} is not a {$subject->level_short} grade, so it cannot have {$subject->name} strands."];
        }

        return [$match->id, $match->name, null];
    }

    private static function changes(SubStrand $existing, array $sub): array
    {
        $same = fn ($a, $b) => str_replace("\r", '', trim((string) $a)) === str_replace("\r", '', trim((string) $b));
        $new  = [];

        if ($sub['code'] !== '' && ! $same($sub['code'], $existing->code)) {
            $new['code'] = $sub['code'];
        }
        if (self::fold($sub['name']) !== self::fold($existing->name)) {
            $new['name'] = $sub['name'];
        }
        if ($sub['lessons'] > 0 && $sub['lessons'] !== (int) $existing->suggested_lessons) {
            $new['suggested_lessons'] = $sub['lessons'];
        }
        if ($sub['outcomes'] !== '' && ! $same($sub['outcomes'], $existing->learning_outcomes)) {
            $new['learning_outcomes'] = $sub['outcomes'];
        }
        if ($sub['kiq'] !== '' && ! $same($sub['kiq'], $existing->key_inquiry_questions)) {
            $new['key_inquiry_questions'] = $sub['kiq'];
        }
        if ($sub['experiences'] !== '' && ! $same($sub['experiences'], $existing->learning_experiences)) {
            $new['learning_experiences'] = $sub['experiences'];
        }

        return $new;
    }

    private static function slug(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($s)), '_');
    }

    private static function squash(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($s));
    }

    private static function fold(string $s): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)));
    }

    private static function single(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private static function multiline(string $s): string
    {
        $s = str_replace("\r", '', $s);

        return trim(preg_replace('/[ \t]+\n/', "\n", $s));
    }
}