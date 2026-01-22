<?php

namespace App\Domain\Exceptions;

class IdempotencyConflictException extends DomainException
{
    public function __construct(string $key)
    {
        parent::__construct(
            message: 'Idempotency key conflict',
            errorCode: 'IDEMPOTENCY_CONFLICT',
            httpStatus: 409,
            details: ['idempotency_key' => $key]
        );
    }
}
