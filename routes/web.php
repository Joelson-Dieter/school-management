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
use App\Http\Controllers\PortalSupportController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\ReportReleaseController;
use App\Http\Controllers\AccessReviewController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\CapitationController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\IncomeReceiptController;
use App\Http\Controllers\IncomeSourceController;
use App\Http\Controllers\PayerController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PayItemController;
use App\Http\Controllers\PayrollRateController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\StatementController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\ConcernController;
use App\Http\Controllers\WelfareController;
use App\Http\Controllers\FeedingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockTakeController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DonorController;
use App\Http\Controllers\PledgeController;
use App\Http\Controllers\SponsorshipController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetSetupController;
use App\Http\Controllers\AssetVerificationController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ReportFreezeController;
use App\Http\Controllers\BoardAdminController;
use App\Http\Controllers\BoardMemberController;
use App\Http\Controllers\BoardPortalController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\TransportEnrolmentController;
use App\Http\Controllers\TransportFleetController;
use App\Http\Controllers\TransportPortalController;
use App\Http\Controllers\TransportRouteController;
use App\Http\Controllers\TransportTripController;
use App\Http\Controllers\CalendarAdminController;
use App\Http\Controllers\CalendarController;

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
    Route::post('{announcement}/submit', [AnnouncementController::class, 'submit'])->whereNumber('announcement')->name('announce.submit');
    Route::post('{announcement}/withdraw', [AnnouncementController::class, 'withdraw'])->whereNumber('announcement')->name('announce.withdraw');
    Route::post('{announcement}/approve', [AnnouncementController::class, 'approve'])->whereNumber('announcement')->name('announce.approve');
    Route::post('{announcement}/return', [AnnouncementController::class, 'giveBack'])->whereNumber('announcement')->name('announce.return');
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
// Finance and expenses: viewing (administrators, headteacher, bursar)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('finance')->group(function () {
    Route::get('/', [FinanceController::class, 'overview'])->name('finance.overview');
    Route::get('cashbook', [FinanceController::class, 'cashbook'])->name('finance.cashbook');

    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('expenses/export', [ExpenseController::class, 'export'])->name('expenses.export');
    Route::get('expenses/categories', [ExpenseCategoryController::class, 'index'])->name('expenses.categories');
    Route::get('expenses/files/{file}', [ExpenseController::class, 'file'])->whereNumber('file')->name('expenses.file');
    Route::get('expenses/{expense}', [ExpenseController::class, 'show'])->whereNumber('expense')->name('expenses.show');

    Route::get('vendors', [VendorController::class, 'index'])->name('vendors.index');
    Route::get('vendors/{vendor}', [VendorController::class, 'show'])->whereNumber('vendor')->name('vendors.show');

    Route::get('budgets', [BudgetController::class, 'index'])->name('budgets.index');
});

// Finance and expenses: recording and paying (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->prefix('finance')->group(function () {
    Route::get('expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->whereNumber('expense')->name('expenses.edit');
    Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->whereNumber('expense')->name('expenses.update');
    Route::post('expenses/{expense}/pay', [ExpenseController::class, 'pay'])->whereNumber('expense')->name('expenses.pay');
    Route::post('expenses/{expense}/void', [ExpenseController::class, 'void'])->whereNumber('expense')->name('expenses.void');

    Route::post('expenses/categories', [ExpenseCategoryController::class, 'store'])->name('expenses.categories.store');
    Route::put('expenses/categories/{category}', [ExpenseCategoryController::class, 'update'])->whereNumber('category')->name('expenses.categories.update');
    Route::post('expenses/categories/{category}/toggle', [ExpenseCategoryController::class, 'toggle'])->whereNumber('category')->name('expenses.categories.toggle');

    Route::post('vendors', [VendorController::class, 'store'])->name('vendors.store');
    Route::put('vendors/{vendor}', [VendorController::class, 'update'])->whereNumber('vendor')->name('vendors.update');
    Route::post('vendors/{vendor}/toggle', [VendorController::class, 'toggle'])->whereNumber('vendor')->name('vendors.toggle');

    Route::put('budgets', [BudgetController::class, 'save'])->name('budgets.save');
    Route::post('budgets/copy', [BudgetController::class, 'copy'])->name('budgets.copy');

    Route::put('accounts', [FinanceController::class, 'saveAccounts'])->name('finance.accounts.save');
    Route::post('transfers', [FinanceController::class, 'transfer'])->name('finance.transfers.store');
    Route::delete('transfers/{transfer}', [FinanceController::class, 'deleteTransfer'])->whereNumber('transfer')->name('finance.transfers.destroy');
    Route::post('sms-spend', [FinanceController::class, 'smsImport'])->name('finance.sms');
});

// Finance and expenses: approving (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('finance')->group(function () {
    Route::post('expenses/{expense}/approve', [ExpenseController::class, 'approve'])->whereNumber('expense')->name('expenses.approve');
    Route::post('expenses/{expense}/reject', [ExpenseController::class, 'reject'])->whereNumber('expense')->name('expenses.reject');
});

// Requisitions: any staff member requests; leaders review (enforced in RequisitionController)
Route::middleware(['auth', 'role:admin|headteacher|bursar|teacher'])->prefix('requisitions')->group(function () {
    Route::get('/', [RequisitionController::class, 'index'])->name('requisitions.index');
    Route::get('create', [RequisitionController::class, 'create'])->name('requisitions.create');
    Route::post('/', [RequisitionController::class, 'store'])->name('requisitions.store');
    Route::get('{requisition}', [RequisitionController::class, 'show'])->whereNumber('requisition')->name('requisitions.show');
    Route::post('{requisition}/cancel', [RequisitionController::class, 'cancel'])->whereNumber('requisition')->name('requisitions.cancel');
});

Route::middleware(['auth', 'role:admin|headteacher'])->prefix('requisitions')->group(function () {
    Route::post('{requisition}/approve', [RequisitionController::class, 'approve'])->whereNumber('requisition')->name('requisitions.approve');
    Route::post('{requisition}/reject', [RequisitionController::class, 'reject'])->whereNumber('requisition')->name('requisitions.reject');
});
// Other income: viewing (administrators, headteacher, bursar)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('finance')->group(function () {
    Route::get('income', [IncomeController::class, 'index'])->name('income.index');
    Route::get('income/export', [IncomeController::class, 'export'])->name('income.export');
    Route::get('income/sources', [IncomeSourceController::class, 'index'])->name('income.sources');
    Route::get('income/files/{file}', [IncomeController::class, 'file'])->whereNumber('file')->name('income.file');
    Route::get('income/receipts/{receipt}', [IncomeReceiptController::class, 'show'])->whereNumber('receipt')->name('income.receipts.show');
    Route::get('income/{income}', [IncomeController::class, 'show'])->whereNumber('income')->name('income.show');

    Route::get('payers', [PayerController::class, 'index'])->name('payers.index');
    Route::get('payers/{payer}', [PayerController::class, 'show'])->whereNumber('payer')->name('payers.show');
});

// Other income: recording and receiving (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->prefix('finance')->group(function () {
    Route::get('income/create', [IncomeController::class, 'create'])->name('income.create');
    Route::post('income', [IncomeController::class, 'store'])->name('income.store');
    Route::get('income/{income}/edit', [IncomeController::class, 'edit'])->whereNumber('income')->name('income.edit');
    Route::put('income/{income}', [IncomeController::class, 'update'])->whereNumber('income')->name('income.update');
    Route::post('income/{income}/cancel', [IncomeController::class, 'cancel'])->whereNumber('income')->name('income.cancel');
    Route::post('income/{income}/receive', [IncomeReceiptController::class, 'store'])->whereNumber('income')->name('income.receive');
    Route::post('income/receipts/{receipt}/void', [IncomeReceiptController::class, 'void'])->whereNumber('receipt')->name('income.receipts.void');
    Route::post('income/receipts/{receipt}/email', [IncomeReceiptController::class, 'email'])->whereNumber('receipt')->name('income.receipts.email');

    Route::put('capitation', [CapitationController::class, 'save'])->name('capitation.save');
    Route::post('capitation/expect', [CapitationController::class, 'expect'])->name('capitation.expect');

    Route::post('income-sources', [IncomeSourceController::class, 'store'])->name('income.sources.store');
    Route::put('income-sources/{source}', [IncomeSourceController::class, 'update'])->whereNumber('source')->name('income.sources.update');
    Route::post('income-sources/{source}/toggle', [IncomeSourceController::class, 'toggle'])->whereNumber('source')->name('income.sources.toggle');

    Route::post('payers', [PayerController::class, 'store'])->name('payers.store');
    Route::put('payers/{payer}', [PayerController::class, 'update'])->whereNumber('payer')->name('payers.update');
    Route::post('payers/{payer}/toggle', [PayerController::class, 'toggle'])->whereNumber('payer')->name('payers.toggle');
});
// Payroll: viewing runs and payslips (administrators, headteacher, bursar)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('payroll')->group(function () {
    Route::get('/', [PayrollRunController::class, 'index'])->name('payroll.index');
    Route::get('runs/{run}', [PayrollRunController::class, 'show'])->whereNumber('run')->name('payroll.show');
    Route::get('payslips/{payslip}', [PayslipController::class, 'show'])->whereNumber('payslip')->name('payslips.show');
});

// Payroll: preparing and paying (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->prefix('payroll')->group(function () {
    Route::post('/', [PayrollRunController::class, 'store'])->name('payroll.store');
    Route::post('runs/{run}/recalculate', [PayrollRunController::class, 'recalculate'])->whereNumber('run')->name('payroll.recalc');
    Route::post('runs/{run}/submit', [PayrollRunController::class, 'submit'])->whereNumber('run')->name('payroll.submit');
    Route::post('runs/{run}/pay', [PayrollRunController::class, 'pay'])->whereNumber('run')->name('payroll.pay');
    Route::post('runs/{run}/reopen', [PayrollRunController::class, 'reopen'])->whereNumber('run')->name('payroll.reopen');
    Route::get('runs/{run}/schedule/{type}', [PayrollRunController::class, 'schedule'])->whereNumber('run')->name('payroll.schedule');

    Route::post('payslips/{payslip}/adjust', [PayslipController::class, 'adjust'])->whereNumber('payslip')->name('payslips.adjust');
    Route::delete('payslips/{payslip}/adjust/{line}', [PayslipController::class, 'removeAdjustment'])->whereNumber(['payslip', 'line'])->name('payslips.adjust.remove');
    Route::put('payslips/{payslip}/days', [PayslipController::class, 'days'])->whereNumber('payslip')->name('payslips.days');

    Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('employees/import', [EmployeeController::class, 'import'])->name('employees.import');
    Route::get('employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');
    Route::get('employees/{employee}/edit', [EmployeeController::class, 'edit'])->whereNumber('employee')->name('employees.edit');
    Route::put('employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->name('employees.update');
    Route::post('employees/{employee}/leave', [EmployeeController::class, 'leave'])->whereNumber('employee')->name('employees.leave');
    Route::post('employees/{employee}/rejoin', [EmployeeController::class, 'rejoin'])->whereNumber('employee')->name('employees.rejoin');
    Route::get('employees/{employee}/annual', [EmployeeController::class, 'annual'])->whereNumber('employee')->name('employees.annual');
    Route::post('employees/{employee}/advances', [EmployeeController::class, 'advance'])->whereNumber('employee')->name('employees.advance');
    Route::delete('employees/{employee}/advances/{advance}', [EmployeeController::class, 'cancelAdvance'])->whereNumber(['employee', 'advance'])->name('employees.advance.cancel');

    Route::get('items', [PayItemController::class, 'index'])->name('payroll.items');
    Route::post('items', [PayItemController::class, 'store'])->name('payroll.items.store');
    Route::put('items/{item}', [PayItemController::class, 'update'])->whereNumber('item')->name('payroll.items.update');
    Route::post('items/{item}/toggle', [PayItemController::class, 'toggle'])->whereNumber('item')->name('payroll.items.toggle');

    Route::get('rates', [PayrollRateController::class, 'index'])->name('payroll.rates');
});

// Payroll: approving (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('payroll')->group(function () {
    Route::post('runs/{run}/approve', [PayrollRunController::class, 'approve'])->whereNumber('run')->name('payroll.approve');
    Route::post('runs/{run}/reject', [PayrollRunController::class, 'reject'])->whereNumber('run')->name('payroll.reject');
});

// Statutory rates: administrators only
Route::middleware(['auth', 'role:admin'])->prefix('payroll')->group(function () {
    Route::post('rates', [PayrollRateController::class, 'store'])->name('payroll.rates.store');
});

// Staff see their own payslips
Route::middleware(['auth', 'role:admin|headteacher|bursar|teacher'])->prefix('my-payslips')->group(function () {
    Route::get('/', [PayslipController::class, 'mine'])->name('payslips.mine');
    Route::get('{payslip}', [PayslipController::class, 'mineShow'])->whereNumber('payslip')->name('payslips.mine.show');
});
// Recurring bills and income: viewing (administrators, headteacher, bursar)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('finance/recurring')->group(function () {
    Route::get('/', [RecurringController::class, 'index'])->name('recurring.index');
    Route::get('templates', [RecurringController::class, 'templates'])->name('recurring.templates');
    Route::get('plan', [RecurringController::class, 'plan'])->name('recurring.plan');
});

// Recurring bills and income: setting up and confirming (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->prefix('finance/recurring')->group(function () {
    Route::post('check', [RecurringController::class, 'check'])->name('recurring.check');
    Route::post('confirm-all', [RecurringController::class, 'confirmAll'])->name('recurring.confirm_all');
    Route::post('items/{occurrence}/confirm', [RecurringController::class, 'confirm'])->whereNumber('occurrence')->name('recurring.confirm');
    Route::post('items/{occurrence}/skip', [RecurringController::class, 'skip'])->whereNumber('occurrence')->name('recurring.skip');

    Route::get('templates/create', [RecurringController::class, 'create'])->name('recurring.create');
    Route::post('templates', [RecurringController::class, 'store'])->name('recurring.store');
    Route::get('templates/{template}/edit', [RecurringController::class, 'edit'])->whereNumber('template')->name('recurring.edit');
    Route::put('templates/{template}', [RecurringController::class, 'update'])->whereNumber('template')->name('recurring.update');
    Route::post('templates/{template}/toggle', [RecurringController::class, 'toggle'])->whereNumber('template')->name('recurring.toggle');
    Route::post('templates/{template}/run', [RecurringController::class, 'run'])->whereNumber('template')->name('recurring.run');
    Route::delete('templates/{template}', [RecurringController::class, 'destroy'])->whereNumber('template')->name('recurring.destroy');

    Route::post('plan/budget', [RecurringController::class, 'fillBudget'])->name('recurring.plan.budget');
});
// Financial statements: viewing and writing the message (administrators, headteacher, bursar)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('finance/statements')->group(function () {
    Route::get('/', [StatementController::class, 'index'])->name('statements.index');
    Route::get('files/{statement}', [StatementController::class, 'download'])->whereNumber('statement')->name('statements.download');
    Route::get('{year}/{term}', [StatementController::class, 'show'])->whereNumber('year')->where('term', '[123]')->name('statements.show');
    Route::put('{year}/{term}', [StatementController::class, 'update'])->whereNumber('year')->where('term', '[123]')->name('statements.update');
    Route::get('{year}/{term}/draft.pdf', [StatementController::class, 'draftPdf'])->whereNumber('year')->where('term', '[123]')->name('statements.draft_pdf');
});

// Asking for approval (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->prefix('finance/statements')->group(function () {
    Route::post('{year}/{term}/request', [StatementController::class, 'requestApproval'])->whereNumber('year')->where('term', '[123]')->name('statements.request');
});

// Approving and issuing (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('finance/statements')->group(function () {
    Route::post('{year}/{term}/finalise', [StatementController::class, 'finalise'])->whereNumber('year')->where('term', '[123]')->name('statements.finalise');
});
// Welfare: every member of staff can raise a concern and see guidance for their own learners
Route::middleware(['auth', 'role:admin|headteacher|bursar|teacher|counsellor'])->prefix('welfare')->group(function () {
    Route::get('concerns/mine', [ConcernController::class, 'mine'])->name('concerns.mine');
    Route::get('concerns/create', [ConcernController::class, 'create'])->name('concerns.create');
    Route::post('concerns', [ConcernController::class, 'store'])->name('concerns.store');
    Route::get('concerns/{concern}', [ConcernController::class, 'show'])->whereNumber('concern')->name('concerns.show');
    Route::get('learners/search', [WelfareController::class, 'learners'])->name('welfare.learners');
    Route::get('learners/{student}/profile', [WelfareController::class, 'profile'])->whereNumber('student')->name('welfare.profile');
    Route::get('guidance', [WelfareController::class, 'guidance'])->name('welfare.guidance');
});

// Welfare: the welfare team (counsellors, safeguarding lead, headteacher, administrators). Case access is checked inside.
Route::middleware(['auth', 'role:admin|headteacher|counsellor'])->prefix('welfare')->group(function () {
    Route::get('/', [WelfareController::class, 'index'])->name('welfare.index');
    Route::get('watchlist', [WelfareController::class, 'watchlist'])->name('welfare.watchlist');
    Route::get('reports', [WelfareController::class, 'reports'])->name('welfare.reports');
    Route::put('learners/{student}/profile', [WelfareController::class, 'saveProfile'])->whereNumber('student')->name('welfare.profile.save');

    Route::get('concerns', [ConcernController::class, 'index'])->name('concerns.index');
    Route::post('concerns/{concern}/link', [ConcernController::class, 'link'])->whereNumber('concern')->name('concerns.link');
    Route::post('concerns/{concern}/close', [ConcernController::class, 'close'])->whereNumber('concern')->name('concerns.close');

    Route::get('cases', [CaseController::class, 'index'])->name('cases.index');
    Route::get('cases/create', [CaseController::class, 'create'])->name('cases.create');
    Route::post('cases', [CaseController::class, 'store'])->name('cases.store');
    Route::get('cases/{case}', [CaseController::class, 'show'])->whereNumber('case')->name('cases.show');
    Route::put('cases/{case}', [CaseController::class, 'update'])->whereNumber('case')->name('cases.update');
    Route::post('cases/{case}/team', [CaseController::class, 'team'])->whereNumber('case')->name('cases.team');
    Route::post('cases/{case}/entries', [CaseController::class, 'entry'])->whereNumber('case')->name('cases.entries');
    Route::post('cases/{case}/actions', [CaseController::class, 'action'])->whereNumber('case')->name('cases.actions');
    Route::post('actions/{action}/done', [CaseController::class, 'actionDone'])->whereNumber('action')->name('cases.actions.done');
    Route::post('cases/{case}/referrals', [CaseController::class, 'referral'])->whereNumber('case')->name('cases.referrals');
    Route::put('referrals/{referral}', [CaseController::class, 'referralUpdate'])->whereNumber('referral')->name('cases.referrals.update');
    Route::post('cases/{case}/close', [CaseController::class, 'close'])->whereNumber('case')->name('cases.close');
    Route::post('cases/{case}/reopen', [CaseController::class, 'reopen'])->whereNumber('case')->name('cases.reopen');
    Route::get('cases/{case}/pdf', [CaseController::class, 'pdf'])->whereNumber('case')->name('cases.pdf');
    Route::get('files/{file}', [CaseController::class, 'file'])->whereNumber('file')->name('cases.file');
});

// Choosing the welfare team: administrators and the headteacher
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('welfare')->group(function () {
    Route::get('team', [WelfareController::class, 'team'])->name('welfare.team');
    Route::post('team', [WelfareController::class, 'saveTeam'])->name('welfare.team.save');
});

// Learners ask to talk to someone
Route::middleware(['auth', 'role:student'])->prefix('portal')->group(function () {
    Route::get('talk', [ConcernController::class, 'talk'])->name('portal.talk');
    Route::post('talk', [ConcernController::class, 'talkSend'])->name('portal.talk.send');
});
// Stores and feeding: viewing (administrators, headteacher, bursar, storekeeper)
Route::middleware(['auth', 'role:admin|headteacher|bursar|storekeeper'])->group(function () {
    Route::prefix('stores')->group(function () {
        Route::get('/', [StockController::class, 'index'])->name('stores.index');
        Route::get('items', [StockController::class, 'items'])->name('stores.items');
        Route::get('items/{item}', [StockController::class, 'show'])->whereNumber('item')->name('stores.item');
        Route::get('categories', [StockController::class, 'categories'])->name('stores.categories');
        Route::get('deliveries', [StockController::class, 'receipts'])->name('stores.receipts');
        Route::get('deliveries/{receipt}', [StockController::class, 'receipt'])->whereNumber('receipt')->name('stores.receipt');
        Route::get('takes', [StockTakeController::class, 'index'])->name('stores.takes');
        Route::get('takes/{take}', [StockTakeController::class, 'show'])->whereNumber('take')->name('stores.take');
    });

    Route::prefix('feeding')->group(function () {
        Route::get('/', [FeedingController::class, 'index'])->name('feeding.index');
        Route::get('menu', [FeedingController::class, 'menu'])->name('feeding.menu');
        Route::get('meals', [FeedingController::class, 'service'])->name('feeding.service');
        Route::get('enrolment', [FeedingController::class, 'enrolment'])->name('feeding.enrolment');
        Route::get('forecast', [FeedingController::class, 'forecast'])->name('feeding.forecast');
        Route::get('report', [FeedingController::class, 'report'])->name('feeding.report');
    });
});

// Stores and feeding: doing the work (administrators, bursar, storekeeper)
Route::middleware(['auth', 'role:admin|bursar|storekeeper'])->group(function () {
    Route::prefix('stores')->group(function () {
        Route::get('items/create', [StockController::class, 'itemForm'])->name('stores.item.create');
        Route::post('items', [StockController::class, 'itemStore'])->name('stores.item.store');
        Route::get('items/{item}/edit', [StockController::class, 'itemForm'])->whereNumber('item')->name('stores.item.edit');
        Route::put('items/{item}', [StockController::class, 'itemUpdate'])->whereNumber('item')->name('stores.item.update');
        Route::post('items/{item}/toggle', [StockController::class, 'itemToggle'])->whereNumber('item')->name('stores.item.toggle');
        Route::post('categories', [StockController::class, 'categoryStore'])->name('stores.categories.store');
        Route::post('categories/{category}/toggle', [StockController::class, 'categoryToggle'])->whereNumber('category')->name('stores.categories.toggle');

        Route::get('receive', [StockController::class, 'receiveForm'])->name('stores.receive');
        Route::post('receive', [StockController::class, 'receiveStore'])->name('stores.receive.store');
        Route::post('deliveries/{receipt}/void', [StockController::class, 'receiptVoid'])->whereNumber('receipt')->name('stores.receipts.void');
        Route::get('issue', [StockController::class, 'issueForm'])->name('stores.issue');
        Route::post('issue', [StockController::class, 'issueStore'])->name('stores.issue.store');
        Route::get('takes/create', [StockTakeController::class, 'create'])->name('stores.take.create');
        Route::post('takes', [StockTakeController::class, 'store'])->name('stores.take.store');
    });

    Route::prefix('feeding')->group(function () {
        Route::put('menu', [FeedingController::class, 'planSave'])->name('feeding.plan.save');
        Route::get('recipes/create', [FeedingController::class, 'recipeForm'])->name('feeding.recipe.create');
        Route::post('recipes', [FeedingController::class, 'recipeStore'])->name('feeding.recipe.store');
        Route::get('recipes/{recipe}/edit', [FeedingController::class, 'recipeForm'])->whereNumber('recipe')->name('feeding.recipe.edit');
        Route::put('recipes/{recipe}', [FeedingController::class, 'recipeUpdate'])->whereNumber('recipe')->name('feeding.recipe.update');
        Route::post('recipes/{recipe}/toggle', [FeedingController::class, 'recipeToggle'])->whereNumber('recipe')->name('feeding.recipe.toggle');
        Route::get('meals/create', [FeedingController::class, 'serviceForm'])->name('feeding.service.create');
        Route::post('meals', [FeedingController::class, 'serviceStore'])->name('feeding.service.store');
        Route::post('meals/{service}/void', [FeedingController::class, 'serviceVoid'])->whereNumber('service')->name('feeding.service.void');
        Route::post('enrolment', [FeedingController::class, 'enrolmentSave'])->name('feeding.enrolment.save');
        Route::post('enrolment/bulk', [FeedingController::class, 'enrolmentBulk'])->name('feeding.enrolment.bulk');
    });
});
// Donors and sponsorship: viewing
Route::middleware(['auth', 'role:admin|headteacher|bursar|fundraiser'])->group(function () {
    Route::get('donors', [DonorController::class, 'index'])->name('donors.index');
    Route::get('donors/report', [DonorController::class, 'report'])->name('donors.report');
    Route::get('donors/{donor}', [DonorController::class, 'show'])->whereNumber('donor')->name('donors.show');
    Route::get('pledges', [PledgeController::class, 'index'])->name('pledges.index');
    Route::get('pledges/{pledge}', [PledgeController::class, 'show'])->whereNumber('pledge')->name('pledges.show');
    Route::get('campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('campaigns/{campaign}', [CampaignController::class, 'show'])->whereNumber('campaign')->name('campaigns.show');
    Route::get('sponsorship', [SponsorshipController::class, 'index'])->name('sponsor.index');
    Route::get('sponsorship/dues', [SponsorshipController::class, 'dues'])->name('sponsor.dues');
    Route::get('sponsorship/programmes/{programme}', [SponsorshipController::class, 'programmeShow'])->whereNumber('programme')->name('sponsor.programmes.show');
});

// Donors and sponsorship: the fundraising work (administrators, bursar, fundraiser)
Route::middleware(['auth', 'role:admin|bursar|fundraiser'])->group(function () {
    Route::get('donors/create', [DonorController::class, 'create'])->name('donors.create');
    Route::post('donors', [DonorController::class, 'store'])->name('donors.store');
    Route::post('donors/mark', [DonorController::class, 'mark'])->name('donors.mark');
    Route::get('donors/{donor}/edit', [DonorController::class, 'edit'])->whereNumber('donor')->name('donors.edit');
    Route::put('donors/{donor}', [DonorController::class, 'update'])->whereNumber('donor')->name('donors.update');
    Route::post('donors/{donor}/communications', [DonorController::class, 'comm'])->whereNumber('donor')->name('donors.comm');
    Route::post('communications/{communication}/done', [DonorController::class, 'commDone'])->whereNumber('communication')->name('donors.comm.done');
    Route::post('donors/{donor}/thanks', [DonorController::class, 'thanks'])->whereNumber('donor')->name('donors.thanks');
    Route::get('donors/{donor}/statement', [DonorController::class, 'statement'])->whereNumber('donor')->name('donors.statement');

    Route::get('pledges/create', [PledgeController::class, 'create'])->name('pledges.create');
    Route::post('pledges', [PledgeController::class, 'store'])->name('pledges.store');
    Route::post('pledges/{pledge}/cancel', [PledgeController::class, 'cancel'])->whereNumber('pledge')->name('pledges.cancel');
    Route::post('pledges/{pledge}/remind', [PledgeController::class, 'remind'])->whereNumber('pledge')->name('pledges.remind');

    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::put('campaigns/{campaign}', [CampaignController::class, 'update'])->whereNumber('campaign')->name('campaigns.update');

    Route::get('sponsorship/programmes/create', [SponsorshipController::class, 'programmeForm'])->name('sponsor.programmes.create');
    Route::post('sponsorship/programmes', [SponsorshipController::class, 'programmeStore'])->name('sponsor.programmes.store');
    Route::get('sponsorship/programmes/{programme}/edit', [SponsorshipController::class, 'programmeForm'])->whereNumber('programme')->name('sponsor.programmes.edit');
    Route::put('sponsorship/programmes/{programme}', [SponsorshipController::class, 'programmeUpdate'])->whereNumber('programme')->name('sponsor.programmes.update');
    Route::get('sponsorship/programmes/{programme}/report', [SponsorshipController::class, 'report'])->whereNumber('programme')->name('sponsor.report');
    Route::post('sponsorship/generate', [SponsorshipController::class, 'generate'])->name('sponsor.generate');

    Route::put('sponsorship/{sponsorship}', [SponsorshipController::class, 'update'])->whereNumber('sponsorship')->name('sponsor.update');
    Route::post('sponsorship/{sponsorship}/note', [SponsorshipController::class, 'updateSave'])->whereNumber('sponsorship')->name('sponsor.note');
    Route::post('sponsorship/{sponsorship}/suspend', [SponsorshipController::class, 'suspend'])->whereNumber('sponsorship')->name('sponsor.suspend');
    Route::post('sponsorship/{sponsorship}/end', [SponsorshipController::class, 'end'])->whereNumber('sponsorship')->name('sponsor.end');
});

// Proposing a learner and looking at a sponsorship (also the welfare team)
Route::middleware(['auth', 'role:admin|headteacher|bursar|fundraiser|counsellor'])->group(function () {
    Route::get('sponsorship/create', [SponsorshipController::class, 'create'])->name('sponsor.create');
    Route::post('sponsorship', [SponsorshipController::class, 'store'])->name('sponsor.store');
    Route::get('sponsorship/learners', [SponsorshipController::class, 'learners'])->name('sponsor.learners');
    Route::get('sponsorship/{sponsorship}', [SponsorshipController::class, 'show'])->whereNumber('sponsorship')->name('sponsor.show');
});

// Approving a sponsorship (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->group(function () {
    Route::post('sponsorship/{sponsorship}/approve', [SponsorshipController::class, 'approve'])->whereNumber('sponsorship')->name('sponsor.approve');
    Route::post('sponsorship/{sponsorship}/decline', [SponsorshipController::class, 'decline'])->whereNumber('sponsorship')->name('sponsor.decline');
});

// Recording the money a sponsor pays (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar'])->group(function () {
    Route::get('sponsorship/payment', [SponsorshipController::class, 'paymentForm'])->name('sponsor.payment');
    Route::post('sponsorship/payment', [SponsorshipController::class, 'paymentStore'])->name('sponsor.payment.store');
});
// Maintenance: every member of staff can report a problem and follow their own reports
Route::middleware(['auth', 'role:admin|headteacher|bursar|teacher|counsellor|storekeeper|maintenance|fundraiser'])->group(function () {
    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('maintenance/report', [MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('maintenance/{job}', [MaintenanceController::class, 'show'])->whereNumber('job')->name('maintenance.show');
    Route::get('asset-files/{file}', [AssetController::class, 'file'])->whereNumber('file')->name('assets.file');
});

// Assets: viewing (administrators, headteacher, bursar, storekeeper, maintenance)
Route::middleware(['auth', 'role:admin|headteacher|bursar|storekeeper|maintenance'])->prefix('assets')->group(function () {
    Route::get('/', [AssetController::class, 'index'])->name('assets.index');
    Route::get('export', [AssetController::class, 'export'])->name('assets.export');
    Route::get('report', [AssetController::class, 'report'])->name('assets.report');
    Route::get('verification', [AssetVerificationController::class, 'index'])->name('assets.verify');
    Route::get('{asset}', [AssetController::class, 'show'])->whereNumber('asset')->name('assets.show');
});

// Assets: keeping the register (administrators, bursar, storekeeper)
Route::middleware(['auth', 'role:admin|bursar|storekeeper'])->group(function () {
    Route::prefix('assets')->group(function () {
        Route::get('create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/', [AssetController::class, 'store'])->name('assets.store');
        Route::get('labels', [AssetController::class, 'labels'])->name('assets.labels');
        Route::get('setup', [AssetSetupController::class, 'index'])->name('assets.setup');
        Route::post('setup/categories', [AssetSetupController::class, 'categoryStore'])->name('assets.setup.category.store');
        Route::put('setup/categories/{category}', [AssetSetupController::class, 'categoryUpdate'])->whereNumber('category')->name('assets.setup.category.update');
        Route::post('setup/categories/{category}/toggle', [AssetSetupController::class, 'categoryToggle'])->whereNumber('category')->name('assets.setup.category.toggle');
        Route::post('setup/locations', [AssetSetupController::class, 'locationStore'])->name('assets.setup.location.store');
        Route::put('setup/locations/{location}', [AssetSetupController::class, 'locationUpdate'])->whereNumber('location')->name('assets.setup.location.update');
        Route::post('setup/locations/{location}/toggle', [AssetSetupController::class, 'locationToggle'])->whereNumber('location')->name('assets.setup.location.toggle');
        Route::post('setup/classes', [AssetSetupController::class, 'fromClasses'])->name('assets.setup.classes');
        Route::get('verification/{location}', [AssetVerificationController::class, 'create'])->whereNumber('location')->name('assets.verify.create');
        Route::post('verification/{location}', [AssetVerificationController::class, 'store'])->whereNumber('location')->name('assets.verify.store');

        Route::get('{asset}/edit', [AssetController::class, 'edit'])->whereNumber('asset')->name('assets.edit');
        Route::put('{asset}', [AssetController::class, 'update'])->whereNumber('asset')->name('assets.update');
        Route::post('{asset}/move', [AssetController::class, 'move'])->whereNumber('asset')->name('assets.move');
        Route::post('{asset}/condition', [AssetController::class, 'condition'])->whereNumber('asset')->name('assets.condition');
        Route::post('{asset}/note', [AssetController::class, 'note'])->whereNumber('asset')->name('assets.note');
        Route::post('{asset}/files', [AssetController::class, 'upload'])->whereNumber('asset')->name('assets.upload');
        Route::post('{asset}/dispose', [AssetController::class, 'dispose'])->whereNumber('asset')->name('assets.dispose');
    });

    Route::prefix('maintenance')->group(function () {
        Route::get('plans', [MaintenanceController::class, 'plans'])->name('maintenance.plans');
        Route::post('plans', [MaintenanceController::class, 'planStore'])->name('maintenance.plans.store');
        Route::post('plans/run', [MaintenanceController::class, 'planRun'])->name('maintenance.plans.run');
        Route::put('plans/{plan}', [MaintenanceController::class, 'planUpdate'])->whereNumber('plan')->name('maintenance.plans.update');
        Route::post('plans/{plan}/toggle', [MaintenanceController::class, 'planToggle'])->whereNumber('plan')->name('maintenance.plans.toggle');
    });
});

// Maintenance: doing the work (also the maintenance person)
Route::middleware(['auth', 'role:admin|bursar|storekeeper|maintenance'])->prefix('maintenance')->group(function () {
    Route::put('{job}', [MaintenanceController::class, 'update'])->whereNumber('job')->name('maintenance.update');
    Route::post('{job}/complete', [MaintenanceController::class, 'complete'])->whereNumber('job')->name('maintenance.complete');
    Route::post('{job}/cancel', [MaintenanceController::class, 'cancel'])->whereNumber('job')->name('maintenance.cancel');
});

// Approving a disposal (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('assets')->group(function () {
    Route::post('{asset}/dispose/approve', [AssetController::class, 'approve'])->whereNumber('asset')->name('assets.dispose.approve');
    Route::post('{asset}/dispose/reject', [AssetController::class, 'reject'])->whereNumber('asset')->name('assets.dispose.reject');
});
// Report freeze: teachers can see it and ask for a correction; the headteacher and administrators decide
Route::middleware(['auth', 'role:admin|headteacher|teacher'])->prefix('report-freeze')->group(function () {
    Route::get('/', [ReportFreezeController::class, 'index'])->name('freeze.index');
    Route::get('overrides/{override}', [ReportFreezeController::class, 'override'])->whereNumber('override')->name('freeze.override');
    Route::get('overrides/{override}/export', [ReportFreezeController::class, 'export'])->whereNumber('override')->name('freeze.override.export');
    Route::post('overrides/{override}/cancel', [ReportFreezeController::class, 'cancel'])->whereNumber('override')->name('freeze.override.cancel');
    Route::post('overrides/{override}/close', [ReportFreezeController::class, 'close'])->whereNumber('override')->name('freeze.override.close');
    Route::get('{freeze}', [ReportFreezeController::class, 'show'])->whereNumber('freeze')->name('freeze.show');
    Route::post('{freeze}/request', [ReportFreezeController::class, 'requestOverride'])->whereNumber('freeze')->name('freeze.request');
});

Route::middleware(['auth', 'role:admin|headteacher'])->prefix('report-freeze')->group(function () {
    Route::post('freeze', [ReportFreezeController::class, 'freezeNow'])->name('freeze.freeze');
    Route::post('freeze-published', [ReportFreezeController::class, 'freezePublished'])->name('freeze.published');
    Route::post('overrides/{override}/approve', [ReportFreezeController::class, 'approve'])->whereNumber('override')->name('freeze.override.approve');
    Route::post('overrides/{override}/reject', [ReportFreezeController::class, 'reject'])->whereNumber('override')->name('freeze.override.reject');
    Route::post('{freeze}/verify', [ReportFreezeController::class, 'verify'])->whereNumber('freeze')->name('freeze.verify');
});

Route::middleware(['auth', 'role:admin'])->prefix('report-freeze')->group(function () {
    Route::post('{freeze}/rebaseline', [ReportFreezeController::class, 'rebaseline'])->whereNumber('freeze')->name('freeze.rebaseline');
    Route::post('{freeze}/lift', [ReportFreezeController::class, 'lift'])->whereNumber('freeze')->name('freeze.lift');
});
// Board portal: current board members (and staff previewing it)
Route::middleware(['auth', 'role:board|admin|headteacher'])->prefix('board')->group(function () {
    Route::get('/', [BoardPortalController::class, 'index'])->name('board.index');
    Route::get('documents', [BoardPortalController::class, 'documents'])->name('board.documents');
    Route::get('documents/{document}/download', [BoardPortalController::class, 'download'])->whereNumber('document')->name('board.download');
});

// Board administration: publishing and members (administrators and the headteacher)
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('board-admin')->group(function () {
    Route::get('/', [BoardAdminController::class, 'index'])->name('board.admin');
    Route::get('preview', [BoardAdminController::class, 'preview'])->name('board.admin.preview');
    Route::post('pack', [BoardAdminController::class, 'pack'])->name('board.admin.pack');
    Route::post('upload', [BoardAdminController::class, 'upload'])->name('board.admin.upload');
    Route::post('statements/{statement}/share', [BoardAdminController::class, 'share'])->whereNumber('statement')->name('board.admin.share');
    Route::get('documents/{document}', [BoardAdminController::class, 'show'])->whereNumber('document')->name('board.admin.show');
    Route::post('documents/{document}/withdraw', [BoardAdminController::class, 'withdraw'])->whereNumber('document')->name('board.admin.withdraw');
    Route::post('documents/{document}/restore', [BoardAdminController::class, 'restore'])->whereNumber('document')->name('board.admin.restore');

    Route::get('members', [BoardMemberController::class, 'index'])->name('board.members');
    Route::get('members/create', [BoardMemberController::class, 'create'])->name('board.members.create');
    Route::post('members', [BoardMemberController::class, 'store'])->name('board.members.store');
    Route::get('members/{member}/edit', [BoardMemberController::class, 'edit'])->whereNumber('member')->name('board.members.edit');
    Route::put('members/{member}', [BoardMemberController::class, 'update'])->whereNumber('member')->name('board.members.update');
    Route::post('members/{member}/end', [BoardMemberController::class, 'end'])->whereNumber('member')->name('board.members.end');
    Route::post('members/{member}/reactivate', [BoardMemberController::class, 'reactivate'])->whereNumber('member')->name('board.members.reactivate');
    Route::post('members/{member}/invite', [BoardMemberController::class, 'invite'])->whereNumber('member')->name('board.members.invite');
});
// Transport: viewing (administrators, headteacher, bursar, transport coordinator)
Route::middleware(['auth', 'role:admin|headteacher|bursar|transport'])->prefix('transport')->group(function () {
    Route::get('/', [TransportController::class, 'index'])->name('transport.index');
    Route::get('reports', [TransportController::class, 'reports'])->name('transport.reports');
    Route::get('manifest', [TransportController::class, 'manifest'])->name('transport.manifest');
    Route::get('roll', [TransportController::class, 'roll'])->name('transport.roll');
    Route::get('trips', [TransportTripController::class, 'index'])->name('transport.trips');
    Route::get('enrolments', [TransportEnrolmentController::class, 'index'])->name('transport.enrolments');
    Route::get('routes', [TransportRouteController::class, 'index'])->name('transport.routes');
    Route::get('vehicles', [TransportFleetController::class, 'vehicles'])->name('transport.vehicles');
    Route::get('staff', [TransportFleetController::class, 'staff'])->name('transport.staff');
    Route::get('incidents', [TransportTripController::class, 'incidents'])->name('transport.incidents');
    Route::get('documents/{document}', [TransportFleetController::class, 'docFile'])->whereNumber('document')->name('transport.docs.file');
});

// Transport: the coordinator's work (administrators and the transport coordinator)
Route::middleware(['auth', 'role:admin|transport'])->prefix('transport')->group(function () {
    Route::get('settings', [TransportController::class, 'settings'])->name('transport.settings');
    Route::post('settings', [TransportController::class, 'saveSettings'])->name('transport.settings.save');

    Route::get('vehicles/create', [TransportFleetController::class, 'vehicleForm'])->name('transport.vehicles.create');
    Route::post('vehicles', [TransportFleetController::class, 'vehicleStore'])->name('transport.vehicles.store');
    Route::get('vehicles/{vehicle}/edit', [TransportFleetController::class, 'vehicleForm'])->whereNumber('vehicle')->name('transport.vehicles.edit');
    Route::put('vehicles/{vehicle}', [TransportFleetController::class, 'vehicleUpdate'])->whereNumber('vehicle')->name('transport.vehicles.update');
    Route::post('vehicles/{vehicle}/unblock', [TransportFleetController::class, 'unblock'])->whereNumber('vehicle')->name('transport.vehicles.unblock');
    Route::post('fuel', [TransportFleetController::class, 'fuelStore'])->name('transport.fuel.store');

    Route::get('staff/create', [TransportFleetController::class, 'staffForm'])->name('transport.staff.create');
    Route::post('staff', [TransportFleetController::class, 'staffStore'])->name('transport.staff.store');
    Route::get('staff/{staff}/edit', [TransportFleetController::class, 'staffForm'])->whereNumber('staff')->name('transport.staff.edit');
    Route::put('staff/{staff}', [TransportFleetController::class, 'staffUpdate'])->whereNumber('staff')->name('transport.staff.update');
    Route::post('staff/{staff}/toggle', [TransportFleetController::class, 'staffToggle'])->whereNumber('staff')->name('transport.staff.toggle');
    Route::post('documents', [TransportFleetController::class, 'docStore'])->name('transport.docs.store');
    Route::delete('documents/{document}', [TransportFleetController::class, 'docDestroy'])->whereNumber('document')->name('transport.docs.destroy');

    Route::get('routes/create', [TransportRouteController::class, 'form'])->name('transport.routes.create');
    Route::post('routes', [TransportRouteController::class, 'store'])->name('transport.routes.store');
    Route::get('routes/{route}/edit', [TransportRouteController::class, 'form'])->whereNumber('route')->name('transport.routes.edit');
    Route::put('routes/{route}', [TransportRouteController::class, 'update'])->whereNumber('route')->name('transport.routes.update');
    Route::post('routes/{route}/toggle', [TransportRouteController::class, 'toggle'])->whereNumber('route')->name('transport.routes.toggle');
    Route::post('routes/{route}/stops', [TransportRouteController::class, 'addStop'])->whereNumber('route')->name('transport.routes.stops.add');
    Route::post('routes/{route}/stops/times', [TransportRouteController::class, 'stopTimes'])->whereNumber('route')->name('transport.routes.stops.times');
    Route::post('routes/{route}/stops/{routeStop}/remove', [TransportRouteController::class, 'removeStop'])->whereNumber(['route', 'routeStop'])->name('transport.routes.stops.remove');
    Route::post('routes/{route}/stops/{routeStop}/move', [TransportRouteController::class, 'moveStop'])->whereNumber(['route', 'routeStop'])->name('transport.routes.stops.move');

    Route::get('enrol', [TransportEnrolmentController::class, 'create'])->name('transport.enrolments.create');
    Route::post('enrol', [TransportEnrolmentController::class, 'store'])->name('transport.enrolments.store');
    Route::get('enrolments/{enrolment}', [TransportEnrolmentController::class, 'edit'])->whereNumber('enrolment')->name('transport.enrolments.edit');
    Route::put('enrolments/{enrolment}', [TransportEnrolmentController::class, 'update'])->whereNumber('enrolment')->name('transport.enrolments.update');
    Route::post('enrolments/{enrolment}/decline', [TransportEnrolmentController::class, 'decline'])->whereNumber('enrolment')->name('transport.enrolments.decline');
    Route::post('enrolments/{enrolment}/status', [TransportEnrolmentController::class, 'status'])->whereNumber('enrolment')->name('transport.enrolments.status');
    Route::post('students/{student}/pickers', [TransportEnrolmentController::class, 'pickerStore'])->whereNumber('student')->name('transport.pickers.store');
    Route::delete('pickers/{picker}', [TransportEnrolmentController::class, 'pickerDestroy'])->whereNumber('picker')->name('transport.pickers.destroy');

    Route::post('trips/generate', [TransportTripController::class, 'generate'])->name('transport.trips.generate');
    Route::post('trips/{trip}/manage', [TransportTripController::class, 'manage'])->whereNumber('trip')->name('transport.trips.manage');
    Route::post('trips/{trip}/refresh', [TransportTripController::class, 'refresh'])->whereNumber('trip')->name('transport.trips.refresh');
    Route::post('trips/{trip}/cancel', [TransportTripController::class, 'cancel'])->whereNumber('trip')->name('transport.trips.cancel');
    Route::post('incidents/{incident}/resolve', [TransportTripController::class, 'incidentResolve'])->whereNumber('incident')->name('transport.incidents.resolve');
});

// Transport: showing a route, a vehicle or a driver (everyone who can see Transport)
Route::middleware(['auth', 'role:admin|headteacher|bursar|transport'])->prefix('transport')->group(function () {
    Route::get('routes/{route}', [TransportRouteController::class, 'show'])->whereNumber('route')->name('transport.routes.show');
    Route::get('vehicles/{vehicle}', [TransportFleetController::class, 'vehicleShow'])->whereNumber('vehicle')->name('transport.vehicles.show');
});

// Billing transport fees (administrators and the bursar)
Route::middleware(['auth', 'role:admin|bursar|transport'])->prefix('transport')->group(function () {
    Route::get('billing', [TransportEnrolmentController::class, 'billing'])->name('transport.billing');
    Route::post('billing', [TransportEnrolmentController::class, 'billingPost'])->name('transport.billing.post');
    Route::post('billing/{billing}/undo', [TransportEnrolmentController::class, 'billingUndo'])->whereNumber('billing')->name('transport.billing.undo');
});

// The trip screen, vehicle checks and incidents: drivers and the coordinator (the bursar and headteacher can look)
Route::middleware(['auth', 'role:admin|headteacher|bursar|transport|driver'])->prefix('transport')->group(function () {
    Route::get('driver', [TransportTripController::class, 'driver'])->name('transport.driver');
    Route::get('trips/{trip}', [TransportTripController::class, 'show'])->whereNumber('trip')->name('transport.trips.show');
});

Route::middleware(['auth', 'role:admin|transport|driver'])->prefix('transport')->group(function () {
    Route::post('trips/{trip}/start', [TransportTripController::class, 'start'])->whereNumber('trip')->name('transport.trips.start');
    Route::post('trips/{trip}/boardings/{boarding}', [TransportTripController::class, 'mark'])->whereNumber(['trip', 'boarding'])->name('transport.trips.mark');
    Route::post('trips/{trip}/alight-all', [TransportTripController::class, 'alightAll'])->whereNumber('trip')->name('transport.trips.alight_all');
    Route::post('trips/{trip}/complete', [TransportTripController::class, 'complete'])->whereNumber('trip')->name('transport.trips.complete');
    Route::post('trips/{trip}/delay', [TransportTripController::class, 'delay'])->whereNumber('trip')->name('transport.trips.delay');
    Route::post('checks', [TransportFleetController::class, 'checkStore'])->name('transport.check.store');
    Route::get('incidents/report', [TransportTripController::class, 'incidentCreate'])->name('transport.incidents.create');
    Route::post('incidents', [TransportTripController::class, 'incidentStore'])->name('transport.incidents.store');
});
// School calendar: everyone who is signed in sees the events meant for them
Route::middleware('auth')->prefix('calendar')->group(function () {
    Route::get('/', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('year', [CalendarController::class, 'year'])->name('calendar.year');
    Route::get('export.ics', [CalendarController::class, 'export'])->name('calendar.export');
    Route::post('feed/reset', [CalendarController::class, 'resetFeed'])->name('calendar.feed.reset');
});

// A private link for a phone's calendar app, so it needs no sign-in
Route::get('calendar/feed/{token}.ics', [CalendarController::class, 'feed'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('calendar.feed');

// Setting up the calendar: the headteacher and administrators
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('calendar-admin')->group(function () {
    Route::get('/', [CalendarAdminController::class, 'manage'])->name('calendar.manage');
    Route::post('terms', [CalendarAdminController::class, 'saveTerms'])->name('calendar.terms.save');
    Route::post('settings', [CalendarAdminController::class, 'saveSettings'])->name('calendar.settings');
    Route::get('holidays', [CalendarAdminController::class, 'holidays'])->name('calendar.holidays');
    Route::post('holidays', [CalendarAdminController::class, 'addHolidays'])->name('calendar.holidays.add');
    Route::post('entries', [CalendarAdminController::class, 'store'])->name('calendar.entries.store');
    Route::put('entries/{entry}', [CalendarAdminController::class, 'update'])->whereNumber('entry')->name('calendar.entries.update');
    Route::delete('entries/{entry}', [CalendarAdminController::class, 'destroy'])->whereNumber('entry')->name('calendar.entries.destroy');
});
// System and security: administrators only
Route::middleware(['auth', 'role:admin'])->prefix('system')->group(function () {
    Route::get('audit', [AuditController::class, 'index'])->name('audit.index');
    Route::get('audit/export', [AuditController::class, 'export'])->name('audit.export');

    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups/run', [BackupController::class, 'run'])->name('backups.run');
    Route::post('backups/verify', [BackupController::class, 'verify'])->name('backups.verify');

    Route::get('access', [AccessReviewController::class, 'index'])->name('access.index');
    Route::post('access/weak-passwords', [AccessReviewController::class, 'weak'])->name('access.weak');
    Route::post('access/{user}/toggle', [AccessReviewController::class, 'toggle'])->whereNumber('user')->name('access.toggle');

    Route::get('readiness', [ReadinessController::class, 'index'])->name('readiness.index');
    Route::post('readiness/{item}', [ReadinessController::class, 'toggle'])->where('item', '[a-z_]+')->name('readiness.toggle');
});
// Alumni and records: administrators, the headteacher and the bursar
// (the bursar sees fees only: report card history is hidden in the controller and views)
Route::middleware(['auth', 'role:admin|headteacher|bursar'])->prefix('alumni')->group(function () {
    Route::get('/', [AlumniController::class, 'index'])->name('alumni.index');
    Route::get('export', [AlumniController::class, 'export'])->name('alumni.export');
    Route::get('{student}', [AlumniController::class, 'show'])->whereNumber('student')->name('alumni.show');
});

// Recording where a learner went: administrators and the headteacher
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('alumni')->group(function () {
    Route::put('{student}/exit', [AlumniController::class, 'saveExit'])->whereNumber('student')->name('alumni.exit');
});
// Publishing report cards to parents: administrators and the headteacher
Route::middleware(['auth', 'role:admin|headteacher'])->prefix('reports/release')->group(function () {
    Route::get('/', [ReportReleaseController::class, 'index'])->name('reports.release');
    Route::get('preview', [ReportReleaseController::class, 'preview'])->name('reports.release.preview');
    Route::post('publish', [ReportReleaseController::class, 'publish'])->name('reports.release.publish');
    Route::post('{publication}/withdraw', [ReportReleaseController::class, 'withdraw'])->whereNumber('publication')->name('reports.release.withdraw');
    Route::post('{publication}/resend', [ReportReleaseController::class, 'resend'])->whereNumber('publication')->name('reports.release.resend');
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
            Route::get('{student}/support', [PortalSupportController::class, 'index'])->whereNumber('student')->name('portal.support');
            Route::get('{student}/transport', [TransportPortalController::class, 'apply'])->whereNumber('student')->name('portal.transport');
            Route::post('{student}/transport', [TransportPortalController::class, 'applyStore'])->whereNumber('student')->name('portal.transport.apply');
            Route::post('{student}/transport/skip', [TransportPortalController::class, 'skip'])->whereNumber('student')->name('portal.transport.skip');
            Route::delete('{student}/transport/skip/{skip}', [TransportPortalController::class, 'unskip'])->whereNumber(['student', 'skip'])->name('portal.transport.unskip');
            });
        });

require __DIR__.'/auth.php';
