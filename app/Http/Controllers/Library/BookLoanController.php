<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BookLoanController extends Controller
{
    public function index(Request $request): View
    {
        // Keep loan statuses current when the list is opened.
        BookLoan::query()
            ->where('status', 'borrowed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->update(['status' => 'overdue']);

        $query = BookLoan::query()
            ->with([
                'bookCopy.book',
                'student',
                'teacher.user',
                'issuer',
                'receiver',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereHas('bookCopy', function ($copyQuery) use ($search) {
                    $copyQuery->where('accession_number', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('book', function ($bookQuery) use ($search) {
                            $bookQuery->where('title', 'like', "%{$search}%")
                                ->orWhere('author', 'like', "%{$search}%");
                        });
                })
                ->orWhereHas('student', function ($studentQuery) use ($search) {
                    $studentQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->orWhereHas('teacher.user', function ($teacherQuery) use ($search) {
                    $teacherQuery->where('name', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('borrower_type')) {
            if ($request->borrower_type === 'student') {
                $query->whereNotNull('student_id');
            } elseif ($request->borrower_type === 'teacher') {
                $query->whereNotNull('teacher_id');
            }
        }

        $loans = $query->latest('issued_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => BookLoan::count(),
            'borrowed' => BookLoan::where('status', 'borrowed')->count(),
            'overdue' => BookLoan::where('status', 'overdue')->count(),
            'returned' => BookLoan::where('status', 'returned')->count(),
            'lost' => BookLoan::where('status', 'lost')->count(),
        ];

        return view('library.book-loans.index', compact('loans', 'stats'));
    }

    public function create(): View
    {
        $bookCopies = BookCopy::query()
            ->with('book')
            ->where('status', 'available')
            ->orderBy('accession_number')
            ->get();

        $students = Student::query()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $teachers = Teacher::query()
            ->with('user')
            ->orderBy('staff_no')
            ->get();

        return view('library.book-loans.create', compact(
            'bookCopies',
            'students',
            'teachers'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_copy_id' => ['required', 'integer', 'exists:book_copies,id'],
            'borrower_type' => ['required', 'in:student,teacher'],
            'student_id' => ['nullable', 'required_if:borrower_type,student', 'exists:students,id'],
            'teacher_id' => ['nullable', 'required_if:borrower_type,teacher', 'exists:teachers,id'],
            'issued_at' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issued_at'],
            'issue_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (
            ($validated['borrower_type'] === 'student' && !empty($validated['teacher_id'])) ||
            ($validated['borrower_type'] === 'teacher' && !empty($validated['student_id']))
        ) {
            throw ValidationException::withMessages([
                'borrower_type' => 'Select either a student or a teacher, not both.',
            ]);
        }

        DB::transaction(function () use ($validated) {
            $copy = BookCopy::query()
                ->lockForUpdate()
                ->findOrFail($validated['book_copy_id']);

            if ($copy->status !== 'available') {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'This book copy is no longer available for borrowing.',
                ]);
            }

            BookLoan::create([
                'book_copy_id' => $copy->id,
                'student_id' => $validated['borrower_type'] === 'student'
                    ? $validated['student_id']
                    : null,
                'teacher_id' => $validated['borrower_type'] === 'teacher'
                    ? $validated['teacher_id']
                    : null,
                'issued_by' => auth()->id(),
                'issued_at' => $validated['issued_at'],
                'due_date' => $validated['due_date'],
                'status' => 'borrowed',
                'fine_amount' => 0,
                'fine_paid' => 0,
                'issue_notes' => $validated['issue_notes'] ?? null,
            ]);

            $copy->update(['status' => 'borrowed']);
        });

        return redirect()
            ->route('library.book-loans.index')
            ->with('success', 'Book issued successfully.');
    }

    public function returnForm(BookLoan $bookLoan): View
    {
        if (!in_array($bookLoan->status, ['borrowed', 'overdue'], true)) {
            return redirect()
                ->route('library.book-loans.index')
                ->with('error', 'Only borrowed or overdue books can be returned.');
        }

        $bookLoan->load([
            'bookCopy.book',
            'student',
            'teacher.user',
        ]);

        return view('library.book-loans.return', compact('bookLoan'));
    }

    public function returnBook(Request $request, BookLoan $bookLoan): RedirectResponse
    {
        $validated = $request->validate([
            'fine_amount' => ['required', 'numeric', 'min:0'],
            'fine_paid' => ['required', 'numeric', 'min:0'],
            'return_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ((float) $validated['fine_paid'] > (float) $validated['fine_amount']) {
            throw ValidationException::withMessages([
                'fine_paid' => 'The amount paid cannot exceed the total fine.',
            ]);
        }

        DB::transaction(function () use ($validated, $bookLoan) {
            $loan = BookLoan::query()
                ->lockForUpdate()
                ->findOrFail($bookLoan->id);

            if (!in_array($loan->status, ['borrowed', 'overdue'], true)) {
                throw ValidationException::withMessages([
                    'bookLoan' => 'This loan is no longer active.',
                ]);
            }

            $loan->update([
                'returned_at' => today(),
                'received_by' => auth()->id(),
                'status' => 'returned',
                'fine_amount' => $validated['fine_amount'],
                'fine_paid' => $validated['fine_paid'],
                'return_notes' => $validated['return_notes'] ?? null,
            ]);

            BookCopy::whereKey($loan->book_copy_id)
                ->update(['status' => 'available']);
        });

        return redirect()
            ->route('library.book-loans.index')
            ->with('success', 'Book returned successfully.');
    }

    public function markLost(BookLoan $bookLoan): RedirectResponse
    {
        if (!in_array($bookLoan->status, ['borrowed', 'overdue'], true)) {
            return redirect()
                ->route('library.book-loans.index')
                ->with('error', 'Only active loans can be marked as lost.');
        }

        DB::transaction(function () use ($bookLoan) {
            $loan = BookLoan::query()
                ->lockForUpdate()
                ->findOrFail($bookLoan->id);

            if (!in_array($loan->status, ['borrowed', 'overdue'], true)) {
                throw ValidationException::withMessages([
                    'bookLoan' => 'This loan is no longer active.',
                ]);
            }

            $loan->update([
                'status' => 'lost',
                'received_by' => auth()->id(),
                'returned_at' => null,
            ]);

            BookCopy::whereKey($loan->book_copy_id)
                ->update(['status' => 'lost']);
        });

        return redirect()
            ->route('library.book-loans.index')
            ->with('success', 'Book loan marked as lost.');
    }
}
