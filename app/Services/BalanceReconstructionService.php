<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Wallet;

class BalanceReconstructionService
{
    public function rebuild(Wallet $wallet): string
    {
        $credits = LedgerEntry::where('wallet_id', $wallet->id)
            ->where('direction', 'credit')
            ->sum('amount');

        $debits = LedgerEntry::where('wallet_id', $wallet->id)
            ->where('direction', 'debit')
            ->sum('amount');

        return bcsub($credits, $debits, 8);
    }

    public function rebuildAndPersist(Wallet $wallet): void
    {
        $wallet->balance = $this->rebuild($wallet);
        $wallet->save();
    }
}
