<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Loaded through Laravel config (compatible with `php artisan config:cache`).
    | Defaults to private Docker / loopback CIDRs so raw internet X-Forwarded-*
    | headers are never blindly trusted. Override via TRUSTED_PROXIES env var.
    |
    */

    'proxies' => env('TRUSTED_PROXIES', '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16'),

];
