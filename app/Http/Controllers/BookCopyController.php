<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BookCopyController extends Controller
{
    /**
     * Display all registered book copies.
     */
    public function index(Request $request): View
    {
        $query = BookCopy::query()
            ->with('book')
            ->withCount('loans');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('accession_number', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhereHas('book', function ($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('book_id')) {
            $query->where('book_id', $request->book_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        $copies = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $books = Book::orderBy('title')->get(['id', 'title']);

        $stats = [
            'total' => BookCopy::count(),
            'available' => BookCopy::where('status', 'available')->count(),
            'borrowed' => BookCopy::where('status', 'borrowed')->count(),
            'damaged' => BookCopy::where('status', 'damaged')->count(),
            'lost' => BookCopy::where('status', 'lost')->count(),
        ];

        return view('library.book-copies.index', compact(
            'copies',
            'books',
            'stats'
        ));
    }

    /**
     * Show the form for registering a book copy.
     */
    public function create(): View
    {
        $books = Book::orderBy('title')->get();

        return view('library.book-copies.create', compact('books'));
    }

    /**
     * Store a newly registered book copy.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => [
                'required',
                'integer',
                'exists:books,id',
            ],
            'accession_number' => [
                'required',
                'string',
                'max:50',
                'unique:book_copies,accession_number',
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                'unique:book_copies,barcode',
            ],
            'condition' => [
                'required',
                Rule::in(['new', 'good', 'fair', 'poor', 'damaged']),
            ],
            'status' => [
                'required',
                Rule::in([
                    'available',
                    'borrowed',
                    'lost',
                    'damaged',
                    'withdrawn',
                ]),
            ],
            'purchase_date' => [
                'nullable',
                'date',
            ],
            'purchase_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        BookCopy::create($validated);

        return redirect()
            ->route('library.book-copies.index')
            ->with('success', 'Book copy registered successfully.');
    }

    /**
     * Show the form for editing a book copy.
     */
    public function edit(BookCopy $bookCopy): View
    {
        $books = Book::orderBy('title')->get();

        return view('library.book-copies.edit', compact(
            'bookCopy',
            'books'
        ));
    }

    /**
     * Update an existing book copy.
     */
    public function update(Request $request, BookCopy $bookCopy): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => [
                'required',
                'integer',
                'exists:books,id',
            ],
            'accession_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('book_copies', 'accession_number')
                    ->ignore($bookCopy->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('book_copies', 'barcode')
                    ->ignore($bookCopy->id),
            ],
            'condition' => [
                'required',
                Rule::in(['new', 'good', 'fair', 'poor', 'damaged']),
            ],
            'status' => [
                'required',
                Rule::in([
                    'available',
                    'borrowed',
                    'lost',
                    'damaged',
                    'withdrawn',
                ]),
            ],
            'purchase_date' => [
                'nullable',
                'date',
            ],
            'purchase_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        $bookCopy->update($validated);

        return redirect()
            ->route('library.book-copies.index')
            ->with('success', 'Book copy updated successfully.');
    }

    /**
     * Delete a book copy if it has no loan history.
     */
    public function destroy(BookCopy $bookCopy): RedirectResponse
    {
        if ($bookCopy->loans()->exists()) {
            return redirect()
                ->route('library.book-copies.index')
                ->with(
                    'error',
                    'This copy cannot be deleted because it has loan records.'
                );
        }

        $bookCopy->delete();

        return redirect()
            ->route('library.book-copies.index')
            ->with('success', 'Book copy deleted successfully.');
    }
}