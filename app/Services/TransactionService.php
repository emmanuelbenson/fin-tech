<?php
//
//namespace App\Services;
//
//use App\Models\Transaction;
//use App\Models\Wallet;
//use App\Models\LedgerEntry;
//use Illuminate\Support\Facades\DB;
//use RuntimeException;
//
//class TransactionService
//{
//    public function transfer(
//        Wallet $from,
//        Wallet $to,
//        string $amount,
//        string $reference,
//        ?string $idempotencyKey = null,
//        array $metadata = []
//    ): Transaction {
//        if ($from->currency !== $to->currency) {
//            throw new RuntimeException('Currency mismatch');
//        }
//
//        return DB::transaction(function () use (
//            $from,
//            $to,
//            $amount,
//            $reference,
//            $idempotencyKey,
//            $metadata
//        ) {
//
//            if ($idempotencyKey) {
//                $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
//                if ($existing) {
//                    return $existing;
//                }
//            }
//
//            // Deterministic lock ordering prevents deadlocks
//            $wallets = Wallet::whereIn('id', [$from->id, $to->id])
//                ->orderBy('id')
//                ->lockForUpdate()
//                ->get()
//                ->keyBy('id');
//
//            $from = $wallets[$from->id];
//            $to   = $wallets[$to->id];
//
//            if (bccomp($from->balance, $amount, 8) < 0) {
//                throw new RuntimeException('Insufficient balance');
//            }
//
//            $tx = Transaction::create([
//                'reference' => $reference,
//                'idempotency_key' => $idempotencyKey,
//                'status' => 'success',
//                'metadata' => $metadata,
//            ]);
//
//            LedgerEntry::create([
//                'transaction_id' => $tx->id,
//                'wallet_id' => $from->id,
//                'direction' => 'debit',
//                'amount' => $amount,
//                'currency' => $from->currency,
//            ]);
//
//            LedgerEntry::create([
//                'transaction_id' => $tx->id,
//                'wallet_id' => $to->id,
//                'direction' => 'credit',
//                'amount' => $amount,
//                'currency' => $to->currency,
//            ]);
//
//            $from->balance = bcsub($from->balance, $amount, 8);
//            $to->balance   = bcadd($to->balance, $amount, 8);
//
//            $from->save();
//            $to->save();
//
//            return $tx;
//        });
//    }
//}
