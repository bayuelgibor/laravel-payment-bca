<?php

namespace ESolution\BCAPayment\Support;

class ExternalId
{
    public static function generateNumeric36(): string
    {
        $timestamp = (string) (int) (microtime(true) * 1000);
        $random = str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $id = $timestamp . $random;

        return substr(preg_replace('/\D/', '', $id), 0, 36);
    }
}
