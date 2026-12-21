<?php

/*
| Read by Illuminate\Http\Middleware\TrustProxies.
| "*" trusts the calling proxy, or give a comma separated list of IPs.
| Leave TRUSTED_PROXIES empty when the app is not behind a proxy.
*/

return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
