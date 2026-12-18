<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use App\Support\Mpesa\Stk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;


class ParentController extends Controller
{
    public const RELATIONSHIPS = [
        'mother'   => 'Mother',
        'father'   => 'Father',
        'guardian' => 'Guardian',
        'other'    => 'Other',
    ];

    public function index(Request $request): View
    {
        $parents = User::role('parent')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $links = DB::table('guardian_student')
            ->join('students', 'students.id', '=', 'guardian_student.student_id')
            ->whereIn('guardian_student.user_id', $parents->pluck('id'))
            ->get([
                'guardian_student.user_id', 'guardian_student.relationship',
                'students.first_name', 'students.last_name', 'students.admission_no',
            ])
            ->groupBy('user_id');

        return view('accounts.parents.index', [
            'parents' => $parents,
            'links'   => $links,
            'stats'   => [
                'parents'       => User::role('parent')->count(),
                'linked'        => DB::table('guardian_student')->distinct()->count('student_id'),
                'withoutParent' => Student::where('status', 'active')
                    ->whereNotIn('id', DB::table('guardian_student')->select('student_id'))->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('accounts.parents.create', [
            'guardian'      => new User(),
            'students'      => $this->students(),
            'selected'      => [],
            'relationship'  => 'guardian',
            'relationships' => self::RELATIONSHIPS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        DB::transaction(function () use ($data, $request) {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->email_verified_at = now();
            $user->save();

            $this->saveContact($user, $request);

            Role::firstOrCreate(['name' => 'parent']);
            $user->assignRole('parent');

            $this->link($user->id, $data['student_ids'], $data['relationship']);
        });

        return redirect()->route('parents.index')
            ->with('success', 'Parent account created. They can log in with the email and password you set.');
    }

    public function edit(User $guardian): View
    {
        abort_unless($guardian->hasRole('parent'), 404);

        $links    = DB::table('guardian_student')->where('user_id', $guardian->id)->get();
        $selected = $links->pluck('student_id')->map(fn ($id) => (int) $id)->all();

        return view('accounts.parents.edit', [
            'guardian'      => $guardian,
            'students'      => $this->students($selected),
            'selected'      => $selected,
            'relationship'  => $links->first()->relationship ?? 'guardian',
            'relationships' => self::RELATIONSHIPS,
        ]);
    }

    public function update(Request $request, User $guardian): RedirectResponse
    {
        abort_unless($guardian->hasRole('parent'), 404);

        $data = $request->validate($this->rules($guardian), $this->messages());

        DB::transaction(function () use ($data, $guardian, $request) {
            $guardian->name  = $data['name'];
            $guardian->email = $data['email'];

            if (! empty($data['password'])) {
                $guardian->password = Hash::make($data['password']);
            }

            $guardian->save();

            $this->saveContact($guardian, $request);

            $this->link($guardian->id, $data['student_ids'], $data['relationship']);
        });

        return redirect()->route('parents.index')->with('success', 'Parent account updated.');
    }

    public function destroy(User $guardian): RedirectResponse
    {
        abort_unless($guardian->hasRole('parent'), 404);

        $guardian->delete();

        return redirect()->route('parents.index')
            ->with('success', 'Parent account deleted. The learners are not affected.');
    }

    /* ---------------------------------------------------------------- */

    private function rules(?User $guardian = null): array
    {
        return [
            'name'          => ['required', 'string', 'max:150'],
            'email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($guardian?->id)],
            'password'      => [$guardian ? 'nullable' : 'required', 'string', 'min:8'],
            'phone'         => [
                'nullable', 'string', 'max:20',
                function ($attribute, $value, $fail) {
                    if (filled($value) && ! Stk::normalizePhone($value)) {
                        $fail('Enter a valid Kenyan mobile number, for example 0712 345 678.');
                    }
                },
            ],
            'relationship'  => ['required', Rule::in(array_keys(self::RELATIONSHIPS))],
            'student_ids'   => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ];
    }

    private function messages(): array
    {
        return [
            'student_ids.required' => 'Select at least one learner for this parent.',
            'student_ids.min'      => 'Select at least one learner for this parent.',
        ];
    }

    /**
     * Mobile number and how this parent wants to be contacted.
     */
    private function saveContact(User $user, Request $request): void
    {
        $user->forceFill([
            'phone'        => Stk::normalizePhone($request->input('phone')),
            'notify_sms'   => $request->boolean('notify_sms'),
            'notify_email' => $request->boolean('notify_email'),
        ])->save();
    }

    /**
     * Active learners, plus any already linked (even if no longer active).
     */
    private function students(array $include = [])
    {
        return Student::with('section.schoolClass')
            ->where(function ($q) use ($include) {
                $q->where('status', 'active')->orWhereIn('id', $include);
            })
            ->orderBy('first_name')->orderBy('last_name')
            ->get();
    }

    private function link(int $userId, array $studentIds, string $relationship): void
    {
        DB::table('guardian_student')->where('user_id', $userId)->delete();

        $now = now();

        DB::table('guardian_student')->insert(
            collect($studentIds)->unique()->map(fn ($id) => [
                'user_id'      => $userId,
                'student_id'   => (int) $id,
                'relationship' => $relationship,
                'created_at'   => $now,
                'updated_at'   => $now,
            ])->values()->all()
        );
    }
}