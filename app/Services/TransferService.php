<?php

namespace App\Services;

use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class TransferService
{
    /**
     * @throws Throwable
     */
    public function transfer(
        Wallet $from,
        Wallet $to,
        string $amount,
        string $reference,
        ?string $idempotencyKey = null,
        array $metadata = []
    ): Transaction {
        if ($from->currency !== $to->currency) {
            Log::error('CurrencyMismatchException: '.json_encode([$from->currency, $to->currency]));
            throw new CurrencyMismatchException($from->currency, $to->currency);
        }

        return DB::transaction(function () use (
            $from,
            $to,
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

            $wallets = Wallet::whereIn('id', [$from->id, $to->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $from = $wallets[$from->id];
            $to   = $wallets[$to->id];

            if (bccomp($from->balance, $amount, 8) < 0) {
                Log::error('InsufficientFundsException: ' . json_encode([$from->id, $amount, $from->balance]));
                throw new InsufficientFundsException((string)$from->id, $amount, (string)$from->balance);
            }

            $tx = Transaction::create([
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
                'status' => 'success',
                'metadata' => $metadata,
            ]);

            LedgerEntry::create([
                'transaction_id' => $tx->id,
                'wallet_id' => $from->id,
                'direction' => 'debit',
                'amount' => $amount,
                'currency' => $from->currency,
            ]);

            LedgerEntry::create([
                'transaction_id' => $tx->id,
                'wallet_id' => $to->id,
                'direction' => 'credit',
                'amount' => $amount,
                'currency' => $to->currency,
            ]);

            $from->balance = bcsub($from->balance, $amount, 8);
            $to->balance   = bcadd($to->balance, $amount, 8);

            $from->save();
            $to->save();

            return $tx;
        });
    }
}
