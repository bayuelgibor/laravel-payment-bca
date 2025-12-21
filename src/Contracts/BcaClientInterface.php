<?php

namespace ESolution\BCAPayment\Contracts;

interface BcaClientInterface
{
    public function token(): string;

    public function inquiry(array $payload, array $headersOverride = []): array;

    public function payment(array $payload, array $headersOverride = []): array;

    public function paymentStatus(array $payload, array $headersOverride = []): array;

    public function withConfig(array $config): BcaClientInterface;

    public function withBaseUrl(string $baseUrl): BcaClientInterface;

    public function setDebug(bool $debug): BcaClientInterface;
}
