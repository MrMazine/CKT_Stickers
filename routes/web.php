<?php

use App\Http\Controllers\ArchiveBoxController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignerController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\PrintBatchController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public / Intranet Mobile QR Scan View
Route::get('/scan/{token}', [ScanController::class, 'show'])->name('scan.show');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Municipal Archive Application
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/guide', [GuideController::class, 'index'])->name('guide.index');

    // Interactive Sticker Designer Studio & Mail Merge
    Route::prefix('designer')->name('designer.')->group(function () {
        Route::get('/', [DesignerController::class, 'index'])->name('index');
        Route::get('/next-number', [DesignerController::class, 'nextNumber'])->name('next-number');
        Route::post('/commit', [DesignerController::class, 'commitBatch'])->name('commit');
        Route::post('/pdf', [DesignerController::class, 'exportPdf'])->name('pdf');
        Route::post('/import-excel', [DesignerController::class, 'importExcel'])->name('import-excel');
        Route::get('/excel-template/{type}', [DesignerController::class, 'downloadExcelTemplate'])->name('excel-template');
    });

    // Archive Boxes Registry + Entries + Export + Single PDF
    Route::get('/archives/export-excel', [ArchiveBoxController::class, 'exportExcel'])->name('archives.export-excel');
    Route::get('/archives', [ArchiveBoxController::class, 'index'])->name('archives.index');
    Route::get('/archives/{archive}', [ArchiveBoxController::class, 'show'])->name('archives.show');
    Route::get('/archives/{archive}/edit', [ArchiveBoxController::class, 'edit'])->name('archives.edit');
    Route::put('/archives/{archive}', [ArchiveBoxController::class, 'update'])->name('archives.update');
    Route::delete('/archives/{archive}', [ArchiveBoxController::class, 'destroy'])->middleware('role:admin,archivist')->name('archives.destroy');
    Route::get('/archives/{archive}/pdf', [ArchiveBoxController::class, 'downloadPdf'])->name('archives.pdf');
    Route::post('/archives/{archive}/entries', [ArchiveBoxController::class, 'storeEntry'])->name('archives.entries.store');
    Route::delete('/archives/{archive}/entries/{entry}', [ArchiveBoxController::class, 'destroyEntry'])->name('archives.entries.destroy');

    // Box Borrowing / Check-out & Return Audit Log
    Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');
    Route::post('/movements/quick-checkout', [MovementController::class, 'quickCheckout'])->name('movements.quick-checkout');
    Route::post('/archives/{archive}/checkout', [MovementController::class, 'checkout'])->name('archives.checkout');
    Route::post('/movements/{movement}/return', [MovementController::class, 'returnBox'])->name('movements.return');

    // Print Batches History & 1-Click Reprint PDF
    Route::get('/print-batches', [PrintBatchController::class, 'index'])->name('print-batches.index');
    Route::get('/print-batches/{printBatch}/pdf', [PrintBatchController::class, 'downloadPdf'])->name('print-batches.pdf');
    Route::delete('/print-batches/{printBatch}', [PrintBatchController::class, 'destroy'])->middleware('role:admin,archivist')->name('print-batches.destroy');

    // Templates Management (Archivist + Admin; Agents can also save custom templates via designer)
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [TemplateController::class, 'update'])->middleware('role:admin,archivist')->name('templates.update');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->middleware('role:admin,archivist')->name('templates.destroy');

    // Admin-Only: Municipal Departments & Staff Accounts
    Route::middleware('role:admin')->group(function () {
        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
