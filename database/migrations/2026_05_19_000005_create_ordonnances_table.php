<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordonnances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('fichier_path', 255);
            $table->string('nom_medecin', 150)->nullable();
            $table->date('date_prescription')->nullable();
            $table->integer('validite_jours')->default(90);
            $table->enum('statut', ['EN_ATTENTE', 'VALIDEE', 'REFUSEE'])->default('EN_ATTENTE');
            $table->text('motif_refus')->nullable();
            $table->unsignedBigInteger('validee_par')->nullable();
            $table->datetime('date_validation')->nullable();
            $table->timestamps();

            $table->foreign('validee_par')->references('id')->on('utilisateurs_pharmacie')->onDelete('set null');

            $table->index('reservation_id');
            $table->index('client_id');
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordonnances');
    }
};
