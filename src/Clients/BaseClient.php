<?php

namespace ESolution\BCAPayment\Clients;

use ESolution\BCAPayment\Support\ValueObjects\BcaConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

abstract class BaseClient
{
    public function __construct(protected BcaConfig $config)
    {
    }

    public function getConfig(): BcaConfig
    {
        return $this->config;
    }

    protected function baseUrl(): string
    {
        return $this->config->resolveBaseUrl();
    }

    protected function absoluteUrl(string $path): string
    {
        return rtrim($this->baseUrl(), '/') . '/' . ltrim($path, '/');
    }

    protected function http(array $headers = []): PendingRequest
    {
        return Http::withHeaders($headers)
            ->timeout($this->config->timeout())
            ->connectTimeout($this->config->connectTimeout())
            ->retry($this->config->retryTimes(), $this->config->retrySleepMs());
    }
}
