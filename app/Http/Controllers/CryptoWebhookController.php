<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCryptoWebhookJob;
use App\Models\CryptoWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CryptoWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $data = $request->validate([
            'provider' => 'required|string',
            'external_reference' => 'required|string',
            'currency' => 'required|string',
            'amount' => 'required|numeric|min:0.00000001',
            'wallet_id' => 'required|integer',
            'signature' => 'required|string',
        ]);

        $webhook = CryptoWebhook::firstOrCreate(
            [
                'provider' => $data['provider'],
                'external_reference' => $data['external_reference'],
            ],
            [
                'currency' => $data['currency'],
                'amount' => $data['amount'],
                'payload' => $request->all(),
                'signature' => $data['signature'],
            ]
        );

        Log::debug('Crypto webhook dispatching...');

        ProcessCryptoWebhookJob::dispatch($webhook->id);

        return response()->json(['status' => 'accepted'], Response::HTTP_ACCEPTED);
    }
}
