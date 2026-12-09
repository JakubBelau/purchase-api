<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Purchase API',
    'purpose' => 'Recruitment code sample: product CRUD and transactional checkout.',
    'documentation' => 'README.md and docs/API.md',
    'health' => '/up',
]));
