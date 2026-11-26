<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\BookLoan;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Contracts\View\View;

class LibraryDashboardController extends Controller
{
    public function index(): View
    {
        // Book collection statistics
        $totalBooks = Book::count();

        $totalCopies = BookCopy::count();

        $availableCopies = BookCopy::where('status', 'available')
            ->count();

        $borrowedCopies = BookCopy::where('status', 'borrowed')
            ->count();

        $overdueLoans = BookLoan::where('status', 'borrowed')
            ->whereDate('due_date', '<', today())
            ->count();

        $lostCopies = BookCopy::where('status', 'lost')
            ->count();

        $damagedCopies = BookCopy::where('status', 'damaged')
            ->count();

        $totalCategories = BookCategory::count();

        // Borrower statistics
        $studentBorrowings = BookLoan::whereNotNull('student_id')
            ->where('status', 'borrowed')
            ->count();

        $teacherBorrowings = BookLoan::whereNotNull('teacher_id')
            ->where('status', 'borrowed')
            ->count();

        $totalStudents = Student::count();

        $totalTeachers = Teacher::count();

        // Recently registered books
        $recentBooks = Book::with('category')
            ->withCount([
                'copies as total_copies',
                'copies as available_copies' => function ($query) {
                    $query->where('status', 'available');
                },
            ])
            ->latest('id')
            ->limit(10)
            ->get();

        // Recent library transactions
        $recentLoans = BookLoan::with([
                'bookCopy.book',
                'student',
                'teacher',
                'issuer',
            ])
            ->latest('issued_at')
            ->latest('id')
            ->limit(10)
            ->get();

        // Overdue books
        $overdueBooks = BookLoan::with([
                'bookCopy.book',
                'student',
                'teacher',
            ])
            ->where('status', 'borrowed')
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        return view('library.dashboard', compact(
            'totalBooks',
            'totalCopies',
            'availableCopies',
            'borrowedCopies',
            'overdueLoans',
            'lostCopies',
            'damagedCopies',
            'totalCategories',
            'studentBorrowings',
            'teacherBorrowings',
            'totalStudents',
            'totalTeachers',
            'recentBooks',
            'recentLoans',
            'overdueBooks'
        ));
    }
}
