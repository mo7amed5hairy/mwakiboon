<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\admin\DashboardController;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // Check if the user is authenticated as an admin using the 'admin-api' guard
        if (Auth::user() && Auth::user()->is_admin == "1") {
            return $next($request);  // Proceed if the user is an admin
        }

        // If the user is not authenticated as an admin
        return response()->json(['error' => 'Unauthorized, Admins only.'], 403);
    }
}
