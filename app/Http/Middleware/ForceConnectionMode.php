<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceConnectionMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Don't redirect for command line, webhooks, ajax, or non-GET requests.
        // Redirecting a POST would drop its body + CSRF token and cause 419/405.
        if (
            app()->runningInConsole()
            || $request->ajax()
            || $request->is('payment/webhook*')
            || !$request->isMethodSafe()
        ) {
            return $next($request);
        }

        try {
            $setting = \App\Models\SiteSetting::first();
            if ($setting) {
                // Only force HTTPS if NOT on local environment
                if ($setting->connection_mode === 'https' && !$request->secure() && !app()->isLocal()) {
                    return redirect()->secure($request->getRequestUri());
                } elseif ($setting->connection_mode === 'http' && $request->secure()) {
                    return redirect()->to('http://' . $request->getHttpHost() . $request->getRequestUri());
                }
            }
        } catch (\Exception $e) {
            // Log or ignore if table doesn't exist yet
        }

        return $next($request);
    }
}
