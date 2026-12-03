<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KkiapayWebhookController extends Controller
{
    /**
     * Webhook appelé par KKiaPay après un paiement réussi.
     * Sert de filet de sécurité si le callback JS client-side échoue.
     */
    public function handle(Request $request)
    {
        $transactionId = $request->input('transactionId');
        if (!$transactionId) {
            return response()->json(['error' => 'transactionId manquant'], 400);
        }

        // Vérifier avec l'API KKiaPay
        $privateKey = config('services.kkiapay.private_key');
        $response   = Http::withHeaders(['x-private-key' => $privateKey])
            ->get("https://api.kkiapay.me/api/v1/transactions/{$transactionId}/verify");

        if (!$response->successful() || ($response->json()['status'] ?? '') !== 'SUCCESS') {
            Log::warning('KKiaPay webhook : transaction non vérifiée', ['transactionId' => $transactionId]);
            return response()->json(['error' => 'Transaction non vérifiée'], 422);
        }

        $data = $response->json();

        // Trouver la réservation correspondante via l'ID de transaction
        $reservation = Reservation::where('kkiapay_transaction_id', $transactionId)->first();

        if (!$reservation) {
            // Tenter via le champ data passé au widget (format: "reservation_id=X")
            $rawData = $data['data'] ?? '';
            parse_str($rawData, $parsed);
            $reservationId = $parsed['reservation_id'] ?? null;

            if ($reservationId) {
                $reservation = Reservation::find($reservationId);
            }
        }

        if (!$reservation) {
            Log::warning('KKiaPay webhook : réservation introuvable', ['transactionId' => $transactionId, 'data' => $data]);
            return response()->json(['error' => 'Réservation introuvable'], 404);
        }

        if (!$reservation->estPayee()) {
            $reservation->update([
                'paiement_statut'        => Reservation::PAIEMENT_PAYEE,
                'kkiapay_transaction_id' => $transactionId,
                'paiement_date'          => now(),
            ]);
        }

        return response()->json(['success' => true]);
    }
}
