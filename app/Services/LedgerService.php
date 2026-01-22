<?php

namespace App\Services;

use App\Domain\Exceptions\InsufficientFundsException;
use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LedgerService
{
    public function postTransaction(
        Wallet $debitWallet,
        Wallet $creditWallet,
        string $amount,
        string $reference,
        ?string $idempotencyKey = null,
        array $metadata = []
    ): Transaction {
        return DB::transaction(function () use (
            $debitWallet,
            $creditWallet,
            $amount,
            $reference,
            $idempotencyKey,
            $metadata
        ) {

            if ($idempotencyKey) {
                $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $wallets = Wallet::whereIn('id', [$debitWallet->id, $creditWallet->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $debitWallet = $wallets[$debitWallet->id];
            $creditWallet = $wallets[$creditWallet->id];

            if (bccomp($debitWallet->balance, $amount, 8) < 0) {
                throw new InsufficientFundsException((string)$debitWallet->id, $amount, (string)$debitWallet->balance);
            }

            $tx = Transaction::create([
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'status' => 'success',
                'metadata' => $metadata,
            ]);

            LedgerEntry::create([
                'transaction_id' => $tx->id,
                'wallet_id' => $debitWallet->id,
                'direction' => 'debit',
                'amount' => $amount,
                'currency' => $debitWallet->currency,
            ]);

            LedgerEntry::create([
                'transaction_id' => $tx->id,
                'wallet_id' => $creditWallet->id,
                'direction' => 'credit',
                'amount' => $amount,
                'currency' => $creditWallet->currency,
            ]);

            $debitWallet->balance = bcsub($debitWallet->balance, $amount, 8);
            $creditWallet->balance = bcadd($creditWallet->balance, $amount, 8);

            $debitWallet->save();
            $creditWallet->save();

            return $tx;
        });
    }
}
