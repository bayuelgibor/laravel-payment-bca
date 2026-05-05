<?php

namespace ESolution\BCAPayment\Http\Controllers;

use ESolution\BCAPayment\Services\BcaCallbackService;
use ESolution\BCAPayment\Services\VirtualAccountService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BcaNotificationController extends Controller
{
    public function inquiry(Request $request, $tenantId = null)
    {
        $enableLog = true; // config('bca.callback_debug')??false; // ← set true jika ingin aktifkan log

        $log = function (string $message, array $context = []) use ($enableLog) {
            if ($enableLog) {
                Log::info($message, $context);
            }
        };

        $log('[BCA VA] Callback started');

        $log('[BCA VA] Callback Header', $request->headers->all());

        // ===== INIT TENANT (SAFE) =====
        $tenant = $this->initializeTenantIfNeeded($tenantId);
        $log('[BCA VA] Tenant initialized', [
            'tenant_id' => $tenantId,
        ]);

        // ===== STORE RAW CALLBACK LOG =====
        $log('[BCA VA] Storing raw callback log');

        // ====================== VALIDATE AUTH ===================
        $token = $request->header('Authorization');
        $externaiId = $request->header('X-EXTERNAL-ID');

        $log('[BCA VA] Authorization header received', [
            'authorization_present' => ! empty($token),
        ]);

        if (! $token || ! str_starts_with($token, 'Bearer ')) {
            $log('[BCA VA] Invalid Authorization header format');

            return response()->json([
                'responseCode' => '4002401',
                'responseMessage' => 'Invalid Field Format',
            ], 400);
        }

        $token = str_replace('Bearer ', '', $token);
        $log('[BCA VA] Bearer token extracted');

        $tokenData = DB::table('bca_access_tokens')
            ->where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        $log('[BCA VA] Token lookup executed', [
            'token_valid' => (bool) $tokenData,
        ]);

        if (! $tokenData) {
            $log('[BCA VA] Token invalid or expired');

            return response()->json([
                'responseCode' => '4012401',
                'responseMessage' => 'Invalid Token (B2B)',
            ], 401);
        }

        // ====================== START CALLBACK CONTROLLER ===================
        $log('[BCA VA] Token authentication passed');

        $validator = Validator::make($request->all(), [
            // ===== MANDATORY =====
            'virtualAccountNo' => ['required', 'filled', 'regex:/^\s{0,3}\d+$/'],
            'partnerServiceId' => ['required', 'filled', 'string', 'max:8'],
            'customerNo' => ['required', 'filled', 'string', 'max:20'],
            'inquiryRequestId' => ['required', 'filled', 'string', 'max:128'],
            // ===== CONDITIONAL =====
            'paymentRequestId' => ['nullable', 'string', 'max:128'],
            // ===== OPTIONAL =====
            'paymentFlagReason.english' => ['nullable', 'string', 'max:200'],
            'paymentFlagReason.indonesia' => ['nullable', 'string', 'max:200'],
            'paidAmount.value' => ['nullable', 'numeric'],
            'paidAmount.currency' => ['nullable', 'string', 'size:3'],
            'totalAmount.value' => ['nullable', 'numeric'],
            'totalAmount.currency' => ['nullable', 'string', 'size:3'],
            'transactionDate' => ['nullable', 'date'],
            'referenceNo' => ['nullable', 'string', 'max:15'],
            'paymentFlagStatus' => ['nullable', 'string', 'size:2'],
            // ===== billDetails =====
            'billDetails' => ['nullable', 'array', 'max:24'],
            'billDetails.*.billNo' => ['nullable', 'string', 'max:18'],
            'billDetails.*.billSubCompany' => ['nullable', 'string', 'max:5'],
            'billDetails.*.status' => ['nullable', 'string', 'size:2'],
        ]);

        $log('[BCA VA] Payload validation executed', [
            'validation_failed' => $validator->fails(),
        ]);

        $conflict = $this->checkAndStoreString($externaiId);
        $virtualAccountData = [
            'inquiryStatus' => '01',
            'inquiryReason' => [
                'english' => 'Inquiry Success',
                'indonesia' => 'Inquiry Berhasil',
            ],
            'partnerServiceId' => ! empty($request->partnerServiceId) ? '   '.$request->partnerServiceId : '',
            'customerNo' => $request->customerNo ?? '',
            'virtualAccountNo' => ! empty($request->virtualAccountNo) ? '   '.$request->virtualAccountNo : '',
            'inquiryRequestId' => $request->inquiryRequestId ?? '',
            'subCompany' => '00000',
            'billDetails' => (! empty($request->billDetails[0]) ? $request->billDetails : []),
            'freeTexts' => $request->freeTexts ?? [],
        ];

        if (! $conflict) {

            $virtualAccountData['inquiryReason']['indonesia'] = 'Konflik';
            $virtualAccountData['inquiryReason']['english'] = 'Conflict';

            return response()->json([
                'responseCode' => '4092400',
                'responseMessage' => 'Conflict',
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ], 409);
        }

        if ($validator->fails()) {
            $errors = $validator->errors()->getMessages();

            // $firstField = array_key_first($errors);
            // $firstErrorMessage = $errors[$firstField][0];

            $failed = $validator->failed();

            // Get the first failed field and its first failed rule
            $firstField = array_key_first($failed);
            $firstRule = array_key_first($failed[$firstField]);

            // Default: format error
            $responseCode = '4002401';
            $responseMsg = 'Invalid Field Format';
            $responseMsgIndo = 'Field format tidak valid';

            // Kalau error REQUIRED
            if (in_array($firstRule, ['Required', 'Filled', 'Present'])) {
                // if (str_contains(strtolower($firstErrorMessage), 'required')) {
                $responseCode = '4002402';
                $responseMsg = 'Invalid Mandatory Field';
                $responseMsgIndo = 'Field wajib tidak valid';
            }
            $field = collect($validator->errors()->keys())->first();

            $virtualAccountData['inquiryReason']['indonesia'] = $responseMsgIndo.' '.$field;
            $virtualAccountData['inquiryReason']['english'] = $responseMsg.' '.$field;

            return response()->json([
                'responseCode' => $responseCode,
                'responseMessage' => $responseMsg.' '.$field,
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ], 400);
        }
        // ===== LOAD CALLBACK CONFIG =====
        $clientId = $tokenData->client_id;
        $callbackConfigAll = config('bca.callback');

        $log('[BCA VA] Callback config loaded');

        if (empty($callbackConfigAll[$clientId])) {
            $log('[BCA VA] Client not found in callback config', [
                'client_id' => $clientId,
            ]);

            $virtualAccountData['inquiryReason']['indonesia'] = 'Klien tidak memiliki hak akses';
            $virtualAccountData['inquiryReason']['english'] = 'Unauthorized Client';

            return response()->json([
                'responseCode' => '4012400',
                'responseMessage' => 'Unauthorized Client',
            ], 401);
        }

        $config = $callbackConfigAll[$clientId];
        $log('[BCA VA] Client callback config assigned');

        $timestamp = $request->header('X-TIMESTAMP');
        $signature = $request->header('X-SIGNATURE') ?? '';

        $log('[BCA VA] Signature headers received', [
            'timestamp' => $timestamp,
            'signature_present' => ! empty($signature),
        ]);

        $absoluteUrl = $request->fullUrl();
        $url = $request->getPathInfo();

        $pos = strpos($url, '/snap/');
        $urlSnap = $pos !== false ? substr($url, $pos) : '';

        $log('[BCA VA] URL resolved', [
            'absolute_url' => $absoluteUrl,
            'path' => $url,
            'snap_path' => $urlSnap,
        ]);

        $body = $request->getContent();
        $bodyRaw = json_decode($body, true) ?? [];

        $log('[BCA VA] Raw body captured', [
            'raw_body' => $bodyRaw,
        ]);

        $log('[BCA VA] Signature generated using snap path');

        // ===== SIGNATURE COMPARISON =====

        $stringToSign = $clientId.'|'.$timestamp;
        $valid1 = $this->verifyRsa($stringToSign, $signature, $config); // hash_equals($signature, $expected) || hash_equals($signature, $expectedAlt);
        $url = $request->getPathInfo();
        $bodyRaw = $request->getContent();
        $valid2 = $this->generateSignature($signature, $url, 'POST', $token, $config['client_secret'] ?? '', $bodyRaw, strval($timestamp));
        $valid = ($valid1 || $valid2);

        $log('[BCA VA] Signature comparison result', [
            'is_valid' => $valid,
        ]);

        // ===== REAL VA LOOKUP FROM DATABASE =====
        $vaService = app(VirtualAccountService::class);
        $callbackService = app(BcaCallbackService::class);

        $vaNo = trim($request->virtualAccountNo ?? '');
        $va = $vaService->findByVirtualAccountNo($vaNo);

        // check invoice
        // if not found
        if ($valid && ! $va) {
            $virtualAccountData['inquiryReason']['indonesia'] = 'Virtual Account tidak terdaftar';
            $virtualAccountData['inquiryReason']['english'] = 'Invalid Bill/Virtual Account [Not Found]';

            $dataRespose = [
                'responseCode' => '4042412',
                'responseMessage' => 'Invalid Bill/Virtual Account [Not Found]',
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ];

            $callbackService->logCallback('inquiry', $request, '4042412', $dataRespose);

            return response()->json($dataRespose, 404);
        }

        // populate from real data
        if ($va) {
            $virtualAccountData['virtualAccountName'] = $va->virtual_account_name;
            $virtualAccountData['totalAmount']['value'] = $va->total_amount_value;
            $virtualAccountData['totalAmount']['currency'] = $va->total_amount_currency;

            // status check (paid/expired)
            $check = $vaService->isPayable($va, 'inquiry');
            if ($valid && ! $check['payable']) {
                $virtualAccountData['inquiryReason'] = $check['reason'];
                $responseMsg = $check['code'] === '4042414' ? 'Paid Bill' : 'Invalid Bill/Virtual Account';

                $dataRespose = [
                    'responseCode' => $check['code'],
                    'responseMessage' => $responseMsg,
                    'virtualAccountData' => $virtualAccountData,
                    'additionalInfo' => (object) ($request->additionalInfo ?? []),
                ];

                $callbackService->logCallback('inquiry', $request, $check['code'], $dataRespose);

                return response()->json($dataRespose, 404);
            }
        }

        // if success
        $virtualAccountData['inquiryStatus'] = '00';
        $virtualAccountData['inquiryReason']['indonesia'] = 'Sukses';
        $virtualAccountData['inquiryReason']['english'] = 'Success';

        $log('[BCA VA] Callback completed');

        $dataRespose = [
            'responseCode' => $valid ? '2002400' : '4012400',
            'responseMessage' => ($valid ? 'Successful' : 'Unauthorized. [Signature]'),
            'virtualAccountData' => $valid ? $virtualAccountData : [],
            'additionalInfo' => (object) ($request->additionalInfo ?? []),
        ];

        if (! $valid) {
            unset($dataRespose['virtualAccountData']);
            unset($dataRespose['additionalInfo']);
        }

        $callbackService->logCallback('inquiry', $request, $dataRespose['responseCode'], $dataRespose);

        return response()->json($dataRespose, ($valid ? 200 : 401));
    }

    public function payment(Request $request, $tenantId = null)
    {
        $enableLog = true; // config('bca.callback_debug')??false; // ← set true jika ingin aktifkan log

        $log = function (string $message, array $context = []) use ($enableLog) {
            if ($enableLog) {
                Log::info($message, $context);
            }
        };

        $log('[BCA VA] Callback started');

        $log('[BCA VA] Callback Header', $request->headers->all());

        // ===== INIT TENANT (SAFE) =====
        $tenant = $this->initializeTenantIfNeeded($tenantId);
        $log('[BCA VA] Tenant initialized', [
            'tenant_id' => $tenantId,
        ]);

        // ===== STORE RAW CALLBACK LOG =====
        $log('[BCA VA] Storing raw callback log');

        // ====================== VALIDATE AUTH ===================
        $token = $request->header('Authorization');
        $externaiId = $request->header('X-EXTERNAL-ID');

        $log('[BCA VA] Authorization header received', [
            'authorization_present' => ! empty($token),
        ]);

        if (! $token || ! str_starts_with($token, 'Bearer ')) {
            $log('[BCA VA] Invalid Authorization header format');

            return response()->json([
                'responseCode' => '4002401',
                'responseMessage' => 'Invalid Field Format',
            ], 400);
        }

        $token = str_replace('Bearer ', '', $token);
        $log('[BCA VA] Bearer token extracted');

        $tokenData = DB::table('bca_access_tokens')
            ->where('token', $token)
            ->where('expires_at', '>', now())
            ->first();

        $log('[BCA VA] Token lookup executed', [
            'token_valid' => (bool) $tokenData,
        ]);

        if (! $tokenData) {
            $log('[BCA VA] Token invalid or expired');

            return response()->json([
                'responseCode' => '4012501',
                'responseMessage' => 'Invalid Token (B2B)',
            ], 401);
        }

        // ====================== START CALLBACK CONTROLLER ===================
        $log('[BCA VA] Token authentication passed');
        $payload = $request->all();
        foreach ($payload as $key => $value) {
            if ($payload[$key] === '') {
                $payload[$key] = null;
            }
        }

        if (isset($payload['billDetails']) && is_array($payload['billDetails'])) {
            $payload['billDetails'] = array_values(
                array_filter($payload['billDetails'], fn ($item) => ! is_null($item))
            );
        }

        $validator = Validator::make($payload, [
            // ===== MANDATORY =====
            'partnerServiceId' => [
                'required',
                'filled',
                'string',
                'max:8',
                // boleh spasi di depan, sisanya digit
                'regex:/^\s*\d+$/',
            ],

            'customerNo' => [
                'required',
                'filled',
                'string',
                'max:20',
                'regex:/^\d+$/',
            ],

            'virtualAccountNo' => [
                'required',
                'filled',
                'string',
                'max:28',
                'regex:/^\s*\d+$/',
            ],

            'paymentRequestId' => [
                'required',
                'string',
                'max:128',
            ],

            // ===== OPTIONAL =====
            'virtualAccountName' => [
                'nullable',
                'string',
                'max:255',
            ],

            'channelCode' => [
                'nullable',
                'digits:4',
            ],

            'hashedSourceAccountNo' => [
                'nullable',
                'string',
                'size:32',
            ],

            'sourceBankCode' => [
                'nullable',
                'string',
                'size:3',
            ],

            'referenceNo' => [
                'nullable',
                'string',
                'max:64',
            ],

            'flagAdvise' => [
                'nullable',
                'string',
                'size:1',
            ],

            'subCompany' => [
                'nullable',
                'string',
                'max:5',
            ],

            // ===== paidAmount (MANDATORY OBJECT) =====
            'paidAmount' => [
                'required',
                'array',
            ],

            'paidAmount.value' => [
                'required',
                'filled',
                // format String(16.2)
                'regex:/^\d{1,14}(\.\d{2})$/',
            ],

            'paidAmount.currency' => [
                'required',
                'string',
                'size:3',
            ],

            // ===== billDetails =====
            'billDetails' => [
                'nullable',
                'array',
                'max:24',
            ],

            'billDetails.*.billNo' => [
                'nullable',
                'string',
                'max:18',
            ],

            'billDetails.*.billDescription.english' => [
                'nullable',
                'string',
                'max:18',
            ],

            'billDetails.*.billDescription.indonesia' => [
                'nullable',
                'string',
                'max:18',
            ],

            'billDetails.*.billSubCompany' => [
                'nullable',
                'string',
                'max:5',
            ],

            'billDetails.*.billAmount.value' => [
                'required_with:billDetails',
                'regex:/^\d{1,14}(\.\d{2})$/',
            ],

            'billDetails.*.billAmount.currency' => [
                'required_with:billDetails',
                'string',
                'size:3',
            ],

            'billDetails.*.billReferenceNo' => [
                'nullable',
                'digits_between:1,15',
            ],

            // ===== additionalInfo =====
            'additionalInfo' => [
                'nullable',
                'array',
            ],
        ]);

        $log('[BCA VA] Payload validation executed', [
            'validation_failed' => $validator->fails(),
        ]);
        $conflict = $this->checkAndStoreString($externaiId);
        $virtualAccountData = [
            'paymentFlagReason' => [
                'english' => 'Failed',
                'indonesia' => 'Gagal',
            ],
            'partnerServiceId' => ! empty($request->partnerServiceId) ? '   '.$request->partnerServiceId : '',
            'customerNo' => $request->customerNo ?? '',
            'virtualAccountNo' => ! empty($request->virtualAccountNo) ? '   '.$request->virtualAccountNo : '',
            'paymentRequestId' => $request->paymentRequestId ?? '',
            'trxDateTime' => $request->trxDateTime ?? '',
            'referenceNo' => $request->referenceNo ?? '',
            'paymentFlagStatus' => '01',
            'totalAmount' => ['value' => ($request->totalAmount['value'] ?? '0.00'), 'currency' => ($request->totalAmount['currency'] ?? 'IDR')],
            'paidAmount' => ['value' => ($request->paidAmount['value'] ?? '0.00'), 'currency' => ($request->paidAmount['currency'] ?? 'IDR')],
            'billDetails' => (! empty($request->billDetails[0]) ? $request->billDetails : []),
            'freeTexts' => $request->freeTexts ?? [],
        ];

        $paymentRequestId = $request->paymentRequestId ?? '';

        $idempotencyKey = 'bca_flag:'.sha1($externaiId.'|'.$paymentRequestId);
        if (Cache::has($idempotencyKey)) {

            $firstResponse = Cache::get($idempotencyKey);

            return response()->json([
                'responseCode' => '4042518',
                'responseMessage' => 'Inconsistent Request',
                'virtualAccountData' => $firstResponse,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ], 404);
        }

        if (! $conflict) {

            $virtualAccountData['paymentFlagReason']['indonesia'] = 'Tidak bisa menggunakan X-EXTERNAL-ID yang sama';
            $virtualAccountData['paymentFlagReason']['english'] = 'Cannot use the same X-EXTERNAL-ID';

            return response()->json([
                'responseCode' => '4092500',
                'responseMessage' => 'Conflict',
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ], 409);
        }
        if ($validator->fails()) {

            // Get failed validation rules instead of error messages (language-agnostic)
            $failed = $validator->failed();

            // Get the first failed field and its first failed rule
            $firstField = array_key_first($failed);
            $firstRule = array_key_first($failed[$firstField]);

            // Default response: field format error
            $responseCode = '4002501';
            $responseMsg = 'Invalid Field Format';
            $responseMsgIndo = 'Field format tidak valid';

            // Mandatory field error (Required / Filled / Present)
            if (in_array($firstRule, ['Required', 'Filled', 'Present'])) {
                $responseCode = '4002502';
                $responseMsg = 'Invalid Mandatory Field';
                $responseMsgIndo = 'Field wajib tidak valid';
            }
            $virtualAccountData['paymentFlagReason']['indonesia'] = $responseMsgIndo.' '.$firstField;
            $virtualAccountData['paymentFlagReason']['english'] = $responseMsg.' '.$firstField;

            return response()->json([
                'responseCode' => $responseCode,
                'responseMessage' => $responseMsg.' '.$firstField,
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ], 400);
        }

        // ===== LOAD CALLBACK CONFIG =====
        $clientId = $tokenData->client_id;
        $callbackConfigAll = config('bca.callback');

        $log('[BCA VA] Callback config loaded');

        if (empty($callbackConfigAll[$clientId])) {
            $log('[BCA VA] Client not found in callback config', [
                'client_id' => $clientId,
            ]);

            return response()->json([
                'responseCode' => '4012400',
                'responseMessage' => 'Unauthorized Client',
            ], 401);
        }

        $config = $callbackConfigAll[$clientId];
        $log('[BCA VA] Client callback config assigned');

        $timestamp = $request->header('X-TIMESTAMP');
        $signature = $request->header('X-SIGNATURE') ?? '';

        $log('[BCA VA] Signature headers received', [
            'timestamp' => $timestamp,
            'signature_present' => ! empty($signature),
        ]);

        $absoluteUrl = $request->fullUrl();
        $url = $request->getPathInfo();

        $pos = strpos($url, '/snap/');
        $urlSnap = $pos !== false ? substr($url, $pos) : '';

        $log('[BCA VA] URL resolved', [
            'absolute_url' => $absoluteUrl,
            'path' => $url,
            'snap_path' => $urlSnap,
        ]);

        $body = $request->getContent();
        $bodyRaw = json_decode($body, true) ?? [];

        $log('[BCA VA] Raw body captured', [
            'raw_body' => $bodyRaw,
        ]);

        $log('[BCA VA] Signature generated using snap path');

        // ===== SIGNATURE COMPARISON =====
        $stringToSign = $clientId.'|'.$timestamp;
        $valid1 = $this->verifyRsa($stringToSign, $signature, $config); // hash_equals($signature, $expected) || hash_equals($signature, $expectedAlt);
        $url = $request->getPathInfo();
        $bodyRaw = $request->getContent();
        $valid2 = $this->generateSignature($signature, $url, 'POST', $token, $config['client_secret'] ?? '', $bodyRaw, strval($timestamp));
        $valid = ($valid1 || $valid2);

        $log('[BCA VA] Signature comparison result', [
            'is_valid' => $valid,
        ]);

        // ===== REAL VA LOOKUP FROM DATABASE =====
        $vaService = app(VirtualAccountService::class);
        $callbackService = app(BcaCallbackService::class);

        $vaNo = trim($request->virtualAccountNo ?? '');
        $va = $vaService->findByVirtualAccountNo($vaNo);

        // check invoice
        // if not found
        if ($valid && ! $va) {
            $virtualAccountData['paymentFlagReason']['indonesia'] = 'Virtual Account tidak terdaftar';
            $virtualAccountData['paymentFlagReason']['english'] = 'Invalid Bill/Virtual Account [Not Found]';

            Cache::put($idempotencyKey, $virtualAccountData, now()->addHours(24));

            $dataRespose = [
                'responseCode' => '4042512',
                'responseMessage' => 'Invalid Bill/Virtual Account [Not Found]',
                'virtualAccountData' => $virtualAccountData,
                'additionalInfo' => (object) ($request->additionalInfo ?? []),
            ];

            $callbackService->logCallback('payment', $request, '4042512', $dataRespose);

            return response()->json($dataRespose, 404);
        }

        if ($va) {
            $virtualAccountData['virtualAccountName'] = $va->virtual_account_name;

            // status check (paid/expired)
            $check = $vaService->isPayable($va, 'payment');
            if ($valid && ! $check['payable']) {
                $virtualAccountData['paymentFlagReason'] = $check['reason'];
                $responseMsg = $check['code'] === '4042514' ? 'Paid Bill' : 'Invalid Bill/Virtual Account';

                Cache::put($idempotencyKey, $virtualAccountData, now()->addHours(24));

                $dataRespose = [
                    'responseCode' => $check['code'],
                    'responseMessage' => $responseMsg,
                    'virtualAccountData' => $virtualAccountData,
                    'additionalInfo' => (object) ($request->additionalInfo ?? []),
                ];

                $callbackService->logCallback('payment', $request, $check['code'], $dataRespose);

                return response()->json($dataRespose, 404);
            }

            // amount check
            $amountCheck = $vaService->validateAmount($va, $request->paidAmount['value'] ?? 0);
            if ($valid && ! $amountCheck['valid']) {
                $virtualAccountData['paymentFlagReason'] = $amountCheck['reason'];

                Cache::put($idempotencyKey, $virtualAccountData, now()->addHours(24));

                $dataRespose = [
                    'responseCode' => $amountCheck['code'],
                    'responseMessage' => $amountCheck['reason']['english'],
                    'virtualAccountData' => $virtualAccountData,
                    'additionalInfo' => (object) ($request->additionalInfo ?? []),
                ];

                $callbackService->logCallback('payment', $request, $amountCheck['code'], $dataRespose);

                return response()->json($dataRespose, 404);
            }
        }

        // if success
        if ($valid && $va) {
            $vaService->markAsPaid($va, $request->all());

            $virtualAccountData['paymentFlagStatus'] = '00';
            $virtualAccountData['paymentFlagReason']['indonesia'] = 'Sukses';
            $virtualAccountData['paymentFlagReason']['english'] = 'Success';
        }

        $log('[BCA VA] Callback completed');

        $dataRespose = [
            'responseCode' => $valid ? '2002500' : '4012500',
            'responseMessage' => ($valid ? 'Successful' : 'Unauthorized. [Signature]'),
            'virtualAccountData' => $valid ? $virtualAccountData : [],
            'additionalInfo' => (object) ($request->additionalInfo ?? []),
        ];

        if (! $valid) {
            unset($dataRespose['virtualAccountData']);
            unset($dataRespose['additionalInfo']);
        } else {
            Cache::put($idempotencyKey, $virtualAccountData, now()->addHours(24));
        }

        $callbackService->logCallback('payment', $request, $dataRespose['responseCode'], $dataRespose);

        return response()->json($dataRespose, ($valid ? 200 : 401));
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

    public function verifyRsa(string $stringToSign, string $signatureBase64, $config): bool
    {

        $publicPath = $config['public_key_path'] ? base_path($config['public_key_path']) : null;
        if (! $publicPath || ! file_exists($publicPath)) {
            return false;
        }
        $pub = openssl_pkey_get_public(file_get_contents($publicPath));
        if (! $pub) {
            return false;
        }
        $ok = openssl_verify($stringToSign, base64_decode($signatureBase64), $pub, OPENSSL_ALGO_SHA256);

        return $ok === 1;

    }

    public function checkAndStoreString(string $value, int $ttlSeconds = 3600): bool
    {
        $cacheKey = 'string_array_cache';

        // Ambil cache (default array kosong)
        $values = Cache::get($cacheKey, []);

        // Sudah ada?
        if (in_array($value, $values, true)) {
            return false;
        }

        // Tambahkan ke array
        $values[] = $value;

        // Simpan kembali ke cache
        Cache::put($cacheKey, $values, $ttlSeconds);

        return true;
    }

    public function generateSignature(
        string $signatureReq,
        string $endpoint,
        string $httpMethod,
        string $accessToken,
        string $clientSecret,
        string $bodyRaw = '',
        ?string $timestamp = null
    ): bool {

        // 1. Timestamp
        if (! $timestamp) {
            $timestamp = now()->format('Y-m-d\TH:i:sP');
        }

        // 2. Body hash
        if (
            strtoupper($httpMethod) === 'GET' ||
            $bodyRaw === '' ||
            $bodyRaw === null
        ) {
            $bodyHash = hash('sha256', '');
        } else {
            $bodyHash = hash('sha256', $bodyRaw);
        }

        // 3. String To Sign
        $stringToSign = strtoupper($httpMethod)
            .':'.$endpoint
            .':'.$accessToken
            .':'.$bodyHash
            .':'.$timestamp;

        // 4. Signature (HMAC SHA512 → BASE64)
        $signature = base64_encode(
            hash_hmac('sha512', $stringToSign, $clientSecret, true)
        );
        Log::info('signature suppose to be : '.$signature);

        return hash_equals($signatureReq, $signature);
    }
}
