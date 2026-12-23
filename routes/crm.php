<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Features\Crm\Http\Controllers\ActivityController;
use Ssdev\Headless\Features\Crm\Http\Controllers\CompanyController;
use Ssdev\Headless\Features\Crm\Http\Controllers\ContactController;
use Ssdev\Headless\Features\Crm\Http\Controllers\DealController;
use Ssdev\Headless\Features\Crm\Http\Controllers\StageController;
use Ssdev\Headless\Http\Middleware\RequireVerifiedEmail;

// Every permission below comes on top of crm.view, as each answer shows a record.
Route::middleware(['auth', RequireVerifiedEmail::class, 'can:'.CrmPermission::View->value])->prefix('crm')->whereNumber(['company', 'contact', 'deal', 'stage', 'activity'])->group(function () {
    $canEdit = 'can:'.CrmPermission::Edit->value;
    $canDelete = 'can:'.CrmPermission::Delete->value;

    Route::get('companies', [CompanyController::class, 'index'])->name('headless.crm.companies.index');
    Route::get('companies/suggest', [CompanyController::class, 'suggest'])->name('headless.crm.companies.suggest');
    Route::get('companies/create', [CompanyController::class, 'create'])->middleware($canEdit)->name('headless.crm.companies.create');
    Route::post('companies', [CompanyController::class, 'store'])->middleware($canEdit)->name('headless.crm.companies.store');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('headless.crm.companies.show');
    Route::put('companies/{company}', [CompanyController::class, 'update'])->middleware($canEdit)->name('headless.crm.companies.update');
    Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->middleware($canDelete)->name('headless.crm.companies.destroy');

    Route::get('contacts', [ContactController::class, 'index'])->name('headless.crm.contacts.index');
    Route::get('contacts/suggest', [ContactController::class, 'suggest'])->name('headless.crm.contacts.suggest');
    Route::get('contacts/create', [ContactController::class, 'create'])->middleware($canEdit)->name('headless.crm.contacts.create');
    Route::post('contacts', [ContactController::class, 'store'])->middleware($canEdit)->name('headless.crm.contacts.store');
    Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('headless.crm.contacts.show');
    Route::put('contacts/{contact}', [ContactController::class, 'update'])->middleware($canEdit)->name('headless.crm.contacts.update');
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->middleware($canDelete)->name('headless.crm.contacts.destroy');

    Route::get('deals', [DealController::class, 'index'])->name('headless.crm.deals.index');
    Route::get('deals/board', [DealController::class, 'board'])->name('headless.crm.deals.board');
    Route::get('deals/create', [DealController::class, 'create'])->middleware($canEdit)->name('headless.crm.deals.create');
    Route::post('deals', [DealController::class, 'store'])->middleware($canEdit)->name('headless.crm.deals.store');
    Route::get('deals/{deal}', [DealController::class, 'show'])->name('headless.crm.deals.show');
    Route::put('deals/{deal}', [DealController::class, 'update'])->middleware($canEdit)->name('headless.crm.deals.update');
    Route::put('deals/{deal}/stage', [DealController::class, 'move'])->middleware($canEdit)->name('headless.crm.deals.stage.update');
    Route::delete('deals/{deal}', [DealController::class, 'destroy'])->middleware($canDelete)->name('headless.crm.deals.destroy');

    Route::get('tasks', [ActivityController::class, 'tasks'])->name('headless.crm.tasks.index');
    Route::post('activities', [ActivityController::class, 'store'])->middleware($canEdit)->name('headless.crm.activities.store');
    Route::put('activities/{activity}/completion', [ActivityController::class, 'complete'])->middleware($canEdit)->name('headless.crm.activities.completion.store');
    Route::delete('activities/{activity}/completion', [ActivityController::class, 'reopen'])->middleware($canEdit)->name('headless.crm.activities.completion.destroy');
    // The service lets authors delete their own activities, and crm.delete holders everyone's.
    Route::delete('activities/{activity}', [ActivityController::class, 'destroy'])->name('headless.crm.activities.destroy');

    Route::middleware('can:'.CrmPermission::Settings->value)->group(function () {
        Route::get('stages', [StageController::class, 'index'])->name('headless.crm.stages.index');
        Route::post('stages', [StageController::class, 'store'])->name('headless.crm.stages.store');
        Route::put('stages/order', [StageController::class, 'reorder'])->name('headless.crm.stages.order');
        Route::put('stages/{stage}', [StageController::class, 'update'])->name('headless.crm.stages.update');
        Route::delete('stages/{stage}', [StageController::class, 'destroy'])->name('headless.crm.stages.destroy');
    });
});
