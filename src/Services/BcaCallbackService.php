<?php

namespace ESolution\BCAPayment\Services;

use ESolution\BCAPayment\DTO\PaymentResponseData;
use ESolution\BCAPayment\Models\BcaCallbackLog;
use ESolution\BCAPayment\Models\BcaVirtualAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BcaCallbackService
{
    public function __construct(
        protected VirtualAccountService $vaService
    ) {}

    /**
     * Log raw callback request and final response
     */
    public function logCallback(string $type, Request $request, ?string $responseCode = null, ?array $responseBody = null): BcaCallbackLog
    {
        Log::debug("[BCA VA] Logging callback: $type", [
            'type' => $type,
            'response_code' => $responseCode,
        ]);

        return BcaCallbackLog::create([
            'type' => $type,
            'virtual_account_no' => trim($request->virtualAccountNo ?? ''),
            'request_headers' => $request->headers->all(),
            'request_body' => $request->all(),
            'response_code' => $responseCode,
            'response_body' => $responseBody,
        ]);
    }

    /**
     * Process payment notification and update local VA status
     */
    public function handlePaymentNotification(array $data): ?BcaVirtualAccount
    {
        $vaNo = trim($data['virtualAccountNo'] ?? '');
        $va = $this->vaService->findByVirtualAccountNo($vaNo);

        if (! $va) {
            Log::error('[BCA VA] Payment callback: Virtual Account not found', ['va_no' => $vaNo]);

            return null;
        }

        // Logic check: only process payment for active VAs
        $payableCheck = $this->vaService->isPayable($va);
        if (! $payableCheck['payable']) {
            Log::warning('[BCA VA] Payment callback on invalid VA', [
                'va_no' => $vaNo,
                'status' => $va->status,
            ]);

            return $va;
        }

        return $this->vaService->markAsPaid($va, $data);
    }

    /**
     * Build the payment response DTO
     */
    public function buildPaymentResponse(BcaVirtualAccount $va, array $requestData): PaymentResponseData
    {
        return new PaymentResponseData(
            paymentFlagReason: ['english' => 'Success', 'indonesia' => 'Sukses'],
            partnerServiceId: '   '.$va->partner_service_id,
            customerNo: $va->customer_no,
            virtualAccountNo: '   '.$va->virtual_account_no,
            paymentFlagStatus: '00',
            paymentRequestId: $requestData['paymentRequestId'] ?? '',
            trxDateTime: $requestData['trxDateTime'] ?? now()->toIso8601String(),
            referenceNo: $va->reference_no ?? ($requestData['referenceNo'] ?? ''),
            virtualAccountName: $va->virtual_account_name,
            totalAmount: [
                'value' => $va->total_amount_value,
                'currency' => $va->total_amount_currency,
            ],
            paidAmount: [
                'value' => $requestData['paidAmount']['value'] ?? $va->total_amount_value,
                'currency' => $requestData['paidAmount']['currency'] ?? $va->total_amount_currency,
            ],
            billDetails: $va->bill_details ?? [],
            freeTexts: $va->free_texts ?? []
        );
    }
}
