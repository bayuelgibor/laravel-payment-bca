<?php

namespace ESolution\BCAPayment\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthTokenB2BController extends Controller
{
    public function handle(Request $request, $tenantId = null)
    {
        Log::info('[BCA AUTH] Incoming request', [
            'tenant_id' => $tenantId,
            'ip' => $request->ip(),
        ]);

        // ======================
        // Read Headers
        // ======================
        $clientId = $request->header('X-CLIENT-KEY');
        $timestamp = $request->header('X-TIMESTAMP');
        $signature = $request->header('X-SIGNATURE');

        Log::info('[BCA AUTH] Headers received', [
            'client_id' => $clientId,
            'timestamp' => $timestamp,
            'signature_exist' => ! empty($signature),
            'signature_length' => $signature ? strlen($signature) : 0,
        ]);

        // ======================
        // Required header check
        // ======================
        if (! $clientId || ! $timestamp || ! $signature) {
            Log::warning('[BCA AUTH] Missing required headers');

            return response()->json([
                'responseCode' => '4007300',
                'responseMessage' => 'Bad Request',
            ], 400);
        }

        // ======================
        // Timestamp format check
        // ======================
        $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/';
        if (! preg_match($pattern, $timestamp)) {
            Log::warning('[BCA AUTH] Invalid timestamp format', [
                'timestamp' => $timestamp,
            ]);

            return response()->json([
                'responseCode' => '4007301',
                'responseMessage' => 'Invalid Field Format',
            ], 400);
        }

        // ======================
        // Load config
        // ======================
        $callbackConfigAll = config('bca.callback');

        Log::info('[BCA AUTH] Callback config loaded', [
            'available_clients' => array_keys($callbackConfigAll ?? []),
        ]);

        if (empty($callbackConfigAll[$clientId])) {
            Log::warning('[BCA AUTH] Client not registered', [
                'client_id' => $clientId,
            ]);

            return response()->json([
                'responseCode' => '4017300',
                'responseMessage' => 'Unauthorized. [Unknown client]',
            ], 401);
        }

        $config = $callbackConfigAll[$clientId];

        // ======================
        // String to sign
        // ======================
        $stringToSign = $clientId.'|'.$timestamp;

        Log::info('[BCA AUTH] String to sign generated', [
            'string_to_sign' => $stringToSign,
        ]);

        // ======================
        // Decode signature
        // ======================
        $decodedSignature = base64_decode($signature, true);

        if ($decodedSignature === false) {
            Log::error('[BCA AUTH] Failed to decode Base64 signature');

            return response()->json([
                'responseCode' => '4017300',
                'responseMessage' => 'Unauthorized. [Signature]',
            ], 401);
        }

        Log::info('[BCA AUTH] Signature decoded', [
            'decoded_length' => strlen($decodedSignature),
        ]);

        // ======================
        // Load public key helper
        // ======================
        $loadPublicKey = function ($publicKeyString, $publicKeyPath) {
            if (! empty($publicKeyString)) {
                $key = openssl_pkey_get_public($publicKeyString);
                if ($key !== false) {
                    return $key;
                }
            }

            if (! empty($publicKeyPath)) {
                $fullPath = base_path($publicKeyPath);
                if (file_exists($fullPath) && is_readable($fullPath)) {
                    $content = file_get_contents($fullPath);
                    $key = openssl_pkey_get_public($content);
                    if ($key !== false) {
                        return $key;
                    }
                }
            }

            return null;
        };

        // ======================
        // Load public key
        // ======================
        Log::info('[BCA AUTH] Loading public key', [
            'public_key_path' => $config['public_key_path'] ?? null,
        ]);

        $publicKeyQris = $loadPublicKey(null, $config['public_key_path'] ?? null);

        if (! $publicKeyQris) {
            Log::error('[BCA AUTH] Failed to load public key', [
                'openssl_error' => openssl_error_string(),
            ]);

            return response()->json([
                'responseCode' => '4017300',
                'responseMessage' => 'Unauthorized. [Invalid Public Key]',
            ], 401);
        }

        Log::info('[BCA AUTH] Public key loaded successfully');

        // ======================
        // Verify signature
        // ======================
        $verifyQris = openssl_verify(
            $stringToSign,
            $decodedSignature,
            $publicKeyQris,
            OPENSSL_ALGO_SHA256
        );

        Log::info('[BCA AUTH] Signature verification result', [
            'verify_result' => $verifyQris,
            'openssl_error' => $verifyQris === 0 ? openssl_error_string() : null,
        ]);

        if ($verifyQris !== 1) {
            Log::warning('[BCA AUTH] Signature verification failed');

            return response()->json([
                'responseCode' => '4017300',
                'responseMessage' => 'Unauthorized. [Signature]',
            ], 401);
        }

        // ======================
        // Generate token
        // ======================
        $token = Str::random(64);

        Log::info('[BCA AUTH] Access token generated');

        // ======================
        // Tenant init
        // ======================
        $tenant = $this->initializeTenantIfNeeded($tenantId);

        Log::info('[BCA AUTH] Tenant initialized', [
            'tenant_id' => $tenantId,
        ]);

        // ======================
        // Store token
        // ======================
        DB::table('bca_access_tokens')->insert([
            'client_id' => $clientId,
            'token' => $token,
            'expires_at' => now()->addHours(1),
        ]);

        Log::info('[BCA AUTH] Token stored to database', [
            'client_id' => $clientId,
        ]);

        return response()->json([
            'responseCode' => '2007300',
            'responseMessage' => 'Successful',
            'accessToken' => $token,
            'tokenType' => 'BearerToken',
            'expiresIn' => 3600,
        ], 200);
    }

    protected function initializeTenantIfNeeded($tenantId = null): ?object
    {
        if (! $tenantId) {
            return null;
        }

        // tenancy() helper exists?
        if (! function_exists('tenancy')) {
            return null;
        }

        try {
            $tenantModel = config('tenancy.tenant_model');

            if (! $tenantModel || ! class_exists($tenantModel)) {
                return null;
            }

            $tenant = $tenantModel::find($tenantId);

            if (! $tenant) {
                return null;
            }

            tenancy()->initialize($tenant);

            return $tenant;
        } catch (\Throwable $e) {
            // jangan pernah throw error di package callback
            report($e);

            return null;
        }
    }
}
