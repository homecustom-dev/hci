<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * LOGIN
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['is_active'] = true;

        if (! Auth::guard('web')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => [
                    'Email, password salah, atau akun tidak aktif.',
                ],
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::guard('web')->user();

        if (! $user) {
            Auth::guard('web')->logout();

            return response()->json([
                'message' => 'Gagal membuat sesi login.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => $this->userData($user),
        ]);
    }

    /**
     * GET CURRENT USER
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            $this->endSession($request);

            return response()->json([
                'message' => 'Sesi tidak valid atau akun dinonaktifkan.',
            ], 401);
        }

        return response()->json([
            'user' => $this->userData($user),
        ]);
    }

    /**
     * LOGOUT
     */
    public function logout(Request $request): JsonResponse
    {
        $this->endSession($request);

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * END SESSION
     */
    private function endSession(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * USER RESPONSE DATA
     */
    private function userData(User $user): array
    {
        $user->load([
            'area:id,code,name',
            'branch:id,area_id,code,name',
        ]);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,

            'area_id' => $user->area_id,
            'branch_id' => $user->branch_id,

            'area' => $user->area,
            'branch' => $user->branch,

            'roles' => $user->getRoleNames()->values(),

            'permissions' => $user->getAllPermissions()
                ->pluck('name')
                ->values(),

            'created_at' => $user->created_at,
        ];
    }
}
