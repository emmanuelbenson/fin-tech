<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\TransferService;
use Illuminate\Http\Request;
use Throwable;

class TransferController extends Controller
{
    /**
     * @throws Throwable
     */
    public function transfer(Request $request, TransferService $service)
    {
        $data = $request->validate([
            'from_wallet_id' => 'required|exists:wallets,id',
            'to_wallet_id' => 'required|exists:wallets,id|different:from_wallet_id',
            'amount' => 'required|numeric|min:0.00000001',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        return $service->transfer(
            Wallet::findOrFail($data['from_wallet_id']),
            Wallet::findOrFail($data['to_wallet_id']),
            $data['amount'],
            $data['reference'],
            $data['idempotency_key'] ?? null
        );
    }
}
