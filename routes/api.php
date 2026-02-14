<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AccountTypeController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CurrencyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


// API Routes for the application.
Route::controller(AuthController::class)->group(function () {
    Route::post('/register', 'register')->name('api.auth.register');
    Route::post('/login', 'login')->name('api.auth.login');
    Route::post('/reset/otp', 'resetOtp')->name('api.auth.reset.otp');
    Route::post('/reset/password', 'resetPassword')->name('api.auth.reset.password');


    // Protected routes that require authentication using Sanctum middleware. These routes are only accessible to authenticated users.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/otp', 'otp')->name('api.auth.otp');
        Route::post('/verify', 'verify')->name('api.auth.verify');
        Route::post('/logout', 'logout')->name('api.auth.logout');
    });
});


// Protected routes for managing currencies, account types, and accounts. These routes are only accessible to authenticated users.
Route::middleware('auth:sanctum')->controller(CurrencyController::class)->group(function () {
    Route::get('/currency', 'index')->name('api.currency.index');
    Route::get('/currency/{id}', 'get')->name('api.currency.get');
});

// Routes for managing account types, including listing all account types and retrieving a specific account type by ID.
Route::middleware('auth:sanctum')->controller(AccountTypeController::class)->group(function () {
    Route::get('/account-type', 'index')->name('api.account.type.index');
    Route::get('/account-type/{id}', 'get')->name('api.account.type.get');
});

// Routes for managing accounts, including listing all accounts, retrieving a specific account by ID, creating a new account, updating an existing account, and deleting an account. These routes are protected by Sanctum middleware to ensure that only authenticated users can access them.

Route::middleware('auth:sanctum')->controller(AccountController::class)->group(function () {
    // Route for listing all accounts, which will return a collection of accounts associated with the authenticated user
    Route::get('/account', 'index')->name('api.account.index');
    // Route for retrieving a specific account by its ID, which will return the details of the specified account if it belongs to the authenticated user
    Route::get('/account/{id}', 'get')->name('api.account.get');
    // Route for creating a new account, which will accept the necessary account details in the request body and create a new account associated with the authenticated user
    Route::post('/account', 'store')->name('api.account.store');
    // Route for updating an existing account, which will accept the updated account details in the request body and update the specified account if it belongs to the authenticated user
    Route::patch('/account/{id}', 'update')->name('api.account.update');
    // Route for deleting an account, which will delete the specified account if it belongs to the authenticated user
    Route::delete('/account/{id}', 'delete')->name('api.account.delete');
});
