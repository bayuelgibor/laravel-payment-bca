<?php

namespace ESolution\BCAPayment\DTO;

class PaymentResponseData
{
    public function __construct(
        public array $paymentFlagReason,
        public string $partnerServiceId,
        public string $customerNo,
        public string $virtualAccountNo,
        public string $paymentFlagStatus,
        public string $paymentRequestId,
        public string $trxDateTime,
        public string $referenceNo,
        public string $virtualAccountName = 'Custemer Test',
        public array $totalAmount = [],
        public array $paidAmount = [],
        public array $billDetails = [],
        public array $freeTexts = []
    ) {}

    public function toArray(): array
    {
        return [
            'paymentFlagReason' => $this->paymentFlagReason,
            'partnerServiceId' => $this->partnerServiceId,
            'customerNo' => $this->customerNo,
            'virtualAccountNo' => $this->virtualAccountNo,
            'paymentFlagStatus' => $this->paymentFlagStatus,
            'paymentRequestId' => $this->paymentRequestId,
            'trxDateTime' => $this->trxDateTime,
            'referenceNo' => $this->referenceNo,
            'virtualAccountName' => $this->virtualAccountName,
            'totalAmount' => $this->totalAmount,
            'paidAmount' => $this->paidAmount,
            'billDetails' => $this->billDetails,
            'freeTexts' => $this->freeTexts,
        ];
    }
}
