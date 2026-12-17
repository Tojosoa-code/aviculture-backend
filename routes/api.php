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
    Route::patch('/lots/{lot}/cloturer', [LotController::class, 'cloturer']);
    Route::get('/intrants', [IntrantController::class, 'index']);
    Route::patch('/intrants/{intrant}', [IntrantController::class, 'update']);
    Route::delete('/intrants/{intrant}', [IntrantController::class, 'destroy']);
    Route::get('/intrants/{intrant}/mouvements', [MouvementStockController::class, 'index']);
    Route::post('/intrants/{intrant}/mouvements', [MouvementStockController::class, 'store']);
    Route::get('/lots/{lot}/vaccinations', [VaccinationController::class, 'index']);
    Route::post('/lots/{lot}/vaccinations', [VaccinationController::class, 'store']);
    Route::post('/vaccinations/{vaccination}/realiser', [VaccinationController::class, 'realiser']);
    Route::patch('/vaccinations/{vaccination}/annuler', [VaccinationController::class, 'annuler']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/tableau-de-bord', TableauDeBordController::class);
    Route::get('/depenses', [DepenseController::class, 'index']);
    Route::post('/depenses', [DepenseController::class, 'store']);
    Route::patch('/depenses/{depense}/annuler', [DepenseController::class, 'annuler']);
    Route::get('/recettes', [RecetteController::class, 'index']);
    Route::post('/recettes', [RecetteController::class, 'store']);
    Route::patch('/recettes/{recette}/annuler', [RecetteController::class, 'annuler']);
    Route::get('/lots/{lot}/activites', [ActiviteController::class, 'index']);
    Route::post('/lots/{lot}/activites', [ActiviteController::class, 'store']);
    Route::patch('/activites/{activite}/annuler', [ActiviteController::class, 'annuler']);
    Route::get('/lots/{lot}/productions', [ProductionController::class, 'index']);
    Route::post('/lots/{lot}/productions', [ProductionController::class, 'store']);
    Route::patch('/productions/{production}/annuler', [ProductionController::class, 'annuler']);
    Route::get('/batiments', [BatimentController::class, 'index']);
    Route::post('/batiments', [BatimentController::class, 'store']);
    Route::patch('/batiments/{batiment}', [BatimentController::class, 'update']);
    Route::delete('/batiments/{batiment}', [BatimentController::class, 'destroy']);
    Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
    Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
    Route::patch('/utilisateurs/{user}', [UtilisateurController::class, 'update']);
});

require __DIR__.'/registre.php';
