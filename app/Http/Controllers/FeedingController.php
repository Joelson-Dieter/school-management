<?php

namespace App\Http\Controllers;

use App\Models\FeedingEnrolment;
use App\Models\LearnerWelfareProfile;
use App\Models\MealService;
use App\Models\MealType;
use App\Models\MenuPlan;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StockItem;
use App\Support\FeeBilling;
use App\Support\Stores\Feeding;
use App\Support\Stores\Stock;
use App\Support\Welfare\Access;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class FeedingController extends Controller
{
    public function index(Request $request): View
    {
        $today = Feeding::defaultServings(today());

        return view('feeding.index', [
            'today'    => $today,
            'services' => MealService::with('mealType')->where('served_on', today())->where('status', 'posted')->get(),
            'meals'    => MealType::where('active', true)->orderBy('sort_order')->get(),
            'forecast' => Feeding::forecast(5),
            'enrolment' => FeedingEnrolment::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'recent'   => MealService::with('mealType')->where('status', 'posted')->orderByDesc('served_on')->orderByDesc('id')->limit(6)->get(),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    /* ================================================================
     |  Menu and recipes
     * ================================================================ */

    public function menu(Request $request): View
    {
        $plan = MenuPlan::get()->mapWithKeys(fn ($p) => [$p->weekday . '-' . $p->meal_type_id => $p->recipe_id]);

        return view('feeding.menu', [
            'meals' => MealType::where('active', true)->orderBy('sort_order')->get(), 'recipes' => Recipe::with(['mealType', 'items'])->orderBy('name')->get(),
            'plan'  => $plan, 'days' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'],
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function planSave(Request $request): RedirectResponse
    {
        $d = $request->validate(['plan' => ['nullable', 'array'], 'plan.*.*' => ['nullable', 'exists:recipes,id']]);

        DB::transaction(function () use ($d) {
            MenuPlan::query()->delete();

            foreach ((array) ($d['plan'] ?? []) as $weekday => $meals) {
                foreach ($meals as $mealId => $recipeId) {
                    if ($recipeId && (int) $weekday >= 1 && (int) $weekday <= 5) {
                        MenuPlan::create(['weekday' => (int) $weekday, 'meal_type_id' => (int) $mealId, 'recipe_id' => (int) $recipeId]);
                    }
                }
            }
        });

        return back()->with('success', 'Weekly menu saved. The forecast now uses it.');
    }

    public function recipeForm(?Recipe $recipe = null): View
    {
        return view('feeding.recipe_form', [
            'recipe' => $recipe ?? new Recipe(['active' => true]), 'editing' => (bool) $recipe, 'meals' => MealType::where('active', true)->orderBy('sort_order')->get(),
            'items' => StockItem::where('active', true)->orderBy('name')->get(), 'rows' => $recipe ? $recipe->items->map(fn ($i) => ['stock_item_id' => $i->stock_item_id, 'qty' => $i->qty_per_100])->all() : [],
        ]);
    }

    public function recipeStore(Request $request): RedirectResponse
    {
        [$data, $lines] = $this->recipeData($request);

        DB::transaction(function () use ($data, $lines, &$recipe) {
            $recipe = Recipe::create($data + ['active' => true]);
            $this->saveLines($recipe, $lines);
        });

        return redirect()->route('feeding.menu')->with('success', "Recipe \"{$recipe->name}\" saved.");
    }

    public function recipeUpdate(Request $request, Recipe $recipe): RedirectResponse
    {
        [$data, $lines] = $this->recipeData($request, $recipe);

        DB::transaction(function () use ($recipe, $data, $lines) {
            $recipe->update($data);
            $recipe->items()->delete();
            $this->saveLines($recipe, $lines);
        });

        return redirect()->route('feeding.menu')->with('success', 'Recipe updated.');
    }

    public function recipeToggle(Recipe $recipe): RedirectResponse
    {
        $recipe->update(['active' => ! $recipe->active]);

        return back()->with('success', $recipe->active ? 'Recipe is active again.' : 'Recipe hidden from new meals.');
    }

    /* ================================================================
     |  Recording meals
     * ================================================================ */

    public function service(Request $request): View
    {
        return view('feeding.service', [
            'services' => MealService::with(['mealType', 'recipe', 'recorder'])->orderByDesc('served_on')->orderByDesc('id')->paginate(20),
            'canManage' => $request->user()->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function serviceForm(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : today();
        $meals = MealType::where('active', true)->orderBy('sort_order')->get();

        $recipes = Recipe::with('items.item')->where('active', true)->orderBy('name')->get()->map(fn ($r) => [
            'id' => $r->id, 'name' => $r->name, 'meal' => $r->meal_type_id,
            'items' => $r->items->map(fn ($i) => ['id' => $i->stock_item_id, 'name' => $i->item->name, 'unit' => $i->item->unit, 'per100' => $i->qty_per_100, 'stock' => $i->item->qty])->all(),
        ])->values();

        return view('feeding.service_form', [
            'date' => $date, 'meals' => $meals, 'recipes' => $recipes, 'defaults' => Feeding::defaultServings($date),
            'plan' => MenuPlan::get()->mapWithKeys(fn ($p) => [$p->weekday . '-' . $p->meal_type_id => $p->recipe_id]), 'diet' => Feeding::dietAlerts(),
        ]);
    }

    public function serviceStore(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'served_on'    => ['required', 'date', 'before_or_equal:today'],
            'meal_type_id' => ['required', 'exists:meal_types,id'],
            'recipe_id'    => ['nullable', 'exists:recipes,id'],
            'servings'     => ['required', 'integer', 'min:1', 'max:100000'],
            'notes'        => ['nullable', 'string', 'max:255'],
            'qty'          => ['nullable', 'array'],
            'qty.*'        => ['nullable', 'numeric', 'min:0'],
        ], ['servings.required' => 'Enter how many learners were served.']);

        try {
            $service = Feeding::record($d, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('feeding.service')->with('success', 'Recorded: ' . number_format($service->servings) . ' servings at KES ' . number_format($service->cost_per_serving, 2) . ' each (KES ' . number_format($service->cost, 2) . '). The stock has been used.');
    }

    public function serviceVoid(Request $request, MealService $service): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Say why it is being voided.']);

        try {
            Feeding::void($service, $d['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Meal voided and the stock put back.');
    }

    /* ================================================================
     |  Who eats
     * ================================================================ */

    public function enrolment(Request $request): View
    {
        $user    = $request->user();
        $classId = (int) $request->input('class');

        $students = $classId
            ? Student::with('section.schoolClass')->where('status', 'active')->whereHas('section', fn ($q) => $q->where('school_class_id', $classId))->orderBy('first_name')->get()
            : collect();

        $welfare = Access::team($user);
        $free    = $welfare ? LearnerWelfareProfile::where('vulnerable', true)->pluck('student_id') : collect();

        return view('feeding.enrolment', [
            'classes' => SchoolClass::all()->sortBy('name', SORT_NATURAL)->values(), 'classId' => $classId, 'students' => $students,
            'enrolled' => FeedingEnrolment::whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id'),
            'counts' => FeedingEnrolment::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'total' => Student::where('status', 'active')->count(),
            'suggest' => $welfare ? Student::with('section.schoolClass')->whereIn('id', $free)->where('status', 'active')->whereNotIn('id', FeedingEnrolment::where('status', '!=', 'paying')->select('student_id'))->orderBy('first_name')->get() : collect(),
            'canManage' => $user->hasAnyRole(['admin', 'bursar', 'storekeeper']),
        ]);
    }

    public function enrolmentSave(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'status'    => ['required', 'array'],
            'status.*'  => ['nullable', Rule::in(array_merge(['none'], array_keys(FeedingEnrolment::STATUSES)))],
            'diet'      => ['nullable', 'array'],
            'diet.*'    => ['nullable', 'string', 'max:200'],
            'sponsor'   => ['nullable', 'array'],
            'sponsor.*' => ['nullable', 'string', 'max:120'],
        ]);

        $changed = 0;

        foreach ($d['status'] as $studentId => $status) {
            if (! Student::whereKey($studentId)->exists()) {
                continue;
            }

            if (! $status || $status === 'none') {
                $changed += FeedingEnrolment::where('student_id', $studentId)->delete();

                continue;
            }

            FeedingEnrolment::updateOrCreate(['student_id' => (int) $studentId], [
                'status' => $status, 'diet_note' => filled($d['diet'][$studentId] ?? null) ? trim($d['diet'][$studentId]) : null,
                'sponsor' => $status === 'sponsored' && filled($d['sponsor'][$studentId] ?? null) ? trim($d['sponsor'][$studentId]) : null, 'updated_by' => $request->user()->id,
            ]);

            $changed++;
        }

        return back()->with('success', 'Meal enrolment saved.');
    }

    /** Enrol a whole class, or give free meals to chosen learners */
    public function enrolmentBulk(Request $request): RedirectResponse
    {
        $d = $request->validate(['class' => ['nullable', 'exists:school_classes,id'], 'status' => ['required', Rule::in(array_keys(FeedingEnrolment::STATUSES))],
            'students' => ['nullable', 'array'], 'students.*' => ['exists:students,id']]);

        $ids = ! empty($d['students'])
            ? $d['students']
            : Student::where('status', 'active')->whereHas('section', fn ($q) => $q->where('school_class_id', $d['class'] ?? 0))->pluck('id')->all();

        foreach ($ids as $id) {
            FeedingEnrolment::updateOrCreate(['student_id' => $id], ['status' => $d['status'], 'updated_by' => $request->user()->id]);
        }

        return back()->with('success', count($ids) . ' ' . (count($ids) === 1 ? 'learner' : 'learners') . ' set to: ' . FeedingEnrolment::STATUSES[$d['status']] . '.');
    }

    /* ================================================================
     |  Forecast and reports
     * ================================================================ */

    public function forecast(Request $request): View
    {
        $days = in_array((int) $request->input('days'), [5, 10, 20], true) ? (int) $request->input('days') : 10;

        return view('feeding.forecast', ['f' => Feeding::forecast($days), 'days' => $days]);
    }

    public function report(Request $request): View
    {
        [$term, $year] = FeeBilling::defaultPeriod();

        $term = max(1, min(3, (int) $request->input('term', $term)));
        $year = max(2020, min(2100, (int) $request->input('year', $year)));

        return view('feeding.report', [
            'r' => Feeding::report($term, $year),
            'prev' => $term > 1 ? [$term - 1, $year] : [3, $year - 1], 'next' => $term < 3 ? [$term + 1, $year] : [1, $year + 1],
        ]);
    }

    /* ---------------------------------------------------------------- */

    private function recipeData(Request $request, ?Recipe $recipe = null): array
    {
        $request->merge(['lines' => collect((array) $request->input('lines', []))->filter(fn ($l) => filled($l['stock_item_id'] ?? null))->values()->all()]);

        $d = $request->validate([
            'name'                  => ['required', 'string', 'max:120', Rule::unique('recipes', 'name')->ignore($recipe?->id)],
            'meal_type_id'          => ['nullable', 'exists:meal_types,id'],
            'notes'                 => ['nullable', 'string', 'max:255'],
            'lines'                 => ['required', 'array', 'min:1'],
            'lines.*.stock_item_id' => ['required', 'exists:stock_items,id'],
            'lines.*.qty'           => ['required', 'numeric', 'min:0.001', 'max:100000'],
        ], ['lines.required' => 'Add at least one ingredient.', 'name.unique' => 'A recipe with that name already exists.']);

        return [['name' => trim($d['name']), 'meal_type_id' => $d['meal_type_id'] ?? null, 'notes' => $d['notes'] ?? null], $d['lines']];
    }

    private function saveLines(Recipe $recipe, array $lines): void
    {
        foreach ($lines as $l) {
            RecipeItem::create(['recipe_id' => $recipe->id, 'stock_item_id' => $l['stock_item_id'], 'qty_per_100' => round((float) $l['qty'], 3)]);
        }
    }
}