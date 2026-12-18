<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\LearnerCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $rows = $this->query($request)->orderByDesc('id')->paginate(30)->withQueryString();

        return view('system.audit', [
            'rows'   => $rows,
            'people' => DB::table('audit_logs')->whereNotNull('user_id')->select('user_id', 'user_name')->distinct()->orderBy('user_name')->get(),
            'types'  => DB::table('audit_logs')->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
            'stats'  => [
                'today'   => DB::table('audit_logs')->where('created_at', '>=', today())->count(),
                'week'    => DB::table('audit_logs')->where('created_at', '>=', now()->subDays(7))->count(),
                'failed'  => DB::table('audit_logs')->where('event', 'login_failed')->where('created_at', '>=', now()->subDay())->count(),
                'total'   => DB::table('audit_logs')->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->orderByDesc('id')->limit(10000)->get()->map(function ($r) {
            $changes = collect(json_decode((string) $r->changes, true) ?: [])->map(function ($c, $field) {
                return $field . ': ' . (array_key_exists('old', $c) ? json_encode($c['old']) : '') . (array_key_exists('old', $c) && array_key_exists('new', $c) ? ' -> ' : '') . (array_key_exists('new', $c) ? json_encode($c['new']) : '');
            })->implode('; ');

            return [$r->created_at, $r->user_name, $r->user_roles, Audit::EVENTS[$r->event][0] ?? $r->event, $r->auditable_type, $r->label, Audit::describe($r), $changes, $r->ip];
        })->all();

        Audit::note('export', 'Exported the audit log (' . count($rows) . ' entries)');

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            LearnerCsv::write($handle, ['When', 'Who', 'Roles', 'Event', 'Record type', 'Record', 'Description', 'Changes', 'IP address'], $rows);
            fclose($handle);
        }, 'audit-log-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        return DB::table('audit_logs')
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->user, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->event, fn ($q, $e) => $q->where('event', $e))
            ->when($request->type, fn ($q, $t) => $q->where('auditable_type', $t))
            ->when($request->id, fn ($q, $id) => $q->where('auditable_id', $id))
            ->when($request->q, function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('label', 'like', "%{$s}%")
                      ->orWhere('description', 'like', "%{$s}%")
                      ->orWhere('user_name', 'like', "%{$s}%")
                      ->orWhere('changes', 'like', "%{$s}%");
                });
            });
    }
}