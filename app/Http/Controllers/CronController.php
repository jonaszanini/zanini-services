<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Shared hosting rarely offers a reliable crontab, so daily automations are
 * triggered over HTTP by an external scheduler (e.g. cron-job.org) hitting
 * this token-gated, throttled endpoint instead.
 */
class CronController extends Controller
{
    public function run(Request $request): JsonResponse
    {
        $token = (string) config('admin.cron_token');

        if ($token === '' || ! hash_equals($token, (string) $request->query('token'))) {
            abort(403, 'Invalid cron token.');
        }

        Artisan::call('automations:run-daily');

        return response()->json([
            'ok' => true,
            'ran_at' => now()->toIso8601String(),
            'output' => trim(Artisan::output()),
        ]);
    }
}
