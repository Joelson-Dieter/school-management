<?php

namespace App\Http\Controllers;

use App\Models\PromotionBatch;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentPromotion;
use App\Support\LearnerCsv;
use App\Support\Promoter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PromotionController extends Controller
{
    public function index(): View
    {
        $active = DB::table('students')->where('status', 'active')->count();

        return view('promotion.index', [
            'batches'    => PromotionBatch::with('author')->orderByDesc('id')->limit(30)->get(),
            'year'       => Promoter::defaultYear(),
            'active'     => $active,
            'classCount' => SchoolClass::count(),
        ]);
    }

    /**
     * The planning page: where each class goes, and a live preview of every learner.
     */
    public function plan(Request $request): View
    {
        $input = session('promotion.input');

        // Starting a plan for a year resets whatever was being planned
        if ($request->filled('year')
            && ($request->boolean('reset') || ! $input || (int) ($input['year'] ?? 0) !== (int) $request->input('year'))) {
            $input = ['year' => (int) $request->input('year')];
            session()->put('promotion.input', $input);
        }

        $input ??= ['year' => Promoter::defaultYear()];

        return view('promotion.plan', ['plan' => Promoter::build($input)]);
    }

    /**
     * Recalculate the preview with the choices on the page.
     */
    public function savePlan(Request $request): RedirectResponse
    {
        session()->put('promotion.input', Promoter::normalize($this->validated($request)));

        return redirect()->route('promotion.plan');
    }

    public function commit(Request $request): RedirectResponse
    {
        $input = Promoter::normalize($this->validated($request));
        session()->put('promotion.input', $input);

        // The plan is worked out again here, so a stale preview is never used
        $plan   = Promoter::build($input);
        $totals = $plan['totals'];

        if ($plan['blocking'] > 0) {
            return redirect()->route('promotion.plan')
                ->with('error', $plan['blocking'] . ' ' . ($plan['blocking'] === 1 ? 'problem needs' : 'problems need') . ' fixing first. Nothing was changed.');
        }

        $moving = $totals['promote'] + $totals['repeat'] + $totals['graduate'] + $totals['leave'];

        if ($moving === 0) {
            return redirect()->route('promotion.plan')->with('error', 'Nobody would change, so there is nothing to apply.');
        }

        if (($totals['graduate'] + $totals['leave']) > 0 && ! $request->boolean('confirm_leavers')) {
            return redirect()->route('promotion.plan')
                ->with('error', 'Tick the box to confirm that learners will be marked as graduated or leaving.');
        }

        try {
            $result = Promoter::commit($plan, auth()->id());
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('promotion.plan')
                ->with('error', 'Someone else promoted some of these learners while you were checking. Nothing was changed. The preview below is up to date.');
        }

        session()->forget('promotion.input');

        $batch   = $result['batch'];
        $message = "Promotion for {$batch->year} applied to {$batch->moved()} " . ($batch->moved() === 1 ? 'learner' : 'learners') . '.';

        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} were left alone because they changed since the preview.";
        }

        return redirect()->route('promotion.show', $batch)->with('success', $message);
    }

    public function show(Request $request, PromotionBatch $batch): View
    {
        $batch->load('author');

        $rows = StudentPromotion::with('student')
            ->where('batch_id', $batch->id)
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->orderBy('from_class_id')->orderBy('from_section_id')->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('promotion.show', [
            'batch'    => $batch,
            'rows'     => $rows,
            'classes'  => SchoolClass::pluck('name', 'id'),
            'sections' => Section::pluck('name', 'id'),
            'recorded' => StudentPromotion::where('batch_id', $batch->id)->count(),
        ]);
    }

    public function undo(PromotionBatch $batch): RedirectResponse
    {
        if (! $batch->canUndo()) {
            return back()->with('error', 'This promotion has already been undone.');
        }

        $result = Promoter::undo($batch, auth()->id());

        return redirect()->route('promotion.show', $batch)
            ->with('success', "Undone. {$result['restored']} " . ($result['restored'] === 1 ? 'learner was' : 'learners were') . ' put back where they were'
                . ($result['skipped'] ? ", and {$result['skipped']} were left as they are because they changed since." : '.'));
    }

    public function export(PromotionBatch $batch): StreamedResponse
    {
        $classes  = SchoolClass::pluck('name', 'id');
        $sections = Section::pluck('name', 'id');
        $labels   = ['promote' => 'Promoted', 'repeat' => 'Repeats class', 'graduate' => 'Graduated', 'leave' => 'Left school'];

        $rows = StudentPromotion::with('student')
            ->where('batch_id', $batch->id)
            ->orderBy('from_class_id')->orderBy('from_section_id')->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                $p->student?->admission_no,
                $p->student?->full_name,
                $labels[$p->action] ?? $p->action,
                trim(($classes[$p->from_class_id] ?? '') . ' ' . ($sections[$p->from_section_id] ?? '')),
                $p->to_class_id ? trim(($classes[$p->to_class_id] ?? '') . ' ' . ($sections[$p->to_section_id] ?? '')) : ($p->action === 'repeat' ? 'Same class' : ''),
                $p->to_status,
                number_format((float) $p->balance, 2, '.', ''),
            ])
            ->all();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, ['Admission No', 'Learner', 'Result', 'From', 'To', 'Status Now', 'Owed at the time (KES)'], $rows);
            fclose($handle);
        }, Str::slug("promotion {$batch->year} batch {$batch->id}") . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------------------------------------------------------------- */

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'year'                => ['required', 'integer', 'between:2020,2100'],
            'classes'             => ['nullable', 'array'],
            'classes.*.dest'      => ['nullable', 'string', 'max:12'],
            'classes.*.sections'  => ['nullable', 'in:same,spread'],
            'overrides'           => ['nullable', 'array'],
            'overrides.*'         => ['nullable', 'in:repeat,leave,hold,go'],
            'hold_over'           => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);

        $data['invoices'] = $request->boolean('invoices');

        return $data;
    }
}