<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetLocation;
use App\Models\MaintenanceJob;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Assets\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class MaintenanceController extends Controller
{
    private const MANAGERS = [
        'admin',
        'bursar',
        'storekeeper',
        'maintenance',
        'headteacher',
    ];

    private function manages(Request $request): bool
    {
        return $request->user()->hasAnyRole(self::MANAGERS);
    }

    /**
     * Safely retrieve an asset configuration array.
     */
    private function assetOptions(string $key): array
{
    $options = config("assets.{$key}", []);

    if (is_array($options) && !empty($options)) {
        return $options;
    }

    if ($key === 'priorities') {
        return [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
            'urgent' => 'Urgent',
        ];
    }

    return [];
}

    public function index(Request $request): View
    {
        $manager = $this->manages($request);

        $jobs = MaintenanceJob::query()
            ->when(
                ! $manager,
                fn ($q) => $q->where('reported_by', $request->user()->id)
            )
            ->when(
                $manager && $request->boolean('mine'),
                fn ($q) => $q->where('assigned_to', $request->user()->id)
            )
            ->when(
                $request->input('status') === 'closed',
                fn ($q) => $q->whereIn('status', ['done', 'cancelled']),
                fn ($q) => $request->input('status')
                    ? $q->where('status', $request->input('status'))
                    : $q->whereNotIn('status', ['done', 'cancelled'])
            )
            ->when(
                $request->input('priority'),
                fn ($q, $p) => $q->where('priority', $p)
            )
            ->orderByRaw(
                "field(priority, 'urgent', 'high', 'normal', 'low')"
            )
            ->orderBy('due_on')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('maintenance.index', [
            'jobs' => $jobs,
            'manager' => $manager,
            'canPlan' => $request->user()->hasAnyRole([
                'admin',
                'bursar',
                'storekeeper',
            ]),
        ]);
    }

    /**
     * Display the maintenance report form.
     */
    public function create(): View
    {
        return view('maintenance.report', [
            'locations' => AssetLocation::where('active', true)
                ->orderBy('name')
                ->get(),

            'priorities' => $this->assetOptions('priorities'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $priorities = $this->assetOptions('priorities');

        $d = $request->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'description' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'priority' => [
                'required',
                Rule::in(array_keys($priorities)),
            ],

            'location_id' => [
                'nullable',
                'exists:asset_locations,id',
            ],

            'asset_tag' => [
                'nullable',
                'string',
                'max:20',
            ],

            'files' => [
                'nullable',
                'array',
                'max:4',
            ],

            'files.*' => [
                'image',
                'max:' . ((int) config('assets.max_file_mb', 5) * 1024),
            ],
        ], [
            'title.required' => 'Say what is wrong, in a few words.',
        ]);

        try {
            $job = Maintenance::report(
                $d,
                $request->user(),
                array_values(
                    array_filter((array) $request->file('files', []))
                )
            );
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('maintenance.show', $job)
            ->with(
                'success',
                "Reported as {$job->number}. The maintenance team has been told."
            );
    }

    public function show(Request $request, MaintenanceJob $job): View
    {
        abort_unless(
            $this->manages($request)
            || (int) $job->reported_by === (int) $request->user()->id,
            404
        );

        $job->load([
            'asset.location',
            'location',
            'plan',
            'reporter',
            'assignee',
            'vendor',
            'expense',
            'files',
        ]);

        return view('maintenance.show', [
            'job' => $job,

            'manager' => (
                $this->manages($request)
                && ! $request->user()->hasRole('headteacher')
            ) || $request->user()->hasAnyRole(['admin']),

            'users' => User::whereNull('disabled_at')
                ->whereHas(
                    'roles',
                    fn ($q) => $q->whereIn('name', [
                        'maintenance',
                        'storekeeper',
                        'bursar',
                        'admin',
                    ])
                )
                ->orderBy('name')
                ->get(['id', 'name']),

            'vendors' => Vendor::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(
        Request $request,
        MaintenanceJob $job
    ): RedirectResponse {
        $priorities = $this->assetOptions('priorities');

        $d = $request->validate([
            'status' => [
                'required',
                'in:reported,assigned,in_progress,waiting',
            ],

            'priority' => [
                'required',
                Rule::in(array_keys($priorities)),
            ],

            'assigned_to' => [
                'nullable',
                'exists:users,id',
            ],

            'vendor_id' => [
                'nullable',
                'exists:vendors,id',
            ],

            'due_on' => [
                'nullable',
                'date',
            ],

            'est_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],
        ]);

        try {
            Maintenance::update($job, $d, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Job updated.');
    }

    public function complete(
        Request $request,
        MaintenanceJob $job
    ): RedirectResponse {
        $conditions = $this->assetOptions('conditions');

        $d = $request->validate([
            'resolution' => [
                'required',
                'string',
                'min:3',
                'max:2000',
            ],

            'completed_on' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'actual_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'condition_after' => [
                'nullable',
                Rule::in(array_keys($conditions)),
            ],
        ], [
            'resolution.required' => 'Say what was done.',
        ]);

        $d['create_expense'] = $request->boolean('create_expense');

        try {
            $done = Maintenance::complete(
                $job,
                $d,
                $request->user()
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Job completed.' . (
                $done->expense_id
                    ? ' An expense was created for the cost.'
                    : ''
            )
        );
    }

    public function cancel(
        Request $request,
        MaintenanceJob $job
    ): RedirectResponse {
        $d = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:300',
            ],
        ], [
            'reason.required' => 'Say why it is cancelled.',
        ]);

        try {
            Maintenance::cancel(
                $job,
                $d['reason'],
                $request->user()
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Job cancelled.');
    }

    /* ================================================================
     | Service plans
     * ================================================================ */

    public function plans(): View
    {
        return view('maintenance.plans', [
            'plans' => MaintenancePlan::with([
                'asset',
                'location',
                'assignee',
                'vendor',
            ])
                ->orderByDesc('active')
                ->orderBy('next_due_on')
                ->get(),

            'locations' => AssetLocation::where('active', true)
                ->orderBy('name')
                ->get(),

            'vendors' => Vendor::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'users' => User::whereNull('disabled_at')
                ->whereHas(
                    'roles',
                    fn ($q) => $q->whereIn('name', [
                        'maintenance',
                        'storekeeper',
                        'bursar',
                        'admin',
                    ])
                )
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function planStore(Request $request): RedirectResponse
    {
        $d = $this->planData($request);

        MaintenancePlan::create($d + [
            'created_by' => $request->user()->id,
            'active' => true,
        ]);

        return back()->with(
            'success',
            'Service plan added. A job is created '
            . $d['lead_days']
            . ' days before it is due.'
        );
    }

    public function planUpdate(
        Request $request,
        MaintenancePlan $plan
    ): RedirectResponse {
        $plan->update($this->planData($request));

        return back()->with('success', 'Plan updated.');
    }

    public function planToggle(
        MaintenancePlan $plan
    ): RedirectResponse {
        $plan->update([
            'active' => ! $plan->active,
        ]);

        return back()->with(
            'success',
            $plan->active
                ? 'Plan is active again.'
                : 'Plan paused.'
        );
    }

    public function planRun(): RedirectResponse
    {
        $n = Maintenance::planJobs();

        return back()->with(
            'success',
            $n
                ? "{$n} " . ($n === 1 ? 'job was' : 'jobs were') . ' created.'
                : 'No plan is due yet.'
        );
    }

    private function planData(Request $request): array
    {
        $d = $request->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'asset_tag' => [
                'nullable',
                'string',
                'max:20',
            ],

            'location_id' => [
                'nullable',
                'exists:asset_locations,id',
            ],

            'interval_months' => [
                'required',
                'integer',
                'min:1',
                'max:120',
            ],

            'next_due_on' => [
                'required',
                'date',
            ],

            'lead_days' => [
                'required',
                'integer',
                'min:0',
                'max:60',
            ],

            'assigned_to' => [
                'nullable',
                'exists:users,id',
            ],

            'vendor_id' => [
                'nullable',
                'exists:vendors,id',
            ],

            'est_cost' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $asset = filled($d['asset_tag'] ?? null)
            ? Asset::where(
                'tag',
                strtoupper(trim($d['asset_tag']))
            )->first()
            : null;

        if (filled($d['asset_tag'] ?? null) && ! $asset) {
            throw ValidationException::withMessages([
                'asset_tag' => 'No asset has that tag.',
            ]);
        }

        unset($d['asset_tag']);

        return $d + [
            'asset_id' => $asset?->id,
        ];
    }
}
