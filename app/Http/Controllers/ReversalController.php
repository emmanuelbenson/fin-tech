<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\ReversalService;
use Illuminate\Http\Request;


class ReversalController extends Controller
{
    public function reverse(Request $request, ReversalService $service)
    {
        $data = $request->validate([
            'transaction_id' => 'required|exists:transactions,id',
            'reference' => 'required|string',
            'idempotency_key' => 'nullable|string',
        ]);

        return $service->reverse(
            Transaction::findOrFail($data['transaction_id']),
            $data['reference'],
            $data['idempotency_key'] ?? null
        );
    }
}
