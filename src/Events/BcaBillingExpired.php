<?php

namespace ESolution\BCAPayment\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;
use ESolution\BCAPayment\Models\BcaBilling;

class BcaBillingExpired
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public BcaBilling $billing) {}
}
