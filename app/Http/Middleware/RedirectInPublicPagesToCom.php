<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectInPublicPagesToCom
{
    /**
     * Sirf secondary/www hosts ke public SEO pages ko https://jankivilla.com par 301 redirect karein.
     * ERP portals (/admin, /employee, /api, etc.) aur subdomains (messenger.jankivilla.in) untouched rahenge.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $host = strtolower((string) $request->getHost());

        $redirectHosts = [
            'jankivilla.in',
            'www.jankivilla.in',
            'www.jankivilla.com',
        ];

        if (in_array($host, $redirectHosts, true)) {
            $targetUrl = 'https://jankivilla.com' . $request->getRequestUri();
            return redirect()->away($targetUrl, 301);
        }

        return $next($request);
    }
}
