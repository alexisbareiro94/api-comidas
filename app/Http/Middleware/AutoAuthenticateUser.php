<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AutoAuthenticateUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            try {
                $user = User::first();
                if ($user) {
                    Auth::login($user);
                }
            } catch (QueryException $e) {
                // Table might not exist in tests or early migration phases
            }
        }

        return $next($request);
    }
}
