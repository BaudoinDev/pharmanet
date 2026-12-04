<?php

namespace App\Http\Controllers\Pharmacie;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    private function pharmacie()
    {
        return Auth::user()->pharmacie;
    }

    public function index(Request $request)
    {
        $request->validate(['statut' => ['nullable', 'in:EN_ATTENTE,CONFIRMEE,PRETE,RETIREE,ANNULEE,EXPIREE'], 'search' => ['nullable', 'string', 'max:100']]);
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

        $reservations = $query->latest()->orderByDesc('id')->paginate(20)->withQueryString();

        $counts = [
            'total'      => $pharmacie->reservations()->count(),
            'en_attente' => $pharmacie->reservations()->where('statut', 'EN_ATTENTE')->count(),
            'confirmee'  => $pharmacie->reservations()->where('statut', 'CONFIRMEE')->count(),
            'prete'      => $pharmacie->reservations()->where('statut', 'PRETE')->count(),
            'retiree'    => $pharmacie->reservations()->where('statut', 'RETIREE')->count(),
            'annulee' => $pharmacie->reservations()->where('statut', 'ANNULEE')->count(),
            'expiree' => $pharmacie->reservations()->where('statut', 'EXPIREE')->count(),
        ];

        return view('pharmacie.reservations.index', compact('pharmacie', 'reservations', 'counts'));
    }

    public function show(Reservation $reservation)
    {
        $pharmacie = $this->pharmacie();
        Gate::authorize('update', $reservation);

        $reservation->load(['client', 'details.medicament', 'ordonnance', 'vente']);

        $events = $reservation->events()->orderByDesc('id')->paginate(20, ['*'], 'history_page')->withQueryString();

        return view('pharmacie.reservations.show', compact('pharmacie', 'reservation', 'events'));
    }

    public function confirm(Request $request, Reservation $reservation, \App\Services\Reservations\ReservationWorkflow $workflow)
    {
        $workflow->transition($reservation, $request->user(), 'CONFIRMEE');

        return back()->with('success', 'Réservation confirmée.');
    }

    public function markReady(Request $request, Reservation $reservation, \App\Services\Reservations\ReservationWorkflow $workflow)
    {
        $workflow->transition($reservation, $request->user(), 'PRETE');

        return back()->with('success', 'Réservation prête pour le retrait.');
    }

    public function complete(Request $request, Reservation $reservation, \App\Services\Reservations\ReservationWorkflow $workflow)
    {
        Gate::authorize('update', $reservation);
        $data = $request->validate([
            'code_retrait' => ['required', 'string', 'max:20'],
            'mode_paiement' => ['nullable', 'in:ESPECES,CARTE,MOBILE_MONEY,KKIAPAY'],
        ]);
        $workflow->complete($reservation, $request->user(), $data['code_retrait'], $data['mode_paiement'] ?? null);

        return back()->with('success', 'Retrait finalisé. Une seule vente a été enregistrée.');
    }
}
