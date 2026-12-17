<?php

use App\Http\Controllers\ResponseController;
use Illuminate\Support\Facades\Route;

Route::get('/polls/{poll}/stats', [ResponseController::class, 'api'])->middleware('api.token');
