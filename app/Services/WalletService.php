<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\WalletTransfer;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletTransferService
{
    public function transfer(
        Wallet $from,
        Wallet $to,
        string $amount,
        string $reference,
        string $idempotencyKey,
        array $metadata = []
    ): WalletTransfer {
        // Idempotency guard
        $existing = WalletTransfer::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use (
            $from,
            $to,
            $amount,
            $reference,
            $idempotencyKey,
            $metadata
        ) {
            // Lock wallets in deterministic order to avoid deadlocks
            $wallets = Wallet::whereIn('id', [$from->id, $to->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets[$from->id];
            $toWallet = $wallets[$to->id];

            if ($fromWallet->currency !== $toWallet->currency) {
                throw new RuntimeException('Currency mismatch');
            }

            if (bccomp($fromWallet->balance, $amount, 18) < 0) {
                throw new RuntimeException('Insufficient balance');
            }

            $transfer = WalletTransfer::create([
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'currency' => $fromWallet->currency,
                'amount' => $amount,
                'status' => 'pending',
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'metadata' => $metadata,
            ]);

            // Debit transaction
            $debitBefore = $fromWallet->balance;
            $debitAfter = bcsub($debitBefore, $amount, 18);

            WalletTransaction::create([
                'wallet_id' => $fromWallet->id,
                'type' => 'debit',
                'currency' => $fromWallet->currency,
                'amount' => $amount,
                'status' => 'success',
                'reference' => $reference . '-debit',
                'balance_before' => $debitBefore,
                'balance_after' => $debitAfter,
                'metadata' => ['transfer_id' => $transfer->id],
            ]);

            $fromWallet->update(['balance' => $debitAfter]);

            // Credit transaction
            $creditBefore = $toWallet->balance;
            $creditAfter = bcadd($creditBefore, $amount, 18);

            WalletTransaction::create([
                'wallet_id' => $toWallet->id,
                'type' => 'credit',
                'currency' => $toWallet->currency,
                'amount' => $amount,
                'status' => 'success',
                'reference' => $reference . '-credit',
                'balance_before' => $creditBefore,
                'balance_after' => $creditAfter,
                'metadata' => ['transfer_id' => $transfer->id],
            ]);

            $toWallet->update(['balance' => $creditAfter]);

            $transfer->update(['status' => 'success']);

            return $transfer;
        });
    }
}
