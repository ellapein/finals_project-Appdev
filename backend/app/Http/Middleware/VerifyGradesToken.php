<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Protects the read-only grades API with a shared secret (GRADES_API_TOKEN in .env). */
class VerifyGradesToken
{
    public function handle(Request $request, Closure $next)
    {
        $expected = (string) config('grading.api_token');
        if ($expected === '') {
            return response()->json(['error' => 'The grades API is turned off.'], 503);
        }
        if (! hash_equals($expected, (string) $request->bearerToken())) {
            return response()->json(['error' => 'Invalid or missing token.'], 401);
        }

        return $next($request);
    }
}
