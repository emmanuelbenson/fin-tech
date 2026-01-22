<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class WalletTransfer extends Model
{
    use HasUuids;

    protected $fillable = [
        'from_wallet_id',
        'to_wallet_id',
        'currency',
        'amount',
        'status',
        'reference',
        'idempotency_key',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'string',
        'metadata' => 'array',
    ];
}
