<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batiment_id')->constrained();
            $table->string('nom');
            $table->date('date_debut');
            $table->date('date_fin_prevue');
            $table->unsignedInteger('effectif_initial');
            $table->string('type_production')->default('chair');
            $table->string('statut')->default('en_cours');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lots');
    }
};
