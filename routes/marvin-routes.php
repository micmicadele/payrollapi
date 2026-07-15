<?php

use App\Http\Controllers\Other\LibraryController;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'libraries'],
    function () {
        Route::get('/processed-attendance-cutoffs', [LibraryController::class, 'getCutoffs']);
        Route::get('/active-employees', [LibraryController::class, 'getActiveEmployees']);
        Route::get('/all-employees', [LibraryController::class, 'getAllEmployees']);
        Route::get('/dv-groupings', [LibraryController::class, 'getDVPayco']);
        Route::get('/loan-types', [LibraryController::class, 'getLoanTypes']);
        Route::get('/branches', [LibraryController::class, 'getBranches']);
    }
);
