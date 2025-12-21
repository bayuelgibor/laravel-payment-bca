<?php

namespace ESolution\BCAPayment\Tests;

use ESolution\BCAPayment\BcaServiceProvider;
use Illuminate\Support\Facades\Cache;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [BcaServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function defineEnvironment($app)
    {
        $app['config']->set('app.key', 'base64:OF5q6BYKqhHJ0PzdcP4ZLwPE0nYaQD/4qz/mrIW6DCk=');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('bca', $this->defaultConfig());
    }

    protected function defaultConfig(): array
    {
        return [
            'base_url' => 'https://api.example.test',
            'base_url_staging' => 'https://dev-api.example.test',
            'client_id' => 'CLIENT123',
            'client_secret' => 'SECRET456',
            'private_key' => $this->privateKey(),
            'channel_id' => '95231',
            'partner_id' => '12345',
            'origin' => 'https://merchant.test',
            'timeout' => 5,
            'connect_timeout' => 2,
            'retry_times' => 1,
            'retry_sleep_ms' => 10,
            'token_cache_ttl_seconds' => 900,
            'retry_on_codes' => ['5002600'],
            'debug' => false,
        ];
    }

    protected function privateKey(): string
    {
        return <<<'KEY'
-----BEGIN PRIVATE KEY-----
MIIEvQIBADANBgkqhkiG9w0BAQEFAASCBKcwggSjAgEAAoIBAQDkpU4ZgJ7BthT7
hv7o0FnZN15ZunQo3trHoPXUd+eA6sRfh3OqtCphGlg9DVPphPs59t1z2uQI0F9w
M160ZwrZaybp7lh/MoEjscl+oQQTOaVhPWEdTp2J68+v8AqvnPb9Jx2yRhvfCPb0
vkTfE9y5F8crU6wvRfbGYTQDmmxYF38EWGB9NY4zAVbFu+pcVArdVEwSd3M3+bN8
puRmErmBi65duvg+GpvOMAQjw5oEOJBQw1iVU0gsKBU6o7yXUPcBKRpfiBvj1y7c
4QzT0zRf+WsEyQqlZMVXKQdJERbnzHPP9LjXlIhi8mjVn/j7tAH1fpW33KscoLaB
VN5EFyVfAgMBAAECggEAAUOuFwrIouDI9jcdt/qZWU4EZ+LeOBkIzWA+hhpY/jPE
Oe88svs+Qqv62KwPfDepXu1PJHXpQE0vfLz4+KjTi8IV8ldSDeLUNv31aiBDVk2c
q7JkCAHDnb1K5eL4jVV3q51OOBM7jWe6IAZms5GHvq26+I0MCqnzFMCrJ+vi1Wyv
+O2D2j3Smm+sz6Yndm4JAmTOyY34xfES+hQLzPDnbTC/p2WN1L7waCPoFwYzMH1/
+tiuyK2sKgZRTBwD1c0uUWGouSNOIhgipafOIOw+hGB2wKB32ufW/3Ekqr2qjiGd
OKTwYz8oR4GxKr61OzWFuNpmjuwIQX3BqVpndrtYXQKBgQD8dxzBfFJAE+cK5qKe
5c7L9CoZ0Itm8hS3jWPFMjUztMTYb5tQaPXT1iUMzXbrb0lnkI6FqPeI096fj9e8
Z5kUtIKccZbXEnak7qvhIZAKv2YtJQmtM+cygt8uIWTiQ8D066AUNqX4gk7f/tz0
ObKm1OHDvrl78Tz2+zBT+hlOvQKBgQDspHsJhjhkgfCxtFbT0z4SfpwU0c1EuMRc
3jtZgYKuGv9qX0N9+b0EulQAWm0GrQbMGy5b+OGSn9X2omLCDe2JV0p2HpMPeqTv
6Ax70m4nGwVHaaFUDYaeLIZrCxP5aqYhpjRqeAM2teBhPt7SKC0Lu47ZuiJJPSM1
rkQGgaKTaQKBgQDcW/MdApPVZJWBp2bhMCF4gOJ98ZsiBePWIxDc42zFAJhYFvWy
ogqhmXUXgnpoQa56lFWaPx0Zrle7KGqS7mVUW0nzO5ekxJaeFGsH50tWgC3QcFQa
SMJH57p5qpo6hGwKwBPqkN1r3SP5Fi+nY7knrDpzf5dg9lcmGYipsw9KmwKBgCvh
/fN+nRo6EUy+GuUMsT4wgtpCgAyTvDyru85bfbm3WyPnWQN7zBXAPTVxsgRej8pX
v6HloGKV7RfcWGV9BnGX4jMB80H/yPCkRIyorbVwS+Qe7bZvQv/iD2v0Ns0G4hq3
+/r5CjcjZkgIdTwfYt6TiGYLCqGHJnjuEhEDC8ZRAoGAAQFRsR8PGzNTskmlMnQL
jaY4zQyjqwlc5GHVNBqxcxEG9w4/kwRiVPZkgb6QQHKw1bZtivUHVrDS8TWbwObh
8SNY7dgqAxqOQqeqNmi1OQElksmhpT2a4icdcAhPRWRQc5ZkWuFIvtz6tpTbAK3A
hDHoaEaEcPoYzmpFrvo8OOg=
-----END PRIVATE KEY-----
KEY;
    }
}
