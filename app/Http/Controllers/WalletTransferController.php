<?php


namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\TransferService;
use Illuminate\Http\Request;

class WalletTransferController extends Controller
{
    /**
     * @throws \Throwable
     */
    public function transfer(Request $request, TransferService $service)
    {
        $data = $request->validate([
            'from_wallet_id' => 'required|integer|exists:wallets,id',
            'to_wallet_id' => 'required|integer|exists:wallets,id|different:from_wallet_id',
            'amount' => 'required|numeric|min:0.00000001',
            'reference' => 'required|string|max:255',
            'idempotency_key' => 'nullable|string|max:255',
            'metadata' => 'nullable|array',
        ]);

        $from = Wallet::findOrFail($data['from_wallet_id']);
        $to = Wallet::findOrFail($data['to_wallet_id']);

        $tx = $service->transfer(
            from: $from,
            to: $to,
            amount: (string)$data['amount'],
            reference: $data['reference'],
            idempotencyKey: $data['idempotency_key'] ?? null,
            metadata: $data['metadata'] ?? []
        );

        return response()->json($tx, 201);
    }
}
