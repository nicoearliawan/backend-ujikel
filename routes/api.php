<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConcertController;
use App\Http\Controllers\TicketTypeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TicketController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/concerts', [ConcertController::class, 'index']);
Route::get('/concerts/{concert}', [ConcertController::class, 'show']);
Route::get('/ticket-types', [TicketTypeController::class, 'index']);

Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
});

    // Admin routes
    Route::middleware('isAdmin')->group(function () {
        Route::get('/admins', [AuthController::class, 'listAdmins']);
        Route::post('/admins', [AuthController::class, 'createAdmin']);
        Route::get('orders/export/excel', [OrderController::class, 'exportExcel']);
        Route::post('tickets/check-in', [TicketController::class, 'checkInByCode']);
        Route::apiResource('concerts', ConcertController::class)->except(['index', 'show']);
        Route::apiResource('ticket-types', TicketTypeController::class)->except(['index']);
    });

    Route::apiResource('orders', OrderController::class);
    Route::apiResource('order-items', OrderItemController::class);
    Route::apiResource('payments', PaymentController::class);
    Route::get('tickets/{id}/pdf', [TicketController::class, 'downloadPdf']);
    Route::apiResource('tickets', TicketController::class);
});
