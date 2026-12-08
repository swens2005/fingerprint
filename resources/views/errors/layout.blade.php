{{--
    The error pages in the lab look (story 25). Plain Blade with the app's
    stylesheet: no script, and no inline style, so the content security
    policy has nothing to refuse. The link is the app's own address.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#0b1c2c">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <title>@yield('title') - {{ config('app.name', 'Fingerprint') }}</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased">
        <main class="flex min-h-svh items-center justify-center bg-background p-4 text-foreground">
            <div class="flex w-full max-w-md flex-col gap-4 rounded-2xl border bg-card p-6 shadow-xl">
                <p class="lab-label">@yield('label') · Error @yield('code')</p>
                <h1 class="font-display text-3xl leading-tight font-extrabold">@yield('title')</h1>
                <p class="text-muted-foreground">@yield('message')</p>
                <p>
                    <a href="{{ url('/') }}" class="font-medium text-primary underline underline-offset-4">
                        Back to the overview
                    </a>
                </p>
            </div>
        </main>
    </body>
</html>
