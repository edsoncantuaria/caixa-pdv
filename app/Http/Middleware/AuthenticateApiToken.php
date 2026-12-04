<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return response()->json(['error' => 'Token de API ausente. Envie Authorization: Bearer <token>.'], 401);
        }

        $hash = hash('sha256', $bearer);
        $token = ApiToken::query()->with(['store', 'user'])->where('token_hash', $hash)->first();

        if ($token === null || ! $token->isActive()) {
            return response()->json(['error' => 'Token de API inválido ou revogado.'], 401);
        }

        if ($requiredScope !== null && ! $token->hasScope($requiredScope)) {
            return response()->json(['error' => "Escopo insuficiente. Necessário: {$requiredScope}."], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('api_token', $token);
        $request->attributes->set('store', $token->store);
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
