<?php

namespace ESolution\BCAPayment\Tests\Feature;

use ESolution\BCAPayment\BcaManager;
use ESolution\BCAPayment\Exceptions\BcaRequestException;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Support\Facades\Http;

class PaymentAndStatusTest extends TestCase
{
    public function test_payment_successful_flow(): void
    {
        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
            'https://api.example.test/openapi/v1.0/transfer-va/payment' => Http::response([
                'responseCode' => '2007300',
                'responseMessage' => 'Payment success',
                'paymentFlagStatus' => '00',
            ], 200),
        ]);

        $payload = [
            'partnerServiceId' => '123',
            'customerNo' => '987654',
            'virtualAccountNo' => '123987654',
            'virtualAccountName' => 'John Doe',
            'paymentRequestId' => 'PAY-1',
            'channelCode' => '6011',
            'paidAmount' => ['value' => '10000', 'currency' => 'IDR'],
            'totalAmount' => ['value' => '10000', 'currency' => 'IDR'],
            'trxDateTime' => '2024-12-01T01:00:00+07:00',
            'flagAdvise' => 'N',
        ];

        $client = $this->app->make(BcaManager::class);
        $response = $client->payment($payload);

        $this->assertSame('2007300', $response['responseCode']);
        $this->assertSame('00', $response['paymentFlagStatus']);
    }

    public function test_payment_status_retryable_error_is_flagged(): void
    {
        $this->expectException(BcaRequestException::class);

        Http::fake([
            'https://api.example.test/openapi/v1.0/access-token/b2b' => Http::response([
                'accessToken' => 'TOKEN123',
                'expiresIn' => 900,
            ], 200),
            'https://api.example.test/openapi/v1.0/transfer-va/status' => Http::response([
                'responseCode' => '5002600',
                'responseMessage' => 'Internal Server Error',
            ], 500),
        ]);

        $payload = [
            'partnerServiceId' => '123',
            'customerNo' => '987654',
            'virtualAccountNo' => '123987654',
            'inquiryRequestId' => 'REQ-1',
        ];

        $client = $this->app->make(BcaManager::class);

        try {
            $client->paymentStatus($payload);
        } catch (BcaRequestException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertSame('5002600', $exception->responseCode);
            throw $exception;
        }
    }
}
