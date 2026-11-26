<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\Mpesa\Stk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParentNotificationController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('portal.notifications', [
            'user'     => $user,
            'children' => Student::with('section.schoolClass')
                ->whereHas('guardians', fn ($q) => $q->where('users.id', $user->id))
                ->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $phone = null;

        if (filled($data['phone'] ?? null)) {
            $phone = Stk::normalizePhone($data['phone']);

            if (! $phone) {
                throw ValidationException::withMessages([
                    'phone' => 'Enter a valid Kenyan mobile number, for example 0712 345 678.',
                ]);
            }
        }

        $request->user()->forceFill([
            'phone'        => $phone,
            'notify_sms'   => $request->boolean('notify_sms'),
            'notify_email' => $request->boolean('notify_email'),
        ])->save();

        return back()->with('success', 'Your notification settings have been saved.');
    }
}