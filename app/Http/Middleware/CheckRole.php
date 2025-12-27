<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = $request->user();
        $userRole = null;

        if ($user instanceof \App\Models\Patient) {
            $userRole = 'patient';
        } elseif ($user instanceof \App\Models\Doctor) {
            $userRole = 'doctor';
        } elseif ($user instanceof \App\Models\User) {
            // Default User model is used for Admin
            $userRole = 'admin';
        }

        if (in_array($userRole, $roles)) {
            return $next($request);
        }

        return response()->json(['message' => 'Forbidden'], 403);
    }
}
