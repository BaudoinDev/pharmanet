<?php

namespace App\Http\Controllers;

use App\Services\Payments\ConfirmPayment;
use Illuminate\Http\Request;

class KkiapayWebhookController extends Controller
{
    public function handle(Request $request, ConfirmPayment $payments)
    {
        $secret = config('services.kkiapay.webhook_secret');
        abort_unless(is_string($secret) && $secret !== '', 503, 'Webhook indisponible.');
        $provided = $request->header('x-kkiapay-secret');
        abort_unless(is_string($provided) && strlen($provided) <= 512 && hash_equals($secret, $provided), 403);
        $validated = $request->validate(['transactionId' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_-]+\z/']]);
        if ($request->input('event') && $request->input('event') !== 'transaction.success') {
            return response()->json(['received' => true]);
        }
        $payments->confirm($validated['transactionId']);

        return response()->json(['success' => true]);
    }
}
