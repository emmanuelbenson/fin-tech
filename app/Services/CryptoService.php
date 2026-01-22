<?php

namespace App\Services;

use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InvalidSignatureException;
use App\Domain\Exceptions\WalletNotFoundException;
use App\Models\CryptoWebhook;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CryptoService
{
    public function process(int $webhookId): void
    {
        DB::transaction(function () use ($webhookId) {

            $webhook = CryptoWebhook::lockForUpdate()->findOrFail($webhookId);

            if ($webhook->processed) {
                return;
            }

            $this->verifySignature($webhook->payload, $webhook->signature);

            $walletId = $webhook->payload['wallet_id'] ?? null;
            if (!$walletId) {
                Log::error('WalletNotFoundException: ', $walletId);
                throw new WalletNotFoundException($walletId);
            }

            $userWallet = Wallet::lockForUpdate()->findOrFail($walletId);

            Log::info('Checking wallet currency ....');
            if ($userWallet->currency !== $webhook->currency) {
                Log::error('CurrencyMismatchException: ', [$webhook->currency, $userWallet->currency]);
                throw new CurrencyMismatchException($webhook->currency, $userWallet->currency);
            }

            $clearingWallet = Wallet::where([
                'type' => 'system',
                'currency' => $webhook->currency,
                'name' => 'crypto_clearing',
            ])->lockForUpdate()->firstOrFail();

            app(TransferService::class)->transfer(
                $clearingWallet,
                $userWallet,
                $webhook->amount,
                'crypto_' . $webhook->external_reference,
                null,
                [
                    'provider' => $webhook->provider,
                    'external_reference' => $webhook->external_reference,
                ]
            );

            $webhook->processed = true;
            $webhook->save();
        });
    }

    protected function verifySignature(array $payload, string $signature): void
    {
        Log::info('Verifying signature ....');
        if ($signature !== 'mock-signature-value') {
            Log::error('Invalid signature', $payload);
            throw new InvalidSignatureException();
        }
    }
}
