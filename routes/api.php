<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BCP Financial Management System â€” RESTful API (admin-only via Sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'api.fresh'])->get('/user', function (Request $request) {
    return $request->user();
});