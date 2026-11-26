<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    /**
     * LOGIN MOBILE
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])
            ->where('is_active', true)
            ->first();

        if (
            !$user ||
            !Hash::check($validated['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => [
                    'Email, password salah, atau akun tidak aktif.',
                ],
            ]);
        }

        $employee = $user->employee;

        $allowedStatuses = [
            'training',
            'probation',
            'active',
        ];

        if (
            !$employee ||
            !in_array(
                $employee->employment_status,
                $allowedStatuses,
                true
            )
        ) {
            return response()->json([
                'message' => 'Akun belum terhubung dengan karyawan aktif.',
            ], 403);
        }

        // Membuat token khusus aplikasi mobile
        $token = $user->createToken(
            $validated['device_name'],
            ['mobile']
        )->plainTextToken;

        return response()->json([
            'message' => 'Login mobile berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userData($user),
        ]);
    }

    /**
     * CURRENT MOBILE USER
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            return response()->json([
                'message' => 'Akun tidak aktif.',
            ], 403);
        }

        $employee = $user->employee;

        $allowedStatuses = [
            'training',
            'probation',
            'active',
        ];

        if (
            !$employee ||
            !in_array(
                $employee->employment_status,
                $allowedStatuses,
                true
            )
        ) {
            return response()->json([
                'message' => 'Data karyawan tidak aktif.',
            ], 403);
        }

        return response()->json([
            'user' => $this->userData($user),
        ]);
    }

    /**
     * LOGOUT MOBILE
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()
            ->currentAccessToken()
            ?->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * DATA USER MOBILE
     *
     * Hanya mengirim informasi yang dibutuhkan aplikasi.
     * Tidak mengirim identity_number atau seluruh data employee.
     */
    private function userData(User $user): array
    {
        $user->load([
            'area:id,code,name',
            'branch:id,area_id,code,name',
            'employee:id,user_id,employee_number,name,position_id,area_id,branch_id,employment_status',
            'employee.position:id,code,name',
            'employee.area:id,code,name',
            'employee.branch:id,area_id,code,name',
        ]);

        $employee = $user->employee;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,

            'area' => $user->area,
            'branch' => $user->branch,

            'employee' => $employee ? [
                'id' => $employee->id,
                'employee_number' => $employee->employee_number,
                'name' => $employee->name,
                'employment_status' => $employee->employment_status,
                'position' => $employee->position,
                'area' => $employee->area,
                'branch' => $employee->branch,
            ] : null,

            'roles' => $user->getRoleNames()->values(),
        ];
    }
}
