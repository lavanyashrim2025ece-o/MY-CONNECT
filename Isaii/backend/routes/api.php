<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::get('/dashboard', [DashboardController::class, 'summary']);

    Route::get('/leads', [LeadController::class, 'index']);
    Route::get('/leads/{lead}', [LeadController::class, 'show']);
    Route::post('/leads', [LeadController::class, 'store']);
    Route::put('/leads/{id}', [LeadController::class, 'update']);
    Route::delete('/leads/{id}', [LeadController::class, 'destroy']);
    Route::post('/leads/import', [LeadController::class, 'import']);

    Route::get('/branches', [OrganizationController::class, 'branches']);
    Route::post('/branches', [OrganizationController::class, 'storeBranch']);
    Route::put('/branches/{branch}', [OrganizationController::class, 'updateBranch']);
    Route::delete('/branches/{branch}', [OrganizationController::class, 'destroyBranch']);
    Route::get('/teams', [OrganizationController::class, 'teams']);
    Route::post('/teams', [OrganizationController::class, 'storeTeam']);
    Route::put('/teams/{team}', [OrganizationController::class, 'updateTeam']);
    Route::delete('/teams/{team}', [OrganizationController::class, 'destroyTeam']);
    Route::get('/users', [OrganizationController::class, 'users']);
    Route::post('/users', [OrganizationController::class, 'storeUser']);
    Route::put('/users/{member}', [OrganizationController::class, 'updateUser']);
    Route::delete('/users/{member}', [OrganizationController::class, 'destroyUser']);

    Route::get('/follow-ups', [FollowUpController::class, 'index']);
    Route::post('/follow-ups', [FollowUpController::class, 'store']);
    Route::put('/follow-ups/{followUp}', [FollowUpController::class, 'update']);
    Route::delete('/follow-ups/{followUp}', [FollowUpController::class, 'destroy']);

    Route::get('/calls', [CallController::class, 'index']);
    Route::post('/calls/complete', [CallController::class, 'complete']);
});
