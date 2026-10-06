<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * Left unset (null) because Hostinger LiteSpeed serves PHP directly with no
     * reverse proxy in front. Trusting all proxies ('*') would make $request->ip()
     * spoofable via X-Forwarded-For, bypassing IP-based login throttling.
     *
     * HSTS detection uses a separate isSecureRequest() check in SecurityHeaders
     * that reads forwarded headers directly without requiring trusted proxies.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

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
