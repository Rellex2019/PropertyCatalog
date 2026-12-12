<?php

use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\PropertyIssueController;
use App\Http\Controllers\Admin\PropertyGroupController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'role:manager,admin,main_admin'])->prefix('admin')->name('admin.')->group(function () {
    // Главная админки
    Route::get('/', function () {
        return Inertia::render('Admin/Dashboard',
        );
    })->name('dashboard');

    // Управление недвижимостью
    Route::resource('properties', AdminPropertyController::class)->except(['show']);
    Route::patch('properties/{property}/toggle-featured', [AdminPropertyController::class, 'toggleFeatured'])->name('properties.toggle-featured');

    // Группы объектов
    Route::post('property-groups', [PropertyGroupController::class, 'store'])->name('property-groups.store');
    Route::delete('property-groups/{group}', [PropertyGroupController::class, 'destroy'])->name('property-groups.destroy');

    // Проблемы объектов
    Route::get('problems', [PropertyIssueController::class, 'index'])->name('problems.index');
    Route::post('problems/scan', [PropertyIssueController::class, 'scan'])->name('problems.scan');
    Route::patch('problems/{issue}/hide', [PropertyIssueController::class, 'hide'])->name('problems.hide');
    Route::patch('problems/{issue}/unhide', [PropertyIssueController::class, 'unhide'])->name('problems.unhide');
    Route::post('problems/hide-all', [PropertyIssueController::class, 'hideAll'])->name('problems.hide-all');

    Route::middleware('role:main_admin')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    });
});
