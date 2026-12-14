<?php

use App\Http\Controllers\Api\ApplicationController;
use Illuminate\Support\Facades\Route;

Route::post('/form/register', [ApplicationController::class, 'store'])
	->middleware('throttle:10,1');
