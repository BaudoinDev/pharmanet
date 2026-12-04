<?php

namespace App\Services\Reservations;

use App\Models\Reservation;
use App\Models\ReservationAlert;
use App\Models\ReservationEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

class ReservationJournal
{
    public function record(Reservation $reservation, string $kind, ?User $actor = null, string $source = 'system'): ReservationEvent
    {
        if (DB::transactionLevel() < 1 || ! isset(ReservationEvent::LABELS[$kind])) {
            throw new LogicException('Les événements doivent être reconnus et enregistrés dans la transaction métier.');
        }
        $event = ReservationEvent::create([
            'reservation_id' => $reservation->id, 'actor_id' => $actor?->id,
            'actor_role' => $actor?->role ?? $source, 'kind' => $kind,
            'reservation_status' => $reservation->statut, 'created_at' => now(),
        ]);
        $reservation->loadMissing(['client.user', 'pharmacie.user']);
        $recipients = collect([$reservation->client?->user, $reservation->pharmacie?->user])->filter()->unique('id');
        foreach ($recipients as $recipient) {
            if ($recipient->id !== $actor?->id && Gate::forUser($recipient)->allows('view', $reservation)) {
                ReservationAlert::create(['reservation_event_id' => $event->id, 'user_id' => $recipient->id, 'created_at' => $event->created_at]);
            }
        }

        return $event;
    }
}
