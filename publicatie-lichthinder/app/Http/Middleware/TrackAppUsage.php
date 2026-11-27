<?php

namespace App\Http\Middleware;

use App\Services\UsageTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAppUsage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && $response->isSuccessful()
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->session()->get('usage_statistics.counted', false)
        ) {
            app(UsageTracker::class)->recordUsage();
            $request->session()->put('usage_statistics.counted', true);
        }

        return $response;
    }
}
