<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\CommissioningSubmissionController as AdminCommissioningSubmissionController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrganizationSectionController;
use App\Http\Controllers\Admin\QcSubmissionController as AdminQcSubmissionController;
use App\Http\Controllers\Admin\RencanaOverhaulController;
use App\Http\Controllers\Admin\RencanaOverhaulExportController;
use App\Http\Controllers\Admin\TemplateFormCommissioningController;
use App\Http\Controllers\Admin\TemplateFormQcController;
use App\Http\Controllers\Admin\UserPanelController;
use App\Http\Controllers\Admin\WomsOrganizationController;
use App\Http\Controllers\Auth\AccessModeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\InterfaceLanguageController;
use App\Http\Controllers\PublicApprovalController;
use App\Http\Controllers\User\Approval\DashboardController as ApprovalDashboardController;
use App\Http\Controllers\User\Approval\DocumentController as ApprovalDocumentController;
use App\Http\Controllers\User\Approval\HistoryController as ApprovalHistoryController;
use App\Http\Controllers\User\Approval\PendingController as ApprovalPendingController;
use App\Http\Controllers\User\Approval\ProfileController as ApprovalProfileController;
use App\Http\Controllers\User\Approval\ReviewController as ApprovalReviewController;
use App\Http\Controllers\User\Commissioning\DashboardController as CommissioningDashboardController;
use App\Http\Controllers\User\Commissioning\DraftController as CommissioningDraftController;
use App\Http\Controllers\User\Commissioning\FormController as CommissioningFormController;
use App\Http\Controllers\User\Commissioning\HistoryController as CommissioningHistoryController;
use App\Http\Controllers\User\Commissioning\ProfileController as CommissioningProfileController;
use App\Http\Controllers\User\Pgo\DashboardController as PgoDashboardController;
use App\Http\Controllers\User\Pgo\DocumentController as PgoDocumentController;
use App\Http\Controllers\User\Pgo\HistoryController as PgoHistoryController;
use App\Http\Controllers\User\Pgo\MonitoringController as PgoMonitoringController;
use App\Http\Controllers\User\Pgo\ProfileController as PgoProfileController;
use App\Http\Controllers\User\Pgo\TaskController as PgoTaskController;
use App\Http\Controllers\User\NotificationController as UserNotificationController;
use App\Http\Controllers\User\Qc\DashboardController as QcDashboardController;
use App\Http\Controllers\User\Qc\DraftController as QcDraftController;
use App\Http\Controllers\User\Qc\FormController as QcFormController;
use App\Http\Controllers\User\Qc\HistoryController as QcHistoryController;
use App\Http\Controllers\User\Qc\ProfileController as QcProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $user = auth()->user();

    if ($user->hasMultipleAccessModes() && ! session()->has('active_access_mode')) {
        return redirect()->route('access.choose');
    }

    return redirect()->route($user->dashboardRouteName());
});

Route::get('/buku-panduan', function () {
    $path = storage_path('app/private/docs/buku-panduan.pdf');

    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'inline; filename="buku-panduan.pdf"',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->middleware('throttle:30,1')->name('guide.book');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
    // REGISTRATION_DISABLED: akun baru untuk sementara hanya dibuat dari Admin > Userpanel.
    // Aktifkan lagi public register dengan membuka komentar dua route di bawah ini.
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/preferences/language', InterfaceLanguageController::class)->name('preferences.language');
    Route::get('/choose-access', [AccessModeController::class, 'show'])->name('access.choose');
    Route::post('/choose-access', [AccessModeController::class, 'choose'])->name('access.choose.store');
    Route::post('/switch-access', [AccessModeController::class, 'switchMode'])->name('access.switch');
});

Route::get('/profile-photo/{user}', function (User $user) {
    abort_unless($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path), 404);

    return response()->file(Storage::disk('public')->path($user->profile_photo_path), [
        'Cache-Control' => 'private, no-cache, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->middleware('auth')->name('profile.photo');

Route::get('/approval/{token}', [PublicApprovalController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('public.approval.show');
Route::get('/approval/{token}/pdf', [PublicApprovalController::class, 'pdf'])
    ->middleware('throttle:20,1')
    ->name('public.approval.pdf');
Route::get('/approval/signed-pdf/{step}', [PublicApprovalController::class, 'signedPdf'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('public.approval.signed-pdf');
Route::post('/approval/{token}/approve', [PublicApprovalController::class, 'approve'])
    ->middleware('throttle:10,1')
    ->name('public.approval.approve');
Route::post('/approval/{token}/reject', [PublicApprovalController::class, 'reject'])
    ->middleware('throttle:10,1')
    ->name('public.approval.reject');

Route::middleware(['auth', 'usertype:admin', 'adminmenu'])->prefix('admin')->name('admin.')->group(function () {
    $missingAdminQcSubmission = function () {
        $message = 'Submission QC tidak ditemukan atau nomor dokumen sudah berubah. Silakan buka ulang dari daftar QC.';

        return request()->expectsJson()
            ? response()->json(['message' => $message], 404)
            : redirect()->route('admin.qc')->with('warning', $message);
    };

    $missingAdminCommissioningSubmission = function () {
        $message = 'Submission Commissioning tidak ditemukan atau nomor dokumen sudah berubah. Silakan buka ulang dari daftar Commissioning.';

        return request()->expectsJson()
            ? response()->json(['message' => $message], 404)
            : redirect()->route('admin.commissioning')->with('warning', $message);
    };

    Route::get('/dashboard', [AdminDashboardController::class, 'dashboard'])->name('dashboard');
    Route::post('/notifications/read-all', [AdminNotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/qc/{submission}/open', [AdminNotificationController::class, 'openQc'])->name('notifications.qc.open');
    Route::get('/notifications/commissioning/{submission}/open', [AdminNotificationController::class, 'openCommissioning'])->name('notifications.commissioning.open');
    Route::get('/overview', [AdminDashboardController::class, 'overview'])->name('overview');
    Route::redirect('/procurement', '/admin/procurement/barang')->name('procurement');
    Route::get('/procurement/barang', [AdminDashboardController::class, 'procurementBarang'])->name('procurement.barang');
    Route::get('/procurement/jasa', [AdminDashboardController::class, 'procurementJasa'])->name('procurement.jasa');
    Route::get('/procurement/capex', [AdminDashboardController::class, 'procurementCapex'])->name('procurement.capex');
    Route::get('/procurement/action-log', [AdminDashboardController::class, 'procurementActionLog'])->name('procurement.action-log');
    Route::get('/procurement/minutes-of-meeting', [AdminDashboardController::class, 'procurementMinutesOfMeeting'])->name('procurement.minutes-of-meeting');
    Route::get('/kalender-overhaul', [AdminDashboardController::class, 'kalenderOverhaul'])->name('kalender-overhaul');
    Route::prefix('kalender-overhaul')->name('kalender-overhaul.')->group(function () {
        Route::get('/data', [RencanaOverhaulController::class, 'data'])
            ->middleware('throttle:120,1')
            ->name('data');
        Route::post('/export/excel', [RencanaOverhaulExportController::class, 'excel'])
            ->middleware('throttle:30,1')
            ->name('export.excel');
        Route::get('/notes/export', [RencanaOverhaulController::class, 'exportNotes'])
            ->middleware('throttle:30,1')
            ->name('notes.export');

        Route::middleware('throttle:60,1')->group(function () {
            Route::post('/schedules', [RencanaOverhaulController::class, 'saveSchedules'])->name('schedules.save');
            Route::post('/notes', [RencanaOverhaulController::class, 'storeNote'])->name('notes.store');
            Route::put('/notes/{note}', [RencanaOverhaulController::class, 'updateNote'])->whereNumber('note')->name('notes.update');
            Route::delete('/notes/{note}', [RencanaOverhaulController::class, 'destroyNote'])->whereNumber('note')->name('notes.destroy');
            Route::post('/programs', [RencanaOverhaulController::class, 'storeProgram'])->name('programs.store');
            Route::put('/programs/{program}', [RencanaOverhaulController::class, 'updateProgram'])->whereNumber('program')->name('programs.update');
            Route::patch('/programs/{program}/confirm', [RencanaOverhaulController::class, 'confirmProgram'])->whereNumber('program')->name('programs.confirm');
            Route::delete('/programs/{program}', [RencanaOverhaulController::class, 'destroyProgram'])->whereNumber('program')->name('programs.destroy');
        });
    });
    Route::get('/schedule', [AdminDashboardController::class, 'schedule'])->name('schedule');
    Route::post('/schedule/barang/form-language', InterfaceLanguageController::class)->name('schedule.barang.form-language');
    Route::get('/commissioning', [AdminDashboardController::class, 'commissioning'])->name('commissioning');
    Route::get('/commissioning/submissions/{submission}/pdf', [CommissioningFormController::class, 'pdf'])->name('commissioning.submissions.pdf')->missing($missingAdminCommissioningSubmission);
    Route::post('/commissioning/submissions/{submission}/approval-link', [CommissioningFormController::class, 'approvalLink'])->name('commissioning.submissions.approval-link')->missing($missingAdminCommissioningSubmission);
    Route::patch('/commissioning/submissions/{submission}/restore-draft', [AdminCommissioningSubmissionController::class, 'restoreDraft'])->name('commissioning.submissions.restore-draft')->missing($missingAdminCommissioningSubmission);
    Route::delete('/commissioning/submissions/{submission}/delete', [AdminCommissioningSubmissionController::class, 'destroy'])->name('commissioning.submissions.destroy')->missing($missingAdminCommissioningSubmission);
    Route::get('/qc', [AdminDashboardController::class, 'qc'])->name('qc');
    Route::prefix('qc/submissions')->name('qc.submissions.')->group(function () use ($missingAdminQcSubmission) {
        Route::get('/', [AdminQcSubmissionController::class, 'index'])->name('index');
        Route::get('/{submission}/pdf', [AdminQcSubmissionController::class, 'pdf'])->name('pdf')->missing($missingAdminQcSubmission);
        Route::post('/{submission}/approval-link', [QcFormController::class, 'approvalLink'])->name('approval-link')->missing($missingAdminQcSubmission);
        Route::patch('/{submission}/restore-draft', [AdminQcSubmissionController::class, 'restoreDraft'])->name('restore-draft')->missing($missingAdminQcSubmission);
        Route::delete('/{submission}/delete', [AdminQcSubmissionController::class, 'destroy'])->name('destroy')->missing($missingAdminQcSubmission);
    });
    Route::prefix('template-form-qc')->name('template-form-qc.')->group(function () {
        Route::get('/', [TemplateFormQcController::class, 'index'])->name('index');
        Route::get('/create', [TemplateFormQcController::class, 'create'])->name('create');
        Route::post('/', [TemplateFormQcController::class, 'store'])->name('store');
        Route::patch('/{template}/publish', [TemplateFormQcController::class, 'publish'])->name('publish');
        Route::get('/{template}', [TemplateFormQcController::class, 'show'])->name('show');
        Route::get('/{template}/edit', [TemplateFormQcController::class, 'edit'])->name('edit');
        Route::put('/{template}', [TemplateFormQcController::class, 'update'])->name('update');
        Route::delete('/{template}', [TemplateFormQcController::class, 'destroy'])->name('destroy');
        Route::get('/{template}/preview', [TemplateFormQcController::class, 'preview'])->name('preview');
        Route::post('/{template}/duplicate', [TemplateFormQcController::class, 'duplicate'])->name('duplicate');
        Route::patch('/{template}/toggle-status', [TemplateFormQcController::class, 'toggleStatus'])->name('toggle-status');
    });
    Route::prefix('template-form-commissioning')->name('template-form-commissioning.')->group(function () {
        Route::get('/', [TemplateFormCommissioningController::class, 'index'])->name('index');
        Route::get('/create', [TemplateFormCommissioningController::class, 'create'])->name('create');
        Route::post('/', [TemplateFormCommissioningController::class, 'store'])->name('store');
        Route::get('/{template}/preview', [TemplateFormCommissioningController::class, 'preview'])->name('preview');
        Route::get('/{template}/edit', [TemplateFormCommissioningController::class, 'edit'])->name('edit');
        Route::put('/{template}', [TemplateFormCommissioningController::class, 'update'])->name('update');
        Route::post('/{template}/duplicate', [TemplateFormCommissioningController::class, 'duplicate'])->name('duplicate');
        Route::patch('/{template}/toggle-status', [TemplateFormCommissioningController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/{template}/publish', [TemplateFormCommissioningController::class, 'publish'])->name('publish');
        Route::get('/{template}', [TemplateFormCommissioningController::class, 'show'])->name('show');
        Route::delete('/{template}', [TemplateFormCommissioningController::class, 'destroy'])->name('destroy');
    });
    Route::get('/equipment', [AdminDashboardController::class, 'equipment'])->name('equipment');
    Route::get('/mom', [AdminDashboardController::class, 'mom'])->name('mom');
    Route::redirect('/dokument', '/admin/dokumen');
    Route::get('/dokumen', [AdminDashboardController::class, 'dokumen'])->name('dokumen');
    Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data');
    Route::post('/master-data', [MasterDataController::class, 'store'])->name('master-data.store');
    Route::patch('/master-data/bulk-status', [MasterDataController::class, 'bulkStatus'])->name('master-data.bulk-status');
    Route::patch('/master-data/bulk-filtered-status', [MasterDataController::class, 'bulkFilteredStatus'])->name('master-data.bulk-filtered-status');
    Route::patch('/master-data/{masterDataRecord}/inspection-status', [MasterDataController::class, 'updateInspectionStatus'])->name('master-data.inspection-status');
    Route::put('/master-data/{masterDataRecord}', [MasterDataController::class, 'update'])->name('master-data.update');
    Route::delete('/master-data/{masterDataRecord}', [MasterDataController::class, 'destroy'])->name('master-data.destroy');
    Route::resource('organization-sections', OrganizationSectionController::class)->except(['show', 'create', 'edit']);
    Route::get('/woms-organization', [WomsOrganizationController::class, 'index'])->name('woms-organization.index');
    Route::get('/woms-organization/chart', [WomsOrganizationController::class, 'chart'])->name('woms-organization.chart');
    Route::post('/woms-organization/sync', [WomsOrganizationController::class, 'sync'])->name('woms-organization.sync');
    Route::get('/user-panel', [UserPanelController::class, 'index'])->name('user-panel');
    Route::post('/user-panel', [UserPanelController::class, 'store'])->name('user-panel.store');
    Route::patch('/user-panel/registration-access', [UserPanelController::class, 'toggleRegistration'])->name('user-panel.registration-access');
    Route::get('/user-panel/role-permission', [UserPanelController::class, 'rolePermission'])->name('user-panel.role-permission');
    Route::patch('/user-panel/role-permission', [UserPanelController::class, 'updateRolePermission'])->name('user-panel.role-permission.update');
    Route::put('/user-panel/{user}', [UserPanelController::class, 'update'])->name('user-panel.update');
    Route::delete('/user-panel/{user}', [UserPanelController::class, 'destroy'])->name('user-panel.destroy');
});

Route::prefix('user')->name('user.')->middleware(['auth', 'usertype:user'])->group(function () {
    Route::prefix('qc')->name('qc.')->middleware('role:qc')->group(function () {
        $missingQcSubmission = function () {
            $message = 'Form QC tidak ditemukan atau nomor dokumen sudah berubah. Silakan buka kembali dari riwayat atau draft.';

            return request()->expectsJson()
                ? response()->json(['message' => $message], 404)
                : redirect()->route('user.qc.history.index')->with('warning', $message);
        };

        Route::get('/', fn () => redirect()->route('user.qc.dashboard'));
        Route::get('/dashboard', [QcDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/forms/create', [QcFormController::class, 'create'])->name('forms.create');
        Route::post('/forms', [QcFormController::class, 'store'])->name('forms.store');
        Route::get('/drafts', [QcDraftController::class, 'index'])->name('drafts.index');
        Route::get('/history', [QcHistoryController::class, 'index'])->name('history.index');
        Route::redirect('/documents', '/user/qc/history')->name('documents.index');
        Route::post('/notifications/read-all', [UserNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/notifications/submissions/{submission}/open', [UserNotificationController::class, 'openSubmission'])->name('notifications.submissions.open');
        Route::get('/notifications/{masterDataRecord}/open', [UserNotificationController::class, 'open'])->name('notifications.open');
        Route::get('/submissions/{sequence}/QC/{period}/edit', fn (string $sequence, string $period) => redirect()->route('user.qc.submissions.edit', "{$sequence}-QC-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{sequence}/QC/{period}/pdf', fn (string $sequence, string $period) => redirect()->route('user.qc.submissions.pdf', "{$sequence}-QC-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{sequence}/QC/{period}', fn (string $sequence, string $period) => redirect()->route('user.qc.submissions.show', "{$sequence}-QC-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{submission}/edit', [QcFormController::class, 'edit'])->name('submissions.edit')->missing($missingQcSubmission);
        Route::patch('/submissions/{submission}', [QcFormController::class, 'update'])->name('submissions.update')->missing($missingQcSubmission);
        Route::get('/submissions/{submission}', [QcFormController::class, 'show'])->name('submissions.show')->missing($missingQcSubmission);
        Route::post('/submissions/{submission}/approval-link', [QcFormController::class, 'approvalLink'])->name('submissions.approval-link')->missing($missingQcSubmission);
        Route::get('/submissions/{submission}/pdf', [QcFormController::class, 'pdf'])->name('submissions.pdf')->missing($missingQcSubmission);
        Route::get('/attachments/{attachment}', [QcFormController::class, 'attachment'])->name('attachments.show');
        Route::delete('/submissions/{submission}', [QcFormController::class, 'destroy'])->name('submissions.destroy')->missing($missingQcSubmission);
        Route::get('/profile', [QcProfileController::class, 'show'])->name('profile');
        Route::patch('/profile', [QcProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [QcProfileController::class, 'updatePassword'])->name('profile.password.update');
    });

    Route::prefix('commissioning')->name('commissioning.')->middleware('role:commissioning')->group(function () {
        $missingCommissioningSubmission = function () {
            $message = 'Form Commissioning tidak ditemukan atau nomor dokumen sudah berubah. Silakan buka kembali dari riwayat atau draft.';

            return request()->expectsJson()
                ? response()->json(['message' => $message], 404)
                : redirect()->route('user.commissioning.history.index')->with('warning', $message);
        };

        Route::get('/', fn () => redirect()->route('user.commissioning.dashboard'));
        Route::get('/dashboard', [CommissioningDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/forms/create', [CommissioningFormController::class, 'create'])->name('forms.create');
        Route::post('/forms', [CommissioningFormController::class, 'store'])->name('forms.store');
        Route::get('/drafts', [CommissioningDraftController::class, 'index'])->name('drafts.index');
        Route::get('/history', [CommissioningHistoryController::class, 'index'])->name('history.index');
        Route::redirect('/documents', '/user/commissioning/history')->name('documents.index');
        Route::post('/notifications/read-all', [UserNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/notifications/submissions/{submission}/open', [UserNotificationController::class, 'openSubmission'])->name('notifications.submissions.open');
        Route::get('/notifications/{masterDataRecord}/open', [UserNotificationController::class, 'open'])->name('notifications.open');
        Route::get('/submissions/{sequence}/COM/{period}/edit', fn (string $sequence, string $period) => redirect()->route('user.commissioning.submissions.edit', "{$sequence}-COM-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{sequence}/COM/{period}/pdf', fn (string $sequence, string $period) => redirect()->route('user.commissioning.submissions.pdf', "{$sequence}-COM-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{sequence}/COM/{period}', fn (string $sequence, string $period) => redirect()->route('user.commissioning.submissions.show', "{$sequence}-COM-{$period}"))
            ->where(['sequence' => '[0-9]+', 'period' => '[0-9]{2}-[0-9]{4}']);
        Route::get('/submissions/{submission}/edit', [CommissioningFormController::class, 'edit'])->name('submissions.edit')->missing($missingCommissioningSubmission);
        Route::patch('/submissions/{submission}', [CommissioningFormController::class, 'update'])->name('submissions.update')->missing($missingCommissioningSubmission);
        Route::get('/submissions/{submission}', [CommissioningFormController::class, 'show'])->name('submissions.show')->missing($missingCommissioningSubmission);
        Route::post('/submissions/{submission}/approval-link', [CommissioningFormController::class, 'approvalLink'])->name('submissions.approval-link')->missing($missingCommissioningSubmission);
        Route::get('/submissions/{submission}/pdf', [CommissioningFormController::class, 'pdf'])->name('submissions.pdf')->missing($missingCommissioningSubmission);
        Route::get('/attachments/{attachment}', [CommissioningFormController::class, 'attachment'])->name('attachments.show');
        Route::delete('/submissions/{submission}', [CommissioningFormController::class, 'destroy'])->name('submissions.destroy')->missing($missingCommissioningSubmission);
        Route::get('/profile', [CommissioningProfileController::class, 'show'])->name('profile');
        Route::patch('/profile', [CommissioningProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [CommissioningProfileController::class, 'updatePassword'])->name('profile.password.update');
    });

    Route::prefix('pgo')->name('pgo.')->middleware('role:pgo')->group(function () {
        Route::get('/', fn () => redirect()->route('user.pgo.dashboard'));
        Route::get('/dashboard', [PgoDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/tasks', [PgoTaskController::class, 'index'])->name('tasks.index');
        Route::get('/monitoring', [PgoMonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('/documents', [PgoDocumentController::class, 'index'])->name('documents.index');
        Route::get('/history', [PgoHistoryController::class, 'index'])->name('history.index');
        Route::get('/profile', [PgoProfileController::class, 'show'])->name('profile');
        Route::patch('/profile', [PgoProfileController::class, 'update'])->name('profile.update');
    });

    Route::prefix('approval')->name('approval.')->middleware('role:approval')->group(function () {
        Route::get('/', fn () => redirect()->route('user.approval.dashboard'));
        Route::get('/dashboard', [ApprovalDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/pending', [ApprovalPendingController::class, 'index'])->name('pending.index');
        Route::get('/review', [ApprovalReviewController::class, 'index'])->name('review.index');
        Route::get('/history', [ApprovalHistoryController::class, 'index'])->name('history.index');
        Route::get('/documents', [ApprovalDocumentController::class, 'index'])->name('documents.index');
        Route::get('/profile', [ApprovalProfileController::class, 'show'])->name('profile');
        Route::patch('/profile', [ApprovalProfileController::class, 'update'])->name('profile.update');
    });

    Route::redirect('/dashboard', '/user/qc/dashboard');
    Route::redirect('/overview', '/user/qc/dashboard');
    Route::redirect('/procurement', '/user/qc/dashboard');
    Route::redirect('/kalender-overhaul', '/user/qc/dashboard');
    Route::redirect('/schedule', '/user/qc/dashboard');
    Route::redirect('/equipment', '/user/qc/history');
    Route::redirect('/mom', '/user/qc/history');
    Route::redirect('/dokument', '/user/qc/history');
    Route::redirect('/dokumen', '/user/qc/history');
});

Route::prefix('inspector')->group(function () {
    Route::redirect('/dashboard', '/user/qc/dashboard');
    Route::redirect('/forms/create', '/user/qc/forms/create');
    Route::redirect('/drafts', '/user/qc/drafts');
    Route::redirect('/history', '/user/qc/history');
    Route::redirect('/documents', '/user/qc/history');
    Route::redirect('/profile', '/user/qc/profile');
    Route::redirect('/commissioning', '/user/qc/forms/create');
    Route::redirect('/qc', '/user/qc/forms/create');
    Route::redirect('/dokumen', '/user/qc/history');
    Route::redirect('/dokument', '/user/qc/history');
    Route::get('/{any}', fn () => redirect('/user/qc/dashboard'))->where('any', '.*');
});
