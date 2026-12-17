<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            // Ce qui a été réellement fait : on le garde pour pouvoir le signer.
            $table->foreignId('exploitation_id')->nullable()->constrained();
            $table->foreignId('realisee_par')->nullable()->constrained('users');
            $table->decimal('quantite_utilisee', 10, 2)->nullable();

            // Le maillon de la chaîne : numéro, empreinte du maillon précédent, empreinte, signature.
            $table->unsignedInteger('rang')->nullable();
            $table->char('empreinte_precedente', 64)->nullable();
            $table->char('empreinte', 64)->nullable();
            $table->char('signature', 64)->nullable();

            // Dans une ferme, deux maillons ne peuvent jamais avoir le même rang.
            $table->unique(['exploitation_id', 'rang']);
        });
    }

    public function down(): void
    {
        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropForeign(['exploitation_id']);
            $table->dropForeign(['realisee_par']);
        });

        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropUnique(['exploitation_id', 'rang']);
            $table->dropColumn([
                'exploitation_id', 'realisee_par', 'quantite_utilisee',
                'rang', 'empreinte_precedente', 'empreinte', 'signature',
            ]);
        });
    }
};
