<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'application' => 'PeopleHub API',
    'api' => '/api',
]))->name('home');
