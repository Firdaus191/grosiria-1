<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if (
            $user?->role !== 'admin'
            || ($token instanceof PersonalAccessToken && ! $token->can('admin'))
        ) {
            return response()->json([
                'message' => 'Akses hanya tersedia untuk Admin.',
            ], 403);
        }

        return $next($request);
    }
}
