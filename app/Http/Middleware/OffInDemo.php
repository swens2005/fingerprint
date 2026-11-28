<?php

namespace App\Http\Middleware;

use App\Demo\Demo;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * What the public demo must not do: take a file from a visitor, or change
 * the account every visitor shares (docs/decisions/0006-public-demo.md).
 * Such a request says "Off in the demo" instead of running.
 */
class OffInDemo
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::on()) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            return to_route('overview');
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => Demo::OFF]);

        return back();
    }
}
