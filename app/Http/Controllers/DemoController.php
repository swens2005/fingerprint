<?php

namespace App\Http\Controllers;

use App\Demo\Demo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Open the lab" signs a visitor in as the demo visitor. It exists only in
 * the public demo; anywhere else it answers 404.
 */
class DemoController extends Controller
{
    public function enter(Request $request): RedirectResponse
    {
        abort_unless(Demo::on(), 404);

        $visitor = User::query()->where('email', Demo::VISITOR_EMAIL)->first();
        abort_if($visitor === null, 503, 'The demo is being reset. Try again in a minute.');

        Auth::login($visitor);
        $request->session()->regenerate();

        return to_route('overview');
    }
}
