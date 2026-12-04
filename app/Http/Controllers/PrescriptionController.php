<?php

namespace App\Http\Controllers;

use App\Models\Ordonnance;
use App\Models\Reservation;
use App\Services\Reservations\ReservationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PrescriptionController extends Controller
{
    public function clientIndex(Request $request)
    {
        $client = $request->user()->client;
        $query = $client->ordonnances()->whereHas('reservation');
        $counts = (clone $query)->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');
        $ordonnances = $query->with('reservation.pharmacie')->latest()->paginate(10);
        $reservations = $client->reservations()->whereIn('statut', ['EN_ATTENTE', 'CONFIRMEE'])->where('date_limite_retrait', '>', now())->where(fn ($q) => $q->whereNull('paiement_statut')->orWhere('paiement_statut', '<>', 'PAYEE'))->with('pharmacie')->latest()->get();

        return view('client.ordonnances', compact('ordonnances', 'counts', 'reservations'));
    }

    public function pharmacyIndex(Request $request)
    {
        $pharmacie = $request->user()->pharmacie;
        $data = $request->validate(['statut' => ['nullable', 'in:EN_ATTENTE,VALIDEE,REFUSEE']]);
        $query = Ordonnance::whereHas('reservation', fn ($q) => $q->where('pharmacie_id', $pharmacie->id));
        $counts = (clone $query)->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut');
        if (! empty($data['statut'])) {
            $query->where('statut', $data['statut']);
        }
        $ordonnances = $query->with(['client', 'reservation'])->latest()->paginate(10)->withQueryString();

        return view('pharmacie.ordonnances', compact('pharmacie', 'ordonnances', 'counts'));
    }

    public function upload(Request $request)
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
            'fichier' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $reservation = Reservation::findOrFail($data['reservation_id']);
        Gate::authorize('cancel', $reservation);
        $path = $request->file('fichier')->store('ordonnances', 'private_documents');
        $oldPath = null;
        try {
            DB::transaction(function () use ($reservation, $path, &$oldPath, $request) {
                $locked = Reservation::lockForUpdate()->findOrFail($reservation->id);
                if (! $locked->peutEtreAnnulee() || ! $locked->date_limite_retrait->isFuture()) {
                    throw ValidationException::withMessages(['reservation_id' => 'Cette réservation n’accepte plus de document.']);
                }
                $existing = $locked->ordonnance()->first();
                if ($existing && $existing->estValide()) {
                    throw ValidationException::withMessages(['fichier' => 'Cette ordonnance est déjà approuvée.']);
                }
                $oldPath = $existing?->fichier_path;
                $document = $existing ?? new Ordonnance(['reservation_id' => $locked->id, 'client_id' => $locked->client_id]);
                $document->forceFill(['fichier_path' => $path, 'statut' => 'EN_ATTENTE', 'motif_refus' => null, 'nom_medecin' => null, 'date_prescription' => null, 'validee_par' => null, 'revue_par_user_id' => null, 'date_validation' => null])->save();
                app(\App\Services\Reservations\ReservationJournal::class)->record($locked, 'prescription_submitted', $request->user());
            }, 3);
        } catch (\Throwable $exception) {
            Storage::disk('private_documents')->delete($path);
            throw $exception;
        }
        if ($oldPath && str_starts_with($oldPath, 'ordonnances/') && ! str_contains($oldPath, '..') && ! str_contains($oldPath, '\\')) {
            Storage::disk('private_documents')->delete($oldPath);
        }

        return back()->with('success', 'Ordonnance transmise à la pharmacie pour examen.');
    }

    public function review(Request $request, Ordonnance $ordonnance, ReservationWorkflow $workflow)
    {
        Gate::authorize('update', $ordonnance->reservation);
        $data = $request->validate([
            'statut' => ['required', 'in:VALIDEE,REFUSEE'],
            'motif_refus' => ['required_if:statut,REFUSEE', 'nullable', 'string', 'max:1000'],
            'nom_medecin' => ['required_if:statut,VALIDEE', 'nullable', 'string', 'max:150'],
            'date_prescription' => ['required_if:statut,VALIDEE', 'nullable', 'date', 'before_or_equal:today'],
            'validite_jours' => ['required_if:statut,VALIDEE', 'nullable', 'integer', 'min:1', 'max:365'],
        ]);
        $workflow->review($ordonnance, $request->user(), $data);

        return back()->with('success', 'Décision enregistrée et visible par le client.');
    }
}
