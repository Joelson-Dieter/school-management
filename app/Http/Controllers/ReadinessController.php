<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Readiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReadinessController extends Controller
{
    public function index(Request $request): View
    {
        $checks = Readiness::checks();

        if ($request->boolean('online')) {
            $checks['Checked from outside'] = Readiness::online();
        }

        $all    = collect($checks)->flatten(1);
        $manual = Readiness::manual();

        return view('system.readiness', [
            'checks'  => $checks,
            'manual'  => $manual,
            'online'  => $request->boolean('online'),
            'summary' => [
                'fail'   => $all->where('level', 'fail')->count(),
                'warn'   => $all->where('level', 'warn')->count(),
                'ok'     => $all->where('level', 'ok')->count(),
                'done'   => $manual->flatten(1)->where('done', true)->count(),
                'manual' => $manual->flatten(1)->count(),
            ],
        ]);
    }

    public function toggle(Request $request, string $item): RedirectResponse
    {
        abort_unless(in_array($item, Readiness::manualKeys(), true), 404);

        $existing = DB::table('readiness_items')->where('item', $item)->first();

        if ($existing) {
            DB::table('readiness_items')->where('item', $item)->delete();
            Audit::note('security_check', "Unticked go-live item: {$item}");

            return back()->with('success', 'Item marked as not done.');
        }

        $note = trim((string) $request->input('note', ''));

        DB::table('readiness_items')->insert([
            'item' => $item, 'done_at' => now(), 'done_by' => $request->user()->id,
            'note' => $note !== '' ? mb_substr($note, 0, 300) : null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Audit::note('security_check', "Ticked go-live item: {$item}");

        return back()->with('success', 'Item marked as done.');
    }
}