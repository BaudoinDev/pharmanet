<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\DetailReservation;
use App\Models\Medicament;
use App\Models\Ordonnance;
use App\Models\Pharmacie;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ReservationController extends Controller
{
    private function client()
    {
        return Auth::user()->client;
    }

    public function index()
    {
        $reservations = $this->client()
            ->reservations()
            ->with(['pharmacie', 'details'])
            ->latest()
            ->paginate(10);

        return view('client.reservations.index', compact('reservations'));
    }

    public function show(Reservation $reservation)
    {
        $client = $this->client();

        abort_if($reservation->client_id !== $client->id, 403);

        $reservation->load(['pharmacie', 'details.medicament', 'ordonnance']);

        return view('client.reservations.show', compact('reservation'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'pharmacie_id'              => 'required|exists:pharmacies,id',
            'medicaments'               => 'required|array|min:1',
            'medicaments.*.id'          => 'required|exists:medicaments,id',
            'medicaments.*.quantite'    => 'required|integer|min:1|max:10',
            'ordonnance'                => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'commentaire'               => 'nullable|string|max:500',
        ]);

        $pharmacie = Pharmacie::where('id', $request->pharmacie_id)
            ->where('statut', 'acceptee')
            ->firstOrFail();

        $avecOrdonnance = $request->hasFile('ordonnance');

        DB::beginTransaction();
        try {
            $reservation = Reservation::create([
                'client_id'           => $this->client()->id,
                'pharmacie_id'        => $pharmacie->id,
                'numero_reservation'  => Reservation::genererNumero(),
                'code_retrait'        => Reservation::genererCodeRetrait(),
                'date_reservation'    => now(),
                'date_limite_retrait' => now()->addHours($avecOrdonnance ? 48 : 24),
                'statut'              => Reservation::STATUT_EN_ATTENTE,
                'mode_retrait'        => 'PHARMACIE',
                'commentaire'         => $request->commentaire,
            ]);

            $total = 0;

            foreach ($request->medicaments as $item) {
                $pivot = $pharmacie->medicaments()
                    ->wherePivot('medicament_id', $item['id'])
                    ->first();

                if (!$pivot) continue;

                $sousTotal = $pivot->pivot->prix * $item['quantite'];
                $total    += $sousTotal;

                DetailReservation::create([
                    'reservation_id'      => $reservation->id,
                    'medicament_id'       => $pivot->id,
                    'nom_medicament'      => $pivot->nom,
                    'quantite'            => $item['quantite'],
                    'prix_unitaire'       => $pivot->pivot->prix,
                    'sous_total'          => $sousTotal,
                    'necessite_ordonnance' => (bool) $pivot->prescription_obligatoire,
                ]);
            }

            $reservation->update(['sous_total' => $total, 'total' => $total]);

            if ($avecOrdonnance) {
                $path = $request->file('ordonnance')->store('ordonnances', 'public');

                Ordonnance::create([
                    'reservation_id' => $reservation->id,
                    'client_id'      => $this->client()->id,
                    'fichier_path'   => $path,
                    'statut'         => Ordonnance::STATUT_EN_ATTENTE,
                ]);
            }

            DB::commit();

            return redirect()
                ->route('client.reservations.show', $reservation)
                ->with('success', "Réservation {$reservation->numero_reservation} créée. Code de retrait : {$reservation->code_retrait}. À retirer avant le {$reservation->date_limite_retrait->format('d/m/Y à H:i')}.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la création de la réservation.');
        }
    }

    public function payer(Request $request, Reservation $reservation)
    {
        $client = $this->client();
        abort_if($reservation->client_id !== $client->id, 403);

        if ($reservation->statut !== Reservation::STATUT_PRETE) {
            return response()->json(['error' => 'La réservation n\'est pas encore prête.'], 422);
        }

        if ($reservation->estPayee()) {
            return response()->json(['error' => 'Cette réservation a déjà été payée.'], 422);
        }

        $transactionId = $request->input('transaction_id');
        if (!$transactionId) {
            return response()->json(['error' => 'Identifiant de transaction manquant.'], 422);
        }

        // Vérification côté serveur auprès de l'API KKiaPay
        $privateKey = config('services.kkiapay.private_key');
        $response = Http::withHeaders(['x-private-key' => $privateKey])
            ->get("https://api.kkiapay.me/api/v1/transactions/{$transactionId}/verify");

        \Illuminate\Support\Facades\Log::info('KKiaPay verify', [
            'transaction_id' => $transactionId,
            'http_status'    => $response->status(),
            'body'           => $response->body(),
        ]);

        if (!$response->successful()) {
            $reservation->update([
                'paiement_statut'         => Reservation::PAIEMENT_ECHOUEE,
                'kkiapay_transaction_id'  => $transactionId,
            ]);
            return response()->json(['error' => 'Impossible de vérifier le paiement (HTTP ' . $response->status() . ').'], 502);
        }

        $data = $response->json();

        // KKiaPay peut envelopper la réponse dans data.status ou la mettre directement dans status
        $status = $data['status'] ?? ($data['data']['status'] ?? '');

        $statutsSuccess = ['SUCCESS', 'COMPLETE', 'COMPLETED'];
        if (!in_array(strtoupper($status), $statutsSuccess)) {
            $reservation->update([
                'paiement_statut'         => Reservation::PAIEMENT_ECHOUEE,
                'kkiapay_transaction_id'  => $transactionId,
            ]);
            return response()->json(['error' => "Paiement non confirmé par KKiaPay (statut : {$status})."], 422);
        }

        // Vérifier que le montant correspond (tolérance 5 FCFA pour les frais/arrondis)
        $montantAttendu = (int) round($reservation->total);
        $montantRecu    = (int) ($data['amount'] ?? $data['data']['amount'] ?? 0);

        if ($montantRecu > 0 && abs($montantRecu - $montantAttendu) > 5) {
            $reservation->update([
                'paiement_statut'        => Reservation::PAIEMENT_ECHOUEE,
                'kkiapay_transaction_id' => $transactionId,
            ]);
            return response()->json(['error' => "Montant incorrect : attendu {$montantAttendu} FCFA, reçu {$montantRecu} FCFA."], 422);
        }

        $reservation->update([
            'paiement_statut'        => Reservation::PAIEMENT_PAYEE,
            'kkiapay_transaction_id' => $transactionId,
            'paiement_date'          => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Paiement confirmé !']);
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        $client = $this->client();
        abort_if($reservation->client_id !== $client->id, 403);

        if (!$reservation->peutEtreAnnulee()) {
            return back()->with('error', 'Cette réservation ne peut plus être annulée.');
        }

        $motif = $request->input('motif', 'Annulée par le client');
        $reservation->annuler($motif);

        return back()->with('success', 'Réservation annulée.');
    }
}
