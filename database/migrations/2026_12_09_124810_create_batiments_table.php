<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batiments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained();
            $table->string('code');
            $table->string('nom');
            $table->unsignedInteger('capacite');
            $table->string('etat')->default('actif');
            $table->timestamps();

            $table->unique(['exploitation_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batiments');
    }
};
