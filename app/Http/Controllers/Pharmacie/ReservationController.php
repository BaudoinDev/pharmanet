<?php

namespace App\Http\Controllers\Pharmacie;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Vente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    private function pharmacie()
    {
        return Auth::user()->pharmacie;
    }

    public function index(Request $request)
    {
        $pharmacie = $this->pharmacie();

        $query = $pharmacie->reservations()
            ->with(['client', 'details', 'ordonnance']);

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('numero_reservation', 'like', "%{$request->search}%")
                  ->orWhere('code_retrait', 'like', "%{$request->search}%")
                  ->orWhereHas('client', fn($cq) =>
                      $cq->where('nom', 'like', "%{$request->search}%")
                         ->orWhere('prenom', 'like', "%{$request->search}%")
                  );
            });
        }

        $reservations = $query->latest()->paginate(20);

        $counts = [
            'total'      => $pharmacie->reservations()->count(),
            'en_attente' => $pharmacie->reservations()->where('statut', 'EN_ATTENTE')->count(),
            'confirmee'  => $pharmacie->reservations()->where('statut', 'CONFIRMEE')->count(),
            'prete'      => $pharmacie->reservations()->where('statut', 'PRETE')->count(),
            'retiree'    => $pharmacie->reservations()->where('statut', 'RETIREE')->count(),
        ];

        return view('pharmacie.reservations.index', compact('pharmacie', 'reservations', 'counts'));
    }

    public function show(Reservation $reservation)
    {
        $pharmacie = $this->pharmacie();
        abort_if($reservation->pharmacie_id !== $pharmacie->id, 403);

        $reservation->load(['client', 'details.medicament', 'ordonnance', 'vente']);

        return view('pharmacie.reservations.show', compact('pharmacie', 'reservation'));
    }

    public function confirm(Reservation $reservation)
    {
        abort_if($reservation->pharmacie_id !== $this->pharmacie()->id, 403);

        if ($reservation->confirmer()) {
            return back()->with('success', "Réservation {$reservation->numero_reservation} confirmée.");
        }

        return back()->with('error', 'Impossible de confirmer cette réservation.');
    }

    public function markReady(Reservation $reservation)
    {
        abort_if($reservation->pharmacie_id !== $this->pharmacie()->id, 403);

        if ($reservation->marquerPrete()) {
            return back()->with('success', "Réservation {$reservation->numero_reservation} marquée comme prête.");
        }

        return back()->with('error', 'Impossible de marquer cette réservation comme prête.');
    }

    public function complete(Request $request, Reservation $reservation)
    {
        $pharmacie = $this->pharmacie();
        abort_if($reservation->pharmacie_id !== $pharmacie->id, 403);

        $request->validate([
            'mode_paiement' => 'required|in:ESPECES,CARTE,MOBILE_MONEY',
        ]);

        if ($reservation->statut !== Reservation::STATUT_PRETE) {
            return back()->with('error', 'La réservation doit être marquée "Prête" avant le retrait.');
        }

        // Le retrait par un utilisateur_pharmacie est optionnel (auth web actuel)
        // On utilise ici un utilisateur_pharmacie TITULAIRE de la pharmacie si disponible
        $staffUser = $pharmacie->utilisateurs()->where('statut', 'ACTIF')->first();

        if (!$staffUser) {
            return back()->with('error', 'Aucun membre du personnel actif trouvé pour enregistrer la vente.');
        }

        DB::beginTransaction();
        try {
            $reservation->marquerRetiree($staffUser->id);

            Vente::create([
                'pharmacie_id'   => $pharmacie->id,
                'client_id'      => $reservation->client_id,
                'reservation_id' => $reservation->id,
                'numero_ticket'  => Vente::genererNumeroTicket(),
                'montant_total'  => $reservation->total,
                'mode_paiement'  => $request->mode_paiement,
                'utilisateur_id' => $staffUser->id,
            ]);

            // Décrementer les stocks
            foreach ($reservation->details as $detail) {
                $pharmacie->medicaments()
                    ->wherePivot('medicament_id', $detail->medicament_id)
                    ->first()?->pharmacies()
                    ->updateExistingPivot($pharmacie->id, [
                        'stock' => DB::raw("GREATEST(0, stock - {$detail->quantite})")
                    ]);
            }

            DB::commit();

            return redirect()
                ->route('pharmacie.reservations.show', $reservation)
                ->with('success', 'Retrait finalisé. Ticket de vente créé.');

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Erreur lors de la finalisation : ' . $e->getMessage());
        }
    }
}
