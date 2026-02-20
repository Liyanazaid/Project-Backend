<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles)
{
    $user = Auth::user();

    if (!$user) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    if (in_array(strtolower($user->role), array_map('strtolower', $roles))){
        return $next($request);
    }

    return response()->json([
        'message' => 'Forbidden: You do not have the required role.',
        'debug' => [
            'your_role' => $user->role,
            'required-roles' =>$roles
        ]
    ],403);

//     $idMap = [
//         'admin'   => 1,
//         'manager' => 2,
//         'employee'=> 3,
//     ];

// $userDeptId = (int) $user->department_id;

//     foreach ($roles as $roleName) {
//         // Lowercase and trim the role from api.php
//         $cleanRole = strtolower(trim($roleName));
//         $targetId = $idMap[$cleanRole] ?? null;

//         if ($targetId !== null && $userDeptId === (int)$targetId) {
//             return $next($request);
//         }
//     }

//     // If it fails, we return a message that tells us EXACTLY what the system sees
//     return response()->json([
//         'message' => 'Forbidden',
//         'debug' => [
//             'your_id' => $userDeptId,
//             'allowed_roles' => $roles,
//             'checked_against_map' => $idMap
//         ]
//     ], 403);
}
}