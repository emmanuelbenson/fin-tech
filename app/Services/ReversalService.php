<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\LedgerEntry;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ReversalService
{
    /**
     * @throws Throwable
     */
    public function reverse(
        Transaction $original,
        string $reference,
        ?string $idempotencyKey = null
    ): Transaction {
        return DB::transaction(function () use ($original, $reference, $idempotencyKey) {

            if ($idempotencyKey) {
                $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $entries = LedgerEntry::where('transaction_id', $original->id)->get();

            if ($entries->count() < 2) {
                throw new RuntimeException('Invalid transaction to reverse');
            }

            $walletIds = $entries->pluck('wallet_id')->unique()->values();

            $wallets = Wallet::whereIn('id', $walletIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $reversal = Transaction::create([
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'status' => 'success',
                'metadata' => [
                    'reversal_of' => $original->id,
                ],
            ]);

            foreach ($entries as $entry) {
                LedgerEntry::create([
                    'transaction_id' => $reversal->id,
                    'wallet_id' => $entry->wallet_id,
                    'direction' => $entry->direction === 'debit' ? 'credit' : 'debit',
                    'amount' => $entry->amount,
                    'currency' => $entry->currency,
                ]);

                $wallet = $wallets[$entry->wallet_id];

                if ($entry->direction === 'debit') {
                    $wallet->balance = bcadd($wallet->balance, $entry->amount, 8);
                } else {
                    if (bccomp($wallet->balance, $entry->amount, 8) < 0) {
                        throw new RuntimeException('Insufficient balance for reversal');
                    }
                    $wallet->balance = bcsub($wallet->balance, $entry->amount, 8);
                }

                $wallet->save();
            }

            return $reversal;
        });
    }
}
