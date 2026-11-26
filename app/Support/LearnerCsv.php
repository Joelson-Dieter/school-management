<?php

namespace App\Support;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Support\Mpesa\Ingest;
use App\Support\Mpesa\Stk;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class LearnerCsv
{
    public const MAX_ROWS = 1500;

    public const HEADINGS = [
        'Admission No', 'First Name', 'Last Name', 'Date of Birth', 'Gender', 'Grade', 'Section',
        'Guardian Name', 'Guardian Phone', 'Guardian Email', 'Relationship', 'Address',
    ];

    /** field => accepted column headings (lower case, punctuation replaced by underscores) */
    private const ALIASES = [
        'admission_no'   => ['admission_no', 'admission_number', 'adm_no', 'adm_number', 'admission', 'adm', 'reg_no', 'registration_number'],
        'first_name'     => ['first_name', 'firstname', 'first', 'given_name', 'forename'],
        'middle_name'    => ['middle_name', 'middle', 'other_names', 'other_name'],
        'last_name'      => ['last_name', 'lastname', 'surname', 'last', 'family_name'],
        'full_name'      => ['full_name', 'name', 'learner_name', 'student_name', 'learner', 'student', 'names'],
        'date_of_birth'  => ['date_of_birth', 'dob', 'birth_date', 'birthdate', 'd_o_b', 'date_of_birth_dd_mm_yyyy'],
        'gender'         => ['gender', 'sex'],
        'grade'          => ['grade', 'class', 'class_name', 'grade_level'],
        'section'        => ['section', 'stream', 'class_stream', 'arm'],
        'guardian_name'  => ['guardian_name', 'guardian', 'parent_name', 'parent', 'parent_guardian', 'parent_guardian_name', 'guardian_full_name'],
        'guardian_phone' => ['guardian_phone', 'guardian_phone_number', 'parent_phone', 'parent_phone_number', 'phone', 'phone_number',
                             'telephone', 'tel', 'mobile', 'guardian_mobile', 'parent_contact', 'contact'],
        'guardian_email' => ['guardian_email', 'parent_email', 'email', 'email_address'],
        'relationship'   => ['relationship', 'guardian_relationship', 'relation'],
        'address'        => ['address', 'home_address', 'residence', 'location'],
        'status'         => ['status'],
    ];

    private const STATUSES = ['active', 'graduated', 'transferred', 'suspended'];

    /* ================================================================
     |  Options
     * ================================================================ */

    /**
     * Normalise the choices made on the upload and preview pages.
     */
    public static function options(array $in): array
    {
        return [
            'section_id' => ! empty($in['section_id']) ? (int) $in['section_id'] : null,
            'gen'        => ! array_key_exists('gen', $in) ? true : filter_var($in['gen'], FILTER_VALIDATE_BOOLEAN),
            'bad'        => ($in['bad'] ?? 'error') === 'skip' ? 'skip' : 'error',
            'dups'       => ($in['dups'] ?? 'block') === 'allow' ? 'allow' : 'block',
            'parents'    => ! empty($in['parents']) && filter_var($in['parents'], FILTER_VALIDATE_BOOLEAN),
            'invoices'   => ! empty($in['invoices']) && filter_var($in['invoices'], FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * The same choices as URL query values.
     */
    public static function query(array $o): array
    {
        return [
            'section_id' => $o['section_id'] ?? '',
            'gen'        => $o['gen'] ? 1 : 0,
            'bad'        => $o['bad'],
            'dups'       => $o['dups'],
            'parents'    => $o['parents'] ? 1 : 0,
            'invoices'   => $o['invoices'] ? 1 : 0,
        ];
    }

    /* ================================================================
     |  Reading and checking a file
     * ================================================================ */

    /**
     * @return array{ok: bool, errors: array, rows: array, header: array, ignored: array, taken: array}
     */
    public static function parse(string $text, array $opts): array
    {
        $records = self::records($text);

        if (! $records) {
            return self::failed('The file is empty.');
        }

        $header = array_shift($records);
        [$map, $ignored] = self::mapHeaders($header['cells']);
        $fields = array_values($map);

        $defaultSection = $opts['section_id']
            ? Section::find($opts['section_id'])
            : null;

        $missing = [];
        $hasName = in_array('full_name', $fields, true)
            || (in_array('first_name', $fields, true) && in_array('last_name', $fields, true));

        if (! $hasName) {
            $missing[] = 'First Name and Last Name (or one Full Name column)';
        }

        foreach (['date_of_birth' => 'Date of Birth', 'gender' => 'Gender', 'guardian_name' => 'Guardian Name', 'guardian_phone' => 'Guardian Phone'] as $field => $label) {
            if (! in_array($field, $fields, true)) {
                $missing[] = $label;
            }
        }

        if (! $opts['gen'] && ! in_array('admission_no', $fields, true)) {
            $missing[] = 'Admission No (or tick "generate admission numbers")';
        }

        if (! in_array('grade', $fields, true) && ! $defaultSection) {
            $missing[] = 'Grade (or choose a default class)';
        }

        if ($missing) {
            return self::failed(
                'These columns are missing from the first row: ' . implode(', ', $missing)
                . '. Download the template to see the layout.'
            );
        }

        if (count($records) > self::MAX_ROWS) {
            return self::failed('The file has more than ' . number_format(self::MAX_ROWS) . ' rows. Split it into smaller files, for example one per class.');
        }

        $classes = SchoolClass::with('sections')->get();

        // What already exists, so duplicates are caught before anything is saved
        $byAdm  = [];
        $byName = [];

        foreach (Student::get(['id', 'admission_no', 'first_name', 'last_name', 'date_of_birth']) as $s) {
            $byAdm[Ingest::normalize($s->admission_no)] = $s;
            $byName[self::nameKey($s->first_name, $s->last_name, $s->date_of_birth)] = $s;
        }

        $taken    = array_fill_keys(array_keys($byAdm), true);
        $seenName = [];
        $rows     = [];

        foreach ($records as $rec) {
            $rowNo = $rec['row'];
            $f     = array_fill_keys(array_keys(self::ALIASES), '');

            foreach ($map as $index => $field) {
                $f[$field] = self::single((string) ($rec['cells'][$index] ?? ''));
            }

            $errors   = [];
            $warnings = [];

            /* ---- name ---- */
            [$first, $last] = self::names($f);

            if ($first === '') {
                $errors[] = 'First name is missing.';
            }
            if ($last === '') {
                $errors[] = 'Last name is missing.';
            }
            if (mb_strlen($first) > 100 || mb_strlen($last) > 100) {
                $errors[] = 'A name is longer than 100 characters.';
            }

            /* ---- admission number ---- */
            $adm       = trim($f['admission_no']);
            $norm      = '';
            $generated = false;

            if ($adm === '') {
                if ($opts['gen']) {
                    $generated = true;
                } else {
                    $errors[] = 'Admission number is missing.';
                }
            } elseif (mb_strlen($adm) > 50) {
                $errors[] = 'The admission number is longer than 50 characters.';
            } else {
                $norm = Ingest::normalize($adm);

                if ($norm === '') {
                    $errors[] = "\"{$adm}\" is not a usable admission number.";
                }
            }

            /* ---- date of birth ---- */
            $dob = null;

            if ($f['date_of_birth'] === '') {
                $errors[] = 'Date of birth is missing.';
            } else {
                $dob = self::parseDate($f['date_of_birth']);

                if (! $dob) {
                    $errors[] = "Date of birth \"{$f['date_of_birth']}\" is not a date. Use day/month/year, for example 03/02/2018.";
                } elseif ($dob->gte(today())) {
                    $errors[] = 'Date of birth is today or in the future.';
                } elseif ($dob->age < 2) {
                    $errors[] = 'That date of birth makes the learner under 2 years old. Check the year.';
                } elseif ($dob->age > 25) {
                    $errors[] = 'That date of birth makes the learner over 25 years old. Check the year.';
                }
            }

            /* ---- gender ---- */
            $gender = self::gender($f['gender']);

            if ($f['gender'] === '') {
                $errors[] = 'Gender is missing.';
            } elseif (! $gender) {
                $errors[] = "Gender \"{$f['gender']}\" is not recognised. Use Male or Female.";
            }

            /* ---- guardian ---- */
            $guardian = self::tidyName($f['guardian_name']);

            if ($guardian === '') {
                $errors[] = 'Guardian name is missing.';
            } elseif (mb_strlen($guardian) > 150) {
                $errors[] = 'The guardian name is longer than 150 characters.';
            }

            $phone = '';

            if ($f['guardian_phone'] === '') {
                $errors[] = 'Guardian phone is missing.';
            } elseif (preg_match('/^\d(\.\d+)?e\+\d+$/i', $f['guardian_phone'])) {
                $errors[] = 'Excel has turned the phone number into scientific notation. Format the phone column as Text and enter it again.';
            } else {
                $normalized = Stk::normalizePhone($f['guardian_phone']);

                if ($normalized) {
                    $phone = '0' . substr($normalized, 3);
                } else {
                    $phone = mb_substr(preg_replace('/[^0-9+ ]/', '', $f['guardian_phone']), 0, 20);

                    if ($phone === '') {
                        $errors[] = "Guardian phone \"{$f['guardian_phone']}\" is not a phone number.";
                    } else {
                        $warnings[] = "Phone \"{$f['guardian_phone']}\" is not a valid Kenyan mobile number, so this guardian will not receive SMS.";
                    }
                }
            }

            $email = '';

            if ($f['guardian_email'] !== '') {
                if (filter_var($f['guardian_email'], FILTER_VALIDATE_EMAIL)) {
                    $email = strtolower($f['guardian_email']);
                } else {
                    $warnings[] = "Email \"{$f['guardian_email']}\" is not valid, so it will be ignored.";
                }
            }

            $relationship = self::relationship($f['relationship']);

            /* ---- status and address ---- */
            $status = 'active';

            if ($f['status'] !== '') {
                $status = strtolower($f['status']);

                if (! in_array($status, self::STATUSES, true)) {
                    $errors[] = "Status \"{$f['status']}\" is not valid. Use active, graduated, transferred or suspended.";
                    $status = 'active';
                }
            }

            $address = $f['address'];

            if (mb_strlen($address) > 500) {
                $address    = mb_substr($address, 0, 500);
                $warnings[] = 'The address was longer than 500 characters and was shortened.';
            }

            /* ---- class and section ---- */
            [$section, $sectionError] = self::resolveSection($f['grade'], $f['section'], $defaultSection, $classes);

            if ($sectionError) {
                $errors[] = $sectionError;
            }

            $class = $section ? $classes->firstWhere('id', $section->school_class_id) : null;

            if ($dob && $class && ! $errors) {
                $expected = self::expectedAge($class->name);

                if ($expected !== null && abs($dob->age - $expected) >= 3) {
                    $warnings[] = 'Born ' . $dob->format('d M Y') . " (age {$dob->age}), which is unusual for {$class->name} (usually about {$expected}).";
                }
            }

            /* ---- duplicates ---- */
            $action = 'create';
            $note   = null;

            if ($norm !== '' && isset($byAdm[$norm])) {
                // Already admitted: skip it, and say so if it looks like a different person
                $existing = $byAdm[$norm];
                $action   = 'skip_exists';
                $errors   = [];
                $note     = $existing->full_name . ' (' . $existing->admission_no . ')';

                if ($first !== '' && self::foldName($existing->first_name . $existing->last_name) !== self::foldName($first . $last)) {
                    $warnings[] = "Admission number {$existing->admission_no} already belongs to {$existing->full_name}, so this row is skipped. Is it a different learner?";
                }
            } else {
                if ($norm !== '') {
                    if (isset($taken[$norm]) && ! isset($byAdm[$norm])) {
                        $errors[] = "Admission number \"{$adm}\" is repeated in this file (also used on another row).";
                    } else {
                        $taken[$norm] = true;
                    }
                }

                if ($first !== '' && $last !== '' && $dob) {
                    $key = self::nameKey($first, $last, $dob);

                    if (isset($byName[$key])) {
                        $other   = $byName[$key];
                        $message = "Same name and birth date as {$other->full_name} ({$other->admission_no}), who is already admitted.";
                        $opts['dups'] === 'allow' ? $warnings[] = $message : $errors[] = $message . ' Remove this row, or choose "allow possible duplicates".';
                    } elseif (isset($seenName[$key])) {
                        $message = "Same name and birth date as row {$seenName[$key]} in this file.";
                        $opts['dups'] === 'allow' ? $warnings[] = $message : $errors[] = $message . ' Remove one, or choose "allow possible duplicates".';
                    } else {
                        $seenName[$key] = $rowNo;
                    }
                }

                if ($errors) {
                    $action = $opts['bad'] === 'skip' ? 'skip_bad' : 'error';
                }
            }

            $rows[] = [
                'row'       => $rowNo,
                'cells'     => $rec['cells'],
                'action'    => $action,
                'note'      => $note,
                'errors'    => $errors,
                'warnings'  => $warnings,
                'generated' => $generated,
                'adm'       => $adm,
                'first'     => $first,
                'last'      => $last,
                'name'      => trim($first . ' ' . $last),
                'dob'       => $dob,
                'gender'    => $gender,
                'section'   => $section,
                'class'     => $class,
                'guardian'  => $guardian,
                'phone'     => $phone,
                'email'     => $email,
                'relation'  => $relationship,
                'address'   => $address,
                'status'    => $status,
            ];
        }

        if (! $rows) {
            return self::failed('No learner rows were found under the column headings.');
        }

        return [
            'ok'      => true,
            'errors'  => [],
            'rows'    => $rows,
            'header'  => $header['cells'],
            'ignored' => $ignored,
            'taken'   => array_keys($taken),
        ];
    }

    /* ================================================================
     |  Working out what would happen
     * ================================================================ */

    /**
     * Assign admission numbers, count everything, and check capacity.
     */
    public static function plan(array $parsed, array $opts): array
    {
        $rows = $parsed['rows'];

        // Generated admission numbers continue from the highest one in use
        $prefix = config('school.admission_prefix', 'ADM') . '-' . now()->year . '-';
        $digits = max(1, (int) config('school.admission_digits', 3));
        $taken  = array_fill_keys($parsed['taken'], true);
        $next   = self::nextSequence($prefix);

        foreach ($rows as &$r) {
            if ($r['action'] !== 'create' || ! $r['generated']) {
                continue;
            }

            do {
                $candidate = $prefix . str_pad((string) $next++, $digits, '0', STR_PAD_LEFT);
            } while (isset($taken[Ingest::normalize($candidate)]));

            $r['adm']                           = $candidate;
            $taken[Ingest::normalize($candidate)] = true;
        }
        unset($r);

        $count = fn (string $action) => count(array_filter($rows, fn ($r) => $r['action'] === $action));

        $totals = [
            'rows'       => count($rows),
            'create'     => $count('create'),
            'exists'     => $count('skip_exists'),
            'errors'     => $count('error'),
            'skipped'    => $count('skip_bad'),
            'warnings'   => count(array_filter($rows, fn ($r) => $r['warnings'] && in_array($r['action'], ['create', 'skip_exists'], true))),
            'generated'  => count(array_filter($rows, fn ($r) => $r['action'] === 'create' && $r['generated'])),
        ];

        $creating = array_values(array_filter($rows, fn ($r) => $r['action'] === 'create'));

        return [
            'rows'     => $rows,
            'totals'   => $totals,
            'blocking' => $totals['errors'],
            'capacity' => self::capacity($creating),
            'parents'  => $opts['parents'] ? self::parentPlan($creating) : null,
            'invoices' => $opts['invoices'] ? self::invoicePlan($creating) : null,
        ];
    }

    /* ================================================================
     |  Saving
     * ================================================================ */

    /**
     * Admit the learners. Everything or nothing.
     *
     * @return array summary of what was done
     */
    public static function apply(array $plan, array $opts): array
    {
        return DB::transaction(function () use ($plan, $opts) {
            $created = [];

            foreach ($plan['rows'] as $r) {
                if ($r['action'] !== 'create') {
                    continue;
                }

                $student = Student::create([
                    'section_id'     => $r['section']->id,
                    'admission_no'   => $r['adm'],
                    'first_name'     => $r['first'],
                    'last_name'      => $r['last'],
                    'date_of_birth'  => $r['dob']->toDateString(),
                    'gender'         => $r['gender'],
                    'guardian_name'  => $r['guardian'],
                    'guardian_phone' => $r['phone'],
                    'address'        => $r['address'] !== '' ? $r['address'] : null,
                    'status'         => $r['status'],
                ]);

                $created[] = ['student' => $student, 'row' => $r];
            }

            $summary = [
                'created'         => count($created),
                'skipped_exists'  => $plan['totals']['exists'],
                'skipped_bad'     => $plan['totals']['skipped'],
                'parents_new'     => 0,
                'parents_linked'  => 0,
                'parents_blocked' => 0,
                'invoices'        => 0,
                'credentials'     => [],
                'admitted'        => [],
            ];

            foreach (array_slice($created, 0, 500) as $c) {
                $summary['admitted'][] = [
                    'name'  => $c['student']->full_name,
                    'adm'   => $c['student']->admission_no,
                    'class' => trim(($c['row']['class']?->name ?? '') . ' ' . $c['row']['section']->name),
                ];
            }

            if ($opts['parents']) {
                self::createParents($created, $summary);
            }

            if ($opts['invoices']) {
                self::createInvoices($created, $summary);
            }

            return $summary;
        });
    }

    /* ================================================================
     |  Template, export and downloads
     * ================================================================ */

    public static function templateRows(): array
    {
        return [
            ['ADM-2026-001', 'Amina', 'Hassan', '03/02/2018', 'Female', 'Grade 4', 'A', 'Fatuma Hassan', '0712 345 678', 'fatuma@example.com', 'Mother', 'Starehe, Nairobi'],
            ['ADM-2026-002', 'Brian', 'Otieno', '14/09/2017', 'Male', 'Grade 4', 'A', 'Peter Otieno', '0722 111 222', '', 'Father', 'Kilimani, Nairobi'],
            ['', 'Cate', 'Wanjiku', '22/05/2018', 'Female', 'Grade 4', 'B', 'Grace Wanjiku', '0733 456 789', 'grace@example.com', 'Mother', ''],
        ];
    }

    /**
     * Current learners in the same layout the importer reads.
     */
    public static function exportRows(?int $classId = null): array
    {
        return Student::with(['section.schoolClass', 'guardians'])
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->whereHas('section', fn ($s) => $s->where('school_class_id', $classId)))
            ->get()
            ->sortBy([
                fn ($a, $b) => strnatcasecmp($a->section?->schoolClass?->name ?? '', $b->section?->schoolClass?->name ?? ''),
                fn ($a, $b) => strnatcasecmp($a->section?->name ?? '', $b->section?->name ?? ''),
                fn ($a, $b) => strcasecmp($a->first_name, $b->first_name),
            ])
            ->map(function ($s) {
                $parent = $s->guardians->first();

                return [
                    $s->admission_no, $s->first_name, $s->last_name,
                    $s->date_of_birth?->format('d/m/Y'), ucfirst($s->gender),
                    $s->section?->schoolClass?->name, $s->section?->name,
                    $s->guardian_name, $s->guardian_phone, $parent?->email,
                    $parent?->pivot?->relationship ? ucfirst($parent->pivot->relationship) : '',
                    $s->address,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The rows that cannot be imported, with the reason beside each, ready to fix in Excel.
     */
    public static function rejectRows(array $parsed): array
    {
        $out = [];

        foreach ($parsed['rows'] as $r) {
            if ($r['errors'] && in_array($r['action'], ['error', 'skip_bad'], true)) {
                $out[] = array_merge($r['cells'], [implode(' ', $r['errors'])]);
            }
        }

        return $out;
    }

    /**
     * Write UTF-8 CSV (with a marker so Excel opens it correctly).
     *
     * @param resource $handle
     */
    public static function write($handle, array $header, array $rows): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $header, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }
    }

    /* ================================================================
     |  Internals: planning
     * ================================================================ */

    private static function nextSequence(string $prefix): int
    {
        $max = 0;

        foreach (Student::where('admission_no', 'like', $prefix . '%')->pluck('admission_no') as $adm) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $adm, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $max + 1;
    }

    /**
     * @return array<int, array{section: Section, class: ?string, current: int, adding: int, capacity: int, over: bool}>
     */
    private static function capacity(array $creating): array
    {
        $adding = [];

        foreach ($creating as $r) {
            $adding[$r['section']->id] = ($adding[$r['section']->id] ?? 0) + 1;
        }

        if (! $adding) {
            return [];
        }

        $current = Student::where('status', 'active')
            ->whereIn('section_id', array_keys($adding))
            ->selectRaw('section_id, count(*) as total')
            ->groupBy('section_id')
            ->pluck('total', 'section_id');

        $sections = Section::with('schoolClass')->whereIn('id', array_keys($adding))->get();

        return $sections
            ->map(fn ($s) => [
                'section'  => $s,
                'class'    => $s->schoolClass?->name,
                'current'  => (int) ($current[$s->id] ?? 0),
                'adding'   => $adding[$s->id],
                'capacity' => (int) $s->capacity,
                'over'     => ((int) ($current[$s->id] ?? 0)) + $adding[$s->id] > (int) $s->capacity,
            ])
            ->sortBy(fn ($c) => ($c['class'] ?? '') . ' ' . $c['section']->name, SORT_NATURAL)
            ->values()
            ->all();
    }

    /**
     * Parent accounts that would be created or linked.
     */
    private static function parentPlan(array $creating): array
    {
        $groups = [];
        $noEmail = 0;

        foreach ($creating as $r) {
            if ($r['email'] === '') {
                $noEmail++;
                continue;
            }

            $groups[$r['email']][] = $r;
        }

        $users = $groups
            ? User::with('roles')->whereIn('email', array_keys($groups))->get()->keyBy(fn ($u) => strtolower($u->email))
            : collect();

        $plan = ['new' => 0, 'link' => 0, 'blocked' => [], 'no_email' => $noEmail];

        foreach ($groups as $email => $items) {
            $user = $users->get($email);

            if (! $user) {
                $plan['new']++;
            } elseif ($user->hasRole('parent')) {
                $plan['link']++;
            } else {
                $plan['blocked'][] = $email;
            }
        }

        return $plan;
    }

    /**
     * Which grades have a fee structure this term.
     */
    private static function invoicePlan(array $creating): array
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $structures = FeeStructure::with('items')
            ->where('term', $term)->where('year', $year)->get()
            ->keyBy('school_class_id');

        $byClass = [];

        foreach ($creating as $r) {
            $classId = $r['section']->school_class_id;
            $byClass[$classId]['name']     = $r['class']?->name ?? 'Grade';
            $byClass[$classId]['learners'] = ($byClass[$classId]['learners'] ?? 0) + 1;

            $structure = $structures->get($classId);
            $ready     = $structure && $structure->items->where('is_optional', false)->isNotEmpty();

            $byClass[$classId]['ready'] = (bool) $ready;
            $byClass[$classId]['total'] = $ready ? $structure->compulsory_total : null;
        }

        $classes = collect($byClass)->sortBy('name', SORT_NATURAL)->values()->all();

        return [
            'term'    => $term,
            'year'    => $year,
            'classes' => $classes,
            'ready'   => collect($classes)->where('ready', true)->sum('learners'),
            'missing' => collect($classes)->where('ready', false)->sum('learners'),
        ];
    }

    /* ================================================================
     |  Internals: saving extras
     * ================================================================ */

    private static function createParents(array $created, array &$summary): void
    {
        Role::firstOrCreate(['name' => 'parent']);

        $groups = [];

        foreach ($created as $c) {
            if ($c['row']['email'] !== '') {
                $groups[$c['row']['email']][] = $c;
            }
        }

        foreach ($groups as $email => $items) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                $password = self::password();
                $first    = $items[0]['row'];

                $user = new User(['name' => $first['guardian'], 'email' => $email, 'password' => Hash::make($password)]);
                $user->email_verified_at = now();
                $user->save();

                $user->forceFill([
                    'phone'        => Stk::normalizePhone($first['phone']),
                    'notify_sms'   => true,
                    'notify_email' => true,
                ])->save();

                $user->assignRole('parent');

                $summary['parents_new']++;
                $summary['credentials'][] = [
                    $user->name,
                    $email,
                    $password,
                    collect($items)->map(fn ($c) => $c['student']->full_name)->implode(', '),
                ];
            } elseif ($user->hasRole('parent')) {
                $summary['parents_linked']++;
            } else {
                // The address belongs to staff or another kind of account: never link it
                $summary['parents_blocked']++;
                continue;
            }

            foreach ($items as $c) {
                $c['student']->guardians()->syncWithoutDetaching([
                    $user->id => ['relationship' => $c['row']['relation']],
                ]);
            }
        }
    }

    private static function createInvoices(array $created, array &$summary): void
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $structures = FeeStructure::with('items.feeItem')
            ->where('term', $term)->where('year', $year)->get()
            ->keyBy('school_class_id');

        $sequence = Invoice::nextSequence($year, $term);

        foreach ($created as $c) {
            $structure = $structures->get($c['row']['section']->school_class_id);

            if (! $structure || $structure->items->where('is_optional', false)->isEmpty()) {
                continue;
            }

            FeeBilling::createInvoice($c['student'], $structure, $sequence++);
            $summary['invoices']++;
        }
    }

    /**
     * A readable password with no look-alike characters.
     */
    private static function password(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $out   = '';

        for ($i = 0; $i < 10; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $out;
    }

    /* ================================================================
     |  Internals: reading values
     * ================================================================ */

    private static function failed(string $message): array
    {
        return ['ok' => false, 'errors' => [$message], 'rows' => [], 'header' => [], 'ignored' => [], 'taken' => []];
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
     * First and last name from either name columns or a single full-name column.
     *
     * @return array{0: string, 1: string}
     */
    private static function names(array $f): array
    {
        if ($f['first_name'] !== '' || $f['last_name'] !== '') {
            return [self::tidyName(trim($f['first_name'] . ' ' . $f['middle_name'])), self::tidyName($f['last_name'])];
        }

        $parts = preg_split('/\s+/u', $f['full_name'], -1, PREG_SPLIT_NO_EMPTY);

        if (! $parts) {
            return ['', ''];
        }

        $first = array_shift($parts);

        return [self::tidyName($first), self::tidyName(implode(' ', $parts))];
    }

    /**
     * AMINA HASSAN or amina hassan becomes Amina Hassan. Mixed case is left alone.
     */
    private static function tidyName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        if ($name !== '' && (mb_strtoupper($name) === $name || mb_strtolower($name) === $name)) {
            return mb_convert_case($name, MB_CASE_TITLE);
        }

        return $name;
    }

    private static function gender(string $value): ?string
    {
        return match (strtolower(trim($value))) {
            'm', 'male', 'boy', 'b'   => 'male',
            'f', 'female', 'girl', 'g' => 'female',
            default                    => null,
        };
    }

    private static function relationship(string $value): string
    {
        return match (strtolower(trim($value))) {
            'mother', 'mum', 'mom', 'mama'  => 'mother',
            'father', 'dad', 'baba', 'papa' => 'father',
            'other', 'relative', 'sibling', 'aunt', 'uncle', 'grandparent' => 'other',
            default                          => 'guardian',
        };
    }

    /**
     * Day/month/year (Kenyan order), ISO dates, month names, and Excel serial numbers.
     */
    private static function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        // Excel stores dates as a day count when the cell was not formatted as text
        if (preg_match('/^\d{5}$/', $value) && (int) $value >= 20000 && (int) $value <= 60000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->startOfDay();
        }

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d', 'Y/m/d', 'd/m/y', 'd-m-y', 'd.m.y'] as $format) {
            $date   = \DateTime::createFromFormat('!' . $format, $value);
            $errors = \DateTime::getLastErrors();

            $clean = $date && (! $errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));

            // "03/02/18" must not be read as the year 18 AD
            if ($clean && (int) $date->format('Y') >= 1900) {
                return Carbon::instance($date);
            }
        }

        if (preg_match('/[A-Za-z]/', $value)) {
            try {
                $date = Carbon::parse($value)->startOfDay();

                return $date->year >= 1900 ? $date : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Learners are usually 5 years older than their grade number (Grade 1 is age 6).
     */
    private static function expectedAge(string $className): ?int
    {
        $n = self::squash($className);

        if (preg_match('/^(?:pp|preprimary)(\d)$/', $n, $m)) {
            return 3 + (int) $m[1];
        }

        if (preg_match('/(\d{1,2})/', $n, $m)) {
            $grade = (int) $m[1];

            return $grade >= 1 && $grade <= 12 ? $grade + 5 : null;
        }

        return null;
    }

    /* ================================================================
     |  Internals: classes and sections
     * ================================================================ */

    /**
     * @return array{0: ?Section, 1: ?string} [section, error]
     */
    private static function resolveSection(string $gradeCell, string $sectionCell, ?Section $default, Collection $classes): array
    {
        $g = trim($gradeCell);
        $s = trim($sectionCell);

        if ($g === '' && $s === '') {
            return $default
                ? [$default, null]
                : [null, 'Grade and section are missing, and no default class was chosen.'];
        }

        if ($g === '') {
            $class = $default ? $classes->firstWhere('id', $default->school_class_id) : null;

            if (! $class) {
                return [null, 'Grade is missing, and no default class was chosen.'];
            }
        } else {
            $class = self::findClass($g, $classes);

            // "4A" or "Grade 4 East" in the grade column
            if (! $class && $s === '' && ($combined = self::splitCombined($g, $classes))) {
                [$class, $s] = $combined;
            }

            if (! $class) {
                return [null, "Grade \"{$g}\" was not found. Use a class name such as Grade 4 or PP1."];
            }
        }

        $sections = $class->sections;

        if ($sections->isEmpty()) {
            return [null, "{$class->name} has no sections yet. Add a section first under Classes & Sections."];
        }

        $list = $sections->pluck('name')->implode(', ');

        if ($s !== '') {
            $found = $sections->first(fn ($x) => self::squash($x->name) === self::squash($s));

            return $found
                ? [$found, null]
                : [null, "{$class->name} has no section \"{$s}\". Its sections are: {$list}."];
        }

        if ($sections->count() === 1) {
            return [$sections->first(), null];
        }

        if ($default && $default->school_class_id === $class->id) {
            return [$default, null];
        }

        return [null, "Section is missing. {$class->name} has sections: {$list}."];
    }

    private static function findClass(string $value, Collection $classes): ?SchoolClass
    {
        $n = self::squash($value);

        if ($n === '') {
            return null;
        }

        $hit = $classes->first(fn ($c) => self::squash($c->name) === $n);

        if ($hit) {
            return $hit;
        }

        // 4, G4, Gr4 or Class 4
        if (preg_match('/^(?:grade|gr|g|class|std|standard)?(\d{1,2})$/', $n, $m)) {
            $num = (int) $m[1];

            return $classes->first(function ($c) use ($num) {
                return preg_match('/^\s*(?:grade|gr\.?|class)\s*-?\s*(\d{1,2})\s*$/i', $c->name, $mm) && (int) $mm[1] === $num;
            });
        }

        // PP1, Pre-Primary 1
        if (preg_match('/^(?:pp|preprimary)(\d)$/', $n, $m)) {
            $want = (int) $m[1];

            return $classes->first(function ($c) use ($want) {
                return preg_match('/^(?:pp|preprimary)(\d)$/', self::squash($c->name), $mm) && (int) $mm[1] === $want;
            });
        }

        return null;
    }

    /**
     * "4A" => [Grade 4, "A"], "Grade 4 East" => [Grade 4, "East"]
     *
     * @return array{0: SchoolClass, 1: string}|null
     */
    private static function splitCombined(string $value, Collection $classes): ?array
    {
        if (! preg_match('/^\s*((?:grade|gr\.?|class)?\s*\d{1,2})\s*[-\s]?\s*([A-Za-z][A-Za-z0-9 ]*)$/i', $value, $m)) {
            return null;
        }

        $class = self::findClass($m[1], $classes);

        return $class ? [$class, trim($m[2])] : null;
    }

    /* ---------------------------------------------------------------- */

    private static function nameKey(?string $first, ?string $last, $dob): string
    {
        $date = $dob instanceof Carbon ? $dob->format('Y-m-d') : (string) $dob;

        return self::foldName($first . $last) . '|' . $date;
    }

    private static function foldName(string $s): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $s));
    }

    private static function slug(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($s)), '_');
    }

    private static function squash(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', '', mb_strtolower($s));
    }

    private static function single(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}