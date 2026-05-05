<?php

namespace ESolution\BCAPayment\Tests\Feature;

use ESolution\BCAPayment\Enums\VirtualAccountStatus;
use ESolution\BCAPayment\Models\BcaVirtualAccount;
use ESolution\BCAPayment\Services\VirtualAccountService;
use ESolution\BCAPayment\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class VirtualAccountServiceTest extends TestCase
{
    use RefreshDatabase;

    protected VirtualAccountService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(VirtualAccountService::class);
    }

    public function test_can_create_virtual_account()
    {
        $data = [
            'partner_service_id' => '12345',
            'customer_no' => '9876543210',
            'virtual_account_name' => 'John Doe',
            'amount' => 10000.50,
            'currency' => 'IDR'
        ];

        $va = $this->service->create($data);

        $this->assertInstanceOf(BcaVirtualAccount::class, $va);
        $this->assertNotNull($va->id);
        $this->assertIsString($va->id);
        $this->assertEquals('123459876543210', $va->virtual_account_no);
        $this->assertEquals('10000.50', $va->total_amount_value);
        $this->assertEquals(VirtualAccountStatus::ACTIVE, $va->status);
    }

    public function test_can_find_va_by_number()
    {
        $va = BcaVirtualAccount::create([
            'partner_service_id'   => '123',
            'customer_no'         => '456',
            'virtual_account_no'   => '123456',
            'virtual_account_name' => 'Test find',
            'total_amount_value'   => '100.00'
        ]);

        // Should find with exact match
        $found1 = $this->service->findByVirtualAccountNo('123456');
        $this->assertNotNull($found1);
        $this->assertEquals($va->id, $found1->id);

        // Should find with padded string (common from BCA)
        $found2 = $this->service->findByVirtualAccountNo('   123456');
        $this->assertNotNull($found2);
        $this->assertEquals($va->id, $found2->id);
    }

    public function test_is_payable_checks()
    {
        $vaActive = BcaVirtualAccount::create([
            'partner_service_id' => '1', 'customer_no' => '1', 'virtual_account_no' => '11', 'virtual_account_name' => 'A',
            'total_amount_value' => '1', 'status' => VirtualAccountStatus::ACTIVE
        ]);
        $this->assertTrue($this->service->isPayable($vaActive, 'inquiry')['payable']);
        $this->assertTrue($this->service->isPayable($vaActive, 'payment')['payable']);

        $vaPaid = BcaVirtualAccount::create([
            'partner_service_id' => '2', 'customer_no' => '2', 'virtual_account_no' => '22', 'virtual_account_name' => 'B',
            'total_amount_value' => '1', 'status' => VirtualAccountStatus::PAID
        ]);
        
        // Inquiry check
        $checkInquiry = $this->service->isPayable($vaPaid, 'inquiry');
        $this->assertFalse($checkInquiry['payable']);
        $this->assertEquals('4042414', $checkInquiry['code']);

        // Payment check
        $checkPayment = $this->service->isPayable($vaPaid, 'payment');
        $this->assertFalse($checkPayment['payable']);
        $this->assertEquals('4042514', $checkPayment['code']);
    }

    public function test_validate_amount()
    {
        $va = BcaVirtualAccount::create([
            'partner_service_id' => '1', 'customer_no' => '1', 'virtual_account_no' => '11', 'virtual_account_name' => 'A',
            'total_amount_value' => '10000.00'
        ]);

        $this->assertTrue($this->service->validateAmount($va, '10000.00')['valid']);
        $this->assertTrue($this->service->validateAmount($va, 10000)['valid']);
        
        $invalid = $this->service->validateAmount($va, '9999.00');
        $this->assertFalse($invalid['valid']);
        $this->assertEquals('4042513', $invalid['code']);
    }

    public function test_build_inquiry_data_matches_json_structure()
    {
        $va = BcaVirtualAccount::create([
            'partner_service_id' => '123',
            'customer_no' => '456',
            'virtual_account_no' => '123456',
            'virtual_account_name' => 'Test Name',
            'total_amount_value' => '50000.00',
            'total_amount_currency' => 'IDR'
        ]);

        $dto = $this->service->buildInquiryData($va, 'REQ-ID-123');
        $array = $dto->toArray();

        $this->assertEquals('00', $array['inquiryStatus']);
        $this->assertEquals('REQ-ID-123', $array['inquiryRequestId']);
        $this->assertEquals('   123456', $array['virtualAccountNo']);
        $this->assertEquals('   123', $array['partnerServiceId']);
        $this->assertEquals('50000.00', $array['totalAmount']['value']);
    }
}
