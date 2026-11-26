<?php

use App\Http\Controllers\AircraftAdController;
use App\Http\Controllers\AircraftController;
use App\Http\Controllers\AircraftDocumentController;
use App\Http\Controllers\AircraftSbController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\ComponentStatusListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DmiController;
use App\Http\Controllers\FlightLogController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PlanningWorkspaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleSettingController;
use App\Http\Controllers\RoutineMtcController;
use App\Http\Controllers\TechnicalDocumentController;
use App\Http\Controllers\WorkPackageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // 1. Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Pilar Quality
    Route::prefix('quality')->name('quality.')->group(function () {
        Route::get('/control', function (\Illuminate\Http\Request $request, TechnicalDocumentController $controller) {
            return $controller->showCategory($request, 'control');
        })->name('control');

        Route::get('/std', function (\Illuminate\Http\Request $request, TechnicalDocumentController $controller) {
            return $controller->showCategory($request, 'std');
        })->name('std');

        Route::get('/audit', [AuditTrailController::class, 'index'])->name('audit');
    });

    // 3. Pilar Engineering
    Route::prefix('engineering')->name('engineering.')->group(function () {
        Route::get('/aircrafts', [AircraftController::class, 'index'])->name('aircrafts');
        Route::post('/aircrafts', [AircraftController::class, 'store'])->name('aircrafts.store');
        Route::get('/aircrafts/{aircraft}', [AircraftController::class, 'show'])->name('aircrafts.show');
        Route::put('/aircrafts/{aircraft}', [AircraftController::class, 'update'])->name('aircrafts.update');
        Route::delete('/aircrafts/{aircraft}', [AircraftController::class, 'destroy'])->name('aircrafts.destroy');
        Route::get('/aircrafts/{aircraft}/documents', [AircraftDocumentController::class, 'index'])->name('aircrafts.documents');
        Route::post('/aircrafts/{aircraft}/documents/{folder}/upload', [AircraftDocumentController::class, 'upload'])->name('aircrafts.documents.upload');
        Route::put('/aircrafts/{aircraft}/documents/{folder}/files/{document}', [AircraftDocumentController::class, 'updateDocument'])->name('aircrafts.documents.update');
        Route::delete('/aircrafts/{aircraft}/documents/{folder}/files/{document}', [AircraftDocumentController::class, 'destroyDocument'])->name('aircrafts.documents.destroy');

        // Workspace Planning per Unit Pesawat (Scope 1-2-1-3 & 6 Modul)
        Route::get('/aircrafts/{aircraft}/planning', [PlanningWorkspaceController::class, 'index'])->name('aircrafts.planning');
        Route::post('/aircrafts/{aircraft}/planning/{tab}', [PlanningWorkspaceController::class, 'storeItem'])->name('aircrafts.planning.store');
        Route::put('/aircrafts/{aircraft}/planning/{tab}/{id}', [PlanningWorkspaceController::class, 'updateItem'])->name('aircrafts.planning.update');
        Route::delete('/aircrafts/{aircraft}/planning/{tab}/{id}', [PlanningWorkspaceController::class, 'destroyItem'])->name('aircrafts.planning.destroy');
        Route::post('/aircrafts/{aircraft}/planning/part-time/{partTime}/overhaul', [PlanningWorkspaceController::class, 'recordOverhaul'])->name('aircrafts.planning.overhaul');
        Route::get('/aircrafts/{aircraft}/planning/{tab}/export-pdf', [PlanningWorkspaceController::class, 'exportPdf'])->name('aircrafts.planning.export_pdf');
        Route::get('/aircrafts/{aircraft}/planning/{tab}/{id}/evidence/stream', [PlanningWorkspaceController::class, 'streamEvidence'])->name('aircrafts.planning.evidence.stream');
        Route::get('/aircrafts/{aircraft}/planning/{tab}/{id}/evidence/download', [PlanningWorkspaceController::class, 'downloadEvidence'])->name('aircrafts.planning.evidence.download');
        Route::patch('/aircrafts/{aircraft}/status', [AircraftController::class, 'updateStatus'])->name('aircrafts.update_status');
        Route::post('/aircrafts/{aircraft}/parts/{part}', [AircraftController::class, 'updatePart'])->name('aircrafts.parts.update');
        Route::post('/aircrafts/{aircraft}/chapters/{chapter}', [AircraftController::class, 'updateChapter'])->name('aircrafts.chapters.update');

        Route::get('/components', [ComponentController::class, 'index'])->name('components');
        Route::post('/components', [ComponentController::class, 'store'])->name('components.store');

        Route::get('/modifications', function (\Illuminate\Http\Request $request, TechnicalDocumentController $controller) {
            return $controller->showCategory($request, 'modifications');
        })->name('modifications');

        Route::get('/ad-sb', function (\Illuminate\Http\Request $request, TechnicalDocumentController $controller) {
            return $controller->showCategory($request, 'ad-sb');
        })->name('ad_sb');

        // AD List (AD_STATUS.pdf)
        Route::get('/ad-list', [AircraftAdController::class, 'index'])->name('ad_list');
        Route::post('/ad-list', [AircraftAdController::class, 'store'])->name('ad_list.store');
        Route::put('/ad-list/{ad}', [AircraftAdController::class, 'update'])->name('ad_list.update');
        Route::delete('/ad-list/{ad}', [AircraftAdController::class, 'destroy'])->name('ad_list.destroy');
        Route::get('/ad-list/export-pdf', [AircraftAdController::class, 'exportPdf'])->name('ad_list.export_pdf');
        Route::get('/ad-list/{ad}/evidence/stream', [AircraftAdController::class, 'streamEvidence'])->name('ad_list.evidence.stream');
        Route::get('/ad-list/{ad}/evidence/download', [AircraftAdController::class, 'downloadEvidence'])->name('ad_list.evidence.download');

        // SB List (SB PK-NYU.pdf)
        Route::get('/sb-list', [AircraftSbController::class, 'index'])->name('sb_list');
        Route::post('/sb-list', [AircraftSbController::class, 'store'])->name('sb_list.store');
        Route::put('/sb-list/{sb}', [AircraftSbController::class, 'update'])->name('sb_list.update');
        Route::delete('/sb-list/{sb}', [AircraftSbController::class, 'destroy'])->name('sb_list.destroy');
        Route::get('/sb-list/export-pdf', [AircraftSbController::class, 'exportPdf'])->name('sb_list.export_pdf');
        Route::get('/sb-list/{sb}/evidence/stream', [AircraftSbController::class, 'streamEvidence'])->name('sb_list.evidence.stream');
        Route::get('/sb-list/{sb}/evidence/download', [AircraftSbController::class, 'downloadEvidence'])->name('sb_list.evidence.download');

        // Component Status List (OC-CM COmponent Status PK-NYU.pdf)
        Route::get('/component-status-list', [ComponentStatusListController::class, 'index'])->name('component_status_list');
        Route::post('/component-status-list', [ComponentStatusListController::class, 'store'])->name('component_status_list.store');
        Route::put('/component-status-list/{componentStatus}', [ComponentStatusListController::class, 'update'])->name('component_status_list.update');
        Route::delete('/component-status-list/{componentStatus}', [ComponentStatusListController::class, 'destroy'])->name('component_status_list.destroy');
        Route::get('/component-status-list/export-pdf', [ComponentStatusListController::class, 'exportPdf'])->name('component_status_list.export_pdf');
        Route::get('/component-status-list/{componentStatus}/evidence/stream', [ComponentStatusListController::class, 'streamEvidence'])->name('component_status_list.evidence.stream');
        Route::get('/component-status-list/{componentStatus}/evidence/download', [ComponentStatusListController::class, 'downloadEvidence'])->name('component_status_list.evidence.download');

        Route::get('/materials', [MaterialController::class, 'index'])->name('materials');
        Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
        Route::patch('/materials/{material}/stock', [MaterialController::class, 'updateStock'])->name('materials.stock');
    });

    // 4. Pilar Planning
    Route::prefix('planning')->name('planning.')->group(function () {
        Route::get('/work-packages', [WorkPackageController::class, 'index'])->name('work_packages');
        Route::post('/work-packages', [WorkPackageController::class, 'store'])->name('work_packages.store');
        Route::post('/work-packages/{workPackage}/job-cards', [WorkPackageController::class, 'storeJobCard'])->name('work_packages.job_cards.store');
    });

    // 5. Pilar MTC
    Route::prefix('mtc')->name('mtc.')->group(function () {
        Route::get('/routine', [RoutineMtcController::class, 'index'])->name('routine');
        Route::patch('/routine/job-cards/{jobCard}/status', [RoutineMtcController::class, 'updateJobCardStatus'])->name('routine.job_cards.status');
        Route::post('/routine/job-cards/{jobCard}/pdf', [RoutineMtcController::class, 'uploadJobCardPdf'])->name('routine.job_cards.pdf');

        Route::get('/dmi', [DmiController::class, 'index'])->name('dmi');
        Route::post('/dmi', [DmiController::class, 'store'])->name('dmi.store');
        Route::put('/dmi/{dmi}', [DmiController::class, 'update'])->name('dmi.update');
        Route::delete('/dmi/{dmi}', [DmiController::class, 'destroy'])->name('dmi.destroy');
        Route::get('/dmi/export-pdf', [DmiController::class, 'exportPdf'])->name('dmi.export_pdf');

        Route::get('/flight-logs', [FlightLogController::class, 'index'])->name('flight_logs');
        Route::post('/flight-logs', [FlightLogController::class, 'store'])->name('flight_logs.store');
    });

    // 6. Technical Documents Universal CRUD & PDF Preview Streams
    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/stream-file', [TechnicalDocumentController::class, 'streamFile'])->name('stream_file');
        Route::get('/download-file', [TechnicalDocumentController::class, 'downloadFile'])->name('download_file');
        Route::get('/{document}/stream', [TechnicalDocumentController::class, 'stream'])->name('stream');
        Route::get('/{document}/download', [TechnicalDocumentController::class, 'download'])->name('download');
        Route::post('/', [TechnicalDocumentController::class, 'store'])->name('store');
        Route::put('/{document}', [TechnicalDocumentController::class, 'update'])->name('update');
        Route::patch('/{document}/approve', [TechnicalDocumentController::class, 'approve'])->name('approve');
        Route::delete('/{document}', [TechnicalDocumentController::class, 'destroy'])->name('destroy');
    });

    // 7. System Access: Role & Permission Matrix
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/roles', [RoleSettingController::class, 'index'])->name('roles');
        Route::post('/roles', [RoleSettingController::class, 'storeRole'])->name('roles.store');
        Route::post('/roles/matrix', [RoleSettingController::class, 'updateMatrix'])->name('roles.matrix');
        Route::patch('/users/{user}/role', [RoleSettingController::class, 'updateUserRole'])->name('users.role');
    });

    // Profile Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
