<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lot_id')->constrained();
            $table->foreignId('intrant_id')->constrained();
            $table->foreignId('activite_id')->nullable()->constrained();
            $table->unsignedSmallInteger('age_prevu_jours');
            $table->date('date_limite');
            $table->date('date_realisee')->nullable();
            $table->string('statut')->default('prevu');
            $table->timestamps();

            $table->unique(['lot_id', 'intrant_id', 'age_prevu_jours']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccinations');
    }
};
