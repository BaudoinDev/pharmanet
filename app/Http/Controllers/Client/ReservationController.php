<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Services\Payments\ConfirmPayment;
use Illuminate\Support\Facades\Storage;

class ReservationController extends Controller
{
    private function client()
    {
        return Auth::user()->client;
    }

    public function index(Request $request)
    {
        $data = $request->validate(['statut' => ['nullable', 'in:EN_ATTENTE,CONFIRMEE,PRETE,RETIREE,ANNULEE,EXPIREE'], 'search' => ['nullable', 'string', 'max:100']]);
        $reservations = $this->client()
            ->reservations()
            ->when($data['statut'] ?? null, fn ($query, $status) => $query->where('statut', $status))
            ->when($data['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('numero_reservation', 'like', '%'.$search.'%')->orWhere('code_retrait', 'like', '%'.$search.'%')->orWhereHas('pharmacie', fn ($pharmacy) => $pharmacy->where('nom', 'like', '%'.$search.'%'));
            }))
            ->with(['pharmacie', 'details'])
            ->latest()->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('client.reservations.index', compact('reservations'));
    }

    public function show(Reservation $reservation)
    {
        $client = $this->client();

        Gate::authorize('view', $reservation);

        $reservation->load(['pharmacie', 'details.medicament', 'ordonnance']);

        $events = $reservation->events()->orderByDesc('id')->paginate(20, ['*'], 'history_page')->withQueryString();

        return view('client.reservations.show', compact('reservation', 'events'));
    }

    public function store(Request $request, \App\Services\Reservations\ReservationWorkflow $workflow)
    {
        $data = $request->validate([
            'request_token' => ['nullable', 'uuid'],
            'pharmacie_id' => ['required', 'integer', 'exists:pharmacies,id'],
            'medicaments' => ['required', 'array', 'min:1', 'max:50'],
            'medicaments.*.id' => ['required', 'integer', 'distinct', 'exists:medicaments,id'],
            'medicaments.*.quantite' => ['required', 'integer', 'min:1', 'max:10'],
            'ordonnance' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);
        $path = null;
        try {
            if ($request->hasFile('ordonnance')) $path = $request->file('ordonnance')->store('ordonnances', 'private_documents');
            $reservation = $workflow->create($this->client(), $data, $path);
            if ($path && $reservation->ordonnance?->fichier_path !== $path) Storage::disk('private_documents')->delete($path);
        } catch (\Throwable $exception) {
            if ($path) Storage::disk('private_documents')->delete($path);
            throw $exception;
        }
        if ($request->expectsJson()) return response()->json(['redirect' => route('client.reservations.show', $reservation)], 201);

        return redirect()->route('client.reservations.show', $reservation)->with('success', 'Réservation créée. Le stock est réservé jusqu’à la date limite de retrait.');
    }

    public function preparePayment(Reservation $reservation, ConfirmPayment $payments)
    {
        Gate::authorize('pay', $reservation);

        return response()->json($payments->prepare($reservation));
    }

    public function payer(Request $request, Reservation $reservation, ConfirmPayment $payments)
    {
        Gate::authorize('pay', $reservation);
        $validated = $request->validate(['transaction_id' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_-]+\z/']]);
        $payments->confirm($validated['transaction_id'], $reservation->id);

        return response()->json(['success' => true, 'message' => 'Paiement confirmé.']);
    }

    public function cancel(Request $request, Reservation $reservation, \App\Services\Reservations\ReservationWorkflow $workflow)
    {
        Gate::authorize('cancel', $reservation);
        $data = $request->validate(['motif' => ['nullable', 'string', 'max:200']]);
        $workflow->cancel($reservation, $request->user(), $data['motif'] ?? 'Annulée par le client');

        return back()->with('success', 'Réservation annulée, stock libéré.');
    }
}
