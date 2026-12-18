<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetFile;
use App\Models\AssetLocation;
use App\Models\AssetVerification;
use App\Models\Expense;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Assets\Assets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status');

        $assets = Asset::with(['category', 'location', 'custodian'])
            ->when(
                $request->input('q'),
                fn ($q, $s) => $q->where(fn ($w) => $w
                    ->where('tag', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('serial', 'like', "%{$s}%")
                    ->orWhere('make', 'like', "%{$s}%")
                    ->orWhere('model', 'like', "%{$s}%"))
            )
            ->when($request->input('category'), fn ($q, $v) => $q->where('asset_category_id', $v))
            ->when($request->input('location'), fn ($q, $v) => $q->where('location_id', $v))
            ->when($request->input('rating'), fn ($q, $v) => $q->where('condition_rating', $v))
            ->when($request->boolean('nolocation'), fn ($q) => $q->whereNull('location_id'))
            ->when(
                $request->boolean('warranty'),
                fn ($q) => $q->whereNotNull('warranty_until')
                    ->whereBetween('warranty_until', [
                        today()->toDateString(),
                        today()->addDays((int) config('assets.warranty_warn_days', 30))->toDateString(),
                    ])
            )
            ->when(
                $status === 'all',
                fn ($q) => $q,
                fn ($q) => $status
                    ? $q->where('status', $status)
                    : $q->where('status', '!=', 'disposed')
            )
            ->orderBy('tag')
            ->paginate(25)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'values' => $assets->mapWithKeys(
                fn ($a) => [$a->id => Assets::value($a)]
            ),
            's' => Assets::snapshot(),
            'sum' => Assets::summary(),
            'categories' => AssetCategory::orderBy('sort_order')->get(),
            'locations' => AssetLocation::orderBy('name')->get(),
            'canManage' => $request->user()->hasAnyRole([
                'admin',
                'bursar',
                'storekeeper',
            ]),
        ]);
    }

    /* ================================================================
     | Registering
     * ================================================================ */

    public function create(Request $request): View
    {
        $asset = new Asset([
            'quantity' => 1,
            'funding' => 'purchased',
            'condition_rating' => 'new',
            'status' => 'in_use',
            'purchase_date' => today(),
        ]);

        if (
            $request->filled('expense')
            && ($e = Expense::find($request->input('expense')))
        ) {
            $asset->fill([
                'name' => \Illuminate\Support\Str::limit(
                    (string) $e->description,
                    140,
                    ''
                ),
                'unit_cost' => $e->amount,
                'purchase_date' => $e->expense_date,
                'vendor_id' => $e->vendor_id,
                'expense_id' => $e->id,
            ]);
        }

        if (
            $request->filled('clone')
            && ($c = Asset::find($request->input('clone')))
        ) {
            $asset->fill($c->only([
                'name',
                'asset_category_id',
                'location_id',
                'custodian_id',
                'custodian_note',
                'make',
                'model',
                'unit_cost',
                'purchase_date',
                'funding',
                'vendor_id',
                'expense_id',
                'income_id',
                'warranty_until',
                'condition_rating',
            ]));
        }

        return view('assets.form', $this->formData() + [
            'asset' => $asset,
            'editing' => false,
            'unregistered' => Assets::unregistered(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $conditions = $this->assetOptions('conditions');

        $d = $request->validate($this->rules() + [
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:5000',
            ],
            'tagging' => [
                'required',
                'in:group,each',
            ],
            'asset_category_id' => [
                'required',
                'exists:asset_categories,id',
            ],
            'condition_rating' => [
                'required',
                Rule::in(array_keys($conditions)),
            ],
            'status' => [
                'required',
                'in:in_use,in_store',
            ],
            'files' => [
                'nullable',
                'array',
                'max:' . (int) config('assets.max_files', 10),
            ],
            'files.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:' . ((int) config('assets.max_file_mb', 5) * 1024),
            ],
        ]);

        $this->checkSerial($d['serial'] ?? null);

        $made = Assets::create($d, $request->user());

        foreach ($made as $a) {
            Assets::attach(
                $a,
                array_values(array_filter((array) $request->file('files', []))),
                'photo',
                $request->user()
            );
        }

        return (
            $made->count() === 1
                ? redirect()->route('assets.show', $made->first())
                : redirect()->route('assets.index', ['q' => $made->first()->tag])
        )->with(
            'success',
            $made->count() === 1
                ? "Registered as {$made->first()->tag}."
                : "Registered {$made->count()} items, {$made->first()->tag} to {$made->last()->tag}. Print their labels from the register."
        );
    }

    public function show(Request $request, Asset $asset): View
    {
        $asset->load([
            'category',
            'location',
            'custodian',
            'vendor',
            'expense',
            'income',
            'requester',
            'approver',
            'files',
            'events' => fn ($q) => $q->with('user')->orderByDesc('id')->limit(40),
            'jobs' => fn ($q) => $q->latest('id')->limit(8),
        ]);

        return view('assets.show', $this->formData() + [
            'asset' => $asset,
            'v' => Assets::value($asset),
            'canManage' => $request->user()->hasAnyRole([
                'admin',
                'bursar',
                'storekeeper',
            ]),
            'canApprove' => $request->user()->hasAnyRole([
                'admin',
                'headteacher',
            ]) && $asset->status === 'disposal_requested',
            'parent' => $asset->parent_id
                ? Asset::find($asset->parent_id)
                : null,
        ]);
    }

    public function edit(Asset $asset): View
    {
        return view('assets.form', $this->formData() + [
            'asset' => $asset,
            'editing' => true,
            'unregistered' => collect(),
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $d = $request->validate($this->rules($asset));

        $this->checkSerial($d['serial'] ?? null, $asset->id);

        $asset->update(
            collect($d)
                ->map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v)
                ->all()
        );

        Assets::event($asset, 'note', 'Details updated', $request->user());

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', 'Details updated.');
    }

    /* ================================================================
     | Moving, condition, notes, files
     * ================================================================ */

    public function move(Request $request, Asset $asset): RedirectResponse
    {
        $d = $request->validate([
            'location_id' => ['nullable', 'exists:asset_locations,id'],
            'custodian_id' => ['nullable', 'exists:users,id'],
            'custodian_note' => ['nullable', 'string', 'max:120'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $target = Assets::move($asset, $d, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('assets.show', $target)
            ->with(
                'success',
                $target->id === $asset->id
                    ? 'Moved.'
                    : "Moved. The moved items are now {$target->tag}."
            );
    }

    public function condition(Request $request, Asset $asset): RedirectResponse
    {
        $conditions = $this->assetOptions('conditions');

        $d = $request->validate([
            'rating' => [
                'required',
                Rule::in(array_keys($conditions)),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        Assets::setCondition(
            $asset,
            $d['rating'],
            $d['note'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Condition recorded.');
    }

    public function note(Request $request, Asset $asset): RedirectResponse
    {
        $d = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ]);

        Assets::event(
            $asset,
            'note',
            trim($d['note']),
            $request->user()
        );

        return back()->with('success', 'Note added to the history.');
    }

    public function upload(Request $request, Asset $asset): RedirectResponse
    {
        $request->validate([
            'kind' => ['required', 'in:photo,invoice,warranty,other'],
            'files' => [
                'required',
                'array',
                'max:' . (int) config('assets.max_files', 10),
            ],
            'files.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:' . ((int) config('assets.max_file_mb', 5) * 1024),
            ],
        ]);

        Assets::attach(
            $asset,
            array_values(array_filter((array) $request->file('files'))),
            $request->input('kind'),
            $request->user()
        );

        return back()->with('success', 'Files added.');
    }

    public function file(Request $request, AssetFile $file)
    {
        $user = $request->user();

        if ($file->job_id) {
            abort_unless(
                $user->hasAnyRole([
                    'admin',
                    'bursar',
                    'storekeeper',
                    'maintenance',
                    'headteacher',
                ]) || (int) $file->job?->reported_by === (int) $user->id,
                404
            );
        } else {
            abort_unless(
                $user->hasAnyRole([
                    'admin',
                    'bursar',
                    'storekeeper',
                    'maintenance',
                    'headteacher',
                ]),
                404
            );
        }

        $path = $request->boolean('thumb') && $file->thumb_path
            ? $file->thumb_path
            : $file->path;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response(
            $path,
            $file->original_name,
            [
                'Content-Type' => $request->boolean('thumb') && $file->thumb_path
                    ? 'image/jpeg'
                    : $file->mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    /* ================================================================
     | Disposal
     * ================================================================ */

    public function dispose(Request $request, Asset $asset): RedirectResponse
    {
        $reasons = $this->assetOptions('disposal_reasons');

        $d = $request->validate([
            'reason' => [
                'required',
                Rule::in(array_keys($reasons)),
            ],
            'disposal_on' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'proceeds' => ['nullable', 'numeric', 'min:0'],
            'note' => ['required', 'string', 'max:300'],
        ], [
            'note.required' => 'Say what happened.',
        ]);

        try {
            $target = Assets::requestDisposal(
                $asset,
                $d,
                $request->user()
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('assets.show', $target)
            ->with(
                'success',
                'Disposal requested. The headteacher or an administrator must approve it.'
            );
    }

    public function approve(Request $request, Asset $asset): RedirectResponse
    {
        try {
            $a = Assets::approveDisposal($asset, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Disposal approved.' . (
                $a->disposal_income_id
                    ? ' The sale proceeds were added to Other Income as expected money.'
                    : ''
            )
        );
    }

    public function reject(Request $request, Asset $asset): RedirectResponse
    {
        $d = $request->validate([
            'reason' => ['required', 'string', 'max:300'],
        ], [
            'reason.required' => 'Say why it is not approved.',
        ]);

        try {
            Assets::rejectDisposal(
                $asset,
                $request->user(),
                $d['reason']
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            'Disposal not approved. The asset is back in use.'
        );
    }

    /* ================================================================
     | Labels, export, report
     * ================================================================ */

    public function labels(Request $request): View
    {
        $assets = Asset::with(['category', 'location'])
            ->where('status', '!=', 'disposed')
            ->when(
                $request->input('ids'),
                fn ($q, $ids) => $q->whereIn('id', (array) $ids)
            )
            ->when(
                $request->input('location'),
                fn ($q, $v) => $q->where('location_id', $v)
            )
            ->when(
                $request->input('category'),
                fn ($q, $v) => $q->where('asset_category_id', $v)
            )
            ->orderBy('tag')
            ->limit(300)
            ->get();

        return view('assets.labels', [
            'assets' => $assets,
        ]);
    }

    public function export(Request $request)
    {
        $rows = Asset::with([
            'category',
            'location',
            'custodian',
        ])
            ->when(
                $request->input('status') !== 'all',
                fn ($q) => $q->where('status', '!=', 'disposed')
            )
            ->orderBy('tag')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Tag',
                'Name',
                'Category',
                'Location',
                'Held by',
                'Make',
                'Model',
                'Serial',
                'Quantity',
                'Unit cost',
                'Total cost',
                'Purchased',
                'Condition',
                'Status',
                'Warranty until',
                'Depreciation to date',
                'Net book value',
            ]);

            foreach ($rows as $a) {
                $v = Assets::value($a);

                fputcsv($out, [
                    $a->tag,
                    $a->name,
                    $a->category?->name,
                    $a->location?->name,
                    $a->custodian?->name ?? $a->custodian_note,
                    $a->make,
                    $a->model,
                    $a->serial,
                    $a->quantity,
                    $a->unit_cost,
                    $v['cost'],
                    $a->purchase_date?->format('Y-m-d'),
                    $a->conditionMeta()[0],
                    $a->statusLabel(),
                    $a->warranty_until?->format('Y-m-d'),
                    $v['accum'],
                    $v['nbv'],
                ]);
            }

            fclose($out);
        }, 'Asset-register-' . today()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function report(Request $request): View
    {
        $verified = AssetVerification::selectRaw(
            'location_id, max(taken_on) as last'
        )
            ->groupBy('location_id')
            ->pluck('last', 'location_id');

        return view('assets.report', [
            'sum' => Assets::summary(),
            's' => Assets::snapshot(),
            'warranty' => Assets::warrantyEnding(),

            'poor' => Asset::with('location')
                ->where('status', '!=', 'disposed')
                ->whereIn('condition_rating', ['poor', 'broken'])
                ->orderBy('tag')
                ->limit(40)
                ->get(),

            'disposed' => Asset::where('status', 'disposed')
                ->whereYear('disposal_on', now()->year)
                ->orderByDesc('disposal_on')
                ->get(),

            'pending' => Asset::with('requester')
                ->where('status', 'disposal_requested')
                ->get(),

            'rooms' => AssetLocation::where('active', true)
                ->withCount([
                    'assets as live' => fn ($q) => $q->where('status', '!=', 'disposed'),
                ])
                ->orderBy('name')
                ->get()
                ->map(fn ($l) => [
                    'l' => $l,
                    'last' => $verified[$l->id] ?? null,
                ]),

            'months' => (int) config('assets.verify_months', 12),
        ]);
    }

    /* ================================================================
     | Shared form data and validation
     * ================================================================ */

    private function formData(): array
    {
        return [
            'categories' => AssetCategory::where('active', true)
                ->orderBy('sort_order')
                ->get(),

            'locations' => AssetLocation::where('active', true)
                ->orderBy('name')
                ->get(),

            'vendors' => Vendor::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),

            'users' => User::whereNull('disabled_at')
                ->whereHas('roles', fn ($q) => $q->whereIn('name', [
                    'admin',
                    'headteacher',
                    'teacher',
                    'bursar',
                    'storekeeper',
                    'maintenance',
                ]))
                ->orderBy('name')
                ->get(['id', 'name']),

            // Explicitly pass configuration options to the Blade views.
            'conditions' => $this->assetOptions('conditions'),

            'fundingOptions' => $this->assetOptions('funding'),
        ];
    }

    /**
     * Safely retrieve an asset configuration array.
     */
    private function assetOptions(string $key): array
    {
        $options = config("assets.{$key}", []);

        return is_array($options) ? $options : [];
    }

    private function rules(?Asset $a = null): array
    {
        $fundingOptions = $this->assetOptions('funding');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'location_id' => [
                'nullable',
                'exists:asset_locations,id',
            ],

            'custodian_id' => [
                'nullable',
                'exists:users,id',
            ],

            'custodian_note' => [
                'nullable',
                'string',
                'max:120',
            ],

            'make' => [
                'nullable',
                'string',
                'max:80',
            ],

            'model' => [
                'nullable',
                'string',
                'max:80',
            ],

            'serial' => [
                'nullable',
                'string',
                'max:80',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'unit_cost' => [
                'required',
                'numeric',
                'min:0',
                'max:1000000000',
            ],

            'purchase_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'funding' => [
                'required',
                Rule::in(array_keys($fundingOptions)),
            ],

            'vendor_id' => [
                'nullable',
                'exists:vendors,id',
            ],

            'expense_id' => [
                'nullable',
                'exists:expenses,id',
            ],

            'income_id' => [
                'nullable',
                'exists:incomes,id',
            ],

            'warranty_until' => [
                'nullable',
                'date',
            ],

            'useful_life_years' => [
                'nullable',
                'numeric',
                'min:0.5',
                'max:100',
            ],

            'residual_percent' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    private function checkSerial(?string $serial, ?int $ignore = null): void
    {
        if (
            filled($serial)
            && Asset::where('serial', trim($serial))
                ->when(
                    $ignore,
                    fn ($q) => $q->where('id', '!=', $ignore)
                )
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'serial' => 'Another asset already has that serial number.',
            ]);
        }
    }
}
