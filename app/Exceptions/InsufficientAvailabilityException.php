<?php

namespace App\Exceptions;

use Exception;

class InsufficientAvailabilityException extends Exception
{
    public function __construct(
        public readonly int $requested,
        public readonly int $available,
        public readonly int $total,
        string $message = 'Insufficient availability for the requested period.'
    ) {
        parent::__construct($message);
    }

    public function toArray(): array
    {
        return [
            'requested' => $this->requested,
            'available' => $this->available,
            'total' => $this->total,
        ];
    }
}
