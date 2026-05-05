<?php

namespace ESolution\BCAPayment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BcaCallbackLog extends Model
{
    /**
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'string';

    protected $table = 'bca_callback_logs';

    protected $guarded = [];

    protected $casts = [
        'request_headers' => 'array',
        'request_body' => 'array',
        'response_body' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function virtualAccount()
    {
        return $this->belongsTo(BcaVirtualAccount::class, 'virtual_account_no', 'virtual_account_no');
    }
}
