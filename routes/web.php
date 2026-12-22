<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'application' => config('app.name', 'Bibliothèque 3IIR'),
        'status' => 'ok',
        'api_base_url' => url('/api'),
    ]);
});
