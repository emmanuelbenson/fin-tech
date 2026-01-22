<?php

namespace App\Domain\Exceptions;

class CurrencyMismatchException extends DomainException
{
    public function __construct(string $fromCurrency, string $toCurrency)
    {
        parent::__construct(
            message: 'Currency mismatch',
            errorCode: 'CURRENCY_MISMATCH',
            httpStatus: 422,
            details: [
                'from_currency' => $fromCurrency,
                'to_currency' => $toCurrency,
            ]
        );
    }
}
