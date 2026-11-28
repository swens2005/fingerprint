<?php

namespace App\Http\Controllers;

use App\Demo\Demo;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

/**
 * Rebuilds the public demo after CI has uploaded a new release.
 *
 * The host has no SSH, so CI calls this address with a bearer token.
 * Only the demo is ever published, and its reset rebuilds every table, so
 * there is no separate migrate step
 * (docs/decisions/0007-publishing-the-demo.md).
 */
final class DeployController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = (string) config('fingerprint.deploy_token');
        $given = (string) $request->bearerToken();

        // 404 rather than 401 or 403, so the address doesn't advertise itself.
        abort_unless(Demo::on() && $expected !== '' && hash_equals($expected, $given), 404);

        try {
            // Its own buffer: the reset calls migrate:fresh inside, which
            // would replace what Artisan::output() gives back.
            $buffer = new BufferedOutput;
            $status = Artisan::call('fingerprint:demo-reset', [], $buffer);
            $output = trim($buffer->fetch());
        } catch (Throwable $e) {
            report($e);
            Log::error('The demo reset after a deploy failed.');

            // CI logs are public: only the exception's class and, for a
            // database error, the numeric driver code (1045 is "access
            // denied"). The message can name hosts or users and stays in
            // the server log.
            return response()->json([
                'ok' => false,
                'error' => class_basename($e),
                'code' => $e instanceof QueryException ? ($e->errorInfo[1] ?? null) : null,
            ], 500);
        }

        return response()->json([
            'ok' => $status === 0,
            'output' => $output,
        ], $status === 0 ? 200 : 500);
    }
}
