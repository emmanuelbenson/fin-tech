<?php

namespace App\Services;

use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Jobs\ProcessBillPaymentJob;
use App\Models\BillPayment;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class BillPaymentService
{
    public function initiate(
        Wallet $userWallet,
        Wallet $holdingWallet,
        string $biller,
        string $amount,
        string $reference,
        ?string $idempotencyKey = null,
        array $metadata = []
    ): BillPayment {
        if ($userWallet->currency !== 'NGN') {
            throw new CurrencyMismatchException($userWallet->currency, $holdingWallet->currency);
        }

        return DB::transaction(function () use (
            $userWallet,
            $holdingWallet,
            $biller,
            $amount,
            $reference,
            $idempotencyKey,
            $metadata
        ) {

            if ($idempotencyKey) {
                $existingTx = Transaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existingTx) {
                    return BillPayment::where('transaction_id', $existingTx->id)->first();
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
                ['type' => 'bill_payment']
            );

            $bill = BillPayment::create([
                'transaction_id' => $tx->id,
                'user_wallet_id' => $userWallet->id,
                'biller' => $biller,
                'amount' => $amount,
                'status' => 'pending',
                'metadata' => $metadata ?? [],
            ]);

            ProcessBillPaymentJob::dispatch($bill->id);

            return $bill;
        });
    }
}
