<?php

use App\Http\Controllers\AircraftController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlightLogController;
use App\Http\Controllers\ProfileController;
use App\Models\AuditLog;
use App\Models\JobCard;
use App\Models\Material;
use App\Models\TechnicalDocument;
use App\Models\User;
use App\Models\WorkPackage;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // 1. Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Pilar Quality
    Route::prefix('quality')->name('quality.')->group(function () {
        Route::get('/control', function () {
            $documents = TechnicalDocument::with(['aircraft', 'uploadedBy', 'approvedBy'])
                ->where('category', 'Quality-Control')
                ->latest()
                ->get();
            return view('quality.control', compact('documents'));
        })->name('control');

        Route::get('/std', function () {
            $documents = TechnicalDocument::with(['uploadedBy', 'approvedBy'])
                ->where('category', 'Quality-Std')
                ->latest()
                ->get();
            return view('quality.std', compact('documents'));
        })->name('std');

        Route::get('/audit', function () {
            $auditLogs = AuditLog::with('user')->latest('id')->paginate(20);
            return view('quality.audit', compact('auditLogs'));
        })->name('audit');
    });

    // 3. Pilar Engineering
    Route::prefix('engineering')->name('engineering.')->group(function () {
        Route::get('/aircrafts', [AircraftController::class, 'index'])->name('aircrafts');
        Route::post('/aircrafts', [AircraftController::class, 'store'])->name('aircrafts.store');
        Route::patch('/aircrafts/{aircraft}/status', [AircraftController::class, 'updateStatus'])->name('aircrafts.update_status');

        Route::get('/components', [ComponentController::class, 'index'])->name('components');
        Route::post('/components', [ComponentController::class, 'store'])->name('components.store');

        Route::get('/modifications', function () {
            $documents = TechnicalDocument::with(['aircraft', 'uploadedBy', 'approvedBy'])
                ->where('category', 'Modifikasi')
                ->latest()
                ->get();
            return view('engineering.modifications', compact('documents'));
        })->name('modifications');

        Route::get('/ad-sb', function () {
            $documents = TechnicalDocument::with(['aircraft', 'part', 'uploadedBy', 'approvedBy'])
                ->where('category', 'AD-SB')
                ->latest()
                ->get();
            return view('engineering.ad_sb', compact('documents'));
        })->name('ad_sb');

        Route::get('/materials', function () {
            $materials = Material::orderBy('category')->orderBy('name')->get();
            return view('engineering.materials', compact('materials'));
        })->name('materials');
    });

    // 4. Pilar Planning
    Route::prefix('planning')->name('planning.')->group(function () {
        Route::get('/work-packages', function () {
            $workPackages = WorkPackage::with(['aircraft', 'jobCards.ataChapter', 'createdBy'])
                ->latest('id')
                ->get();
            return view('planning.work_packages', compact('workPackages'));
        })->name('work_packages');
    });

    // 5. Pilar MTC
    Route::prefix('mtc')->name('mtc.')->group(function () {
        Route::get('/routine', function () {
            $jobCards = JobCard::with(['workPackage.aircraft', 'ataChapter', 'completedBy', 'inspectedBy'])
                ->latest('id')
                ->get();
            return view('mtc.routine', compact('jobCards'));
        })->name('routine');

        Route::get('/flight-logs', [FlightLogController::class, 'index'])->name('flight_logs');
        Route::post('/flight-logs', [FlightLogController::class, 'store'])->name('flight_logs.store');
    });

    // 6. System Access: Role & Permission Matrix
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/roles', function () {
            $roles = Role::with('permissions')->get();
            $permissions = Permission::all();
            $users = User::with('roles')->orderBy('name')->get();
            return view('settings.roles', compact('roles', 'permissions', 'users'));
        })->name('roles');
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
