<?php

namespace ESolution\BCAPayment\Tests\Feature;

use ESolution\BCAPayment\BcaManager;
use ESolution\BCAPayment\Exceptions\BcaRequestException;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class InquiryTest extends TestCase
{
    public function test_inquiry_successful_flow(): void
    {
        $captured = null;
        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
            'https://api.example.test/openapi/v1.0/transfer-va/inquiry' => function ($request) use (&$captured) {
                $captured = $request;

                return Http::response([
                    'responseCode' => '2007300',
                    'responseMessage' => 'Success',
                    'virtualAccountNo' => '123987654',
                ], 200);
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

        $client = $this->app->make(BcaManager::class);
        $response = $client->inquiry($payload);

        $this->assertSame('2007300', $response['responseCode']);
        $this->assertNotNull($captured);
        $externalId = $captured->header('X-EXTERNAL-ID')[0];
        $this->assertMatchesRegularExpression('/^\d+$/', $externalId);
        $this->assertLessThanOrEqual(36, strlen($externalId));
    }

    public function test_inquiry_error_maps_to_exception(): void
    {
        $this->expectException(BcaRequestException::class);

        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
            'https://api.example.test/openapi/v1.0/transfer-va/inquiry' => Http::response([
                'responseCode' => '4017300',
                'responseMessage' => 'Unauthorized',
            ], 401),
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

        $client = $this->app->make(BcaManager::class);

        try {
            $client->inquiry($payload);
        } catch (BcaRequestException $exception) {
            $this->assertSame('4017300', $exception->responseCode);
            $this->assertSame(401, $exception->httpStatus);
            throw $exception;
        }
    }
}
