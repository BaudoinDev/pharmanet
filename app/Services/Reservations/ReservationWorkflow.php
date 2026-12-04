<?php

namespace App\Services\Reservations;

use App\Models\Client;
use App\Models\Medicament;
use App\Models\Ordonnance;
use App\Models\Pharmacie;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationWorkflow
{
    public function __construct(private ReservationJournal $journal) {}

    public function create(Client $client, array $data, ?string $document = null): Reservation
    {
        return DB::transaction(function () use ($client, $data, $document) {
            DB::table('clients')->where('id', $client->id)->lockForUpdate()->first();
            $token = $data['request_token'] ?? (string) Str::uuid();
            $fingerprint = hash('sha256', json_encode([$data['pharmacie_id'], $data['medicaments'], $data['commentaire'] ?? null, $document ? hash('sha256', Storage::disk('private_documents')->get($document)) : null], JSON_THROW_ON_ERROR));
            $existing = Reservation::withTrashed()->where('checkout_token', $token)->lockForUpdate()->first();
            if ($existing) {
                $this->check(! $existing->trashed() && $existing->client_id === $client->id && hash_equals($existing->checkout_fingerprint, $fingerprint), 'reservation', 'Cette demande a déjà été utilisée avec un autre contenu. Modifiez le panier pour recommencer.');

                return $existing;
            }
            $pharmacy = Pharmacie::whereKey($data['pharmacie_id'])->where('statut', 'acceptee')->firstOrFail();
            $items = collect($data['medicaments'])->sortBy('id')->values();
            $reservation = Reservation::create([
                'client_id' => $client->id, 'pharmacie_id' => $pharmacy->id,
                'numero_reservation' => Reservation::genererNumero(), 'code_retrait' => Reservation::genererCodeRetrait(),
                'date_reservation' => now(), 'date_limite_retrait' => now()->addHours($document ? 48 : 24),
                'statut' => 'EN_ATTENTE', 'mode_retrait' => 'PHARMACIE', 'commentaire' => $data['commentaire'] ?? null,
            ]);
            $total = 0;
            foreach ($items as $item) {
                $stock = $this->stock($pharmacy->id, (int) $item['id']);
                $medicine = Medicament::findOrFail($item['id']);
                $this->check($stock && $stock->stock >= $item['quantite'], 'medicaments', 'Stock insuffisant ou médicament absent de cette pharmacie.');
                $this->check(! $medicine->prescription_obligatoire || $document, 'ordonnance', 'Joignez une ordonnance pour les médicaments qui la nécessitent.');
                $this->check(preg_match('/\A[0-9]{1,8}(?:\.0{1,2})?\z/', (string) $stock->prix) && (int) $stock->prix > 0, 'medicaments', 'Le prix doit être renseigné en FCFA entiers par la pharmacie.');
                $subtotal = (int) $stock->prix * (int) $item['quantite'];
                $total += $subtotal;
                $this->check($total <= 99999999, 'medicaments', 'Le montant de la réservation est trop élevé.');
                $reservation->details()->create([
                    'medicament_id' => $medicine->id, 'nom_medicament' => $medicine->nom,
                    'quantite' => $item['quantite'], 'prix_unitaire' => $stock->prix, 'sous_total' => $subtotal,
                    'necessite_ordonnance' => $medicine->prescription_obligatoire,
                ]);
                DB::table('medicament_pharmacie')->where('id', $stock->id)->decrement('stock', $item['quantite'], ['updated_at' => now()]);
            }
            if ($document) {
                $reservation->ordonnance()->create(['client_id' => $client->id, 'fichier_path' => $document, 'statut' => 'EN_ATTENTE']);
            }
            $reservation->forceFill(['checkout_token' => $token, 'checkout_fingerprint' => $fingerprint, 'sous_total' => $total, 'total' => $total, 'stock_reserved_at' => now()])->save();
            $this->journal->record($reservation, 'created', $client->user);

            return $reservation;
        }, 3);
    }

    public function transition(Reservation $reservation, User $actor, string $target): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $target) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
            Gate::forUser($actor)->authorize('update', $locked);
            $this->active($locked);
            $expected = ['CONFIRMEE' => 'EN_ATTENTE', 'PRETE' => 'CONFIRMEE'][$target];
            if ($locked->statut === $target) {
                return $locked;
            }
            $this->check($locked->statut === $expected, 'reservation', 'Cette transition n’est plus disponible. Rechargez la réservation.');
            if ($target === 'PRETE') {
                $this->prescription($locked);
            }
            $this->reserveLegacyStock($locked);
            $locked->update(['statut' => $target]);
            $this->journal->record($locked, $target === 'PRETE' ? 'ready' : 'confirmed', $actor);

            return $locked;
        }, 3);
    }

    public function cancel(Reservation $reservation, User $actor, string $reason): void
    {
        DB::transaction(function () use ($reservation, $actor, $reason) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
            Gate::forUser($actor)->authorize('cancel', $locked);
            if ($locked->statut === 'ANNULEE') {
                return;
            }
            $this->check($locked->peutEtreAnnulee(), 'reservation', 'Cette réservation ne peut plus être annulée.');
            $this->release($locked);
            $locked->update(['statut' => 'ANNULEE', 'motif_annulation' => $reason]);
            $this->journal->record($locked, 'cancelled', $actor);
        }, 3);
    }

    public function expire(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $locked = Reservation::lockForUpdate()->find($id);
            if (! $locked || ! $locked->estExpiree()) {
                return false;
            }
            // Un paiement acquis conserve son stock pour rapprochement humain.
            if ($locked->estPayee()) {
                return false;
            }
            $this->release($locked);
            $locked->update(['statut' => 'EXPIREE']);
            $this->journal->record($locked, 'expired');

            return true;
        }, 3);
    }

    public function complete(Reservation $reservation, User $actor, string $code, ?string $mode): Vente
    {
        return DB::transaction(function () use ($reservation, $actor, $code, $mode) {
            $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
            Gate::forUser($actor)->authorize('update', $locked);
            $this->check(hash_equals($locked->code_retrait, trim($code)), 'code_retrait', 'Le code de retrait est incorrect.');
            if ($locked->statut === 'RETIREE') {
                $existingSale = Vente::where('reservation_id', $locked->id)->lockForUpdate()->first();
                if ($existingSale) {
                    return $existingSale;
                }
            }
            $this->check($locked->statut === 'PRETE', 'reservation', 'La réservation doit être prête avant le retrait.');
            $this->active($locked);
            $this->prescription($locked);
            $this->reserveLegacyStock($locked);
            if (! $locked->estPayee()) {
                $this->check(in_array($mode, ['ESPECES', 'CARTE', 'MOBILE_MONEY'], true), 'mode_paiement', 'Choisissez un mode de paiement sur place.');
            }
            $sale = Vente::create([
                'pharmacie_id' => $locked->pharmacie_id, 'client_id' => $locked->client_id, 'reservation_id' => $locked->id,
                'numero_ticket' => Vente::genererNumeroTicket(), 'date_vente' => now(), 'montant_total' => $locked->total,
                'mode_paiement' => $locked->estPayee() ? 'KKIAPAY' : $mode,
                'enregistre_par_user_id' => $actor->id,
            ]);
            $locked->forceFill(['statut' => 'RETIREE', 'date_retrait' => now(), 'retiree_par_user_id' => $actor->id])->save();
            $this->journal->record($locked, 'collected', $actor);

            return $sale;
        }, 3);
    }

    public function review(Ordonnance $prescription, User $actor, array $data): void
    {
        DB::transaction(function () use ($prescription, $actor, $data) {
            $reservation = Reservation::lockForUpdate()->findOrFail($prescription->reservation_id);
            Gate::forUser($actor)->authorize('update', $reservation);
            $this->active($reservation);
            $this->check(in_array($reservation->statut, ['EN_ATTENTE', 'CONFIRMEE'], true) && ! $reservation->estPayee(), 'ordonnance', 'Cette ordonnance ne peut plus être modifiée.');
            $locked = Ordonnance::lockForUpdate()->findOrFail($prescription->id);
            $this->check($locked->statut === 'EN_ATTENTE' || ($locked->statut === 'VALIDEE' && ! $locked->estValide()), 'ordonnance', 'Cette ordonnance a déjà été traitée.');
            if ($data['statut'] === 'VALIDEE') {
                $this->check(Storage::disk('private_documents')->exists($locked->fichier_path), 'ordonnance', 'Le document est absent. Demandez au client de le transmettre à nouveau.');
            }
            $locked->forceFill([
                'statut' => $data['statut'], 'motif_refus' => $data['statut'] === 'REFUSEE' ? $data['motif_refus'] : null,
                'nom_medecin' => $data['nom_medecin'] ?? null, 'date_prescription' => $data['date_prescription'] ?? null,
                'validite_jours' => $data['validite_jours'] ?? 90, 'revue_par_user_id' => $actor->id, 'date_validation' => now(),
            ])->save();
            $this->check($data['statut'] !== 'VALIDEE' || ! $locked->estExpiree(), 'date_prescription', 'Cette ordonnance est expirée.');
            $this->journal->record($reservation, $data['statut'] === 'VALIDEE' ? 'prescription_approved' : 'prescription_rejected', $actor);
        }, 3);
    }

    // Appelé uniquement avec la réservation verrouillée, dans la transaction du paiement.
    public function preparePayment(Reservation $reservation): void
    {
        $this->prescription($reservation);
        $this->reserveLegacyStock($reservation);
    }

    private function active(Reservation $reservation): void
    {
        $this->check($reservation->estPayee() || $reservation->date_limite_retrait->isFuture(), 'reservation', 'Le délai de retrait est dépassé.');
        $this->check($reservation->pharmacie?->statut === 'acceptee', 'reservation', 'La pharmacie n’est plus active.');
    }

    private function prescription(Reservation $reservation): void
    {
        $details = $reservation->details()->with('medicament')->get();
        $this->check($details->isNotEmpty(), 'reservation', 'La réservation ne contient aucun médicament.');
        if (! $details->contains(fn ($line) => $line->necessite_ordonnance || $line->medicament?->prescription_obligatoire)) {
            return;
        }
        $document = $reservation->ordonnance()->first();
        $this->check($document && $document->estValide() && ! $document->estExpiree(), 'ordonnance', 'Une ordonnance valide et approuvée par la pharmacie est obligatoire.');
        $this->check(Storage::disk('private_documents')->exists($document->fichier_path), 'ordonnance', 'Le fichier de l’ordonnance est absent.');
    }

    private function reserveLegacyStock(Reservation $reservation): void
    {
        $this->check(! $reservation->stock_released_at, 'reservation', 'Le stock de cette réservation a déjà été libéré.');
        if ($reservation->stock_reserved_at) {
            return;
        }
        $lines = $reservation->details()->selectRaw('medicament_id, SUM(quantite) as quantity')->groupBy('medicament_id')->orderBy('medicament_id')->get();
        $this->check($lines->isNotEmpty(), 'reservation', 'La réservation ne contient aucun médicament.');
        foreach ($lines as $line) {
            $stock = $this->stock($reservation->pharmacie_id, $line->medicament_id);
            $this->check($line->quantity > 0 && $stock && $stock->stock >= $line->quantity, 'medicaments', 'Stock insuffisant pour cette réservation historique.');
            DB::table('medicament_pharmacie')->where('id', $stock->id)->decrement('stock', $line->quantity, ['updated_at' => now()]);
        }
        $reservation->forceFill(['stock_reserved_at' => now()])->save();
    }

    private function release(Reservation $reservation): void
    {
        if (! $reservation->stock_reserved_at || $reservation->stock_released_at) {
            return;
        }
        foreach ($reservation->details()->orderBy('medicament_id')->get() as $line) {
            $stock = $this->stock($reservation->pharmacie_id, $line->medicament_id);
            $this->check($stock !== null, 'stock', 'Stock introuvable : rapprochez cette réservation avant de la clôturer.');
            DB::table('medicament_pharmacie')->where('id', $stock->id)->increment('stock', $line->quantite, ['updated_at' => now()]);
        }
        $reservation->forceFill(['stock_released_at' => now()])->save();
    }

    private function stock(int $pharmacyId, int $medicineId): ?object
    {
        return DB::table('medicament_pharmacie')->where('pharmacie_id', $pharmacyId)->where('medicament_id', $medicineId)->lockForUpdate()->first();
    }

    private function check(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
