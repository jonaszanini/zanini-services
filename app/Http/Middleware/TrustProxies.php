<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * On Hostinger shared hosting (and similar environments), requests pass
     * through LiteSpeed or a reverse proxy before reaching PHP. Without trusting
     * these proxies, $request->secure() returns false even for HTTPS requests,
     * which breaks HSTS and secure cookie handling.
     *
     * Using '*' trusts all proxies, which is appropriate for shared hosting where
     * we don't control or know the proxy IPs. This is safe because we only use
     * forwarded headers for protocol detection, not for IP-based security.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = '*';

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
