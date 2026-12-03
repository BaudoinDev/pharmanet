<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacy = DB::table('reservations')->where('paiement_statut', 'PAYEE')->whereNotNull('kkiapay_transaction_id')->where('kkiapay_transaction_id', '<>', '');
        if ((clone $legacy)->select('kkiapay_transaction_id')->groupBy('kkiapay_transaction_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Des transactions payées sont réutilisées. Réconcilier les paiements existants avant cette migration.');
        }
        Schema::create('verified_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('transaction_id', 100)->unique();
            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('XOF');
            $table->uuid('reference')->nullable();
            $table->boolean('sandbox')->nullable();
            $table->timestamp('verified_at');
        });
        $legacy->orderBy('id')->chunkById(200, function ($reservations) {
            foreach ($reservations as $reservation) {
                DB::table('verified_payments')->insert([
                    'reservation_id' => $reservation->id,
                    'transaction_id' => $reservation->kkiapay_transaction_id,
                    'amount' => $reservation->total,
                    'currency' => 'XOF',
                    'verified_at' => $reservation->paiement_date ?? $reservation->updated_at ?? now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verified_payments');
    }
};
