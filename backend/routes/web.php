<?php

use App\Http\Controllers\TaskImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('task-images/uploads/{filename}', [TaskImageController::class, 'show'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('task-images.show');
