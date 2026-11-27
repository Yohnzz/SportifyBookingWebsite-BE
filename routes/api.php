<?php

use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\BlockedScheduleController;
use App\Http\Controllers\Api\V1\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\CompanySettingController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\FieldController as AdminFieldController;
use App\Http\Controllers\Api\V1\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\StaffAssignmentController;
use App\Http\Controllers\Api\V1\Admin\StaffController;
use App\Http\Controllers\Api\V1\Admin\TarifController as AdminTarifController;
use App\Http\Controllers\Api\V1\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\Petugas\BookingController as PetugasBookingController;
use App\Http\Controllers\Api\V1\Petugas\CheckinController as PetugasCheckinController;
use App\Http\Controllers\Api\V1\Petugas\DashboardController as PetugasDashboardController;
use App\Http\Controllers\Api\V1\Petugas\FieldController as PetugasFieldController;
use App\Http\Controllers\Api\V1\Petugas\PaymentController as PetugasPaymentController;
use App\Http\Controllers\Api\V1\Petugas\ScheduleController as PetugasScheduleController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicFieldController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\User\DashboardController as UserDashboardController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Health check
    Route::get('/ping', function () {
        return ApiResponse::success(['status' => 'healthy', 'timestamp' => now()->toIso8601String()], 'SPORTIFY API v1 is operational');
    });

    // Public Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:10,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Webhooks (Signature Protected)
    Route::post('/webhooks/payments/{provider}', [WebhookController::class, 'handlePaymentWebhook']);

    // Public Catalog & Availability
    Route::get('/categories', [PublicFieldController::class, 'categories']);
    Route::get('/fields', [PublicFieldController::class, 'index']);
    Route::get('/fields/{slug}', [PublicFieldController::class, 'show'])->where('slug', '[a-zA-Z0-9\-]+');
    Route::get('/fields/{id}/pricing', [PublicFieldController::class, 'pricing'])->whereNumber('id');
    Route::get('/fields/{id}/facilities', [PublicFieldController::class, 'facilities'])->whereNumber('id');
    Route::get('/fields/{id}/availability', [ScheduleController::class, 'availability'])->whereNumber('id');
    Route::get('/fields/{id}/calendar', [ScheduleController::class, 'calendar'])->whereNumber('id');

    // Authenticated Routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });

        Route::prefix('profile')->group(function () {
            Route::get('/', [ProfileController::class, 'show']);
            Route::put('/', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'changePassword']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::patch('/{id}/read', [NotificationController::class, 'markAsRead']);
        });

        // Penyewa User Dashboard & Bookings & Payments
        Route::prefix('user/dashboard')->group(function () {
            Route::get('/summary', [UserDashboardController::class, 'summary']);
            Route::get('/active-bookings', [UserDashboardController::class, 'activeBookings']);
            Route::get('/recent-bookings', [UserDashboardController::class, 'recentBookings']);
            Route::get('/recommended-fields', [UserDashboardController::class, 'recommendedFields']);
        });

        Route::prefix('bookings')->group(function () {
            Route::get('/', [BookingController::class, 'index']);
            Route::post('/', [BookingController::class, 'store']);
            Route::get('/{id}', [BookingController::class, 'show'])->whereNumber('id');
            Route::post('/{id}/cancel', [BookingController::class, 'cancel'])->whereNumber('id');

            Route::post('/{id}/payments', [PaymentController::class, 'create'])->whereNumber('id');
            Route::get('/{id}/payment', [PaymentController::class, 'bookingPayment'])->whereNumber('id');
        });

        Route::prefix('payments')->group(function () {
            Route::get('/{id}', [PaymentController::class, 'show'])->whereNumber('id');
            Route::post('/{id}/check-status', [PaymentController::class, 'checkStatus'])->whereNumber('id');
        });

        // Penyewa Digital Tickets
        Route::prefix('tickets')->group(function () {
            Route::get('/', [TicketController::class, 'index']);
            Route::get('/{id}', [TicketController::class, 'show'])->whereNumber('id');
            Route::get('/{id}/qr', [TicketController::class, 'qr'])->whereNumber('id');
        });

        // Petugas Routes
        Route::prefix('petugas')->middleware('role:petugas')->group(function () {
            Route::prefix('dashboard')->group(function () {
                Route::get('/summary', [PetugasDashboardController::class, 'summary']);
                Route::get('/today-bookings', [PetugasDashboardController::class, 'todayBookings']);
                Route::get('/schedules', [PetugasDashboardController::class, 'schedules']);
                Route::get('/activities', [PetugasDashboardController::class, 'activities']);
            });

            Route::get('/fields', [PetugasFieldController::class, 'index']);
            Route::get('/fields/{id}', [PetugasFieldController::class, 'show'])->whereNumber('id');
            Route::get('/bookings', [PetugasBookingController::class, 'index']);
            Route::get('/bookings/{id}', [PetugasBookingController::class, 'show'])->whereNumber('id');
            Route::get('/schedules', [PetugasScheduleController::class, 'index']);

            Route::get('/payments', [PetugasPaymentController::class, 'index']);
            Route::get('/payments/{id}', [PetugasPaymentController::class, 'show'])->whereNumber('id');

            Route::post('/check-in/validate', [PetugasCheckinController::class, 'validateTicket']);
            Route::post('/check-in/confirm', [PetugasCheckinController::class, 'confirm']);
            Route::get('/check-in/history', [PetugasCheckinController::class, 'history']);
        });

        // Admin Routes
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            // Dashboard
            Route::prefix('dashboard')->group(function () {
                Route::get('/summary', [AdminDashboardController::class, 'summary']);
                Route::get('/revenue', [AdminDashboardController::class, 'revenue']);
                Route::get('/bookings', [AdminDashboardController::class, 'bookings']);
                Route::get('/recent-activities', [AdminDashboardController::class, 'recentActivities']);
                Route::get('/top-fields', [AdminDashboardController::class, 'topFields']);
            });

            // Reports
            Route::prefix('reports')->group(function () {
                Route::get('/revenue', [ReportController::class, 'revenue']);
                Route::get('/bookings', [ReportController::class, 'bookings']);
                Route::get('/field-usage', [ReportController::class, 'fieldUsage']);
            });

            // Audit Logs
            Route::get('/audit-logs', [AuditLogController::class, 'index']);

            // Company Settings
            Route::prefix('settings')->group(function () {
                Route::get('/company', [CompanySettingController::class, 'show']);
                Route::put('/company', [CompanySettingController::class, 'update']);
            });

            // User & Staff Management
            Route::get('/users', [UserController::class, 'index']);
            Route::post('/staff', [StaffController::class, 'store']);
            Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id');
            Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id');
            Route::patch('/users/{id}/status', [UserController::class, 'updateStatus'])->whereNumber('id');
            Route::patch('/staff/{id}/permissions', [StaffController::class, 'updatePermissions'])->whereNumber('id');

            // Staff Assignments
            Route::get('/staff', [StaffAssignmentController::class, 'index']);
            Route::get('/staff/{id}/fields', [StaffAssignmentController::class, 'staffFields'])->whereNumber('id');
            Route::post('/staff/{id}/assign-fields', [StaffAssignmentController::class, 'assign'])->whereNumber('id');
            Route::delete('/staff/{id}/fields/{fieldId}', [StaffAssignmentController::class, 'unassign'])->whereNumber('id');

            // Categories
            Route::get('/categories', [AdminCategoryController::class, 'index']);
            Route::post('/categories', [AdminCategoryController::class, 'store']);
            Route::get('/categories/{id}', [AdminCategoryController::class, 'show'])->whereNumber('id');
            Route::put('/categories/{id}', [AdminCategoryController::class, 'update']);
            Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy']);
            Route::patch('/categories/{id}/status', [AdminCategoryController::class, 'updateStatus']);

            // Fields
            Route::get('/fields', [AdminFieldController::class, 'index']);
            Route::post('/fields', [AdminFieldController::class, 'store']);
            Route::get('/fields/{id}', [AdminFieldController::class, 'show'])->whereNumber('id');
            Route::put('/fields/{id}', [AdminFieldController::class, 'update']);
            Route::delete('/fields/{id}', [AdminFieldController::class, 'destroy']);
            Route::patch('/fields/{id}/status', [AdminFieldController::class, 'updateStatus']);

            // Field Images
            Route::post('/fields/{id}/images', [AdminFieldController::class, 'uploadImage'])->whereNumber('id');
            Route::delete('/fields/{fieldId}/images/{imageId}', [AdminFieldController::class, 'deleteImage'])->whereNumber('fieldId');
            Route::patch('/fields/{fieldId}/images/{imageId}/primary', [AdminFieldController::class, 'setPrimaryImage'])->whereNumber('fieldId');

            // Pricing (Tarif)
            Route::get('/fields/{id}/pricing', [AdminTarifController::class, 'index'])->whereNumber('id');
            Route::post('/fields/{id}/pricing', [AdminTarifController::class, 'store'])->whereNumber('id');
            Route::put('/pricing/{id}', [AdminTarifController::class, 'update']);
            Route::delete('/pricing/{id}', [AdminTarifController::class, 'destroy']);

            // Bookings & Blocked Schedules
            Route::get('/bookings', [AdminBookingController::class, 'index']);
            Route::get('/bookings/{id}', [AdminBookingController::class, 'show'])->whereNumber('id');
            Route::patch('/bookings/{id}/status', [AdminBookingController::class, 'updateStatus'])->whereNumber('id');

            Route::get('/blocked-schedules', [BlockedScheduleController::class, 'index']);
            Route::post('/blocked-schedules', [BlockedScheduleController::class, 'store']);
            Route::put('/blocked-schedules/{id}', [BlockedScheduleController::class, 'update'])->whereNumber('id');
            Route::delete('/blocked-schedules/{id}', [BlockedScheduleController::class, 'destroy'])->whereNumber('id');

            // Payments & Transactions
            Route::get('/payments', [AdminPaymentController::class, 'index']);
            Route::get('/payments/{id}', [AdminPaymentController::class, 'show'])->whereNumber('id');
            Route::get('/transactions', [AdminPaymentController::class, 'transactions']);
            Route::get('/transactions/summary', [AdminPaymentController::class, 'summary']);

            // Tickets & Check-in Logs
            Route::get('/tickets', [AdminTicketController::class, 'index']);
            Route::get('/tickets/{id}', [AdminTicketController::class, 'show'])->whereNumber('id');
            Route::get('/check-in-logs', [AdminTicketController::class, 'checkinLogs']);
        });
    });
});
