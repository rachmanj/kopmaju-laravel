<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BranchScope
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Super admin can access all branches
        if ($user && $user->isSuperAdmin()) {
            return $next($request);
        }

        // For non-super admin users, ensure they can only access their branch data
        if ($user && $user->branch_id) {
            // Add branch_id to the request for use in controllers
            $request->merge(['current_branch_id' => $user->branch_id]);

            // Add global scope for branch filtering if needed
            // This can be used by models to automatically filter by branch
            if ($request->has('branch_id') && $request->branch_id != $user->branch_id) {
                abort(403, 'Access denied: You can only access your branch data.');
            }
        }

        return $next($request);
    }
}
