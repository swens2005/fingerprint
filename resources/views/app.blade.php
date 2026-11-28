<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        @isset($contentSecurityPolicy)
            {{-- Must come before any script or style. See ContentSecurityPolicy middleware. --}}
            <meta http-equiv="Content-Security-Policy" content="{{ $contentSecurityPolicy }}">
        @endisset
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        {{-- What a shared link shows. --}}
        <meta name="description" content="Fingerprint reads a bank export, sorts every payment into a category and compares each month with a budget.">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Fingerprint">
        <meta property="og:title" content="Fingerprint: the pattern your spending leaves behind">
        <meta property="og:description" content="Fingerprint reads a bank export, sorts every payment into a category and compares each month with a budget. The demo runs on made-up data.">
        <meta property="og:image" content="{{ asset('og.jpg') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="A fingerprint under a magnifying glass on a lab desk at night, next to test tubes and a stack of case files">
        <meta property="og:locale" content="en_US">
        <meta name="twitter:card" content="summary_large_image">

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon-96.png') }}" type="image/png" sizes="96x96">
        <meta name="theme-color" content="#0b1c2c">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Fingerprint') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
