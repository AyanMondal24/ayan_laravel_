<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = "
            default-src 'self';
            script-src 'self' 'unsafe-inline' 'unsafe-eval'
                https://cdnjs.cloudflare.com
                https://cdn.jsdelivr.net
                https://code.jquery.com
                https://cdn.datatables.net
                https://js.stripe.com
                https://m.stripe.network;
            style-src 'self' 'unsafe-inline'
                https://cdnjs.cloudflare.com
                https://cdn.jsdelivr.net
                https://cdn.datatables.net
                https://fonts.googleapis.com;
            font-src 'self'
                https://cdnjs.cloudflare.com
                https://cdn.jsdelivr.net
                https://fonts.gstatic.com
                data:;
            img-src 'self' data: blob:;
            frame-src https://js.stripe.com;
            connect-src 'self'
                https://api.stripe.com
                https://m.stripe.network;
        ";

        $response->headers->set('Content-Security-Policy', trim(preg_replace('/\s+/', ' ', $csp)));

        return $response;
    }
}
