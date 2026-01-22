<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        return Wallet::where('user_id', $request->user_id)->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|uuid',
            'currency' => 'required|string|max:10',
        ]);

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $data['user_id'], 'currency' => $data['currency']],
            ['balance' => 0]
        );

        return response()->json($wallet, 201);
    }

    public function show(Wallet $wallet)
    {
        return $wallet;
    }
}
