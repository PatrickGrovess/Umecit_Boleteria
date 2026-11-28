<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\EventController as AdminEventController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\V1\Admin\TicketTypeController;
use App\Http\Controllers\Api\V1\Admin\TicketValidationController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['success' => true, 'message' => 'UMECIT Experience API activa.', 'data' => ['status' => 'ok']]));
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{slug}', [EventController::class, 'show']);
    Route::get('/events/{event}/ticket-types', [EventController::class, 'ticketTypes'])->whereNumber('event');
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}/variants', [ProductController::class, 'variants'])->whereNumber('product');
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me']);
        Route::post('/events/{event}/tickets', [TicketController::class, 'reserve'])->whereNumber('event')->middleware('throttle:30,1');
        Route::post('/events/{event}/reservations', [TicketController::class, 'reserve'])->whereNumber('event')->middleware('throttle:30,1');
        Route::post('/checkout/reservations', [OrderController::class, 'checkout'])->middleware('throttle:20,1');
        Route::get('/tickets', [TicketController::class, 'index']);
        Route::get('/tickets/{uuid}', [TicketController::class, 'show']);
        Route::get('/tickets/{uuid}/download', [TicketController::class, 'download'])->middleware('throttle:20,1');
        Route::patch('/tickets/{uuid}/cancel', [TicketController::class, 'cancel']);
        Route::post('/orders', [OrderController::class, 'createOrder']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order');

        Route::prefix('admin')->middleware(['admin', 'throttle:60,1'])->group(function () {
            Route::get('/dashboard', DashboardController::class);
            Route::apiResource('events', AdminEventController::class)->except(['create', 'edit']);
            Route::patch('/events/{event}/status', [AdminEventController::class, 'status'])->whereNumber('event');
            Route::get('/events/{event}/attendees', [AdminEventController::class, 'attendees'])->whereNumber('event');
            Route::get('/ticket-types', [TicketTypeController::class, 'index']);
            Route::post('/events/{event}/ticket-types', [TicketTypeController::class, 'store'])->whereNumber('event');
            Route::put('/ticket-types/{ticketType}', [TicketTypeController::class, 'update'])->whereNumber('ticketType');
            Route::post('/tickets/check-in', [TicketValidationController::class, 'checkIn'])->middleware('throttle:30,1');
            Route::patch('/tickets/{uuid}/mark-paid', [TicketValidationController::class, 'markPaid']);
            Route::apiResource('products', AdminProductController::class)->except(['create', 'edit']);
            Route::post('/products/{product}/variants', [AdminProductController::class, 'storeVariant'])->whereNumber('product');
            Route::get('/orders', [AdminOrderController::class, 'index']);
            Route::patch('/orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->whereNumber('order');
            Route::patch('/orders/{order}/deliver', [AdminOrderController::class, 'deliver'])->whereNumber('order');
            Route::patch('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->whereNumber('order');
            Route::patch('/orders/{order}/mark-paid', [AdminOrderController::class, 'markPaid'])->whereNumber('order');
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}', [UserController::class, 'update'])->whereNumber('user');
        });
    });
});
