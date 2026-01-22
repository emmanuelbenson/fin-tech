<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class WalletTransactionController extends Controller
{
    public function credit(Request $request, LedgerService $ledger)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:0.00000001',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        $wallet = Wallet::findOrFail($data['wallet_id']);

        return $ledger->creditWallet(
            $wallet,
            $data['amount'],
            $data['reference'],
            $data['idempotency_key'] ?? null
        );
    }

    public function debit(Request $request, LedgerService $ledger)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:0.00000001',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        $wallet = Wallet::findOrFail($data['wallet_id']);

        return $ledger->debitWallet(
            $wallet,
            $data['amount'],
            $data['reference'],
            $data['idempotency_key'] ?? null
        );
    }
}