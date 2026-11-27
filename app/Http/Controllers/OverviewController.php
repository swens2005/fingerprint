<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Rule;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    public function __invoke(): Response
    {
        $oldest = Transaction::query()->min('booked_on');
        $newest = Transaction::query()->max('booked_on');

        return Inertia::render('overview', [
            'transactions' => Transaction::query()->count(),
            'unsorted' => Transaction::query()->whereNull('category_id')->count(),
            'categories' => Category::query()->count(),
            'rules' => Rule::query()->count(),
            'covers' => is_string($oldest) && is_string($newest)
                ? CarbonImmutable::parse($oldest, 'UTC')->format('j M Y').' to '.CarbonImmutable::parse($newest, 'UTC')->format('j M Y')
                : null,
        ]);
    }
}
