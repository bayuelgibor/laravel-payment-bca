<?php

namespace ESolution\BCAPayment\Exceptions;

use Exception;

class BcaException extends Exception
{
    public function __construct(string $message, protected array $context = [])
    {
        parent::__construct($message);
    }

    public function context(): array
    {
        return $this->context;
    }
}
