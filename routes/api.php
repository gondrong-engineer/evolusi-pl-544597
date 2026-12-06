<?php

use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/tugas', TaskController::class)->name('api.tasks.index');
