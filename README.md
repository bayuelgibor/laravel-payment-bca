# elgibor-solution/laravel-payment-bca

Namespace: `ESolution\BCAPayment`

Laravel package to integrate **BCA Virtual Account / eCollection** and **BCA QRIS SNAP BI (MPM)** with:

- ✅ VA: create, update, inquiry
- ✅ QRIS SNAP BI (Dynamic QR MPM + Inquiry)
- ✅ Access Token B2B (SNAP)
- ✅ X-SIGNATURE (HMAC / RSA)
- ✅ Webhook payment notification
- ✅ Audit trail ke DB (request/response)
- ✅ Error handling granular (kode BCA)
- ✅ DB Config (override config file)
- ✅ Mirror billing + reconcile (scheduler)
- ✅ Events: `BcaPaymentReceived`, `BcaBillingPaid`, `BcaBillingExpired`
- ✅ Unit tests (Orchestra), Postman collection

---

## 📦 Installation

```bash
composer require elgibor-solution/laravel-payment-bca
```

Publish config & migration:

```bash
php artisan vendor:publish --provider="ESolution\BCAPayment\BCAPaymentServiceProvider"
php artisan vendor:publish --provider="ESolution\BCAPayment\BCAPaymentServiceProvider" --tag=bca-migrations
php artisan migrate
```

---

## ⚙️ Configuration

File utama konfigurasi: **`config/bca.php`**

### ENV minimal

```env
# General BCA
BCA_HOSTNAME=api.bca-ecollection.com
BCA_HOSTNAME_STAGING=apibeta.bca-ecollection.com
BCA_PORT=443
BCA_ORIGIN=https://your-domain.com
BCA_CLIENT_ID=your_bca_client_id
BCA_TIMEOUT=15
BCA_VERIFY_SSL=true
BCA_DEBUG=true        # true = sandbox / staging

# ==== QRIS SNAP / SNAP BI ====
BCA_SNAP_BASE_URL=https://merchant-api.qris-bca.com/apisnap
BCA_SNAP_BASE_URL_STAGING=https://qris-merchant-api.spesandbox.com/apisnap
BCA_SNAP_CLIENT_ID=your_snap_client_id
BCA_SNAP_CLIENT_KEY=your_snap_client_key
BCA_SNAP_CLIENT_SECRET=your_snap_client_secret
BCA_SNAP_PARTNER_ID=your_partner_id
BCA_SNAP_VERSION=v1.0
BCA_SNAP_PRIVATE_KEY_PATH=/full/path/to/private_key.pem
BCA_SNAP_SIGNATURE_TYPE=1   # 1=HMAC+Token, 2=RSA no token

# ==== QRIS Merchant Info ====
BCA_QRIS_MERCHANT_ID=00007100010926
BCA_QRIS_TERMINAL_ID=213141251124
BCA_QRIS_PATH_GENERATE_QR=/v1.0/debit/payment-qr/qr-mpm
BCA_QRIS_PATH_QUERY_PAYMENT=/v1.0/debit/payment-qr/qr-mpm/status
BCA_QRIS_PATH_ACCESS_TOKEN=/access-token/b2b
```

### Potongan `config/bca.php` (versi baru)

```php
return [
    'hostname' => env('BCA_HOSTNAME', 'api.bca-ecollection.com'),
    'hostname_staging' => env('BCA_HOSTNAME_STAGING', 'apibeta.bca-ecollection.com'),
    'port' => (int) env('BCA_PORT', 443),
    'origin' => env('BCA_ORIGIN', 'your-origin'),
    'client_id' => env('BCA_CLIENT_ID', '320'),
    'timeout' => (int) env('BCA_TIMEOUT', 15),
    'verify_ssl' => (bool) env('BCA_VERIFY_SSL', true),

    'debug' => (bool) env('BCA_DEBUG', false),

    'snap' => [
        'base_url' => env('BCA_SNAP_BASE_URL', 'https://merchant-api.qris-bca.com/apisnap'),
        'base_url_staging' => env('BCA_SNAP_BASE_URL_STAGING', 'https://qris-merchant-api.spesandbox.com/apisnap'),
        'version' => env('BCA_SNAP_VERSION', 'v1.0'),
        'client_id' => env('BCA_SNAP_CLIENT_ID', env('BCA_CLIENT_ID')),
        'client_key' => env('BCA_SNAP_CLIENT_KEY', env('BCA_CLIENT_ID')),
        'client_secret' => env('BCA_SNAP_CLIENT_SECRET', ''),
        'partner_id' => env('BCA_SNAP_PARTNER_ID', ''),
        'private_key_path' => env('BCA_SNAP_PRIVATE_KEY_PATH', storage_path('app/bca/snap_private_key.pem')),
        'public_key_path' => env('BCA_SNAP_PUBLIC_KEY_PATH', storage_path('app/bca/snap_public_key.pem')),
        'signature_type' => (int) env('BCA_SNAP_SIGNATURE_TYPE', 1),
        'timeout' => (int) env('BCA_SNAP_TIMEOUT', env('BCA_TIMEOUT', 15)),
        'verify_ssl' => (bool) env('BCA_SNAP_VERIFY_SSL', env('BCA_VERIFY_SSL', true)),
    ],

    'routes' => [
        'prefix' => env('BCA_ROUTE_PREFIX', ''),
        'middleware' => ['api'],
    ],

    'qris' => [
        'merchant_id' => env('BCA_QRIS_MERCHANT_ID', ''),
        'terminal_id' => env('BCA_QRIS_TERMINAL_ID', ''),
        'path_access_token'  => env('BCA_QRIS_PATH_ACCESS_TOKEN', '/access-token/b2b'),
        'path_generate_qr'   => env('BCA_QRIS_PATH_GENERATE_QR', '/v1.0/debit/payment-qr/qr-mpm'),
        'path_query_payment' => env('BCA_QRIS_PATH_QUERY_PAYMENT', '/v1.0/debit/payment-qr/qr-mpm/status'),
        // fallback lama
        'path_create_dynamic' => '/qris/create',
        'path_inquiry_status' => '/qris/inquiry',
    ],

    'schedule' => [
        'enabled' => env('BCA_SCHEDULE_ENABLED', false),
        'cron' => env('BCA_SCHEDULE_CRON', '*/5 * * * *'),
    ],
];
```

> ⚠️ **Catatan:** Untuk VA / eCollection masih memakai mekanisme lama (BcaEnc). SNAP BI khusus untuk channel `qris`.

---

## 🧱 Arsitektur Singkat

| Class                      | Fungsi                                               |
| -------------------------- | ---------------------------------------------------- |
| `BaseClient`               | HTTP client, logger, routing ke host BCA (VA / SNAP) |
| `BcaVaClient`              | Integrasi BCA Virtual Account / eCollection          |
| `BcaQrisClient`            | Integrasi BCA QRIS SNAP BI (generate QR & inquiry)   |
| `BcaSnapAuth`              | Access Token B2B, X-SIGNATURE (HMAC / RSA)           |
| `BcaEnc`                   | Enkripsi / dekripsi payload BCA VA                   |
| `BcaPaymentLog`            | Audit trail request/response                         |
| `BcaBilling`               | Mirror data billing VA di DB                         |
| Event `BcaPaymentReceived` | Dikirim saat ada webhook payment                     |
| Event `BcaBillingPaid`     | Dikirim saat VA sukses dibayar                       |
| Event `BcaBillingExpired`  | Dikirim saat VA kedaluwarsa                          |

---

## 🧾 Penggunaan BCA VA / eCollection

### 1. Persiapan data kredensial

Untuk VA, kamu akan menerima dari BCA:

- `client_id`
- `secret_key` (kadang disebut `client_secret` atau `api_key` di dokumen lama)
- Prefix billing (optional, tergantung setup)

**Saran:** simpan di `.env` kamu sendiri:

```env
BCA_VA_CLIENT_ID=your_va_client_id
BCA_VA_SECRET=your_va_secret_key
BCA_VA_PREFIX=SAAS   # contoh prefix untuk nomor VA
```

Dan di `config/services.php` (opsional):

```php
'bca_va' => [
    'client_id' => env('BCA_VA_CLIENT_ID', env('BCA_CLIENT_ID')),
    'secret' => env('BCA_VA_SECRET', ''),
    'prefix' => env('BCA_VA_PREFIX', ''),
],
```

### 2. Membuat VA (Create Billing)

```php
use ESolution\BCAPayment\Clients\BcaVaClient;

$clientId = config('services.bca_va.client_id');   // atau config('bca.client_id')
$secret   = config('services.bca_va.secret');
$prefix   = config('services.bca_va.prefix', '');

$client = app(BcaVaClient::class);

$response = $client->createVa([
    'type'           => 'createbilling',
    'client_id'      => $clientId,
    'trx_id'         => 'INV-2025-0001',   // unique per invoice
    'trx_amount'     => '150000',          // tanpa desimal
    'billing_type'   => 'c',               // 'c' = closed / fixed amount
    'customer_name'  => 'PT Pelanggan Makmur',
    'customer_email' => 'finance@pelanggan.com',
    'customer_phone' => '08123456789',
    'datetime_expired' => '2025-12-31 23:59:00',
    'description'    => 'Tagihan langganan SaaS bulan Desember 2025',
], $clientId, $prefix, $secret);
```

Paket ini akan otomatis:

- Meng-enkripsi payload
- Memanggil endpoint BCA eCollection
- Menyimpan / mengupdate data ke tabel `bca_billings` via model `BcaBilling`:
  - `trx_id`
  - `virtual_account`
  - `trx_amount`
  - `customer_name` / `customer_email` / `customer_phone`
  - `billing_type`
  - `description`
  - `expired_at`

### 3. Update VA (Update Billing)

```php
$response = $client->updateVa([
    'type'           => 'updatebilling',
    'client_id'      => $clientId,
    'trx_id'         => 'INV-2025-0001',
    'trx_amount'     => '200000',
    'customer_name'  => 'PT Pelanggan Makmur',
    'customer_email' => 'finance@pelanggan.com',
    'customer_phone' => '08123456789',
    'billing_type'   => 'c',
    'description'    => 'Update nominal tagihan',
    'datetime_expired' => '2026-01-15 23:59:00',
], $clientId, $prefix, $secret);
```

### 4. Inquiry VA (Cek Status Billing)

```php
$response = $client->inquiryVa('INV-2025-0001', $clientId, $prefix, $secret);

// Contoh akses data:
$status   = $response['status'] ?? null;
$paidAmt  = $response['payment_amount'] ?? null;
```

---

## 🔔 Webhook Payment Notification (VA)

Paket ini menyediakan route webhook default untuk notifikasi pembayaran BCA VA.

### 1. Route

Setelah publish config, route default:

```text
POST /bca/va/payment-notification
```

Route ini:

- Memverifikasi dan mendekripsi payload
- Menyimpan log ke `bca_payment_logs`
- Mengupdate status `BcaBilling`
- Mem-broadcast event `BcaPaymentReceived`

### 2. Contoh Listener

Daftarkan listener di `EventServiceProvider`:

```php
protected $listen = [
    \ESolution\BCAPayment\Events\BcaPaymentReceived::class => [
        \App\Listeners\HandleBcaPaymentReceived::class,
    ],
];
```

Contoh listener sederhana:

```php
namespace App\Listeners;

use ESolution\BCAPayment\Events\BcaPaymentReceived;

class HandleBcaPaymentReceived
{
    public function handle(BcaPaymentReceived $event)
    {
        $payload = $event->payload;

        // contoh: tandai invoice sebagai paid
        $trxId = $payload['trx_id'] ?? null;

        if ($trxId) {
            // update invoice internal kamu di sini
        }
    }
}
```

---

## 🕒 Scheduler & Reconcile

Aktifkan scheduler di `.env`:

```env
BCA_SCHEDULE_ENABLED=true
BCA_SCHEDULE_CRON=*/5 * * * *   # setiap 5 menit
```

Tambahkan ke `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    if (config('bca.schedule.enabled')) {
        $schedule->command('bca:reconcile')->cron(config('bca.schedule.cron'));
    }
}
```

Jalankan manual:

```bash
php artisan bca:reconcile
```

---

## 💳 Penggunaan BCA QRIS SNAP BI (MPM)

### 1. Inisialisasi Client

```php
use ESolution\BCAPayment\Clients\BcaQrisClient;

$qris = new BcaQrisClient();
```

### 2. Generate Dynamic QR (MPM)

```php
$response = $qris->generateQr([
    'partnerReferenceNo' => 'INV-2025-0001',
    'amount' => [
        'value' => '15000.00',
        'currency' => 'IDR',
    ],
    'merchantId'    => config('bca.qris.merchant_id'),
    'terminalId'    => config('bca.qris.terminal_id'),
    'validityPeriod'=> '2025-12-31T23:59:00+07:00',
    'additionalInfo'=> [
        'additionalData' => 'Tagihan SaaS Desember 2025',
    ],
]);

$qrContent = $response['qrContent'] ?? null;
```

### 3. Inquiry Payment (MPM Query Payment)

```php
// cukup dengan partnerReferenceNo
$response = $qris->queryPayment('INV-2025-0001');

// atau dengan payload lengkap
$response = $qris->queryPayment([
    'partnerReferenceNo' => 'INV-2025-0001',
]);

$status = $response['responseCode'] ?? null;
```

> `BcaQrisClient::createDynamic()` dan `BcaQrisClient::inquiryStatus()` masih ada sebagai alias untuk kompatibilitas mundur, namun disarankan pindah ke `generateQr()` dan `queryPayment()`.

---

## 🔑 Access Token B2B SNAP

Access Token (`../{version}/access-token/b2b`) diambil otomatis oleh `BaseClient` ketika:

- Channel = `qris`
- `signature_type = 1` (Symmetric Signature with Get Token)

Token disimpan di Laravel Cache.

Jika ingin ambil manual:

```php
use ESolution\BCAPayment\Services\BcaSnapAuth;

$token = BcaSnapAuth::getAccessToken();
```

---

## 🔐 X-SIGNATURE (HMAC / RSA)

Implementasi mengikuti dokumen **MPM – BCA QR ACQUIRING MERCHANT API SNAP BI v1.5.5**.

### Signature Type 1 – Symmetric (HMAC SHA512)

```text
stringToSign =
  HTTPMethod + ":" +
  EndpointUrl + ":" +
  AccessToken + ":" +
  Lowercase(HexEncode(SHA-256(minify(RequestBody)))) + ":" +
  TimeStamp
```

Header:

- `X-SIGNATURE = HMAC_SHA512(clientSecret, stringToSign)`
- `Authorization: Bearer {accessToken}`

### Signature Type 2 – Asymmetric (RSA SHA256)

```text
stringToSign =
  HTTPMethod + ":" +
  EndpointUrl + ":" +
  Lowercase(HexEncode(SHA-256(minify(RequestBody)))) + ":" +
  TimeStamp
```

Header:

- `X-SIGNATURE = base64(RSA-SHA256(privateKey, stringToSign))`

Paket ini menangani detail tersebut secara otomatis lewat `BcaSnapAuth::buildRequestSignature()` dan `BaseClient::snapRequest()`.

---

## 🧪 Testing

```bash
php artisan test
```

Atau dari Tinker:

```bash
php artisan tinker

>>> app(ESolution\BCAPayment\Clients\BcaVaClient::class)->createVa([...]);
>>> app(ESolution\BCAPayment\Clients\BcaQrisClient::class)->generateQr([...]);
```

---

## 🤝 Contributing

Pull request dan issue sangat diterima.

1. Fork repository
2. Buat branch feature: `git checkout -b feature/nama-feature`
3. Commit & push
4. Buka Pull Request

---

## 📄 License

Apache 2.0

---

## 🧑‍💻 Maintainer

**PT Elgibor Solusi Digital**  
https://elgibor-solution.com
