<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CryptoWebhook extends Model
{
    protected $fillable = [
        'provider',
        'external_reference',
        'currency',
        'amount',
        'payload',
        'signature',
        'processed',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'payload' => 'array',
        'processed' => 'boolean',
    ];
}
