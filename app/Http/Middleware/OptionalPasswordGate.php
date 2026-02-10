<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptionalPasswordGate
{
    /**
     * If APP_PASSWORD is set, require basic authentication.
     * If APP_PASSWORD is not set, allow all traffic through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $password = config('app.password');

        if (! $password) {
            return $next($request);
        }

        $providedUser = $request->getUser();
        $providedPassword = $request->getPassword();

        if ($providedPassword === $password) {
            return $next($request);
        }

        return new Response('Unauthorised.', 401, [
            'WWW-Authenticate' => 'Basic realm="SwipeDecide"',
        ]);
    }
}
