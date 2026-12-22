<?php

use Illuminate\Support\Facades\Route;


// Route::view('/', 'welcome')->name('home');
Route::livewire(" / ", 'pages::frontend.email_lookup')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('/import', 'pages::admin.emailgen.import')->name('admin.emailgen.import');

    Route::livewire('/dashboard', 'pages::admin.dashboard')->name('admin.dashboard');

    Route::livewire('/exports', 'pages::admin.emailgen.exports')->name('exports.index');

});

require __DIR__ . '/settings.php';
