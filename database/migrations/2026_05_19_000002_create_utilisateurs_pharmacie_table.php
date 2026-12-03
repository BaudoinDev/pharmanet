<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilisateurs_pharmacie', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacie_id')->constrained()->cascadeOnDelete();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('email', 255)->unique();
            $table->string('password', 255);
            $table->enum('role', ['TITULAIRE', 'ADJOINT', 'PREPARATEUR', 'CAISSIER']);
            $table->enum('statut', ['ACTIF', 'INACTIF'])->default('ACTIF');
            $table->rememberToken();
            $table->timestamps();

            $table->index('pharmacie_id');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateurs_pharmacie');
    }
};
