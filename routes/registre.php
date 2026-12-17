<?php

use App\Http\Controllers\Api\RegistreVaccinationController;
use Illuminate\Support\Facades\Route;

// Inclus à la fin de routes/api.php : require __DIR__.'/registre.php';
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/registre-vaccinations', [RegistreVaccinationController::class, 'index']);
    Route::get('/registre-vaccinations/verification', [RegistreVaccinationController::class, 'verification']);
});
