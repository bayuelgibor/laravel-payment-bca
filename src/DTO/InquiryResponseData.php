<?php

namespace ESolution\BCAPayment\DTO;

class InquiryResponseData
{
    public function __construct(
        public string $inquiryStatus,
        public array $inquiryReason,
        public string $partnerServiceId,
        public string $customerNo,
        public string $virtualAccountNo,
        public string $virtualAccountName,
        public string $inquiryRequestId,
        public string $subCompany = '00000',
        public array $totalAmount = [],
        public array $billDetails = [],
        public array $freeTexts = []
    ) {}

    public function toArray(): array
    {
        return [
            'inquiryStatus' => $this->inquiryStatus,
            'inquiryReason' => $this->inquiryReason,
            'partnerServiceId' => $this->partnerServiceId,
            'customerNo' => $this->customerNo,
            'virtualAccountNo' => $this->virtualAccountNo,
            'virtualAccountName' => $this->virtualAccountName,
            'inquiryRequestId' => $this->inquiryRequestId,
            'subCompany' => $this->subCompany,
            'totalAmount' => $this->totalAmount,
            'billDetails' => $this->billDetails,
            'freeTexts' => $this->freeTexts,
        ];
    }
}
