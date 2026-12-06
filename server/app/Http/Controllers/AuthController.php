<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate the user and start a session.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::whereRaw('LOWER(code) = ?', [strtolower($request->code)])->first();

        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $request->password])) {
            return response()->json([
                'message' => 'Incorrect credentials.',
            ], 422);
        }

        $request->session()->regenerate();

        return response()->json($this->userPayload($request));
    }

    /**
     * Return the authenticated user.
     */
    public function user(Request $request): JsonResponse
    {
        return response()->json($this->userPayload($request));
    }

    private function userPayload(Request $request): array
    {
        $user = $request->user()->load('role:id,code,name,is_superadmin');

        return array_merge($user->toArray(), [
            'session_lifetime_ms' => (int) config('session.lifetime') * 60 * 1000,
            'is_superadmin' => $user->isSuperadmin(),
            'abilities' => $user->abilities(),
        ]);
    }

    /**
     * Change the authenticated user's password. Requires the current password
     * unless the account is flagged must_change_password (forced first-login reset).
     */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
            'current_password' => ['nullable', 'string'],
        ]);

        $user = $request->user();

        if (! $user->must_change_password && ! Hash::check($data['current_password'] ?? '', $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ])->save();

        return response()->json(['message' => 'Password updated.']);
    }

    /**
     * Log the user out and invalidate the session.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(null, 204);
    }
}
