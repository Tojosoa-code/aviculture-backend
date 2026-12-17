<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('role');
        });

        Schema::table('intrants', function (Blueprint $table) {
            $table->boolean('actif')->default(true)->after('seuil_minimum');
        });

        foreach (['activites', 'productions', 'depenses', 'recettes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->timestamp('annulee_at')->nullable();
                $table->foreignId('annulee_par')->nullable()->constrained('users')->nullOnDelete();
                $table->text('motif_annulation')->nullable();
            });
        }

        Schema::table('mouvement_stocks', function (Blueprint $table) {
            $table->foreignId('annulation_de_id')->nullable()->constrained('mouvement_stocks')->nullOnDelete();
            $table->unique('annulation_de_id');
        });
    }

    public function down(): void
    {
        Schema::table('mouvement_stocks', function (Blueprint $table) {
            $table->dropUnique(['annulation_de_id']);
            $table->dropConstrainedForeignId('annulation_de_id');
        });

        foreach (['activites', 'productions', 'depenses', 'recettes'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('annulee_par');
                $table->dropColumn(['annulee_at', 'motif_annulation']);
            });
        }

        Schema::table('intrants', function (Blueprint $table) {
            $table->dropColumn('actif');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('actif');
        });
    }
};
