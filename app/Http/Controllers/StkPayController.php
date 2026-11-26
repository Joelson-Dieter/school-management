<?php

namespace App\Http\Controllers;

use App\Models\StkRequest;
use App\Models\Student;
use App\Support\FeeBilling;
use App\Support\Mpesa\Daraja;
use App\Support\Mpesa\Stk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * "Pay now": a parent pays a child's fees from a prompt on their phone.
 */
class StkPayController extends Controller
{
    public function create(Student $student): View|RedirectResponse
    {
        $this->authorizeChild($student);

        if (! Daraja::stkReady()) {
            return redirect()->route('portal.fees', $student)
                ->with('error', 'Paying online is not available right now. Please pay through the Paybill, as shown on this page.');
        }

        if ($active = $this->activeRequest($student)) {
            return redirect()->route('portal.pay.wait', [$student, $active]);
        }

        $invoices = FeeBilling::outstanding($student->id);
        $owed     = round($invoices->sum('balance'), 2);

        if ($owed <= 0) {
            return redirect()->route('portal.fees', $student)
                ->with('error', 'There is nothing to pay. The balance is clear.');
        }

        $max = (int) ceil($owed);

        return view('portal.pay', [
            'student'  => $student->load('section.schoolClass'),
            'children' => $this->children(),
            'invoices' => $invoices,
            'owed'     => $owed,
            'max'      => $max,
            'min'      => min((int) config('mpesa.stk_min'), $max),
            'phone'    => Stk::normalizePhone($student->guardian_phone) ?? '',
        ]);
    }

    public function store(Request $request, Student $student): RedirectResponse
    {
        $this->authorizeChild($student);

        abort_unless(Daraja::stkReady(), 404);

        if ($active = $this->activeRequest($student)) {
            return redirect()->route('portal.pay.wait', [$student, $active]);
        }

        $owed = round(FeeBilling::outstanding($student->id)->sum('balance'), 2);

        if ($owed <= 0) {
            return redirect()->route('portal.fees', $student)->with('error', 'There is nothing to pay. The balance is clear.');
        }

        $max = (int) ceil($owed);
        $min = min((int) config('mpesa.stk_min'), $max);

        $data = $request->validate([
            'amount' => ['required', 'integer', "min:{$min}", "max:{$max}"],
            'phone'  => ['required', 'string', 'max:20'],
        ], [
            'amount.integer' => 'Enter a whole number of shillings.',
            'amount.min'     => "The smallest payment is KES {$min}.",
            'amount.max'     => 'That is more than the balance of KES ' . number_format($max) . '.',
        ]);

        $phone = Stk::normalizePhone($data['phone']);

        if (! $phone) {
            return back()->withInput()->withErrors([
                'phone' => 'Enter a valid Safaricom number, for example 0712 345 678.',
            ]);
        }

        $recent = StkRequest::where('user_id', $request->user()->id)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($recent >= 8) {
            return back()->withInput()->withErrors([
                'amount' => 'You have sent several requests in the last hour. Please wait a while, or pay through the Paybill.',
            ]);
        }

        try {
            $stk = Stk::initiate($student, $request->user(), $phone, (int) $data['amount']);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.pay.wait', [$student, $stk]);
    }

    public function wait(Student $student, StkRequest $stkRequest): View
    {
        $this->authorizeRequest($student, $stkRequest);

        $stkRequest = Stk::refresh($stkRequest);

        return view('portal.pay-wait', [
            'student'  => $student->load('section.schoolClass'),
            'req'      => $stkRequest,
            'state'    => Stk::view($stkRequest),
            'children' => $this->children(),
        ]);
    }

    public function status(Student $student, StkRequest $stkRequest): JsonResponse
    {
        $this->authorizeRequest($student, $stkRequest);

        return response()->json(Stk::view(Stk::refresh($stkRequest)));
    }

    /* ---------------------------------------------------------------- */

    private function children()
    {
        return Student::with('section.schoolClass')
            ->whereHas('guardians', fn ($q) => $q->where('users.id', auth()->id()))
            ->orderBy('first_name')
            ->get();
    }

    private function authorizeChild(Student $student): void
    {
        abort_unless($this->children()->contains('id', $student->id), 403);
    }

    private function authorizeRequest(Student $student, StkRequest $request): void
    {
        $this->authorizeChild($student);

        abort_unless($request->student_id === $student->id && $request->user_id === auth()->id(), 404);
    }

    /**
     * A prompt this parent sent for this child in the last few minutes that is still open.
     */
    private function activeRequest(Student $student): ?StkRequest
    {
        return StkRequest::where('student_id', $student->id)
            ->where('user_id', auth()->id())
            ->whereIn('status', ['pending', 'confirming'])
            ->where('created_at', '>=', now()->subMinutes(3))
            ->latest('id')
            ->first();
    }
}