<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('paiement_statut', 20)->nullable()->after('statut'); // PENDING | PAYEE | ECHOUEE
            $table->string('kkiapay_transaction_id', 100)->nullable()->after('paiement_statut');
            $table->timestamp('paiement_date')->nullable()->after('kkiapay_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['paiement_statut', 'kkiapay_transaction_id', 'paiement_date']);
        });
    }
};
