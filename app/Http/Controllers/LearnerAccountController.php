<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class LearnerAccountController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::with(['user', 'section.schoolClass'])
            ->where('status', 'active')
            ->when($request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('admission_no', 'like', "%{$search}%");
                });
            })
            ->when($request->login === 'with', fn ($q) => $q->whereNotNull('user_id'))
            ->when($request->login === 'without', fn ($q) => $q->whereNull('user_id'))
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(20)
            ->withQueryString();

        $active = Student::where('status', 'active');

        return view('accounts.learners', [
            'students' => $students,
            'stats' => [
                'active'  => (clone $active)->count(),
                'with'    => (clone $active)->whereNotNull('user_id')->count(),
                'without' => (clone $active)->whereNull('user_id')->count(),
            ],
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        if ($student->user_id) {
            return back()->with('error', "{$student->full_name} already has a login.");
        }

        $data = $request->validate([
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($data, $student) {
            $user = new User([
                'name'     => $student->full_name,
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->email_verified_at = now();
            $user->save();

            Role::firstOrCreate(['name' => 'student']);
            $user->assignRole('student');

            $student->update(['user_id' => $user->id]);
        });

        return back()->with('success', "Login created for {$student->full_name}.");
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        abort_unless($student->user_id, 404);

        $data = $request->validate([
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user        = $student->user;
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', "Login updated for {$student->full_name}.");
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($student->user_id) {
            $student->user?->delete(); // students.user_id is set to null automatically
        }

        return back()->with('success', "Login removed for {$student->full_name}. Their learner record is untouched.");
    }
}