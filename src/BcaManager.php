<?php

namespace ESolution\BCAPayment;

use ESolution\BCAPayment\Clients\OAuthClient;
use ESolution\BCAPayment\Clients\VaClient;
use ESolution\BCAPayment\Contracts\BcaClientInterface;
use ESolution\BCAPayment\Support\ValueObjects\BcaConfig;

class BcaManager implements BcaClientInterface
{
    public function __construct(private BcaConfig $config)
    {
    }

    public function setDefaultConfig(array $config): self
    {
        $this->config = $this->config->merge($config);

        return $this;
    }

    public function config(array $config): self
    {
        return $this->setDefaultConfig($config);
    }

    public function withConfig(array $config): BcaClientInterface
    {
        $merged = $this->config->merge($config);

        return $this->makeClient($merged);
    }

    public function withBaseUrl(string $baseUrl): BcaClientInterface
    {
        return $this->withConfig(['runtime_base_url' => rtrim($baseUrl, '/')]);
    }

    public function setDebug(bool $debug): self
    {
        $this->config = $this->config->withDebug($debug);

        return $this;
    }

    public function token(): string
    {
        return $this->makeClient()->token();
    }

    public function inquiry(array $payload, array $headersOverride = []): array
    {
        return $this->makeClient()->inquiry($payload, $headersOverride);
    }

    public function payment(array $payload, array $headersOverride = []): array
    {
        return $this->makeClient()->payment($payload, $headersOverride);
    }

    public function paymentStatus(array $payload, array $headersOverride = []): array
    {
        return $this->makeClient()->paymentStatus($payload, $headersOverride);
    }

    protected function makeClient(?BcaConfig $config = null): VaClient
    {
        $config = $config ?? $this->config;
        $oauth = new OAuthClient($config);

        return new VaClient($config, $oauth);
    }
}
