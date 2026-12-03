<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireReservations extends Command
{
    protected $signature   = 'reservations:expire';
    protected $description = 'Expire les réservations non retirées dans le délai imparti';

    public function handle(): void
    {
        $reservations = Reservation::expirees()->with(['details', 'pharmacie'])->get();

        foreach ($reservations as $reservation) {
            DB::beginTransaction();
            try {
                $reservation->marquerExpiree();

                // Remettre le stock disponible
                foreach ($reservation->details as $detail) {
                    $reservation->pharmacie->medicaments()
                        ->wherePivot('medicament_id', $detail->medicament_id)
                        ->first()?->pharmacies()
                        ->updateExistingPivot($reservation->pharmacie_id, [
                            'stock' => DB::raw("stock + {$detail->quantite}")
                        ]);
                }

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->error("Erreur sur réservation #{$reservation->id} : {$e->getMessage()}");
            }
        }

        $this->info("✅ {$reservations->count()} réservation(s) expirée(s).");
    }
}
