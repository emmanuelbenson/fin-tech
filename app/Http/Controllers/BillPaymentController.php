<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Services\BillPaymentService;
use Illuminate\Http\Request;

class BillPaymentController extends Controller
{
    public function pay(Request $request, BillPaymentService $service)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'biller' => 'required|string',
            'amount' => 'required|numeric|min:1',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        $userWallet = Wallet::findOrFail($data['wallet_id']);

        $holdingWallet = Wallet::where('type', 'system')
            ->where('currency', 'NGN')
            ->where('name', 'holding')
            ->firstOrFail();

        $bill = $service->initiate(
            $userWallet,
            $holdingWallet,
            $data['biller'],
            $data['amount'],
            $data['reference'],
            $data['idempotency_key'] ?? null
        );

        return response()->json([ 'status' => 'success', 'bill_payment' => $bill, ]);
    }
}
