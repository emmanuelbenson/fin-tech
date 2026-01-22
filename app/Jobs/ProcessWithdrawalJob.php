<?php

namespace App\Jobs;

use App\Models\Withdrawal;
use App\Models\Wallet;
use App\Services\ReversalService;
use App\Services\TransferService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Random\RandomException;

class ProcessWithdrawalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function middleware(): array
    {
        return [
            new WithoutOverlapping('withdrawal-' . $this->withdrawalId),
        ];
    }

    public function __construct(public int $withdrawalId) {}

    /**
     * @throws \Throwable
     * @throws RandomException
     */
    public function handle(
        TransferService $transfer,
        ReversalService $reversal
    ): void {
        $withdrawal = Withdrawal::lockForUpdate()->findOrFail($this->withdrawalId);

        if ($withdrawal->status !== 'pending') {
            return;
        }

        // Mock external payout (90% success)
        $success = random_int(1, 10) <= 9;

        if ($success) {
            $holdingWallet = Wallet::where([
                'type' => 'system',
                'currency' => 'NGN',
                'name' => 'withdrawal_holding',
            ])->firstOrFail();

            $settlementWallet = Wallet::where([
                'type' => 'system',
                'currency' => 'NGN',
                'name' => 'external_settlement',
            ])->firstOrFail();

            $transfer->transfer(
                $holdingWallet,
                $settlementWallet,
                $withdrawal->amount,
                'withdrawal_settlement_' . $withdrawal->id,
                null,
                ['withdrawal_id' => $withdrawal->id]
            );

            $withdrawal->status = 'success';
            $withdrawal->save();

        } else {
            $reversal->reverse(
                $withdrawal->transaction,
                'withdrawal_reversal_' . $withdrawal->id
            );

            $withdrawal->status = 'failed';
            $withdrawal->save();
        }
    }
}
