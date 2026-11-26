<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $query = Book::query()
            ->with('category')
            ->withCount(['copies', 'loans']);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('book_category_id', $request->category);
        }

        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }

        $books = $query->latest()->paginate(15)->withQueryString();

        $categories = BookCategory::orderBy('name')->get();

        $totalBooks = Book::count();
        $activeBooks = Book::where('is_active', true)->count();
        $inactiveBooks = Book::where('is_active', false)->count();

        return view('library.books.index', compact(
            'books',
            'categories',
            'totalBooks',
            'activeBooks',
            'inactiveBooks'
        ));
    }

    public function create(): View
    {
        $categories = BookCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('library.books.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_category_id' => [
                'nullable',
                'integer',
                'exists:book_categories,id',
            ],
            'title' => ['required', 'string', 'max:255'],
            'isbn' => [
                'nullable',
                'string',
                'max:30',
                'unique:books,isbn',
            ],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:50'],
            'publication_year' => [
                'nullable',
                'integer',
                'min:1000',
                'max:' . date('Y'),
            ],
            'language' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['title'] = trim($validated['title']);
        $validated['author'] = trim($validated['author']);
        $validated['isbn'] = isset($validated['isbn'])
            ? trim($validated['isbn'])
            : null;

        $validated['is_active'] = $validated['is_active'] ?? true;

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')
                ->store('library/book-covers', 'public');
        }

        Book::create($validated);

        return redirect()
            ->route('library.books.index')
            ->with('success', 'Book registered successfully.');
    }

    public function edit(Book $book): View
    {
        $categories = BookCategory::orderBy('name')->get();

        return view('library.books.edit', compact(
            'book',
            'categories'
        ));
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'book_category_id' => [
                'nullable',
                'integer',
                'exists:book_categories,id',
            ],
            'title' => ['required', 'string', 'max:255'],
            'isbn' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('books', 'isbn')->ignore($book->id),
            ],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:50'],
            'publication_year' => [
                'nullable',
                'integer',
                'min:1000',
                'max:' . date('Y'),
            ],
            'language' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['title'] = trim($validated['title']);
        $validated['author'] = trim($validated['author']);
        $validated['isbn'] = isset($validated['isbn'])
            ? trim($validated['isbn'])
            : null;

        $oldCover = $book->cover_image;

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')
                ->store('library/book-covers', 'public');
        }

        $book->update($validated);

        if (
            $request->hasFile('cover_image')
            && $oldCover
        ) {
            Storage::disk('public')->delete($oldCover);
        }

        return redirect()
            ->route('library.books.index')
            ->with('success', 'Book details updated successfully.');
    }

    public function toggleStatus(Book $book): RedirectResponse
    {
        $book->update([
            'is_active' => ! $book->is_active,
        ]);

        $message = $book->is_active
            ? 'Book activated successfully.'
            : 'Book deactivated successfully.';

        return redirect()
            ->route('library.books.index')
            ->with('success', $message);
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->copies()->exists() || $book->loans()->exists()) {
            return redirect()
                ->route('library.books.index')
                ->with(
                    'error',
                    'This book cannot be deleted because it has physical copies or borrowing records. Deactivate it instead.'
                );
        }

        if ($book->cover_image) {
            Storage::disk('public')->delete($book->cover_image);
        }

        $book->delete();

        return redirect()
            ->route('library.books.index')
            ->with('success', 'Book deleted successfully.');
    }
}
