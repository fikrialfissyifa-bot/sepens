<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        abort_unless($user && ($role === 'admin' ? $user->is_admin : (!$user->is_admin && $user->status === 'approved')), 403);
        return $next($request);
    }
}