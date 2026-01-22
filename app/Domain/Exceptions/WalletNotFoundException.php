<?php

namespace App\Domain\Exceptions;

class WalletNotFoundException extends DomainException
{
    public function __construct(string $wallet_id)
    {
        parent::__construct(
            message: 'Wallet not found',
            errorCode: 'WALLET_NOT_FOUND',
            httpStatus: 404,
            details: [
                'wallet_id' => $wallet_id,
            ]
        );
    }
}
