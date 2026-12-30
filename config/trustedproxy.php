<?php

return [

    /*
    | Proxies (load balancer / Cloudflare) allowed to send the visitor's IP in the
    | X-Forwarded-For header. Comma separated IPs or ranges, e.g. "10.0.0.1,173.245.48.0/20".
    | Empty = trust none: $request->ip() is the real connection IP and the header is ignored,
    | so a user cannot fake their IP from the browser.
    */
    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
