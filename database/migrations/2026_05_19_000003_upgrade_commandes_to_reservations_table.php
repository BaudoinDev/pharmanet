<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->string('statut', 50)->default('EN_ATTENTE')->change();
        });

        DB::table('commandes')->update(['statut' => DB::raw("CASE statut
            WHEN 'en_attente' THEN 'EN_ATTENTE'
            WHEN 'validee' THEN 'CONFIRMEE'
            WHEN 'refusee' THEN 'ANNULEE'
            WHEN 'livree' THEN 'RETIREE'
            ELSE 'EN_ATTENTE' END")]);

        Schema::rename('commandes', 'reservations');
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('numero_reservation', 50)->nullable();
            $table->string('code_retrait', 20)->nullable();
            $table->dateTime('date_reservation')->nullable();
            $table->dateTime('date_limite_retrait')->nullable();
            $table->dateTime('date_retrait')->nullable();
            $table->string('mode_retrait', 20)->default('PHARMACIE');
            $table->decimal('sous_total', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->string('recu_pdf_path')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->text('commentaire')->nullable();
            $table->text('motif_annulation')->nullable();
            $table->unsignedBigInteger('retiree_par')->nullable();
            $table->softDeletes();
        });

        DB::table('reservations')->orderBy('id')->chunkById(200, function ($reservations) {
            foreach ($reservations as $reservation) {
                $date = Carbon::parse($reservation->created_at);
                DB::table('reservations')->where('id', $reservation->id)->update([
                    'total' => $reservation->montant_total,
                    'sous_total' => $reservation->montant_total,
                    'date_reservation' => $date->toDateTimeString(),
                    'date_limite_retrait' => $date->copy()->addHours(48)->toDateTimeString(),
                    'numero_reservation' => 'RES-'.$date->year.'-'.str_pad($reservation->id, 5, '0', STR_PAD_LEFT),
                    'code_retrait' => 'R-'.str_pad($reservation->id, 5, '0', STR_PAD_LEFT),
                ]);
            }
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->string('numero_reservation', 50)->nullable(false)->change();
            $table->string('code_retrait', 20)->nullable(false)->change();
            $table->dateTime('date_reservation')->nullable(false)->change();
            $table->dateTime('date_limite_retrait')->nullable(false)->change();
            $table->enum('statut', ['EN_ATTENTE', 'CONFIRMEE', 'PRETE', 'RETIREE', 'ANNULEE', 'EXPIREE'])->default('EN_ATTENTE')->change();
            $table->unique('numero_reservation', 'reservations_numero_unique');
            $table->index('statut', 'reservations_statut_idx');
            $table->index('date_limite_retrait', 'reservations_date_limite_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique('reservations_numero_unique');
            $table->dropIndex('reservations_statut_idx');
            $table->dropIndex('reservations_date_limite_idx');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'numero_reservation', 'code_retrait', 'date_reservation',
                'date_limite_retrait', 'date_retrait', 'mode_retrait',
                'sous_total', 'total', 'recu_pdf_path', 'qr_code_path',
                'commentaire', 'motif_annulation', 'retiree_par',
            ]);
            $table->string('statut', 50)->default('en_attente')->change();
        });

        DB::table('reservations')->update(['statut' => DB::raw("CASE statut
            WHEN 'EN_ATTENTE' THEN 'en_attente'
            WHEN 'CONFIRMEE' THEN 'validee'
            WHEN 'ANNULEE' THEN 'refusee'
            WHEN 'RETIREE' THEN 'livree'
            ELSE 'en_attente' END")]);

        Schema::table('reservations', function (Blueprint $table) {
            $table->enum('statut', ['en_attente', 'validee', 'refusee', 'livree'])->default('en_attente')->change();
        });
        Schema::rename('reservations', 'commandes');
    }
};
