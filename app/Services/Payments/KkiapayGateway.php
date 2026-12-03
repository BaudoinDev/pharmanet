<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class KkiapayGateway
{
    public function ensureConfigured(): void
    {
        foreach (['public_key', 'private_key', 'secret_key', 'webhook_secret'] as $name) {
            $key = config('services.kkiapay.'.$name);
            abort_unless(is_string($key) && trim($key) !== '', 503, 'Le paiement en ligne est temporairement indisponible.');
        }
    }

    public function verify(string $transactionId): array
    {
        $this->ensureConfigured();
        $headers = [
            'X-API-KEY' => config('services.kkiapay.public_key'),
            'X-PRIVATE-KEY' => config('services.kkiapay.private_key'),
            'X-SECRET-KEY' => config('services.kkiapay.secret_key'),
        ];
        foreach ($headers as $key) {
            abort_unless(is_string($key) && trim($key) !== '', 503, 'Le paiement en ligne est temporairement indisponible.');
        }
        $base = config('services.kkiapay.sandbox') ? 'https://api-sandbox.kkiapay.me' : 'https://api.kkiapay.me';
        try {
            $response = Http::acceptJson()->withHeaders($headers)->withoutRedirecting()
                ->connectTimeout(3)->timeout(10)->post($base.'/api/v1/transactions/status', ['transactionId' => $transactionId]);
        } catch (ConnectionException $exception) {
            abort(502, 'Le paiement ne peut pas encore être vérifié. Réessayez plus tard.');
        }
        abort_unless($response->successful(), 502, 'La vérification du paiement est indisponible.');
        $data = $response->json();
        abort_unless(is_array($data) && ($data['status'] ?? null) === 'SUCCESS', 422, 'Le paiement n’est pas confirmé.');
        abort_if(isset($data['transactionId']) && $data['transactionId'] !== $transactionId, 422, 'Transaction incohérente.');
        abort_if(isset($data['currency']) && $data['currency'] !== 'XOF', 422, 'Devise incorrecte.');

        $metadata = $data['stateData'] ?? $data['data'] ?? null;
        if (is_string($metadata) && strlen($metadata) <= 4096) {
            $decoded = json_decode($metadata, true);
            if (is_array($decoded)) {
                $metadata = $decoded;
            } else {
                parse_str($metadata, $metadata);
            }
        }
        abort_unless(is_array($metadata), 422, 'Référence de paiement manquante.');
        $reservationId = filter_var($metadata['reservation_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $reference = $metadata['payment_reference'] ?? null;
        abort_unless($reservationId && is_string($reference) && Str::isUuid($reference), 422, 'Référence de paiement invalide.');

        return [
            'transaction_id' => $transactionId,
            'amount' => $this->amount($data['amount'] ?? null),
            'reservation_id' => $reservationId,
            'reference' => $reference,
        ];
    }

    public function amount(mixed $amount): int
    {
        abort_unless((is_int($amount) || is_string($amount)) && preg_match('/\A[0-9]{1,8}(?:\.0{1,2})?\z/', (string) $amount), 422, 'Montant de paiement invalide.');
        $value = (int) $amount;
        abort_unless($value > 0, 422, 'Le montant doit être strictement positif.');

        return $value;
    }
}
