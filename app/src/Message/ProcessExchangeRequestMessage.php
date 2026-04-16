<?php

declare(strict_types=1);

namespace App\Message;

final readonly class ProcessExchangeRequestMessage
{
    public function __construct(
        private int $exchangeRequestId,
    ) {
    }

    public function getExchangeRequestId(): int
    {
        return $this->exchangeRequestId;
    }
}
