<?php

namespace ESolution\BCAPayment\Support\Signature;

class SymmetricSignature
{
    public static function sign(string $clientSecret, string $stringToSign): string
    {
        $raw = hash_hmac('sha512', $stringToSign, $clientSecret, true);

        return base64_encode($raw);
    }
}
