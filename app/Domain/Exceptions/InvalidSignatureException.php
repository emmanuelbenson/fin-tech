<?php

namespace App\Domain\Exceptions;

class InvalidSignatureException extends DomainException
{
    public function __construct()
    {
        parent::__construct(
            message: 'Invalid signature',
            errorCode: 'INVALID_SIGNATURE',
            httpStatus: 401
        );
    }
}
