<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        abort_unless(match ($role) {
            'admin' => $user?->is_admin,
            'community' => $user?->canParticipate(),
            'approved-member' => $user?->isApprovedMember(),
            default => false,
        }, 403);
        return $next($request);
    }
}
