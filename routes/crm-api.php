<?php

use Illuminate\Support\Facades\Route;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Features\Crm\Http\Controllers\Api\ActivityController;
use Ssdev\Headless\Features\Crm\Http\Controllers\Api\CompanyController;
use Ssdev\Headless\Features\Crm\Http\Controllers\Api\ContactController;
use Ssdev\Headless\Features\Crm\Http\Controllers\Api\DealController;
use Ssdev\Headless\Features\Crm\Http\Controllers\Api\StageController;

// Every permission below comes on top of crm.view, as each answer shows a record.
Route::middleware(['auth:sanctum', 'can:'.CrmPermission::View->value])->prefix('crm')->whereNumber(['company', 'contact', 'deal', 'stage', 'activity'])->group(function () {
    $canEdit = 'can:'.CrmPermission::Edit->value;
    $canDelete = 'can:'.CrmPermission::Delete->value;

    Route::get('companies', [CompanyController::class, 'index'])->name('headless.api.crm.companies.index');
    Route::post('companies', [CompanyController::class, 'store'])->middleware($canEdit)->name('headless.api.crm.companies.store');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('headless.api.crm.companies.show');
    Route::put('companies/{company}', [CompanyController::class, 'update'])->middleware($canEdit)->name('headless.api.crm.companies.update');
    Route::delete('companies/{company}', [CompanyController::class, 'destroy'])->middleware($canDelete)->name('headless.api.crm.companies.destroy');

    Route::get('contacts', [ContactController::class, 'index'])->name('headless.api.crm.contacts.index');
    Route::post('contacts', [ContactController::class, 'store'])->middleware($canEdit)->name('headless.api.crm.contacts.store');
    Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('headless.api.crm.contacts.show');
    Route::put('contacts/{contact}', [ContactController::class, 'update'])->middleware($canEdit)->name('headless.api.crm.contacts.update');
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->middleware($canDelete)->name('headless.api.crm.contacts.destroy');

    Route::get('deals', [DealController::class, 'index'])->name('headless.api.crm.deals.index');
    Route::post('deals', [DealController::class, 'store'])->middleware($canEdit)->name('headless.api.crm.deals.store');
    Route::get('deals/{deal}', [DealController::class, 'show'])->name('headless.api.crm.deals.show');
    Route::put('deals/{deal}', [DealController::class, 'update'])->middleware($canEdit)->name('headless.api.crm.deals.update');
    Route::put('deals/{deal}/stage', [DealController::class, 'move'])->middleware($canEdit)->name('headless.api.crm.deals.stage.update');
    Route::delete('deals/{deal}', [DealController::class, 'destroy'])->middleware($canDelete)->name('headless.api.crm.deals.destroy');

    Route::get('tasks', [ActivityController::class, 'tasks'])->name('headless.api.crm.tasks.index');
    Route::get('activities', [ActivityController::class, 'index'])->name('headless.api.crm.activities.index');
    Route::post('activities', [ActivityController::class, 'store'])->middleware($canEdit)->name('headless.api.crm.activities.store');
    Route::put('activities/{activity}/completion', [ActivityController::class, 'complete'])->middleware($canEdit)->name('headless.api.crm.activities.completion.store');
    Route::delete('activities/{activity}/completion', [ActivityController::class, 'reopen'])->middleware($canEdit)->name('headless.api.crm.activities.completion.destroy');
    // The service lets authors delete their own activities, and crm.delete holders everyone's.
    Route::delete('activities/{activity}', [ActivityController::class, 'destroy'])->name('headless.api.crm.activities.destroy');

    Route::get('stages', [StageController::class, 'index'])->name('headless.api.crm.stages.index');

    Route::middleware('can:'.CrmPermission::Settings->value)->group(function () {
        Route::post('stages', [StageController::class, 'store'])->name('headless.api.crm.stages.store');
        Route::put('stages/order', [StageController::class, 'reorder'])->name('headless.api.crm.stages.order');
        Route::put('stages/{stage}', [StageController::class, 'update'])->name('headless.api.crm.stages.update');
        Route::delete('stages/{stage}', [StageController::class, 'destroy'])->name('headless.api.crm.stages.destroy');
    });
});
