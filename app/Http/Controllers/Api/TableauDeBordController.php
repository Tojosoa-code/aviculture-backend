<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class TableauDeBordController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        $user = $request->user();
        $stats = $dashboard->statistiques($user->exploitation_id);

        if (! $user->hasRole(Role::Administrateur, Role::Responsable)) {
            unset($stats['finances'], $stats['marge_par_lot'], $stats['tendance_mensuelle']);
        }

        return response()->json($stats);
    }
}
