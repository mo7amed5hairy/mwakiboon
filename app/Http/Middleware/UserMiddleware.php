<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Ensure the user is authenticated and has a "user" role
        if (Auth::user() && Auth::user()->is_admin == "0") {
            return $next($request);  // Proceed if user is authenticated as a user
        }

        // If user is not authenticated or not a user
        return response()->json(['error' => 'Unauthorized, Users only.'], 403);
    }
}
