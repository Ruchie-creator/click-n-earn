<?php

use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\DemoDataController;
use App\Http\Controllers\Api\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Api\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Api\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Api\Admin\PayoutVerificationController as AdminPayoutVerificationController;
use App\Http\Controllers\Api\Admin\ReferralController as AdminReferralController;
use App\Http\Controllers\Api\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\Admin\SubmissionController as AdminSubmissionController;
use App\Http\Controllers\Api\Admin\TaskCategoryController as AdminTaskCategoryController;
use App\Http\Controllers\Api\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Api\Admin\TransactionController as AdminTransactionController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientErrorController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EarningsController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PayoutController;
use App\Http\Controllers\Api\PayoutMethodController;
use App\Http\Controllers\Api\ProofSubmissionController;
use App\Http\Controllers\Api\PublicTaskController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\TaskImageController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
});

Route::post('webhooks/airwallex', [WebhookController::class, 'airwallex'])->middleware('throttle:api');
Route::post('webhooks/airwallex/{environment}', [WebhookController::class, 'airwallex'])->whereIn('environment', ['sandbox', 'live'])->middleware('throttle:api');
Route::get('email/verify/{id}/{hash}', [AuthController::class, 'confirmEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('profile-photos/{user}', [AuthController::class, 'showProfilePhoto'])
    ->middleware('throttle:api')
    ->name('profile-photos.show');
Route::get('public/tasks', [PublicTaskController::class, 'index'])->middleware('throttle:api');
Route::get('public/tasks/{task}', [PublicTaskController::class, 'show'])->middleware('throttle:api');
Route::get('public/faqs', [FaqController::class, 'index'])->middleware('throttle:api');
Route::get('task-images/uploads/{filename}', [TaskImageController::class, 'show'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('api-task-images.show');

Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function (): void {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('email/verify', [AuthController::class, 'verifyEmail'])->middleware('throttle:6,1');
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('dashboard', DashboardController::class);
    Route::get('tasks', [TaskController::class, 'index']);
    Route::get('tasks/{task}', [TaskController::class, 'show']);
    Route::post('tasks/{task}/reserve', [ReservationController::class, 'reserve']);
    Route::get('reservations', [ReservationController::class, 'index']);
    Route::get('my-tasks', [ReservationController::class, 'index']);
    Route::get('reservations/{reservation}', [ReservationController::class, 'show']);
    Route::get('my-tasks/{reservation}', [ReservationController::class, 'show']);
    Route::get('earnings', [EarningsController::class, 'index']);
    Route::get('referrals', [ReferralController::class, 'index']);
    Route::get('payout-methods', [PayoutMethodController::class, 'index']);
    Route::get('payout-methods/countries', [PayoutMethodController::class, 'countries']);
    Route::get('payout-methods/schema', [PayoutMethodController::class, 'schema']);
    Route::get('payouts', [PayoutController::class, 'index']);
    Route::get('payouts/{payout}', [PayoutController::class, 'show']);
    Route::get('notifications', [NotificationController::class, 'index']);

    Route::middleware('verified_email')->group(function (): void {
        Route::post('client-errors', [ClientErrorController::class, 'store']);
        Route::patch('profile', [AuthController::class, 'updateProfile']);
        Route::put('me', [AuthController::class, 'updateProfile']);
        Route::post('profile/photo', [AuthController::class, 'updateProfilePhoto']);
        Route::post('password', [AuthController::class, 'updatePassword']);
        Route::post('reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);
        Route::post('reservations/{reservation}/proof', [ProofSubmissionController::class, 'store']);
        Route::post('my-tasks/{reservation}/proof', [ProofSubmissionController::class, 'store']);
        Route::get('proof/{proof}/download', [ProofSubmissionController::class, 'download']);
        Route::post('payout-methods', [PayoutMethodController::class, 'store']);
        Route::put('payout-methods/{payoutMethod}', [PayoutMethodController::class, 'update']);
        Route::delete('payout-methods/{payoutMethod}', [PayoutMethodController::class, 'destroy']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);

        Route::prefix('admin')->middleware('role:admin,super_admin')->group(function (): void {
            Route::get('dashboard', AdminDashboardController::class);
            Route::get('tasks', [AdminTaskController::class, 'index']);
            Route::post('tasks', [AdminTaskController::class, 'store']);
            Route::get('tasks/{task}', [AdminTaskController::class, 'show']);
            Route::patch('tasks/{task}', [AdminTaskController::class, 'update']);
            Route::post('tasks/{task}/image', [AdminTaskController::class, 'uploadImage']);
            Route::delete('tasks/{task}', [AdminTaskController::class, 'destroy']);
            Route::post('tasks/{task}/force-delete', [AdminTaskController::class, 'forceDestroy']);
            Route::post('tasks/{task}/status', [AdminTaskController::class, 'changeStatus']);
            Route::post('tasks/{task}/publish', [AdminTaskController::class, 'publish']);
            Route::post('tasks/{task}/pause', [AdminTaskController::class, 'pause']);
            Route::get('task-categories', [AdminTaskCategoryController::class, 'index']);
            Route::post('task-categories', [AdminTaskCategoryController::class, 'store']);
            Route::patch('task-categories/{category}', [AdminTaskCategoryController::class, 'update']);
            Route::delete('task-categories/{category}', [AdminTaskCategoryController::class, 'destroy']);
            Route::get('submissions', [AdminSubmissionController::class, 'index']);
            Route::get('submissions/{submission}', [AdminSubmissionController::class, 'show']);
            Route::post('submissions/{submission}/review', [AdminSubmissionController::class, 'review']);
            Route::post('submissions/{submission}/approve', [AdminSubmissionController::class, 'approve']);
            Route::post('submissions/{submission}/request-changes', [AdminSubmissionController::class, 'requestChanges']);
            Route::post('submissions/{submission}/reject', [AdminSubmissionController::class, 'reject']);
            Route::get('submissions/{submission}/download', [AdminSubmissionController::class, 'download']);
            Route::get('payouts', [AdminPayoutController::class, 'index']);
            Route::post('payouts/{payout}/process', [AdminPayoutController::class, 'process']);
            Route::post('payouts/{payout}/retry', [AdminPayoutController::class, 'retry']);
            Route::post('payouts/{payout}/sync', [AdminPayoutController::class, 'sync']);
            Route::post('payouts/{payout}/mark-paid', [AdminPayoutController::class, 'markPaidManually']);
            Route::get('payout-verifications', [AdminPayoutVerificationController::class, 'index']);
            Route::get('payout-verifications/{payoutMethod}', [AdminPayoutVerificationController::class, 'show']);
            Route::post('payout-verifications/{payoutMethod}/approve', [AdminPayoutVerificationController::class, 'approve']);
            Route::post('payout-verifications/{payoutMethod}/reject', [AdminPayoutVerificationController::class, 'reject']);
            Route::post('payout-verifications/{payoutMethod}/request-changes', [AdminPayoutVerificationController::class, 'requestChanges']);
            Route::post('payout-verifications/{payoutMethod}/resolve-duplicate', [AdminPayoutVerificationController::class, 'resolveDuplicate']);
            Route::get('users', [AdminUserController::class, 'index']);
            Route::get('users/export', [AdminUserController::class, 'export']);
            Route::get('users/{user}', [AdminUserController::class, 'show']);
            Route::patch('users/{user}', [AdminUserController::class, 'update']);
            Route::post('users/{user}/force-delete', [AdminUserController::class, 'forceDestroy']);
            Route::post('users/{user}/suspend', [AdminUserController::class, 'suspend']);
            Route::post('users/{user}/activate', [AdminUserController::class, 'activate']);
            Route::get('referrals', [AdminReferralController::class, 'index']);
            Route::get('referrals/{referral}', [AdminReferralController::class, 'show']);
            Route::post('referrals/{referral}/approve', [AdminReferralController::class, 'approve']);
            Route::post('referrals/{referral}/hold', [AdminReferralController::class, 'hold']);
            Route::post('referrals/{referral}/resolve-review', [AdminReferralController::class, 'resolveReview']);
            Route::get('faqs', [AdminFaqController::class, 'index']);
            Route::post('faqs', [AdminFaqController::class, 'store']);
            Route::put('faqs/{faq}', [AdminFaqController::class, 'update']);
            Route::delete('faqs/{faq}', [AdminFaqController::class, 'destroy']);
            Route::get('transactions', [AdminTransactionController::class, 'index']);
            Route::get('transactions/{entry}/invoice', [AdminTransactionController::class, 'invoice']);
            Route::get('audit-logs', [AdminTransactionController::class, 'audit']);
            Route::get('notifications', [AdminNotificationController::class, 'index']);
            Route::get('settings', [AdminSettingController::class, 'index']);
            Route::patch('settings/{key}', [AdminSettingController::class, 'update']);
            Route::get('email/status', [AdminSettingController::class, 'emailStatus']);
            Route::post('email/preview', [AdminSettingController::class, 'preview']);
            Route::post('email/test', [AdminSettingController::class, 'sendTestEmail']);
            Route::get('airwallex/status', [AdminSettingController::class, 'airwallexStatus']);
            Route::post('airwallex/test-connection', [AdminSettingController::class, 'testAirwallexConnection']);
            Route::post('airwallex/environment', [AdminSettingController::class, 'activateAirwallexEnvironment']);
            Route::get('demo-data/audit', [DemoDataController::class, 'audit']);
            Route::get('demo-data', [DemoDataController::class, 'status']);
            Route::post('demo-data/seed', [DemoDataController::class, 'seed']);
            Route::post('demo-data/refresh', [DemoDataController::class, 'refresh']);
            Route::post('demo-data/clear', [DemoDataController::class, 'clear']);
        });
    });
});
