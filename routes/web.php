<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PublicPollController;
use App\Http\Controllers\ResponseController;
use App\Http\Controllers\TokenController;
use App\Http\Middleware\BrowserIdentity;
use App\Http\Middleware\SubmissionLimit;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));
Route::get('/admin/login', [AuthController::class, 'form'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login']);
Route::prefix('admin')->middleware(['auth', 'admin.access'])->group(function () {
    Route::get('/', fn () => redirect('/admin/polls'));
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::post('/categories/{category}/update', [CategoryController::class, 'update']);
    Route::post('/categories/{category}/delete', [CategoryController::class, 'destroy']);
    Route::get('/polls/deleted', [PollController::class, 'deleted']);
    Route::get('/polls', [PollController::class, 'index']);
    Route::get('/polls/create', [PollController::class, 'create']);
    Route::post('/polls', [PollController::class, 'store']);
    Route::get('/polls/{poll}/edit', [PollController::class, 'edit']);
    Route::post('/polls/{poll}/update', [PollController::class, 'update']);
    Route::post('/polls/{poll}/status', [PollController::class, 'status'])->name('poll.status');
    Route::post('/polls/{poll}/copy', [PollController::class, 'copy']);
    Route::post('/polls/{poll}/delete', [PollController::class, 'destroy']);
    Route::get('/polls/{poll}/links', [LinkController::class, 'index']);
    Route::post('/polls/{poll}/links', [LinkController::class, 'store']);
    Route::post('/polls/{poll}/links/{link}/toggle', [LinkController::class, 'toggle'])->name('link.toggle');
    Route::post('/polls/{poll}/links/{link}/delete', [LinkController::class, 'destroy']);
    Route::get('/polls/{poll}/responses/export', [ResponseController::class, 'export'])->withTrashed();
    Route::get('/polls/{poll}/responses', [ResponseController::class, 'index'])->withTrashed();
    Route::post('/polls/{poll}/responses/{response}/exclude', [ResponseController::class, 'exclude'])->name('response.exclude');
    Route::get('/polls/{poll}/stats', [ResponseController::class, 'stats'])->withTrashed();
    Route::get('/audit', [AuditController::class, 'index']);
    Route::get('/tokens', [TokenController::class, 'index']);
    Route::post('/tokens', [TokenController::class, 'store'])->name('token.create');
    Route::post('/tokens/{token}/revoke', [TokenController::class, 'revoke']);
});
Route::get('/survey/thanks', fn () => view('public.message', ['message' => 'Спасибо за прохождение опроса']));
Route::middleware(BrowserIdentity::class)->group(function () {
    Route::get('/{code}', [PublicPollController::class, 'show']);
    Route::post('/{code}',[PublicPollController::class, 'submit'])->middleware(SubmissionLimit::class);
});
