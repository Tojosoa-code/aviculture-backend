<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LotController;
use App\Http\Controllers\Api\IntrantController;
use App\Http\Controllers\Api\MouvementStockController;
use App\Http\Controllers\Api\VaccinationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\TableauDeBordController;
use App\Http\Controllers\Api\DepenseController;
use App\Http\Controllers\Api\RecetteController;
use App\Http\Controllers\Api\ActiviteController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\BatimentController;
use App\Http\Controllers\Api\UtilisateurController;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/lots', [LotController::class, 'index']);
    Route::get('/lots/{lot}', [LotController::class, 'show']);
    Route::post('/lots', [LotController::class, 'store']);
    Route::get('/intrants', [IntrantController::class, 'index']);
    Route::get('/intrants/{intrant}/mouvements', [MouvementStockController::class, 'index']);
    Route::post('/intrants/{intrant}/mouvements', [MouvementStockController::class, 'store']);
    Route::get('/lots/{lot}/vaccinations', [VaccinationController::class, 'index']);
    Route::post('/lots/{lot}/vaccinations', [VaccinationController::class, 'store']);
    Route::post('/vaccinations/{vaccination}/realiser', [VaccinationController::class, 'realiser']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/tableau-de-bord', TableauDeBordController::class);
    Route::get('/depenses', [DepenseController::class, 'index']);
    Route::post('/depenses', [DepenseController::class, 'store']);
    Route::get('/recettes', [RecetteController::class, 'index']);
    Route::post('/recettes', [RecetteController::class, 'store']);
    Route::get('/lots/{lot}/activites', [ActiviteController::class, 'index']);
    Route::post('/lots/{lot}/activites', [ActiviteController::class, 'store']);
    Route::get('/lots/{lot}/productions', [ProductionController::class, 'index']);
    Route::post('/lots/{lot}/productions', [ProductionController::class, 'store']);
    Route::get('/batiments', [BatimentController::class, 'index']);
    Route::post('/batiments', [BatimentController::class, 'store']);
    Route::patch('/batiments/{batiment}', [BatimentController::class, 'update']);
    Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
    Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
    Route::patch('/utilisateurs/{user}', [UtilisateurController::class, 'update']);
});

require __DIR__.'/registre.php';
