<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\WithdrawalService;
use App\Jobs\ProcessWithdrawalJob;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function withdraw(Request $request, WithdrawalService $service)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:1',
            'destination' => 'required|string',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        $userWallet = Wallet::findOrFail($data['wallet_id']);

        $holdingWallet = Wallet::where([
            'type' => 'system',
            'currency' => $userWallet->currency,
            'name' => 'withdrawal_holding',
        ])->firstOrFail();

        $withdrawal = $service->initiate(
            $userWallet,
            $holdingWallet,
            $data['amount'],
            $data['destination'],
            $data['reference'],
            $data['idempotency_key'] ?? null
        );

        ProcessWithdrawalJob::dispatch($withdrawal->id);

        return $withdrawal;
    }
}
