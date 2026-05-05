<?php

namespace ESolution\BCAPayment\Services;

use ESolution\BCAPayment\DTO\InquiryResponseData;
use ESolution\BCAPayment\Enums\VirtualAccountStatus;
use ESolution\BCAPayment\Models\BcaVirtualAccount;
use Illuminate\Support\Facades\Log;

class VirtualAccountService
{
    /**
     * Create a new Virtual Account internaly
     */
    public function create(array $data): BcaVirtualAccount
    {
        Log::info('[BCA VA] Creating internal VA', [
            'customer_no' => $data['customer_no'] ?? null,
            'partner_service_id' => $data['partner_service_id'] ?? null,
        ]);

        // VA Number generation logic: prefix + customer_no
        $vaNo = ($data['partner_service_id'] ?? '').($data['customer_no'] ?? '');

        // Prevent duplicate VA (Strict Mode)
        $existing = BcaVirtualAccount::where('virtual_account_no', $vaNo)->first();
        if ($existing) {
            throw new \Exception('Virtual Account already exists');
        }

        $va = BcaVirtualAccount::create([
            'partner_service_id' => $data['partner_service_id'],
            'customer_no' => $data['customer_no'],
            'virtual_account_no' => $vaNo,
            'virtual_account_name' => $data['virtual_account_name'],
            'total_amount_value' => number_format((float) ($data['amount'] ?? 0), 2, '.', ''),
            'total_amount_currency' => $data['currency'] ?? 'IDR',
            'status' => VirtualAccountStatus::ACTIVE,
            'expired_at' => $data['expired_at'] ?? now()->addDays(7),
            'bill_details' => $data['bill_details'] ?? null,
            'free_texts' => $data['free_texts'] ?? null,
            'additional_info' => $data['additional_info'] ?? null,
        ]);

        Log::info('[BCA VA] VA created successfully', ['va_no' => $va->virtual_account_no]);

        return $va;
    }

    public function findByVirtualAccountNo(string $vaNo): ?BcaVirtualAccount
    {
        // Trim spaces for matching since BCA adds them
        $cleanVaNo = trim($vaNo);

        return BcaVirtualAccount::where('virtual_account_no', $cleanVaNo)->first();
    }

    /**
     * Check if VA is payable and return BCA reason/code if not
     */
    public function isPayable(BcaVirtualAccount $va, string $context = 'inquiry'): array
    {
        Log::info('[BCA VA] Validating VA payable status', [
            'va_no' => $va->virtual_account_no,
            'current_status' => $va->status,
            'context' => $context,
        ]);

        $isPayment = $context === 'payment';

        if ($va->status === VirtualAccountStatus::PAID) {
            return [
                'payable' => false,
                'code' => $isPayment ? '4042514' : '4042414',
                'reason' => [
                    'english' => 'Virtual Account is valid and has been paid',
                    'indonesia' => 'Virtual Account Valid sudah lunas',
                ],
            ];
        }

        if ($va->status === VirtualAccountStatus::EXPIRED || ($va->expired_at && $va->expired_at->isPast())) {
            return [
                'payable' => false,
                'code' => $isPayment ? '4042519' : '4042419',
                'reason' => [
                    'english' => 'Virtual Account is valid but expired',
                    'indonesia' => 'Virtual Account Valid sudah kedaluwarsa',
                ],
            ];
        }

        if ($va->status !== VirtualAccountStatus::ACTIVE) {
            return [
                'payable' => false,
                'code' => $isPayment ? '4042512' : '4042412',
                'reason' => [
                    'english' => 'Invalid Bill/Virtual Account [Not Found]',
                    'indonesia' => 'Virtual Account tidak terdaftar',
                ],
            ];
        }

        return ['payable' => true];
    }

    /**
     * Validate payment amount matches VA total amount
     */
    public function validateAmount(BcaVirtualAccount $va, string|float|int $paidAmount): array
    {
        $expected = (float) $va->total_amount_value;
        $actual = (float) $paidAmount;

        Log::info('[BCA VA] validateAmount ', [
            'expected' => $expected,
            'actual' => $actual,
        ]);

        // Use epsilon for float comparison safety if needed, here exact match is usually expected for BCA
        if (abs($expected - $actual) > 0.001) {
            return [
                'valid' => false,
                'code' => '4042513',
                'reason' => [
                    'english' => 'Invalid Amount',
                    'indonesia' => 'Jumlah pembayaran tidak valid',
                ],
            ];
        }

        return ['valid' => true];
    }

    /**
     * Build the inquiry response DTO from VA model
     */
    public function buildInquiryData(BcaVirtualAccount $va, string $requestId): InquiryResponseData
    {
        return new InquiryResponseData(
            inquiryStatus: '00',
            inquiryReason: ['english' => 'Success', 'indonesia' => 'Sukses'],
            partnerServiceId: '   '.$va->partner_service_id, // Match controller's 3-space padding
            customerNo: $va->customer_no,
            virtualAccountNo: '   '.$va->virtual_account_no, // Match controller's 3-space padding
            virtualAccountName: $va->virtual_account_name,
            inquiryRequestId: $requestId,
            subCompany: '00000',
            totalAmount: [
                'value' => $va->total_amount_value,
                'currency' => $va->total_amount_currency,
            ],
            billDetails: $va->bill_details ?? [],
            freeTexts: $va->free_texts ?? []
        );
    }

    public function markAsPaid(BcaVirtualAccount $va, array $paymentData): BcaVirtualAccount
    {
        Log::info('[BCA VA] Marking as paid', [
            'va_no' => $va->virtual_account_no,
            'payment_request_id' => $paymentData['paymentRequestId'],
        ]);

        $va->update([
            'status' => VirtualAccountStatus::PAID,
            'paid_amount_value' => $paymentData['paidAmount']['value'],
            'paid_amount_currency' => $paymentData['paidAmount']['currency'],
            'payment_request_id' => $paymentData['paymentRequestId'],
            'payment_flag_status' => $paymentData['paymentFlagStatus'] ?? '00',
            'trx_date_time' => $paymentData['trxDateTime'] ?? now(),
            'reference_no' => $paymentData['referenceNo'] ?? null,
        ]);

        return $va;
    }

    public function markAsExpired(BcaVirtualAccount $va): BcaVirtualAccount
    {
        $va->update(['status' => VirtualAccountStatus::EXPIRED]);

        return $va;
    }
}
