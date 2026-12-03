<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop the commande_id FK before renaming columns/tables
        Schema::table('ligne_commandes', function (Blueprint $table) {
            $table->dropForeign(['commande_id']);
        });

        // 2. Rename table
        Schema::rename('ligne_commandes', 'detail_reservations');

        // 3. Rename the column
        Schema::table('detail_reservations', function (Blueprint $table) {
            $table->renameColumn('commande_id', 'reservation_id');
        });

        // 4. Add new FK + columns
        Schema::table('detail_reservations', function (Blueprint $table) {
            $table->foreign('reservation_id')->references('id')->on('reservations')->onDelete('cascade');
            $table->string('nom_medicament', 255)->nullable()->after('medicament_id');
            $table->decimal('sous_total', 10, 2)->default(0)->after('prix_unitaire');
            $table->boolean('necessite_ordonnance')->default(false)->after('sous_total');
        });

        // 5. Populate from existing data
        DB::table('detail_reservations')->orderBy('id')->chunkById(200, function ($details) {
            $medicaments = DB::table('medicaments')->whereIn('id', $details->pluck('medicament_id'))->get()->keyBy('id');
            foreach ($details as $detail) {
                $medicament = $medicaments->get($detail->medicament_id);
                DB::table('detail_reservations')->where('id', $detail->id)->update([
                    'nom_medicament' => $medicament->nom,
                    'sous_total' => $detail->quantite * $detail->prix_unitaire,
                    'necessite_ordonnance' => $medicament->prescription_obligatoire,
                ]);
            }
        });

        // 6. Make nom_medicament non-nullable
        Schema::table('detail_reservations', function (Blueprint $table) {
            $table->string('nom_medicament', 255)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('detail_reservations', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropColumn(['nom_medicament', 'sous_total', 'necessite_ordonnance']);
        });

        Schema::table('detail_reservations', function (Blueprint $table) {
            $table->renameColumn('reservation_id', 'commande_id');
        });

        Schema::rename('detail_reservations', 'ligne_commandes');

        Schema::table('ligne_commandes', function (Blueprint $table) {
            $table->foreign('commande_id')->references('id')->on('reservations')->onDelete('cascade');
        });
    }
};
