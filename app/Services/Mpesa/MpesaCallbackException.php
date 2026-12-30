<?php

namespace App\Services\Mpesa;

use RuntimeException;

class MpesaCallbackException extends RuntimeException
{
    public function __construct(string $message, private int $status = 400)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
