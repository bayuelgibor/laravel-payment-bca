<?php

namespace ESolution\BCAPayment\Models;

use Illuminate\Database\Eloquent\Model;

class BcaBilling extends Model
{
    protected $table = 'bca_billings';
    protected $fillable = [
        'trx_id',
        'virtual_account',
        'trx_amount',
        'customer_name',
        'customer_email',
        'customer_phone',
        'billing_type',
        'description',
        'va_status',
        'payment_amount',
        'payment_ntb',
        'paid_at',
        'expired_at',
        'last_inquiry_at'
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'last_inquiry_at' => 'datetime',
    ];
}
