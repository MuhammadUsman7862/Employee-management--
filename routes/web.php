<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\NPlusOneDemoController;
use App\Http\Controllers\ProjectAssignmentController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/employees');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    Route::get('forgot-password', [PasswordResetController::class, 'createLinkRequest'])
        ->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'createResetForm'])
        ->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'account.active', 'verified', 'employee.portal'])->group(function () {
    Route::get('portal', [EmployeePortalController::class, 'show'])->name('portal.index');
});

Route::middleware(['auth', 'account.active', 'verified', 'admin'])->group(function () {
    Route::resource('employees', EmployeeController::class);
    Route::patch('employees/{employee}/restore', [EmployeeController::class, 'restore'])
        ->withTrashed()->name('employees.restore');
    Route::delete('employees/{employee}/force-delete', [EmployeeController::class, 'forceDelete'])
        ->withTrashed()->name('employees.force-delete');

    Route::post('employees/{employee}/documents', [EmployeeDocumentController::class, 'store'])
        ->name('employees.documents.store');
    Route::get('documents/{document}/download', [EmployeeDocumentController::class, 'download'])
        ->name('documents.download');
    Route::delete('documents/{document}', [EmployeeDocumentController::class, 'destroy'])
        ->name('documents.destroy');

    Route::resource('departments', DepartmentController::class);
    Route::resource('designations', DesignationController::class)->except('show');

    Route::resource('projects', ProjectController::class);
    Route::post('projects/{project}/assignments', [ProjectAssignmentController::class, 'store'])
        ->name('projects.assignments.store');
    Route::patch('projects/{project}/assignments/{employee}', [ProjectAssignmentController::class, 'update'])
        ->name('projects.assignments.update');
    Route::delete('projects/{project}/assignments/{employee}', [ProjectAssignmentController::class, 'destroy'])
        ->name('projects.assignments.destroy');
    Route::post('employees/{employee}/assignments', [ProjectAssignmentController::class, 'storeForEmployee'])
        ->name('employees.assignments.store');

    Route::get('demo/n-plus-one', NPlusOneDemoController::class)->name('demo.n-plus-one');
});
