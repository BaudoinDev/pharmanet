<?php

namespace App\Services\Payments;

use App\Models\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConfirmPayment
{
    public function __construct(private KkiapayGateway $gateway) {}

    public function prepare(Reservation $reservation): array
    {
        $this->gateway->ensureConfigured();

        return DB::transaction(function () use ($reservation) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $this->assertPayable($locked);
            app(\App\Services\Reservations\ReservationWorkflow::class)->preparePayment($locked);
            $amount = $this->gateway->amount($locked->total);
            if (! $locked->paiement_reference) {
                $locked->forceFill(['paiement_reference' => (string) Str::uuid()])->save();
            }

            return ['amount' => $amount, 'currency' => 'XOF', 'data' => json_encode([
                'reservation_id' => $locked->id, 'payment_reference' => $locked->paiement_reference,
            ], JSON_THROW_ON_ERROR)];
        }, 3);
    }

    public function confirm(string $transactionId, ?int $expectedReservationId = null): Reservation
    {
        $verified = $this->gateway->verify($transactionId);
        abort_if($expectedReservationId !== null && $verified['reservation_id'] !== $expectedReservationId, 422, 'Le paiement ne correspond pas à cette réservation.');
        try {
            return DB::transaction(function () use ($verified) {
                $reservation = Reservation::lockForUpdate()->findOrFail($verified['reservation_id']);
                abort_unless(is_string($reservation->paiement_reference) && hash_equals($reservation->paiement_reference, $verified['reference']), 422, 'La référence du paiement ne correspond pas.');
                abort_unless($this->gateway->amount($reservation->total) === $verified['amount'], 422, 'Le montant du paiement ne correspond pas.');
                $existing = DB::table('verified_payments')->where('transaction_id', $verified['transaction_id'])->first();
                abort_if($existing && (int) $existing->reservation_id !== $reservation->id, 409, 'Cette transaction est déjà utilisée.');
                if ($reservation->estPayee()) {
                    abort_unless($existing && $reservation->kkiapay_transaction_id === $verified['transaction_id'], 409, 'La réservation est déjà payée.');

                    return $reservation;
                }
                $this->assertPayable($reservation);
                app(\App\Services\Reservations\ReservationWorkflow::class)->preparePayment($reservation);
                DB::table('verified_payments')->insert([
                    'reservation_id' => $reservation->id, 'transaction_id' => $verified['transaction_id'],
                    'amount' => $verified['amount'], 'currency' => 'XOF', 'reference' => $verified['reference'],
                    'sandbox' => (bool) config('services.kkiapay.sandbox'), 'verified_at' => now(),
                ]);
                $reservation->forceFill([
                    'paiement_statut' => Reservation::PAIEMENT_PAYEE,
                    'kkiapay_transaction_id' => $verified['transaction_id'], 'paiement_date' => now(),
                ])->save();
                app(\App\Services\Reservations\ReservationJournal::class)->record($reservation, 'payment_confirmed', source: 'payment');

                return $reservation;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            abort(409, 'Ce paiement a déjà été traité. Rechargez la réservation.');
        }
    }

    private function assertPayable(Reservation $reservation): void
    {
        abort_unless($reservation->statut === Reservation::STATUT_PRETE && ! $reservation->estPayee() && $reservation->date_limite_retrait->isFuture(), 422, 'Cette réservation ne peut pas être payée.');
        abort_unless($reservation->pharmacie?->statut === 'acceptee' && $reservation->client?->user?->status === 'actif', 403, 'Le paiement de cette réservation est désactivé.');
    }
}
