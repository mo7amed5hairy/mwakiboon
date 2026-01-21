<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminOrUserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // is_admin = "1" => Admin, is_admin = "0" => User
        if (Auth::check() && in_array(Auth::user()->is_admin, ["0", "1"])) {
            return $next($request);
        }

        return response()->json(['error' => 'Unauthorized, Admins or Users only.'], 403);
    }
}
