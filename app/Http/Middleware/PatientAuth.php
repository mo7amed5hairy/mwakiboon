<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PatientAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth('patient')->check()) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized patient'
            ], 401);
        }

        return $next($request);
    }
}
