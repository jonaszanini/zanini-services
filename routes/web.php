<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\BookStudio\BookStudioController;
use App\Http\Controllers\Admin\BookStudio\BookStudioPipelineController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\MoorePark\AssignmentController as MoorePark_AssignmentController;
use App\Http\Controllers\Admin\MoorePark\DashboardController as MoorePark_DashboardController;
use App\Http\Controllers\Admin\MoorePark\EtransferEmailController as MoorePark_EtransferEmailController;
use App\Http\Controllers\Admin\MoorePark\GuestController as MoorePark_GuestController;
use App\Http\Controllers\Admin\MoorePark\ShortStayController as MoorePark_ShortStayController;
use App\Http\Controllers\Admin\MoorePark\TenantCreditController as MoorePark_TenantCreditController;
use App\Http\Controllers\Admin\MoorePark\RoomController as MoorePark_RoomController;
use App\Http\Controllers\Admin\MoorePark\SettingsController as MoorePark_SettingsController;
use App\Http\Controllers\Admin\MoorePark\TransactionController as MoorePark_TransactionController;
use App\Http\Controllers\Admin\MoorePark\UtilityController as MoorePark_UtilityController;
use App\Http\Controllers\Admin\MoorePark\ShareLinkController as MoorePark_ShareLinkController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Share\PartnerShareController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/admin/dashboard');

// Shared-hosting friendly HTTP cron trigger. Token-gated (see CronController)
// and rate limited so it cannot be abused as a DoS/brute-force vector.
Route::get('/cron/run', [CronController::class, 'run'])
    ->middleware('throttle:6,1')
    ->name('cron.run');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/share/{token}', [PartnerShareController::class, 'show'])
    ->middleware(['throttle:30,1', 'partner.share.headers'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('share.moore-park.show');

Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('items', ItemController::class)->except(['show']);

    Route::prefix('moore-park')->name('moore-park.')->group(function () {
        // Item 6: Redirect /admin/moore-park to /admin/moore-park/dashboard
        Route::redirect('/', '/admin/moore-park/dashboard');

        Route::get('/dashboard', [MoorePark_DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/distributions', [MoorePark_DashboardController::class, 'storeDistribution'])->name('dashboard.distributions.store');

        Route::resource('rooms', MoorePark_RoomController::class)->except(['show']);
        Route::post('/rooms/{room}/archive', [MoorePark_RoomController::class, 'archive'])->name('rooms.archive');
        Route::post('/rooms/{room}/unarchive', [MoorePark_RoomController::class, 'unarchive'])->name('rooms.unarchive');

        Route::resource('guests', MoorePark_GuestController::class)->except(['show']);
        Route::post('/guests/{guest}/archive', [MoorePark_GuestController::class, 'archive'])->name('guests.archive');
        Route::post('/guests/{guest}/unarchive', [MoorePark_GuestController::class, 'unarchive'])->name('guests.unarchive');

        Route::get('/assignments/create', [MoorePark_AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [MoorePark_AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}/edit', [MoorePark_AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/assignments/{assignment}', [MoorePark_AssignmentController::class, 'update'])->name('assignments.update');
        Route::post('/assignments/{assignment}/end', [MoorePark_AssignmentController::class, 'end'])->name('assignments.end');

        Route::get('/transactions', [MoorePark_TransactionController::class, 'index'])->name('transactions.index');
        Route::post('/transactions/initialize-month', [MoorePark_TransactionController::class, 'initializeMonth'])->name('transactions.initialize-month');
        Route::post('/transactions/sync-utilities', [MoorePark_TransactionController::class, 'syncUtilities'])->name('transactions.sync-utilities');
        Route::post('/transactions/missing-utility-lines', [MoorePark_TransactionController::class, 'storeMissingUtilityLine'])->name('transactions.missing-utility-lines.store');
        Route::get('/transactions/rent/create', [MoorePark_TransactionController::class, 'createRent'])->name('transactions.rent.create');
        Route::post('/transactions/rent', [MoorePark_TransactionController::class, 'storeRent'])->name('transactions.rent.store');
        Route::get('/transactions/{transaction}/rent/edit', [MoorePark_TransactionController::class, 'editRent'])->name('transactions.rent.edit');
        Route::put('/transactions/{transaction}/rent', [MoorePark_TransactionController::class, 'updateRent'])->name('transactions.rent.update');
        Route::get('/transactions/{transaction}/rent/remove', [MoorePark_TransactionController::class, 'removeRent'])->name('transactions.rent.remove');
        Route::post('/transactions/{transaction}/mark-paid', [MoorePark_TransactionController::class, 'markPaid'])->name('transactions.mark-paid');
        Route::post('/transactions/{transaction}/confirm-received', [MoorePark_TransactionController::class, 'confirmReceived'])->name('transactions.confirm-received');
        Route::post('/transactions/{transaction}/revert-paid', [MoorePark_TransactionController::class, 'revertPaid'])->name('transactions.revert-paid');
        Route::get('/transactions/expenses/create', [MoorePark_TransactionController::class, 'createExpense'])->name('transactions.expenses.create');
        Route::post('/transactions/expenses', [MoorePark_TransactionController::class, 'storeExpense'])->name('transactions.expenses.store');
        Route::get('/transactions/expenses/{transaction}/edit', [MoorePark_TransactionController::class, 'editExpense'])->name('transactions.expenses.edit');
        Route::put('/transactions/expenses/{transaction}', [MoorePark_TransactionController::class, 'updateExpense'])->name('transactions.expenses.update');
        Route::get('/transactions/refunds/create', [MoorePark_TransactionController::class, 'createRefund'])->name('transactions.refunds.create');
        Route::post('/transactions/refunds', [MoorePark_TransactionController::class, 'storeRefund'])->name('transactions.refunds.store');
        Route::get('/transactions/refunds/{transaction}/edit', [MoorePark_TransactionController::class, 'editRefund'])->name('transactions.refunds.edit');
        Route::put('/transactions/refunds/{transaction}', [MoorePark_TransactionController::class, 'updateRefund'])->name('transactions.refunds.update');
        Route::get('/transactions/distributions/{transaction}/edit', [MoorePark_TransactionController::class, 'editDistribution'])->name('transactions.distributions.edit');
        Route::put('/transactions/distributions/{transaction}', [MoorePark_TransactionController::class, 'updateDistribution'])->name('transactions.distributions.update');
        Route::get('/transactions/utilities/{transaction}/edit', [MoorePark_TransactionController::class, 'editUtility'])->name('transactions.utilities.edit');
        Route::put('/transactions/utilities/{transaction}', [MoorePark_TransactionController::class, 'updateUtility'])->name('transactions.utilities.update');
        Route::post('/transactions/utilities/{transaction}/revert', [MoorePark_TransactionController::class, 'revertUtility'])->name('transactions.utilities.revert');
        Route::delete('/transactions/{transaction}', [MoorePark_TransactionController::class, 'destroy'])->name('transactions.destroy');

        Route::get('/settings', [MoorePark_SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [MoorePark_SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/share-link/generate', [MoorePark_ShareLinkController::class, 'generate'])->name('settings.share-link.generate');
        Route::post('/settings/share-link/regenerate', [MoorePark_ShareLinkController::class, 'regenerate'])->name('settings.share-link.regenerate');
        Route::post('/settings/share-link/revoke', [MoorePark_ShareLinkController::class, 'revoke'])->name('settings.share-link.revoke');

        Route::resource('etransfer-emails', MoorePark_EtransferEmailController::class)
            ->except(['show', 'index'])
            ->parameters(['etransfer-emails' => 'etransferEmail']);
        Route::resource('utilities', MoorePark_UtilityController::class)->except(['show', 'index']);

        // Tenant credits
        Route::get('/guests/{guest}/credits', [MoorePark_TenantCreditController::class, 'show'])->name('credits.show');
        Route::post('/credits', [MoorePark_TenantCreditController::class, 'store'])->name('credits.store');
        Route::post('/guests/{guest}/credits/apply', [MoorePark_TenantCreditController::class, 'apply'])->name('credits.apply');
        Route::post('/guests/{guest}/credits/adjust', [MoorePark_TenantCreditController::class, 'adjust'])->name('credits.adjust');
        Route::post('/guests/{guest}/credits/refund', [MoorePark_TenantCreditController::class, 'refund'])->name('credits.refund');

        // Short stays (Airbnb, etc.)
        Route::post('/short-stays', [MoorePark_ShortStayController::class, 'store'])->name('short-stays.store');
        Route::put('/short-stays/{shortStay}', [MoorePark_ShortStayController::class, 'update'])->name('short-stays.update');
        Route::post('/short-stays/{shortStay}/mark-paid', [MoorePark_ShortStayController::class, 'markPaid'])->name('short-stays.mark-paid');
        Route::delete('/short-stays/{shortStay}', [MoorePark_ShortStayController::class, 'destroy'])->name('short-stays.destroy');
    });

    Route::prefix('book-studio')->name('book-studio.')->group(function () {
        Route::get('/', [BookStudioController::class, 'index'])->name('index');
        Route::get('/pricing', [BookStudioController::class, 'pricing'])->name('pricing');
        Route::prefix('pipeline')->name('pipeline.')->group(function () {
            Route::get('/', [BookStudioPipelineController::class, 'index'])->name('index');
            Route::post('/', [BookStudioPipelineController::class, 'store'])->name('store');
            Route::get('/{pipeline}', [BookStudioPipelineController::class, 'show'])->name('show');
            Route::put('/{pipeline}/settings', [BookStudioPipelineController::class, 'updateSettings'])->name('update-settings');
            Route::put('/{pipeline}/books', [BookStudioPipelineController::class, 'syncBooks'])->name('books.sync');
            Route::post('/{pipeline}/books', [BookStudioPipelineController::class, 'attachBook'])->name('books.attach');
            Route::delete('/{pipeline}/books/{book}', [BookStudioPipelineController::class, 'detachBook'])->name('books.detach');
            Route::put('/{pipeline}/books/{book}/isbn', [BookStudioPipelineController::class, 'updateBookIsbn'])->name('books.update-isbn');
            Route::put('/{pipeline}/checklist/{item}', [BookStudioPipelineController::class, 'updateChecklistItem'])->name('checklist.update');
            Route::post('/{pipeline}/arc-reviewers', [BookStudioPipelineController::class, 'storeArcReviewer'])->name('arc.store');
            Route::put('/{pipeline}/arc-reviewers/{reviewer}', [BookStudioPipelineController::class, 'updateArcReviewer'])->name('arc.update');
            Route::delete('/{pipeline}/arc-reviewers/{reviewer}', [BookStudioPipelineController::class, 'destroyArcReviewer'])->name('arc.destroy');
            Route::post('/{pipeline}/partners', [BookStudioPipelineController::class, 'storePartner'])->name('partners.store');
            Route::put('/{pipeline}/partners/{partner}', [BookStudioPipelineController::class, 'updatePartner'])->name('partners.update');
            Route::delete('/{pipeline}/partners/{partner}', [BookStudioPipelineController::class, 'destroyPartner'])->name('partners.destroy');
        });
        Route::get('/media/{bookCode}/{filename}', [BookStudioController::class, 'media'])
            ->where('bookCode', '[A-Za-z0-9_-]+')
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('media');
        Route::get('/{book}', [BookStudioController::class, 'show'])->name('show');
        Route::put('/{book}/status', [BookStudioController::class, 'updateStatus'])->name('update-status');
        Route::post('/{book}/initialize-pages', [BookStudioController::class, 'initializePages'])->name('initialize-pages');
        Route::post('/{book}/import-json', [BookStudioController::class, 'importJson'])->name('import-json');
        Route::post('/{book}/batch-upload', [BookStudioController::class, 'batchUpload'])->name('batch-upload');
        Route::post('/{book}/upscale-all', [BookStudioController::class, 'upscaleAllLowRes'])->name('upscale-all');
        Route::get('/{book}/export-pdf', [BookStudioController::class, 'exportPdf'])->name('export-pdf');
        Route::post('/{book}/pages/insert', [BookStudioController::class, 'insertPage'])->name('pages.insert');
        Route::post('/{book}/pages/{pageNumber}/move', [BookStudioController::class, 'movePage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.move');
        Route::delete('/{book}/pages/{pageNumber}', [BookStudioController::class, 'destroyPage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.destroy');
        Route::put('/{book}/pages/{pageNumber}', [BookStudioController::class, 'updatePage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.update');
        Route::post('/{book}/pages/{pageNumber}/image', [BookStudioController::class, 'uploadPageImage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.upload-image');
        Route::post('/{book}/pages/{pageNumber}/upscale', [BookStudioController::class, 'upscalePage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.upscale');
        Route::delete('/{book}/pages/{pageNumber}/image', [BookStudioController::class, 'deletePageImage'])
            ->where('pageNumber', '[0-9]+')
            ->name('pages.delete-image');
    });
});
