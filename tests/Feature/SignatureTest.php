<?php

namespace ESolution\BCAPayment\Tests\Feature;

use Carbon\Carbon;
use ESolution\BCAPayment\BcaManager;
use ESolution\BCAPayment\DTO\InquiryRequest;
use ESolution\BCAPayment\Support\Http\RequestNormalizer;
use ESolution\BCAPayment\Support\Signature\SymmetricSignature;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class SignatureTest extends TestCase
{
    public function test_symmetric_signature_string_composition(): void
    {
        $now = Carbon::parse('2024-12-01T01:02:03+07:00');
        Carbon::setTestNow($now);

        $captured = null;
        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
            'https://api.example.test/openapi/v1.0/transfer-va/inquiry' => function ($request) use (&$captured) {
                $captured = $request;

                return Http::response(['responseCode' => '2007300', 'responseMessage' => 'Success'], 200);
            },
        ]);

        $payload = [
            'partnerServiceId' => '123',
            'customerNo' => '987654',
            'virtualAccountNo' => '123987654',
            'trxDateInit' => '2024-12-01T01:00:00+07:00',
            'channelCode' => '6011',
            'amount' => ['value' => '10000', 'currency' => 'IDR'],
            'inquiryRequestId' => 'REQ-1',
        ];

        $normalizedPayload = InquiryRequest::from($payload);

        $client = $this->app->make(BcaManager::class);
        $client->inquiry($payload);

        $this->assertNotNull($captured);

        $timestamp = Carbon::now()->format('Y-m-d\TH:i:sP');
        $relativeUrl = '/openapi/v1.0/transfer-va/inquiry';
        $bodyHash = RequestNormalizer::hashBody($normalizedPayload);
        $expectedString = 'POST:' . $relativeUrl . ':TOKEN123:' . $bodyHash . ':' . $timestamp;
        $expectedSignature = SymmetricSignature::sign('SECRET456', $expectedString);

        $this->assertSame('Bearer TOKEN123', $captured->header('Authorization')[0]);
        $this->assertSame($timestamp, $captured->header('X-TIMESTAMP')[0]);
        $this->assertSame($expectedSignature, $captured->header('X-SIGNATURE')[0]);

        Carbon::setTestNow();
    }
}
