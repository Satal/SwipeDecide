<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SwipeDecide Routes
|--------------------------------------------------------------------------
|
| Routes are added as each Livewire component is built.
| Named route convention: dashboard, session.*, settings, share.*, collab.*
|
*/

// Phase 1
Route::get('/', App\Livewire\Dashboard::class)->name('dashboard');
Route::get('/session/new', App\Livewire\PromptEntry::class)->name('session.new');

// Phase 2
Route::get('/session/{session}', App\Livewire\SwipeView::class)->name('session.swipe');
Route::get('/session/{session}/round/{round}/summary', App\Livewire\RoundSummary::class)->name('session.summary');
Route::get('/session/{session}/done', App\Livewire\SessionDone::class)->name('session.done');
Route::get('/session/{session}/detail', App\Livewire\SessionDetail::class)->name('session.detail');

// Phase 3
Route::get('/settings', App\Livewire\Settings::class)->name('settings');
Route::get('/session/{session}/export/pdf', [App\Http\Controllers\ExportController::class, 'pdf'])->name('session.export.pdf');
Route::get('/share/{exportLink:token}', [App\Http\Controllers\ShareController::class, 'show'])->name('share.view');

// Phase 4
Route::get('/collab/{token}', App\Livewire\CollaborativeSwipeView::class)->name('collab.swipe');
Route::get('/collab/{token}/compare', App\Livewire\ComparisonView::class)->name('collab.compare');
