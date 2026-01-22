<?php

namespace App\Jobs;

use App\Models\BillPayment;
use App\Models\Wallet;
use App\Services\ReversalService;
use App\Services\TransferService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessBillPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function middleware(): array
    {
        return [
            new WithoutOverlapping('bill-payment-' . $this->billPaymentId),
        ];
    }

    public function __construct(public int $billPaymentId) {}

    public function handle(
        TransferService $transfer,
        ReversalService $reversal
    ): void {
        $bill = BillPayment::lockForUpdate()->findOrFail($this->billPaymentId);

        if ($bill->status !== 'pending') {
            return;
        }

        // Mock external provider
        $success = random_int(1, 10) <= 8;

        if ($success) {
            $settlementWallet = Wallet::where('type', 'system')
                ->where('currency', 'NGN')
                ->where('name', 'settlement')
                ->firstOrFail();

            $holdingWallet = Wallet::where('type', 'system')
                ->where('currency', 'NGN')
                ->where('name', 'holding')
                ->firstOrFail();

            $transfer->transfer(
                $holdingWallet,
                $settlementWallet,
                $bill->amount,
                'bill_settlement_' . $bill->id,
                null,
                ['bill_payment_id' => $bill->id]
            );

            $bill->status = 'success';
            $bill->save();

        } else {
            $reversal->reverse(
                $bill->transaction,
                'bill_reversal_' . $bill->id
            );

            $bill->status = 'failed';
            $bill->save();
        }
    }
}
