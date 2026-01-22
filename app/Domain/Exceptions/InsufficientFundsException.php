<?php

namespace App\Domain\Exceptions;

class InsufficientFundsException extends DomainException
{
    public function __construct(string $walletId, string $amount, string $balance)
    {
        parent::__construct(
            message: 'Insufficient funds',
            errorCode: 'INSUFFICIENT_FUNDS',
            httpStatus: 409,
            details: [
                'wallet_id' => $walletId,
                'amount' => $amount,
                'balance' => $balance,
            ]
        );
    }
}
