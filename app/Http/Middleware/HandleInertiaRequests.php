<?php

namespace App\Http\Middleware;

use App\Demo\Demo;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Only what the layout shows; never the whole model.
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email']),
            ],
            // The public demo shows its strip and "Open the lab".
            'demo' => Demo::on(),
            // The sidebar shows how much is left to sort.
            'unsorted' => fn (): int => $request->user() === null ? 0 : Transaction::query()->whereNull('category_id')->count(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
