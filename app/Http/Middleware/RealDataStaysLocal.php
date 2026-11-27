<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Real bank data never leaves the owner's computer
 * (docs/decisions/0001-real-data-stays-local.md). A copy that runs as
 * production may only be the public demo, which holds made-up data. Any
 * other production copy answers nothing at all.
 */
class RealDataStaysLocal
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! config('fingerprint.demo')) {
            abort(503, 'Fingerprint only runs on its owner\'s computer, or as the demo.');
        }

        return $next($request);
    }
}
