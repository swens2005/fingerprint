# 0005. The Content-Security-Policy is sent twice

- Status: accepted
- Date: 2026-11-27

## Context

Pages get a strict Content-Security-Policy with a nonce per request, so
only the app's own scripts and styles run. A response header is the usual
way to send it.

On some shared hosts a server-wide rule replaces that header with its own.
The app's policy then never reaches the browser, and no test notices,
because tests see the response before the web server changes it. The demo
will run on such a host.

## Decision

Send the policy twice:

1. As a **`<meta http-equiv="Content-Security-Policy">`** tag, first in
   `<head>`, with every directive except `frame-ancestors` (browsers ignore
   that one in a meta tag).
2. As the **response header**, with every directive.

Browsers enforce every policy they receive, so the result is never weaker
than either one.

## Consequences

- `SecurityHeadersTest` checks that the meta tag carries the same nonce as
  the header, has no `frame-ancestors`, and comes before any script or
  stylesheet.
- No library that injects `<style>` or `<script>` tags at runtime can be
  used. Radix gets the nonce through `setNonce` in `app.tsx`.
- A policy in a meta tag cannot report violations. They show only in the
  browser console, which is checked after UI changes.
