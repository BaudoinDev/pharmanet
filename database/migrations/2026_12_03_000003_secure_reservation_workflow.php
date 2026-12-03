<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['ventes', 'ordonnances'] as $name) {
            if (DB::table($name)->whereNotNull('reservation_id')->groupBy('reservation_id')->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Réconcilier les doublons de '.$name.' avant cette migration.');
            }
        }
        Schema::table('reservations', function (Blueprint $table) {
            $table->uuid('checkout_token')->nullable()->unique();
            $table->string('checkout_fingerprint', 64)->nullable();
            $table->timestamp('stock_reserved_at')->nullable();
            $table->timestamp('stock_released_at')->nullable();
            $table->foreignId('retiree_par_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('ordonnances', function (Blueprint $table) {
            $table->unique('reservation_id', 'ordonnances_reservation_unique');
            $table->foreignId('revue_par_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('ventes', function (Blueprint $table) {
            $table->unique('reservation_id', 'ventes_reservation_unique');
            $table->string('mode_paiement', 20)->change();
            $table->unsignedBigInteger('utilisateur_id')->nullable()->change();
            $table->foreignId('enregistre_par_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Ne pas supprimer l'attribution de ventes réelles au compte web.
        if (DB::table('ventes')->whereNull('utilisateur_id')->exists()) {
            throw new RuntimeException('Conserver la migration : des ventes utilisent une attribution au compte web.');
        }
        Schema::table('ventes', function (Blueprint $table) {
            $table->dropUnique('ventes_reservation_unique');
            $table->dropConstrainedForeignId('enregistre_par_user_id');
            $table->unsignedBigInteger('utilisateur_id')->nullable(false)->change();
        });
        Schema::table('ordonnances', function (Blueprint $table) {
            $table->dropUnique('ordonnances_reservation_unique');
            $table->dropConstrainedForeignId('revue_par_user_id');
        });
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('retiree_par_user_id');
            $table->dropUnique(['checkout_token']);
            $table->dropColumn(['stock_reserved_at', 'stock_released_at', 'checkout_token', 'checkout_fingerprint']);
        });
    }
};
