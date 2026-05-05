<?php

namespace ESolution\BCAPayment\Models;

use ESolution\BCAPayment\Enums\VirtualAccountStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BcaVirtualAccount extends Model
{
    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    protected $table = 'bca_virtual_accounts';

    protected $guarded = [];

    protected $casts = [
        'status' => VirtualAccountStatus::class,
        'bill_details' => 'array',
        'free_texts' => 'array',
        'additional_info' => 'array',
        'trx_date_time' => 'datetime',
        'expired_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function callbackLogs()
    {
        return $this->hasMany(BcaCallbackLog::class, 'virtual_account_no', 'virtual_account_no');
    }
}
