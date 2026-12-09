<?php

declare(strict_types=1);

use App\Http\Controllers\Api\GisHeatmapApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\v1\DeveloperProjectApiController;
use App\Http\Controllers\Api\v1\NegotiationController;
use App\Http\Controllers\Api\v1\ReservationController;
use App\Http\Controllers\Api\v1\ViewingSchedulerController;
use App\Http\Controllers\HostDashboardController;
use App\Http\Controllers\HostProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\StayController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/locations/children', [LocationApiController::class, 'children']);
    Route::get('/gis/reverse-geocode', [LocationApiController::class, 'reverseGeocode']);

    // Phase 3 Modules 20 & 21: Negotiation & Viewing Scheduler
    Route::post('/listings/{listing}/negotiate', [NegotiationController::class, 'negotiate'])->middleware('identity.verified:make_offer');
    Route::post('/offers/{offer}/turns', [NegotiationController::class, 'turn']);
    Route::match(['put', 'patch'], '/offers/{offer}', [NegotiationController::class, 'update']);
    Route::get('/listings/{listing}/offers', [NegotiationController::class, 'index']);
    Route::post('/viewings', [ViewingSchedulerController::class, 'store']);
    Route::get('/viewings', [ViewingSchedulerController::class, 'index']);
    Route::patch('/viewings/{id}/status', [ViewingSchedulerController::class, 'updateStatus']);

    // Phase 3 Module 24: Unit Reservations & Contracts
    Route::post('/units/{unit}/reserve', [ReservationController::class, 'reserve'])->middleware('identity.verified:reserve_unit');
    Route::post('/reservations/{reservation}/convert', [ReservationController::class, 'convert']);
    Route::get('/reservations/{id}', [ReservationController::class, 'show']);
    Route::post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);

    // Phase 3 Modules 22, 23 & 24: Construction Stages, Developer Accounts & Payments
    Route::get('/projects/{project}/payment-accounts', [DeveloperProjectApiController::class, 'getPaymentAccounts']);
    Route::post('/developer/payment-accounts', [DeveloperProjectApiController::class, 'storePaymentAccount']);
    Route::post('/contracts/{contract}/payments/manual', [DeveloperProjectApiController::class, 'submitManualPayment']);
    Route::post('/payments/{payment}/verify', [DeveloperProjectApiController::class, 'verifyPayment']);
    Route::post('/projects/{project}/milestones', [DeveloperProjectApiController::class, 'configureMilestones']);
    Route::post('/projects/{project}/payment-plans', [DeveloperProjectApiController::class, 'storePaymentPlan']);
    Route::post('/contracts/{contract}/amend', [DeveloperProjectApiController::class, 'amendContract']);
    Route::post('/contracts/{contract}/amendments/{amendment}/accept', [DeveloperProjectApiController::class, 'acceptAmendment']);
    Route::post('/contracts/{contract}/amendments/{amendment}/reject', [DeveloperProjectApiController::class, 'rejectAmendment']);
});

Route::post('/stays/quote', [StayController::class, 'calculateQuote']);
Route::post('/stays/refund-preview', [StayController::class, 'calculateRefund']);
Route::post('/stays/hold', [StayController::class, 'createHold'])->middleware('identity.verified:book_stay');
Route::get('/stays/{slug}/calendar', [StayController::class, 'getCalendar']);
Route::post('/stays/confirm', [StayController::class, 'confirmBooking'])->middleware('identity.verified:book_stay');
Route::post('/stays/cancel', [StayController::class, 'cancelBooking']);

Route::post('/host/profile', [HostProfileController::class, 'store']);
Route::put('/host/profile/{uuid}', [HostProfileController::class, 'update']);
Route::post('/hosts', [HostProfileController::class, 'store']);
Route::put('/hosts/{uuid}', [HostProfileController::class, 'update']);

Route::post('/host/settle-deposit', [HostDashboardController::class, 'settleDeposit']);
Route::post('/host/evaluate-review', [HostDashboardController::class, 'evaluateReview']);
Route::post('/host/advance-cleaning', [HostDashboardController::class, 'advanceCleaning']);

// Phase 5 Milestone 1: Authenticated & Idempotent Webhook Processor (Module 31)
Route::post('/webhooks/payments/{provider}', [PaymentWebhookController::class, 'handle'])->name('api.webhooks.payments');
Route::post('/payments/initiate', [PaymentController::class, 'initiate'])->name('api.payments.initiate');

// Phase 5 Milestone 2: Advanced PostGIS Spatial Heatmaps (Module 34)
Route::get('/gis/neighborhood-heatmap', [GisHeatmapApiController::class, 'index'])->name('api.gis.neighborhood_heatmap');
