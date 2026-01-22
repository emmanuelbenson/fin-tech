<?php

namespace App\Services;

use App\Domain\Exceptions\InsufficientFundsException;
use App\Models\Withdrawal;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WithdrawalService
{
    public function initiate(
        Wallet $userWallet,
        Wallet $holdingWallet,
        string $amount,
        string $destination,
        string $reference,
        ?string $idempotencyKey = null,
        array $metadata = []
    ): Withdrawal {
        return DB::transaction(function () use (
            $userWallet,
            $holdingWallet,
            $amount,
            $destination,
            $reference,
            $idempotencyKey,
            $metadata
        ) {

            if ($idempotencyKey) {
                $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return Withdrawal::where('transaction_id', $existing->id)->first();
                }
            }

            $wallets = Wallet::whereIn('id', [$userWallet->id, $holdingWallet->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $userWallet = $wallets[$userWallet->id];
            $holdingWallet = $wallets[$holdingWallet->id];

            if (bccomp($userWallet->balance, $amount, 8) < 0) {
                throw new InsufficientFundsException((string)$userWallet->id, $amount, (string)$userWallet->balance);
            }

            $tx = app(TransferService::class)->transfer(
                $userWallet,
                $holdingWallet,
                $amount,
                $reference,
                $idempotencyKey,
                ['type' => 'withdrawal']
            );

            return Withdrawal::create([
                'transaction_id' => $tx->id,
                'wallet_id' => $userWallet->id,
                'amount' => $amount,
                'status' => 'pending',
                'destination' => $destination,
                'metadata' => $metadata,
            ]);
        });
    }
}
