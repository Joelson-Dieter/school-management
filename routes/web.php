<?php
use Illuminate\Support\Facades\Schedule;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BookCategoryController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\CurriculumImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeeItemController;
use App\Http\Controllers\FeeReportController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LearnerAccountController;
use App\Http\Controllers\Library\BookLoanController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StkPayController;
use App\Http\Controllers\StrandController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SubStrandController;
use App\Http\Controllers\TeacherAssignmentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TimeSlotController;
use App\Http\Controllers\TimetableController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LibraryDashboardController;
use App\Http\Controllers\FeeReminderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ParentNotificationController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ParentAnnouncementController;
use App\Http\Controllers\LearnerImportController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\LessonCoverageController;
use App\Http\Controllers\LessonPlanController;
use App\Http\Controllers\LessonRecordController;
use App\Http\Controllers\MediaConsentController;
use App\Http\Controllers\PortalEvidenceController;
use App\Http\Controllers\RemedialController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
// Remedial support: learners needing help, support groups and outcomes
// (what each person can open is enforced in RemedialController)
Route::middleware(['auth', 'role:admin|headteacher|teacher'])->prefix('remedial')->group(function () {
    Route::get('/', [RemedialController::class, 'suggest'])->name('remedial.suggest');
    Route::get('groups', [RemedialController::class, 'groups'])->name('remedial.groups');
    Route::post('groups', [RemedialController::class, 'store'])->name('remedial.groups.store');
    Route::get('groups/{group}', [RemedialController::class, 'show'])->whereNumber('group')->name('remedial.groups.show');
    Route::put('groups/{group}', [RemedialController::class, 'update'])->whereNumber('group')->name('remedial.groups.update');
    Route::post('groups/{group}/status', [RemedialController::class, 'status'])->whereNumber('group')->name('remedial.groups.status');
    Route::post('groups/{group}/members', [RemedialController::class, 'addMember'])->whereNumber('group')->name('remedial.groups.members');
    Route::delete('groups/{group}/members/{member}', [RemedialController::class, 'removeMember'])->whereNumber(['group', 'member'])->name('remedial.groups.members.remove');
    Route::post('groups/{group}/sessions', [RemedialController::class, 'recordSession'])->whereNumber('group')->name('remedial.groups.sessions');
    Route::delete('groups/{group}/sessions/{session}', [RemedialController::class, 'deleteSession'])->whereNumber(['group', 'session'])->name('remedial.groups.sessions.delete');
    Route::post('groups/{group}/outcomes', [RemedialController::class, 'outcomes'])->whereNumber('group')->name('remedial.groups.outcomes');
    Route::post('groups/{group}/notify', [RemedialController::class, 'tell'])->whereNumber('group')->name('remedial.groups.notify');
    Route::post('groups/{group}/members/{member}/notify', [RemedialController::class, 'tellMember'])->whereNumber(['group', 'member'])->name('remedial.groups.members.notify');
});
// Lesson plans, records of work, coverage and learner evidence
// (teachers reach only their own; leaders see everything: enforced in the controllers)
Route::middleware(['auth', 'role:admin|headteacher|teacher'])->group(function () {
    Route::prefix('lessons')->group(function () {
        Route::get('/', [LessonPlanController::class, 'week'])->name('lessons.week');

        Route::get('plans', [LessonPlanController::class, 'plans'])->name('lessons.plans');
        Route::get('plans/create', [LessonPlanController::class, 'create'])->name('lessons.plans.create');
        Route::post('plans', [LessonPlanController::class, 'store'])->name('lessons.plans.store');
        Route::get('plans/{plan}', [LessonPlanController::class, 'show'])->whereNumber('plan')->name('lessons.plans.show');
        Route::get('plans/{plan}/edit', [LessonPlanController::class, 'edit'])->whereNumber('plan')->name('lessons.plans.edit');
        Route::put('plans/{plan}', [LessonPlanController::class, 'update'])->whereNumber('plan')->name('lessons.plans.update');
        Route::delete('plans/{plan}', [LessonPlanController::class, 'destroy'])->whereNumber('plan')->name('lessons.plans.destroy');
        Route::post('plans/{plan}/submit', [LessonPlanController::class, 'submit'])->whereNumber('plan')->name('lessons.plans.submit');
        Route::post('plans/{plan}/review', [LessonPlanController::class, 'review'])->whereNumber('plan')->name('lessons.plans.review');
        Route::post('plans/{plan}/copy', [LessonPlanController::class, 'copy'])->whereNumber('plan')->name('lessons.plans.copy');

        Route::get('records', [LessonRecordController::class, 'index'])->name('lessons.records');
        Route::get('records/create', [LessonRecordController::class, 'create'])->name('lessons.records.create');
        Route::post('records', [LessonRecordController::class, 'store'])->name('lessons.records.store');
        Route::get('records/{record}/edit', [LessonRecordController::class, 'edit'])->whereNumber('record')->name('lessons.records.edit');
        Route::put('records/{record}', [LessonRecordController::class, 'update'])->whereNumber('record')->name('lessons.records.update');
        Route::delete('records/{record}', [LessonRecordController::class, 'destroy'])->whereNumber('record')->name('lessons.records.destroy');

        Route::get('coverage', [LessonCoverageController::class, 'index'])->name('lessons.coverage');
    });

    Route::prefix('evidence')->group(function () {
        Route::get('/', [EvidenceController::class, 'index'])->name('evidence.index');
        Route::get('create', [EvidenceController::class, 'create'])->name('evidence.create');
        Route::post('/', [EvidenceController::class, 'store'])->name('evidence.store');
        Route::get('files/{file}', [EvidenceController::class, 'file'])->whereNumber('file')->name('evidence.file');
        Route::get('{item}', [EvidenceController::class, 'show'])->whereNumber('item')->name('evidence.show');
        Route::get('{item}/edit', [EvidenceController::class, 'edit'])->whereNumber('item')->name('evidence.edit');
        Route::put('{item}', [EvidenceController::class, 'update'])->whereNumber('item')->name('evidence.update');
        Route::delete('{item}', [EvidenceController::class, 'destroy'])->whereNumber('item')->name('evidence.destroy');
        Route::post('{item}/share', [EvidenceController::class, 'share'])->whereNumber('item')->name('evidence.share');
    });
});

// Photo consent: administrators and the headteacher
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('evidence')->group(function () {
    Route::get('consent', [MediaConsentController::class, 'index'])->name('evidence.consent');
    Route::put('consent', [MediaConsentController::class, 'save'])->name('evidence.consent.save');
});
// Announcements: administrators, the headteacher and class teachers
// (what each person may reach is enforced in AnnouncementController)
Route::middleware(['auth', 'role:admin|headteacher|teacher'])->prefix('announcements')->group(function () {
    Route::get('/', [AnnouncementController::class, 'index'])->name('announce.index');
    Route::get('create', [AnnouncementController::class, 'create'])->name('announce.create');
    Route::post('/', [AnnouncementController::class, 'store'])->name('announce.store');
    Route::get('{announcement}', [AnnouncementController::class, 'show'])->whereNumber('announcement')->name('announce.show');
    Route::get('{announcement}/edit', [AnnouncementController::class, 'edit'])->whereNumber('announcement')->name('announce.edit');
    Route::put('{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement')->name('announce.update');
    Route::post('{announcement}/send', [AnnouncementController::class, 'send'])->whereNumber('announcement')->name('announce.send');
    Route::post('{announcement}/cancel', [AnnouncementController::class, 'cancel'])->whereNumber('announcement')->name('announce.cancel');
    Route::post('{announcement}/retry', [AnnouncementController::class, 'retry'])->whereNumber('announcement')->name('announce.retry');
    Route::post('{announcement}/deliver', [AnnouncementController::class, 'deliver'])->whereNumber('announcement')->name('announce.deliver');
    Route::delete('{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('announce.destroy');
});
// Notifications: administrators and the bursar
Route::middleware(['auth', 'role:admin|bursar'])->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('notify.messages');
    Route::post('send-queued', [NotificationController::class, 'flushNow'])->name('notify.flush');
    Route::post('receipt/{payment}', [NotificationController::class, 'resendReceipt'])->whereNumber('payment')->name('notify.receipt.resend');
    Route::post('{message}/retry', [NotificationController::class, 'retry'])->whereNumber('message')->name('notify.retry');
    Route::post('{message}/cancel', [NotificationController::class, 'cancel'])->whereNumber('message')->name('notify.cancel');

    Route::get('fee-reminders', [FeeReminderController::class, 'index'])->name('notify.reminders');
    Route::post('fee-reminders', [FeeReminderController::class, 'send'])->name('notify.reminders.send');
});

// Message wording and settings: administrators only
Route::middleware(['auth', 'role:admin'])->prefix('notifications')->group(function () {
    Route::get('templates', [NotificationSettingsController::class, 'templates'])->name('notify.templates');
    Route::put('templates', [NotificationSettingsController::class, 'saveTemplates'])->name('notify.templates.save');
    Route::get('settings', [NotificationSettingsController::class, 'edit'])->name('notify.settings');
    Route::put('settings', [NotificationSettingsController::class, 'update'])->name('notify.settings.save');
    Route::post('settings/test', [NotificationSettingsController::class, 'test'])->name('notify.test');
});

// =====================================================
// ADMINISTRATOR ONLY
// =====================================================

Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::resource('students', StudentController::class);
    Route::resource('teachers', TeacherController::class);

    Route::resource('classes', SchoolClassController::class)
        ->except('show')
        ->parameters(['classes' => 'school_class']);

    Route::resource('sections', SectionController::class)
        ->except(['index', 'show']);

    // CBC curriculum: learning areas, strands, sub-strands
    Route::resource('subjects', SubjectController::class);

    Route::post('subjects/{subject}/strands', [StrandController::class, 'store'])
        ->name('strands.store');

    Route::put('strands/{strand}', [StrandController::class, 'update'])
        ->name('strands.update');

    Route::delete('strands/{strand}', [StrandController::class, 'destroy'])
        ->name('strands.destroy');

    Route::post('strands/{strand}/sub-strands', [SubStrandController::class, 'store'])
        ->name('sub-strands.store');

    Route::put('sub-strands/{subStrand}', [SubStrandController::class, 'update'])
        ->name('sub-strands.update');

    Route::delete('sub-strands/{subStrand}', [SubStrandController::class, 'destroy'])
        ->name('sub-strands.destroy');

    Route::resource('assignments', TeacherAssignmentController::class)
        ->only(['index', 'create', 'store', 'destroy']);

    // Timetable setup and editing
    Route::put('timetable', [TimetableController::class, 'save'])
        ->name('timetable.save');

    Route::get('timetable/periods', [TimeSlotController::class, 'index'])
        ->name('periods.index');

    Route::post('timetable/periods', [TimeSlotController::class, 'store'])
        ->name('periods.store');

    Route::post('timetable/periods/defaults', [TimeSlotController::class, 'defaults'])
        ->name('periods.defaults');

    Route::put('timetable/periods/{timeSlot}', [TimeSlotController::class, 'update'])
        ->name('periods.update');

    Route::delete('timetable/periods/{timeSlot}', [TimeSlotController::class, 'destroy'])
        ->name('periods.destroy');
    // Class promotion at year end
    Route::get('promotion', [PromotionController::class, 'index'])->name('promotion.index');
    Route::get('promotion/plan', [PromotionController::class, 'plan'])->name('promotion.plan');
    Route::post('promotion/plan', [PromotionController::class, 'savePlan'])->name('promotion.plan.save');
    Route::post('promotion/commit', [PromotionController::class, 'commit'])->name('promotion.commit');
    Route::get('promotion/batches/{batch}', [PromotionController::class, 'show'])->whereNumber('batch')->name('promotion.show');
    Route::get('promotion/batches/{batch}/export', [PromotionController::class, 'export'])->whereNumber('batch')->name('promotion.export');
    Route::post('promotion/batches/{batch}/undo', [PromotionController::class, 'undo'])->whereNumber('batch')->name('promotion.undo');
    // Bulk learner import (CSV)
    Route::get('learner-import', [LearnerImportController::class, 'create'])->name('learners.import');
    Route::post('learner-import', [LearnerImportController::class, 'upload'])->name('learners.upload');
    Route::get('learner-import/done', [LearnerImportController::class, 'done'])->name('learners.done');
    Route::get('learner-import/template', [LearnerImportController::class, 'template'])->name('learners.template');
    Route::get('learner-import/export', [LearnerImportController::class, 'export'])->name('learners.export');
    Route::get('learner-import/credentials/{token}', [LearnerImportController::class, 'credentials'])
        ->where('token', '[0-9]+-[0-9a-f-]{36}')->name('learners.credentials');
    Route::get('learner-import/{token}', [LearnerImportController::class, 'preview'])
        ->where('token', '[0-9]+-[0-9a-f-]{36}')->name('learners.preview');
    Route::post('learner-import/{token}', [LearnerImportController::class, 'commit'])
        ->where('token', '[0-9]+-[0-9a-f-]{36}')->name('learners.commit');
    Route::get('learner-import/{token}/problems', [LearnerImportController::class, 'rejects'])
        ->where('token', '[0-9]+-[0-9a-f-]{36}')->name('learners.rejects');
    // Parent and learner accounts
    Route::resource('parents', ParentController::class)
        ->except('show')
        ->parameters(['parents' => 'guardian']);

    Route::get('learner-logins', [LearnerAccountController::class, 'index'])
        ->name('learner-logins.index');

    Route::post('learner-logins/{student}', [LearnerAccountController::class, 'store'])
        ->name('learner-logins.store');

    Route::put('learner-logins/{student}', [LearnerAccountController::class, 'update'])
        ->name('learner-logins.update');

    Route::delete('learner-logins/{student}', [LearnerAccountController::class, 'destroy'])
        ->name('learner-logins.destroy');

    // M-Pesa connection setup
    Route::get('mpesa-setup', [MpesaController::class, 'settings'])
        ->name('mpesa.settings');

    Route::post('mpesa-setup/test', [MpesaController::class, 'test'])
        ->name('mpesa.test');

    Route::post('mpesa-setup/register', [MpesaController::class, 'register'])
        ->name('mpesa.register');

    Route::post('mpesa-setup/simulate', [MpesaController::class, 'simulate'])
        ->name('mpesa.simulate');

    // =====================================================
    // LIBRARY MANAGEMENT
    // =====================================================

   
    // Library Dashboard
    Route::get('/library', [LibraryDashboardController::class, 'index'])
        ->name('library.index');

    // Book Categories
    Route::get('/library/categories', [BookCategoryController::class, 'index'])
        ->name('library.categories.index');

    Route::get('/library/categories/create', [BookCategoryController::class, 'create'])
        ->name('library.categories.create');

    Route::post('/library/categories', [BookCategoryController::class, 'store'])
        ->name('library.categories.store');

    Route::get('/library/categories/{bookCategory}/edit', [BookCategoryController::class, 'edit'])
        ->name('library.categories.edit');

    Route::put('/library/categories/{bookCategory}', [BookCategoryController::class, 'update'])
        ->name('library.categories.update');

    Route::patch('/library/categories/{bookCategory}/toggle-status', [BookCategoryController::class, 'toggleStatus'])
        ->name('library.categories.toggle-status');

    Route::delete('/library/categories/{bookCategory}', [BookCategoryController::class, 'destroy'])
        ->name('library.categories.destroy');


    // Books Management
    Route::get('/library/books', [BookController::class, 'index'])
        ->name('library.books.index');

    Route::get('/library/books/create', [BookController::class, 'create'])
        ->name('library.books.create');

    Route::post('/library/books', [BookController::class, 'store'])
        ->name('library.books.store');

    Route::get('/library/books/{book}/edit', [BookController::class, 'edit'])
        ->name('library.books.edit');

    Route::put('/library/books/{book}', [BookController::class, 'update'])
        ->name('library.books.update');

    Route::patch('/library/books/{book}/toggle-status', [BookController::class, 'toggleStatus'])
        ->name('library.books.toggle-status');

    Route::delete('/library/books/{book}', [BookController::class, 'destroy'])
        ->name('library.books.destroy');


    // Book Copies Management
    Route::get('/library/book-copies', [BookCopyController::class, 'index'])
        ->name('library.book-copies.index');

    Route::get('/library/book-copies/create', [BookCopyController::class, 'create'])
        ->name('library.book-copies.create');

    Route::post('/library/book-copies', [BookCopyController::class, 'store'])
        ->name('library.book-copies.store');

    Route::get('/library/book-copies/{bookCopy}/edit', [BookCopyController::class, 'edit'])
        ->name('library.book-copies.edit');

    Route::put('/library/book-copies/{bookCopy}', [BookCopyController::class, 'update'])
        ->name('library.book-copies.update');

    Route::delete('/library/book-copies/{bookCopy}', [BookCopyController::class, 'destroy'])
        ->name('library.book-copies.destroy');


    // Book Loans Management
    Route::prefix('library/book-loans')
        ->name('library.book-loans.')
        ->controller(BookLoanController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');

            Route::get('/{bookLoan}/return', 'returnForm')
                ->name('return-form');

            Route::post('/{bookLoan}/return', 'returnBook')
                ->name('return');

            Route::post('/{bookLoan}/mark-lost', 'markLost')
                ->name('mark-lost');
        });
});

// =====================================================
// FEES: ADMINISTRATORS AND BURSAR
// =====================================================

Route::middleware(['auth', 'role:admin|bursar'])->prefix('fees')->group(function () {

    Route::get('/', [FeeReportController::class, 'overview'])
        ->name('fees.overview');

    Route::get('defaulters', [FeeReportController::class, 'defaulters'])
        ->name('fees.defaulters');

    Route::get('statement/{student}', [FeeReportController::class, 'statement'])
        ->name('fees.statement');

    // Fee items (catalogue)
    Route::get('items', [FeeItemController::class, 'index'])
        ->name('fee-items.index');

    Route::post('items', [FeeItemController::class, 'store'])
        ->name('fee-items.store');

    Route::post('items/defaults', [FeeItemController::class, 'defaults'])
        ->name('fee-items.defaults');

    Route::put('items/{feeItem}', [FeeItemController::class, 'update'])
        ->name('fee-items.update');

    Route::delete('items/{feeItem}', [FeeItemController::class, 'destroy'])
        ->name('fee-items.destroy');

    // Fee structures per grade and term
    Route::post('structures/{fee_structure}/generate', [FeeStructureController::class, 'generate'])
        ->name('fee-structures.generate');

    Route::resource('structures', FeeStructureController::class)
        ->parameters(['structures' => 'fee_structure'])
        ->names('fee-structures');

    // Invoices
    Route::get('invoices', [InvoiceController::class, 'index'])
        ->name('invoices.index');

    Route::get('invoices/create', [InvoiceController::class, 'create'])
        ->name('invoices.create');

    Route::post('invoices', [InvoiceController::class, 'store'])
        ->name('invoices.store');

    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])
        ->name('invoices.show');

    Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])
        ->name('invoices.void');

    Route::post('invoices/{invoice}/items', [InvoiceController::class, 'addItem'])
        ->name('invoices.items.store');

    Route::delete('invoice-items/{invoiceItem}', [InvoiceController::class, 'removeItem'])
        ->name('invoices.items.destroy');

    // Payments and receipts
    Route::get('payments', [PaymentController::class, 'index'])
        ->name('payments.index');

    Route::get('payments/create', [PaymentController::class, 'create'])
        ->name('payments.create');

    Route::post('payments', [PaymentController::class, 'store'])
        ->name('payments.store');

    Route::get('payments/{payment}', [PaymentController::class, 'show'])
        ->name('payments.show');

    Route::post('payments/{payment}/void', [PaymentController::class, 'void'])
        ->name('payments.void');

    // Automatic M-Pesa payments inbox and payment prompts
    Route::get('mpesa', [MpesaController::class, 'transactions'])
        ->name('mpesa.transactions');

    Route::get('mpesa-prompts', [MpesaController::class, 'requests'])
        ->name('mpesa.requests');

    Route::get('mpesa/{transaction}', [MpesaController::class, 'show'])
        ->whereNumber('transaction')
        ->name('mpesa.transactions.show');

    Route::post('mpesa/{transaction}/assign', [MpesaController::class, 'assign'])
        ->whereNumber('transaction')
        ->name('mpesa.transactions.assign');

    Route::post('mpesa/{transaction}/retry', [MpesaController::class, 'retry'])
        ->whereNumber('transaction')
        ->name('mpesa.transactions.retry');

    Route::post('mpesa/{transaction}/ignore', [MpesaController::class, 'ignore'])
        ->whereNumber('transaction')
        ->name('mpesa.transactions.ignore');

    Route::post('mpesa/{transaction}/reopen', [MpesaController::class, 'reopen'])
        ->whereNumber('transaction')
        ->name('mpesa.transactions.reopen');
});

// =====================================================
// ADMINISTRATORS, HEADTEACHER AND TEACHERS
// =====================================================

Route::middleware(['auth', 'role:admin|headteacher|teacher'])->group(function () {

    // Learner progress reports
    Route::get('reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('reports/class', [ReportController::class, 'classSheet'])
        ->name('reports.class');

    Route::get('reports/comments', [ReportController::class, 'comments'])
        ->name('reports.comments');

    Route::put('reports/comments', [ReportController::class, 'saveComments'])
        ->name('reports.comments.save');

    Route::get('reports/student/{student}', [ReportController::class, 'student'])
        ->name('reports.student');

    // Attendance
    Route::get('attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    Route::post('attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');

    Route::get('attendance/summary', [AttendanceController::class, 'summary'])
        ->name('attendance.summary');

    // Performance analysis
    Route::get('analysis', [AnalysisController::class, 'index'])
        ->name('analysis.index');

    Route::get('analysis/learning-area/{subject}', [AnalysisController::class, 'subject'])
        ->name('analysis.subject');
});

// =====================================================
// ADMINISTRATORS AND TEACHERS
// =====================================================

Route::middleware(['auth', 'role:admin|teacher'])->group(function () {

    Route::resource('assessments', AssessmentController::class)
        ->only(['index', 'create', 'store', 'show', 'destroy']);

    Route::put('assessments/{assessment}/results', [AssessmentController::class, 'saveResults'])
        ->name('assessments.results');

    // Curriculum import
    Route::get('curriculum/{subject}/import', [CurriculumImportController::class, 'create'])
        ->name('curriculum.import');

    Route::post('curriculum/{subject}/import', [CurriculumImportController::class, 'upload'])
        ->name('curriculum.upload');

    Route::get('curriculum/{subject}/import/{token}', [CurriculumImportController::class, 'preview'])
        ->where('token', '[0-9]+-[0-9]+-[0-9a-f-]{36}')
        ->name('curriculum.preview');

    Route::post('curriculum/{subject}/import/{token}', [CurriculumImportController::class, 'commit'])
        ->where('token', '[0-9]+-[0-9]+-[0-9a-f-]{36}')
        ->name('curriculum.commit');

    Route::get('curriculum/{subject}/template', [CurriculumImportController::class, 'template'])
        ->name('curriculum.template');

    Route::get('curriculum/{subject}/export', [CurriculumImportController::class, 'export'])
        ->name('curriculum.export');

    // Timetable viewing
    Route::get('timetable', [TimetableController::class, 'index'])
        ->name('timetable.index');

    Route::get('timetable/teacher', [TimetableController::class, 'teacher'])
        ->name('timetable.teacher');
});

// =====================================================
// PARENTS AND LEARNERS
// Read-only, limited to their own children or themselves
// =====================================================

Route::middleware(['auth', 'verified', 'role:parent|student'])
    ->prefix('portal')
    ->group(function () {

        Route::get('open/{page}', [PortalController::class, 'go'])
            ->name('portal.go');

        Route::get('{student}/report', [PortalController::class, 'report'])
            ->whereNumber('student')
            ->name('portal.report');

        Route::get('{student}/timetable', [PortalController::class, 'timetable'])
            ->whereNumber('student')
            ->name('portal.timetable');

        Route::get('{student}/fees', [PortalController::class, 'fees'])
            ->whereNumber('student')
            ->name('portal.fees');
        Route::get('{student}/evidence', [PortalEvidenceController::class, 'index'])->whereNumber('student')->name('portal.evidence');
    Route::get('{student}/evidence/files/{file}', [PortalEvidenceController::class, 'file'])->whereNumber(['student', 'file'])->name('portal.evidence.file');

        // Pay now (parents only)
        Route::middleware('role:parent')->group(function () {

            Route::get('{student}/pay', [StkPayController::class, 'create'])
                ->whereNumber('student')
                ->name('portal.pay');

            Route::post('{student}/pay', [StkPayController::class, 'store'])
                ->whereNumber('student')
                ->name('portal.pay.send');

            Route::get('{student}/pay/{stkRequest}', [StkPayController::class, 'wait'])
                ->whereNumber(['student', 'stkRequest'])
                ->name('portal.pay.wait');

            Route::get('{student}/pay/{stkRequest}/status', [StkPayController::class, 'status'])
                ->whereNumber(['student', 'stkRequest'])
                ->name('portal.pay.status');
    
            Route::get('notifications', [ParentNotificationController::class, 'edit'])->name('portal.notifications');
            Route::put('notifications', [ParentNotificationController::class, 'update'])->name('portal.notifications.update');
        Route::get('announcements', [ParentAnnouncementController::class, 'index'])->name('portal.announcements');
        });
    });

require __DIR__.'/auth.php';
