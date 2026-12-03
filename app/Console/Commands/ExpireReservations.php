<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\Reservations\ReservationWorkflow;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'reservations:expire';
    protected $description = 'Expirer les réservations impayées et libérer uniquement le stock effectivement réservé';

    public function handle(ReservationWorkflow $workflow): int
    {
        $expired = 0;
        $failed = 0;
        Reservation::expirees()->where(fn ($q) => $q->whereNull('paiement_statut')->orWhere('paiement_statut', '<>', 'PAYEE'))->select('id')->chunkById(200, function ($rows) use ($workflow, &$expired, &$failed) {
            foreach ($rows as $row) {
                try {
                    if ($workflow->expire($row->id)) $expired++;
                } catch (\Throwable $exception) {
                    $failed++;
                    report($exception);
                    $this->error('Échec sur la réservation #'.$row->id.'. Consultez les journaux.');
                }
            }
        });
        $this->info($expired.' réservation(s) expirée(s), '.$failed.' erreur(s). Les réservations payées restent à rapprocher manuellement.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
