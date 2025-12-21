<?php

namespace ESolution\BCAPayment\Support\Signature;

use ESolution\BCAPayment\Exceptions\BcaSignatureException;

class AsymmetricSignature
{
    public static function sign(string $privateKey, string $stringToSign): string
    {
        $key = openssl_pkey_get_private($privateKey);

        if ($key === false) {
            throw new BcaSignatureException('Invalid private key provided for BCA signature.');
        }

        $signature = '';
        $result = openssl_sign($stringToSign, $signature, $key, OPENSSL_ALGO_SHA256);

        if (is_resource($key) || $key instanceof \OpenSSLAsymmetricKey) {
            openssl_free_key($key);
        }

        if ($result === false) {
            throw new BcaSignatureException('Unable to generate RSA signature.');
        }

        return base64_encode($signature);
    }
}
