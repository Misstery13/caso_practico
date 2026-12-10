<?php

use Illuminate\Support\Facades\Route;

// Frontend SPA: una sola página que habla con la API solo por JSON + token.
Route::view('/', 'app');
