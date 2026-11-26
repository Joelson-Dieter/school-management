<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TeacherController extends Controller
{
    private const PROFILE_FIELDS = [
        'staff_no', 'gender', 'phone', 'qualification',
        'hire_date', 'address', 'status',
    ];

    public function index(Request $request): View
    {
        $teachers = Teacher::with('user')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('staff_no', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('user', function ($u) use ($search) {
                          $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                      });
                });
            })
            ->when($request->gender, fn ($q, $g) => $q->where('gender', $g))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('teachers.index', [
            'teachers' => $teachers,
            'stats' => [
                'total'    => Teacher::count(),
                'active'   => Teacher::where('status', 'active')->count(),
                'on_leave' => Teacher::where('status', 'on_leave')->count(),
                'resigned' => Teacher::where('status', 'resigned')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $next = ((int) Teacher::max('id')) + 1;

        return view('teachers.create', [
            'nextStaffNo' => 'TCH-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT),
        ]);
    }

    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole('teacher');

            Teacher::create(
                Arr::only($data, self::PROFILE_FIELDS) + ['user_id' => $user->id]
            );
        });

        return redirect()
            ->route('teachers.index')
            ->with('success', 'Teacher added successfully. They can now log in with the email and password you set.');
    }

    public function show(Teacher $teacher): View
    {
        $teacher->load('user');

        return view('teachers.show', compact('teacher'));
    }

    public function edit(Teacher $teacher): View
    {
        $teacher->load('user');

        return view('teachers.edit', compact('teacher'));
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $teacher) {
            $user = $teacher->user;
            $user->name  = $data['name'];
            $user->email = $data['email'];

            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }

            $user->save();

            $teacher->update(Arr::only($data, self::PROFILE_FIELDS));
        });

        return redirect()
            ->route('teachers.index')
            ->with('success', 'Teacher updated successfully.');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;

            $teacher->delete();
            $user?->delete();
        });

        return redirect()
            ->route('teachers.index')
            ->with('success', 'Teacher and their login account deleted successfully.');
    }
}