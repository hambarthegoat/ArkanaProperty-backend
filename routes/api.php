<?php

use App\Http\Controllers\Api\Admin\BlokController as AdminBlokController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\LeadsController as AdminLeadsController;
use App\Http\Controllers\Api\Admin\ManagementController as AdminManagementController;
use App\Http\Controllers\Api\Admin\MarketingController as AdminMarketingController;
use App\Http\Controllers\Api\Admin\PerumahanController as AdminPerumahanController;
use App\Http\Controllers\Api\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\Admin\RumahController as AdminRumahController;
use App\Http\Controllers\Api\Admin\TipeRumahController as AdminTipeRumahController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Leads\CalendarController as LeadsCalendarController;
use App\Http\Controllers\Api\Leads\MarketingController as LeadsMarketingController;
use App\Http\Controllers\Api\Leads\ProfileController as LeadsProfileController;
use App\Http\Controllers\Api\Management\CalendarController as ManagementCalendarController;
use App\Http\Controllers\Api\Management\DashboardController as ManagementDashboardController;
use App\Http\Controllers\Api\Marketing\CalendarController as MarketingCalendarController;
use App\Http\Controllers\Api\Marketing\DashboardController as MarketingDashboardController;
use App\Http\Controllers\Api\Marketing\LeadsController as MarketingLeadsController;
use App\Http\Controllers\Api\Marketing\ReportController as MarketingReportController;
use App\Http\Controllers\Api\Public\LeadsController as PublicLeadsController;
use App\Http\Controllers\Api\Public\PerumahanController as PublicPerumahanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth Endpoints
|--------------------------------------------------------------------------
*/
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});

/*
|--------------------------------------------------------------------------
| Tamu / Public Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('public')->group(function () {
    Route::get('/filters', [PublicPerumahanController::class, 'filters']);
    Route::get('/perumahan', [PublicPerumahanController::class, 'index']);
    Route::get('/perumahan/{id}', [PublicPerumahanController::class, 'show']);
    Route::get('/tipe-rumah/{id}', [PublicPerumahanController::class, 'showTipe']);
    Route::post('/leads', [PublicLeadsController::class, 'store'])->middleware('throttle:10,1');
});

/*
|--------------------------------------------------------------------------
| Admin Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);
    Route::get('/perumahan', [AdminPerumahanController::class, 'index']);
    Route::post('/perumahan', [AdminPerumahanController::class, 'store']);
    Route::get('/perumahan/{id}', [AdminPerumahanController::class, 'show']);
    Route::put('/perumahan/{id}', [AdminPerumahanController::class, 'update']);
    Route::delete('/perumahan/{id}', [AdminPerumahanController::class, 'destroy']);
    Route::post('/perumahan/{id}/tipe-rumah', [AdminTipeRumahController::class, 'store']);
    Route::put('/tipe-rumah/{id}', [AdminTipeRumahController::class, 'update']);
    Route::delete('/tipe-rumah/{id}', [AdminTipeRumahController::class, 'destroy']);
    Route::get('/perumahan/{id}/blok', [AdminBlokController::class, 'index']);
    Route::post('/perumahan/{id}/blok', [AdminBlokController::class, 'store']);
    Route::delete('/blok/{id}', [AdminBlokController::class, 'destroy']);
    Route::get('/rumah', [AdminRumahController::class, 'index']);
    Route::post('/tipe-rumah/{idTipe}/rumah', [AdminRumahController::class, 'store']);
    Route::put('/rumah/{id}', [AdminRumahController::class, 'update']);
    Route::get('/leads', [AdminLeadsController::class, 'index']);
    Route::post('/leads', [AdminLeadsController::class, 'store']);
    Route::get('/leads/{id}', [AdminLeadsController::class, 'show']);
    Route::post('/leads/{id}/assign', [AdminLeadsController::class, 'assign']);
    Route::post('/leads/{id}/validate', [AdminLeadsController::class, 'validateLead']);
    Route::get('/leads/{id}/bukti-transfer', [AdminLeadsController::class, 'downloadBuktiTransfer']);
    Route::get('/reports', [AdminReportController::class, 'index']);
    Route::get('/marketing', [AdminMarketingController::class, 'index']);
    Route::post('/marketing', [AdminMarketingController::class, 'store']);
    Route::get('/management', [AdminManagementController::class, 'index']);
    Route::post('/management', [AdminManagementController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| Management Endpoints (read-only monitoring)
|--------------------------------------------------------------------------
| Management sees every data set but only through GET endpoints; nothing
| here creates, changes or deletes data.
*/
Route::prefix('management')->middleware(['auth:sanctum', 'role:management'])->group(function () {
    Route::get('/dashboard', [ManagementDashboardController::class, 'index']);
    Route::get('/leads', [AdminLeadsController::class, 'index']);
    Route::get('/leads/{id}', [AdminLeadsController::class, 'show']);
    Route::get('/leads/{id}/bukti-transfer', [AdminLeadsController::class, 'downloadBuktiTransfer']);
    Route::get('/perumahan', [AdminPerumahanController::class, 'index']);
    Route::get('/rumah', [AdminRumahController::class, 'index']);
    Route::get('/marketing', [AdminMarketingController::class, 'index']);
    Route::get('/reports', [AdminReportController::class, 'index']);
    Route::get('/calendar', [ManagementCalendarController::class, 'index']);
});

/*
|--------------------------------------------------------------------------
| Marketing Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('marketing')->middleware(['auth:sanctum', 'role:marketing'])->group(function () {
    Route::get('/dashboard', [MarketingDashboardController::class, 'index']);
    Route::get('/leads', [MarketingLeadsController::class, 'index']);
    Route::get('/leads/{id}', [MarketingLeadsController::class, 'show']);
    Route::patch('/leads/{id}', [MarketingLeadsController::class, 'update']);
    Route::patch('/leads/{id}/status', [MarketingLeadsController::class, 'updateStatus']);
    Route::put('/leads/{id}/timeline', [MarketingLeadsController::class, 'updateTimeline']);
    Route::post('/leads/{id}/bukti-transfer', [MarketingLeadsController::class, 'uploadBuktiTransfer']);
    Route::get('/calendar', [MarketingCalendarController::class, 'index']);
    Route::post('/calendar', [MarketingCalendarController::class, 'store']);
    Route::get('/reports', [MarketingReportController::class, 'index']);
    Route::post('/reports', [MarketingReportController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| Leads Endpoints
|--------------------------------------------------------------------------
*/
Route::prefix('leads')->middleware(['auth:sanctum', 'role:leads'])->group(function () {
    Route::get('/profile', [LeadsProfileController::class, 'show']);
    Route::get('/calendar', [LeadsCalendarController::class, 'index']);
    Route::get('/marketing-contact', [LeadsMarketingController::class, 'contact']);
});
