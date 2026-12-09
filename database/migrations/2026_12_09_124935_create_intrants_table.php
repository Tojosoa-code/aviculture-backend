<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intrants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained();
            $table->string('nom');
            $table->string('categorie');
            $table->string('unite');
            $table->decimal('quantite_disponible', 10, 2)->default(0);
            $table->decimal('seuil_minimum', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['exploitation_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intrants');
    }
};
