<?php

use App\Http\Controllers\Admin\CheckpointController;
use App\Http\Controllers\Admin\GuardController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\IncidentController as AdminIncidentController;
use App\Http\Controllers\Admin\PatrolAssignmentController;
use App\Http\Controllers\Admin\PatrolLogController;
use App\Http\Controllers\Admin\PatrolScheduleController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guard\ChecklistController;
use App\Http\Controllers\Guard\HistoryController;
use App\Http\Controllers\Guard\IncidentController as GuardIncidentController;
use App\Http\Controllers\Guard\PatrolController;
use App\Http\Controllers\Guard\ScheduleController;
use App\Http\Controllers\HomeChatController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('home');
})->name('home');

Route::post('/home/chat', HomeChatController::class)
    ->middleware('throttle:40,1')
    ->name('home.chat');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::post('/checkpoints/map/create', [CheckpointController::class, 'storeFromMap'])
            ->name('checkpoints.map.store');
        Route::post('/checkpoints/geofence', [CheckpointController::class, 'storeGeofenceFromMap'])
            ->name('checkpoints.geofence.store');
        Route::post('/checkpoints/ai-identify-icons', [CheckpointController::class, 'autoAssignIcons'])
            ->name('checkpoints.ai-identify-icons');
        Route::resource('checkpoints', CheckpointController::class);
        Route::post('/guards/{guard}/face-enrollments', [GuardController::class, 'storeFaceEnrollment'])
            ->name('guards.face-enrollments.store');
        Route::delete('/guards/{guard}/face-enrollments/{enrollment}', [GuardController::class, 'destroyFaceEnrollment'])
            ->name('guards.face-enrollments.destroy');
        Route::resource('guards', GuardController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('schedules', PatrolScheduleController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('assignments', PatrolAssignmentController::class)->only(['index', 'store', 'destroy']);
        Route::get('/logs', [PatrolLogController::class, 'index'])->name('logs.index');
        Route::get('/incidents', [AdminIncidentController::class, 'index'])->name('incidents.index');
        Route::get('/incidents/{incident}', [AdminIncidentController::class, 'show'])->name('incidents.show');
        Route::put('/incidents/{incident}', [AdminIncidentController::class, 'update'])->name('incidents.update');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::post('/analytics/insights', [AnalyticsController::class, 'insights'])->name('analytics.insights');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    });

    Route::prefix('guard')->name('guard.')->middleware('role:guard')->group(function () {
        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/scan', [PatrolController::class, 'index'])->name('scan');
        Route::post('/scan/selfie', [PatrolController::class, 'storeSelfie'])->name('scan.selfie');
        Route::post('/scan', [PatrolController::class, 'store'])->name('scan.store');
        Route::get('/checklists/{patrolLog}/edit', [ChecklistController::class, 'edit'])->name('checklists.edit');
        Route::put('/checklists/{patrolLog}', [ChecklistController::class, 'update'])->name('checklists.update');
        Route::get('/incidents', [GuardIncidentController::class, 'index'])->name('incidents.index');
        Route::get('/incidents/create', [GuardIncidentController::class, 'create'])->name('incidents.create');
        Route::post('/incidents', [GuardIncidentController::class, 'store'])->name('incidents.store');
        Route::get('/incidents/{incident}', [GuardIncidentController::class, 'show'])->name('incidents.show');
        Route::get('/history', [HistoryController::class, 'index'])->name('history');
    });
});
