<?php

namespace ESolution\BCAPayment\Enums;

enum VirtualAccountStatus: string
{
    case ACTIVE = 'active';     // VA created, waiting for payment
    case PAID = 'paid';       // Payment received
    case EXPIRED = 'expired';    // Past expiry
    case CANCELLED = 'cancelled';  // Cancelled by system
}
