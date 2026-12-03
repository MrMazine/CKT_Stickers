<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user || !$user->is_active) {
            return redirect()->route('login')->with('error', 'يرجى تسجيل الدخول للمتابعة.');
        }

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            abort(403, 'ليس لديك الصلاحية للوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
