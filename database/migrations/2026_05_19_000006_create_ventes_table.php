<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('numero_ticket', 50)->unique();
            $table->datetime('date_vente')->useCurrent();
            $table->decimal('montant_total', 10, 2);
            $table->enum('mode_paiement', ['ESPECES', 'CARTE', 'MOBILE_MONEY']);
            $table->unsignedBigInteger('utilisateur_id');
            $table->timestamps();

            $table->foreign('utilisateur_id')->references('id')->on('utilisateurs_pharmacie')->onDelete('restrict');

            $table->index('pharmacie_id');
            $table->index('reservation_id');
            $table->index('date_vente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventes');
    }
};
