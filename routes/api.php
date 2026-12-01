<?php

use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\FieldController as AdminFieldController;
use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\TarifController as AdminTarifController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\Petugas\BookingController as PetugasBookingController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicFieldController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', fn () => ApiResponse::success(['status' => 'healthy'], 'SPORTIFY API v1 is operational'));

    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    });

    Route::get('/jenis-lapangan', [PublicFieldController::class, 'categories']);
    Route::get('/lapangan', [PublicFieldController::class, 'index']);
    Route::get('/lapangan/{id}', [PublicFieldController::class, 'show'])->whereNumber('id');
    Route::get('/lapangan/{id}/availability', [PublicFieldController::class, 'availability'])->whereNumber('id');
    Route::post('/lapangan/{id}/price', [PublicFieldController::class, 'price'])->whereNumber('id');
    Route::get('/lapangan/{id}/weekly', [PublicFieldController::class, 'weekly'])->whereNumber('id');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'changePassword']);

        Route::prefix('bookings')->group(function () {
            Route::get('/', [BookingController::class, 'index']);
            Route::post('/', [BookingController::class, 'store']);
            Route::get('/{id}', [BookingController::class, 'show'])->whereNumber('id');
            Route::post('/{id}/cancel', [BookingController::class, 'cancel'])->whereNumber('id');
            Route::get('/{id}/pdf', [BookingController::class, 'pdf'])->whereNumber('id');
        });

        Route::prefix('petugas')->middleware('role:petugas')->group(function () {
            Route::get('/penyewa', [PetugasBookingController::class, 'penyewa']);
            Route::post('/penyewa', [PetugasBookingController::class, 'storePenyewa']);
            Route::get('/bookings', [PetugasBookingController::class, 'index']);
            Route::post('/bookings', [PetugasBookingController::class, 'storeManual']);
            Route::get('/bookings/{id}', [PetugasBookingController::class, 'show'])->whereNumber('id');
            Route::get('/bookings/{id}/pdf', [PetugasBookingController::class, 'pdf'])->whereNumber('id');
            Route::post('/bookings/{id}/approve', [PetugasBookingController::class, 'approve'])->whereNumber('id');
            Route::post('/bookings/{id}/confirm', [PetugasBookingController::class, 'confirm'])->whereNumber('id');
            Route::post('/bookings/{id}/cancel', [PetugasBookingController::class, 'cancel'])->whereNumber('id');
            Route::post('/bookings/{id}/complete', [PetugasBookingController::class, 'complete'])->whereNumber('id');
        });

        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::get('/users/{id}', [AdminUserController::class, 'show'])->whereNumber('id');
            Route::put('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id');

            Route::get('/jenis-lapangan', [AdminCategoryController::class, 'index']);
            Route::post('/jenis-lapangan', [AdminCategoryController::class, 'store']);
            Route::get('/jenis-lapangan/{id}', [AdminCategoryController::class, 'show'])->whereNumber('id');
            Route::put('/jenis-lapangan/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id');
            Route::delete('/jenis-lapangan/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id');

            Route::get('/lapangan', [AdminFieldController::class, 'index']);
            Route::post('/lapangan', [AdminFieldController::class, 'store']);
            Route::get('/lapangan/{id}', [AdminFieldController::class, 'show'])->whereNumber('id');
            Route::put('/lapangan/{id}', [AdminFieldController::class, 'update'])->whereNumber('id');
            Route::delete('/lapangan/{id}', [AdminFieldController::class, 'destroy'])->whereNumber('id');
            Route::post('/lapangan/{id}/gambar', [AdminFieldController::class, 'uploadGambar'])->whereNumber('id');
            Route::delete('/lapangan/{id}/gambar', [AdminFieldController::class, 'hapusFoto'])->whereNumber('id');

            Route::get('/lapangan/{id}/tarif', [AdminTarifController::class, 'index'])->whereNumber('id');
            Route::post('/lapangan/{id}/tarif', [AdminTarifController::class, 'store'])->whereNumber('id');
            Route::put('/tarif/{id}', [AdminTarifController::class, 'update'])->whereNumber('id');
            Route::delete('/tarif/{id}', [AdminTarifController::class, 'destroy'])->whereNumber('id');

            Route::get('/bookings', [AdminBookingController::class, 'index']);
            Route::get('/bookings/{id}', [AdminBookingController::class, 'show'])->whereNumber('id');

            Route::get('/laporan/pendapatan', [ReportController::class, 'revenue']);
            Route::get('/laporan/pendapatan/export', [ReportController::class, 'export']);
            Route::get('/audit-log', [AuditLogController::class, 'index']);
        });
    });
});
