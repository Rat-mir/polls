<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ResponseController;
Route::get('/polls/{poll}/stats',[ResponseController::class,'api'])->middleware('api.token');
