<?php

namespace ESolution\BCAPayment\Tests\Feature;

use ESolution\BCAPayment\BcaManager;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class TokenCachingTest extends TestCase
{
    public function test_token_is_cached_until_near_expiry(): void
    {
        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
        ]);

        $client = $this->app->make(BcaManager::class);
        $first = $client->token();
        $second = $client->token();

        $this->assertSame('TOKEN123', $first);
        $this->assertSame('TOKEN123', $second);
        Http::assertSentCount(1);
    }
}
