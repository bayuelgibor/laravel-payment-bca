<?php

namespace ESolution\BCAPayment\Exceptions;

use Exception;

class BcaApiException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $bcaCode,
        public readonly array $response = [],
        public readonly array $context = []
    ) {
        parent::__construct($message);
    }

    public function context(): array
    {
        return [
            'bca_code' => $this->bcaCode,
            'response' => $this->response,
            'context' => $this->context,
        ];
    }
}
