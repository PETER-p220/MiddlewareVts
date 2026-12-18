<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** HTTP Basic protection for the dashboard. Open on local env only when no password is set. */
class DashboardAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $password = config('fleetwatch.dashboard.password');

        if (! $password) {
            abort_unless(app()->environment('local', 'testing'), 403, 'Set DASHBOARD_PASSWORD in .env');

            return $next($request);
        }

        $ok = hash_equals((string) config('fleetwatch.dashboard.user'), (string) $request->getUser())
            && hash_equals((string) $password, (string) $request->getPassword());

        if (! $ok) {
            return response('Authentication required', 401, ['WWW-Authenticate' => 'Basic realm="FleetWatch"']);
        }

        return $next($request);
    }
}
