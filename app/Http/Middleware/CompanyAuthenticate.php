<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CompanyAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = Auth::guard('company')->user();

        if (! $company) {
            return $request->expectsJson()
                ? response()->json(['message' => __('auth.unauthorized')], Response::HTTP_UNAUTHORIZED)
                : redirect()->route('admin.login');
        }

        if (! $company->isActive()) {
            Auth::guard('company')->logout();

            return $request->expectsJson()
                ? response()->json(['message' => __('auth.inactive')], Response::HTTP_FORBIDDEN)
                : redirect()->route('admin.login')->withErrors(['email' => __('auth.inactive')]);
        }

        return $next($request);
    }
}
