<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlayerProfileController;
use App\Http\Controllers\Api\PlayerVideoController;
use App\Http\Controllers\Api\PlayerAssignmentController;
use App\Http\Controllers\Api\ContactRequestController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\MessageController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Auth publique
    |--------------------------------------------------------------------------
    */

    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login');

    /*
    |--------------------------------------------------------------------------
    | Routes protégées
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        /*
        |--------------------------------------------------------------------------
        | Profil joueur
        |--------------------------------------------------------------------------
        */

        Route::get('/players/me', [PlayerProfileController::class, 'me']);
        Route::put('/players/me', [PlayerProfileController::class, 'updateMe']);
        Route::post('/players/me/photo', [PlayerProfileController::class, 'uploadPhoto']);

        Route::post('/players', [PlayerProfileController::class, 'store']);
        Route::put('/players/{playerProfile}', [PlayerProfileController::class, 'update']);
        Route::delete('/players/{playerProfile}', [PlayerProfileController::class, 'destroy']);

        /*
        |--------------------------------------------------------------------------
        | Assignation club / agent (Ticket 9)
        |--------------------------------------------------------------------------
        */

        Route::post('/players/{playerProfile}/assign-club', [PlayerAssignmentController::class, 'assignClub']);
        Route::post('/players/{playerProfile}/assign-agent', [PlayerAssignmentController::class, 'assignAgent']);
        Route::post('/players/me/confirm-agent', [PlayerAssignmentController::class, 'confirmAgent']);
        Route::post('/transfers/{transfer}/confirm', [PlayerAssignmentController::class, 'confirmTransfer']);
        Route::post('/players/me/reject-agent', [PlayerAssignmentController::class, 'rejectAgent']);

        /*
        |--------------------------------------------------------------------------
        | Vidéos du joueur connecté
        |--------------------------------------------------------------------------
        */

        Route::get('/players/me/videos', [PlayerVideoController::class, 'index']);
        Route::post('/players/me/videos', [PlayerVideoController::class, 'store']);
        Route::delete('/players/me/videos/{playerVideo}', [PlayerVideoController::class, 'destroy']);

        /*
        |--------------------------------------------------------------------------
        | Demandes de contact (Ticket 4bis)
        |--------------------------------------------------------------------------
        */

        Route::get('/contact-requests', [ContactRequestController::class, 'index']);
        Route::post('/contact-requests', [ContactRequestController::class, 'store']);
        Route::patch('/contact-requests/{contactRequest}/status', [ContactRequestController::class, 'updateStatus']);

        /*
        |--------------------------------------------------------------------------
        | Messagerie
        |--------------------------------------------------------------------------
        */

        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index']);
        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store']);
    });

    /*
    |--------------------------------------------------------------------------
    | Lecture publique
    |--------------------------------------------------------------------------
    */

    Route::get('/players', [PlayerProfileController::class, 'index']);
    Route::get('/players/{playerProfile}', [PlayerProfileController::class, 'show']);

    // Lecture publique d'une vidéo
    Route::get('/players/videos/{playerVideo}', [PlayerVideoController::class, 'show'])->middleware('auth:sanctum');
    Route::get('/videos/{playerVideo}/stream', [PlayerVideoController::class, 'stream'])->middleware('signed')->name('videos.stream');
});

// Profils club et agent
Route::prefix('v1')->group(function () {
    foreach ([
        'clubs'  => [\App\Http\Controllers\Api\ClubProfileController::class, 'clubProfile'],
        'agents' => [\App\Http\Controllers\Api\AgentProfileController::class, 'agent'],
    ] as $uri => [$controller, $param]) {
        Route::middleware('auth:sanctum')->group(function () use ($uri, $controller) {
            Route::get("/$uri/me", [$controller, 'me']);
            Route::put("/$uri/me", [$controller, 'updateMe']);
        });
        Route::get("/$uri", [$controller, 'index']);
        Route::get("/$uri/{{$param}}", [$controller, 'show'])->whereNumber($param);
    }
});


// Shortlists
Route::prefix('v1')->middleware('auth:sanctum')->controller(\App\Http\Controllers\Api\ShortlistController::class)->group(function () {
    Route::get('/shortlists', 'index');
    Route::post('/shortlists', 'store');
    Route::get('/shortlists/{shortlist}', 'show')->whereNumber('shortlist');
    Route::put('/shortlists/{shortlist}', 'update')->whereNumber('shortlist');
    Route::delete('/shortlists/{shortlist}', 'destroy')->whereNumber('shortlist');
    Route::post('/shortlists/{shortlist}/players', 'addPlayer')->whereNumber('shortlist');
    Route::delete('/shortlists/{shortlist}/players/{player}', 'removePlayer')->whereNumber(['shortlist', 'player']);
});


// Notifications
Route::prefix('v1')->middleware('auth:sanctum')->controller(\App\Http\Controllers\Api\NotificationController::class)->group(function () {
    Route::get('/notifications', 'index');
    Route::patch('/notifications/{notification}/read', 'markAsRead')->whereNumber('notification');
    Route::post('/notifications/read-all', 'markAllAsRead');
});


// Transferts : consultation et refus
Route::prefix('v1')->middleware('auth:sanctum')->controller(\App\Http\Controllers\Api\PlayerAssignmentController::class)->group(function () {
    Route::get('/transfers', 'indexTransfers');
    Route::post('/transfers/{transfer}/reject', 'rejectTransfer');
});
