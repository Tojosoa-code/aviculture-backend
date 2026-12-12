<?php

namespace App\Services;

use App\Models\Depense;
use App\Models\Recette;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function enregistrerDepense(User $user, array $data): Depense
    {
        $depense = $user->exploitation->depenses()->create($data);

        DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));

        return $depense;
    }

    public function enregistrerRecette(User $user, array $data): Recette
    {
        $recette = Recette::create($data);

        DB::afterCommit(fn () => $this->dashboard->invalider($user->exploitation_id));

        return $recette;
    }
}
