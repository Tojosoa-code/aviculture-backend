<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
  use RefreshDatabase;

  protected function setUp(): void
  {
    parent::setUp();

    $this->travelTo(Carbon::parse('2026-12-10 08:00:00'));
    $this->seed(DatabaseSeeder::class);
  }

  protected function connecte(string $email): User
  {
    $user = User::where('email', $email)->firstOrFail();
    Sanctum::actingAs($user);

    return $user;
  }

  protected function donneesLot(int $batimentId, int $effectif = 50): array
  {
    return [
      'batiment_id' => $batimentId,
      'nom' => 'Lot de test',
      'date_debut' => '2026-12-10',
      'date_fin_prevue' => '2027-01-20',
      'effectif_initial' => $effectif,
      'type_production' => 'chair',
    ];
  }
}
