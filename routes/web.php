<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    DashboardController,
    ProfileController,
    UserController,
    RoleController,
    PermissionController
};

Route::get('/', fn () => redirect()->route(
    auth()->check() ? 'dashboard' : 'login'
));

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'index'])
        ->middleware('password.confirm')
        ->name('profile.index');

    Route::middleware(
        config('auth.require_email_verification', true)
            ? ['verified']
            : []
    )->group(function () {

        Route::get('/dashboard', DashboardController::class)
            ->name('dashboard');

        Route::prefix('admin')->group(function () {
            Route::get('learning/suggestions/{id}', [\App\Http\Controllers\LearningReviewController::class,'show'])->whereNumber('id')->name('learning.review');
            Route::post('learning/suggestions/{id}', [\App\Http\Controllers\LearningReviewController::class,'decide'])->whereNumber('id')->name('learning.decide');
            Route::get('learning/suggestions', [\App\Http\Controllers\LearningController::class,'suggestions'])->name('suggestions.index');
            Route::get('learning', [\App\Http\Controllers\LearningController::class,'index'])->name('learning.index');
            Route::get('insights', [\App\Http\Controllers\InsightsController::class,'index'])->name('insights.index');
            Route::get('conversations', [\App\Http\Controllers\InsightsController::class,'conversations'])->name('conversations.index');
            Route::get('conversations/{id}', [\App\Http\Controllers\InsightsController::class,'show'])->whereUuid('id')->name('conversations.show');
            Route::post('conversations/{id}/draft', [\App\Http\Controllers\InsightsController::class,'draft'])->whereUuid('id')->name('conversations.draft');
            Route::get('installations', [\App\Http\Controllers\InstallationController::class,'index'])->name('installations.index');
            Route::post('installations', [\App\Http\Controllers\InstallationController::class,'store'])->name('installations.store');
            Route::post('installations/{id}/rotate', [\App\Http\Controllers\InstallationController::class,'rotate'])->whereNumber('id')->name('installations.rotate');
            Route::post('installations/{id}/status', [\App\Http\Controllers\InstallationController::class,'status'])->whereNumber('id')->name('installations.status');
            Route::get('unanswered', [\App\Http\Controllers\InstallationController::class,'unanswered'])->name('unanswered.index');

            Route::get('engine-lab', [\App\Http\Controllers\KnowledgeEngineController::class, 'lab'])->name('engine-lab.index');
            Route::post('engine-lab', [\App\Http\Controllers\KnowledgeEngineController::class, 'lab'])->middleware('throttle:20,1')->name('engine-lab.process');
            Route::resource('users', UserController::class);
            Route::resource('roles', RoleController::class);
            Route::resource('permissions', PermissionController::class);
            foreach (['vocabulary', 'synonyms', 'dictionary-entries', 'stop-words', 'abbreviations', 'spelling-corrections', 'intents', 'intent-patterns'] as $resource) {
                Route::resource($resource, \App\Http\Controllers\NlpController::class)->parameters([$resource => 'id']);
            }
            Route::get('text-lab', [\App\Http\Controllers\NlpController::class,'lab'])->name('text-lab.index');
            Route::post('text-lab', [\App\Http\Controllers\NlpController::class,'lab'])->middleware('throttle:30,1')->name('text-lab.process');
            foreach (['products', 'product-modules', 'knowledge-categories', 'knowledge-tags', 'knowledge-articles'] as $resource) {
                Route::resource($resource, \App\Http\Controllers\KnowledgeController::class)->parameters([$resource => 'id']);
            }

        });
    });
});