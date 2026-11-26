<?php

namespace App\Http\Controllers;

use App\Models\BookCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookCategoryController extends Controller
{
    /**
     * Display all book categories.
     */
    public function index(Request $request): View
    {
        $query = BookCategory::query()
            ->withCount('books');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $categories = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $totalCategories = BookCategory::count();
        $activeCategories = BookCategory::where('is_active', true)->count();
        $inactiveCategories = BookCategory::where('is_active', false)->count();

        return view('library.categories.index', compact(
            'categories',
            'totalCategories',
            'activeCategories',
            'inactiveCategories'
        ));
    }

    /**
     * Show the category creation form.
     */
    public function create(): View
    {
        return view('library.categories.create');
    }

    /**
     * Store a new category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:book_categories,name',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
        ]);

        BookCategory::create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()
            ->route('library.categories.index')
            ->with('success', 'Book category created successfully.');
    }

    /**
     * Show the category editing form.
     */
    public function edit(BookCategory $bookCategory): View
    {
        return view('library.categories.edit', compact('bookCategory'));
    }

    /**
     * Update an existing category.
     */
    public function update(Request $request, BookCategory $bookCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('book_categories', 'name')->ignore($bookCategory->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ]);

        $bookCategory->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('library.categories.index')
            ->with('success', 'Book category updated successfully.');
    }

    /**
     * Activate or deactivate a category.
     */
    public function toggleStatus(BookCategory $bookCategory): RedirectResponse
    {
        $bookCategory->update([
            'is_active' => ! $bookCategory->is_active,
        ]);

        $message = $bookCategory->is_active
            ? 'Book category activated successfully.'
            : 'Book category deactivated successfully.';

        return redirect()
            ->route('library.categories.index')
            ->with('success', $message);
    }

    /**
     * Delete a category if it has no linked books.
     */
    public function destroy(BookCategory $bookCategory): RedirectResponse
    {
        if ($bookCategory->books()->exists()) {
            return redirect()
                ->route('library.categories.index')
                ->with('error', 'This category cannot be deleted because it has books linked to it. Deactivate it instead.');
        }

        $bookCategory->delete();

        return redirect()
            ->route('library.categories.index')
            ->with('success', 'Book category deleted successfully.');
    }
}
