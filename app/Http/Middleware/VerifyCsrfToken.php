<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

class VerifyCsrfToken
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'register',  // Add this line
        'login',     // Add this line
        'categories', // Add this if you're testing the categories route
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip CSRF token validation if the request is in the exception list
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        // Default CSRF token validation behavior
        if ($request->isMethod('post') || $request->isMethod('put') || $request->isMethod('patch')) {
            if (!$this->tokensMatch($request)) {
                throw new TokenMismatchException('CSRF token mismatch.');
            }
        }

        return $next($request);
    }

    /**
     * Determine if the request has a CSRF token that matches the session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function tokensMatch(Request $request)
    {
        return $request->session()->token() === $request->input('_token');
    }

    /**
     * Check if the current request is in the exception list.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function inExceptArray(Request $request)
    {
        foreach ($this->except as $except) {
            // Check if the current request's URL matches any of the exceptions
            if ($request->is($except)) {
                return true;
            }
        }

        return false;
    }
}
