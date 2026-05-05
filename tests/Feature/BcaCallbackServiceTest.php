<?php

namespace ESolution\BCAPayment\Tests\Feature;

use ESolution\BCAPayment\DTO\PaymentResponseData;
use ESolution\BCAPayment\Enums\VirtualAccountStatus;
use ESolution\BCAPayment\Models\BcaCallbackLog;
use ESolution\BCAPayment\Models\BcaVirtualAccount;
use ESolution\BCAPayment\Services\BcaCallbackService;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

class BcaCallbackServiceTest extends TestCase
{
    use RefreshDatabase;

    protected BcaCallbackService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(BcaCallbackService::class);
    }

    public function test_can_log_callback()
    {
        $request = new Request([
            'virtualAccountNo' => '12345',
            'partnerServiceId' => '999',
            'customerNo' => '555',
        ]);
        $request->headers->set('X-TIMESTAMP', '2025-01-01');

        $log = $this->service->logCallback('inquiry', $request, '2002400', ['status' => 'ok']);

        $this->assertInstanceOf(BcaCallbackLog::class, $log);
        $this->assertEquals('inquiry', $log->type);
        $this->assertEquals('12345', $log->virtual_account_no);
        $this->assertEquals(['status' => 'ok'], $log->response_body);
        $this->assertEquals('2002400', $log->response_code);
    }

    public function test_can_handle_payment_notification()
    {
        $va = BcaVirtualAccount::create([
            'partner_service_id' => '1',
            'customer_no'         => '12',
            'virtual_account_no'   => '112',
            'virtual_account_name' => 'Bill A',
            'total_amount_value'   => '1000.00',
            'status'               => VirtualAccountStatus::ACTIVE
        ]);

        $paymentData = [
            'virtualAccountNo' => '112',
            'paidAmount' => ['value' => '1000.00', 'currency' => 'IDR'],
            'paymentRequestId' => 'PAY-001',
            'referenceNo' => 'REF-XYZ',
            'trxDateTime' => '2025-01-01T10:00:00+07:00'
        ];

        $updatedVa = $this->service->handlePaymentNotification($paymentData);

        $this->assertNotNull($updatedVa);
        $this->assertEquals(VirtualAccountStatus::PAID, $updatedVa->status);
        $this->assertEquals('PAY-001', $updatedVa->payment_request_id);
        $this->assertEquals('1000.00', $updatedVa->paid_amount_value);
    }

    public function test_can_build_payment_response_dto()
    {
        $va = BcaVirtualAccount::create([
            'partner_service_id' => '001',
            'customer_no'         => '222',
            'virtual_account_no'   => '001222',
            'virtual_account_name' => 'Name One',
            'total_amount_value'   => '25000',
            'status'               => VirtualAccountStatus::PAID,
            'payment_request_id'   => 'REQ-01',
            'reference_no'         => 'BCA-REF-1'
        ]);

        $dto = $this->service->buildPaymentResponse($va, ['paymentRequestId' => 'REQ-01']);
        $array = $dto->toArray();

        $this->assertInstanceOf(PaymentResponseData::class, $dto);
        $this->assertEquals('   001222', $array['virtualAccountNo']);
        $this->assertEquals('REQ-01', $array['paymentRequestId']);
        $this->assertEquals('BCA-REF-1', $array['referenceNo']);
        $this->assertEquals('00', $array['paymentFlagStatus']);
        $this->assertEquals('Success', $array['paymentFlagReason']['english']);
    }
}
