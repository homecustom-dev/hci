<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * Memastikan hanya Owner yang dapat mengelola Role.
     */
    private function authorizeOwner(): void
    {
        abort_unless(
            auth()->user()?->hasRole('owner'),
            403,
            'Hanya Owner yang dapat mengelola role dan permission.'
        );
    }

    /**
     * Kelompok permission.
     * Nama harus sama persis dengan PermissionSeeder.
     */
    private function permissionGroups(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view',
            ],

            'Organisasi' => [
                'organization.view',
                'organization.create',
                'organization.update',
                'organization.delete',
            ],

            'Area' => [
                'areas.view',
                'areas.create',
                'areas.update',
                'areas.delete',
            ],

            'Cabang' => [
                'branches.view',
                'branches.create',
                'branches.update',
                'branches.delete',
            ],

            'Pengguna' => [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
            ],

            'Role & Permission' => [
                'roles.view',
                'roles.create',
                'roles.update',
                'roles.delete',
                'permissions.manage',
            ],

            'Karyawan' => [
                'employees.view',
                'employees.create',
                'employees.update',
                'employees.delete',
            ],

            'Jabatan' => [
                'positions.view',
                'positions.create',
                'positions.update',
                'positions.delete',
            ],

            'Rekrutmen' => [
                'recruitment.view',
                'recruitment.create',
                'recruitment.update',
            ],

            'Absensi' => [
                'attendance.view',
                'attendance.create',
                'attendance.update',
            ],

            'Payroll' => [
                'payroll.view',
                'payroll.create',
                'payroll.update',
                'payroll.approve',
            ],

            'Finance' => [
                'finance.view',
                'finance.create',
                'finance.update',
                'finance.delete',
                'finance.approve',
            ],

            'Inventory' => [
                'inventory.view',
                'inventory.create',
                'inventory.update',
                'inventory.delete',
                'inventory.transfer',
                'inventory.approve',
            ],

            'Penjualan' => [
                'sales.view',
                'sales.create',
                'sales.update',
                'sales.delete',
            ],

            'Pengadaan' => [
                'procurement.view',
                'procurement.create',
                'procurement.update',
                'procurement.approve',
            ],

            'Dokumen' => [
                'documents.view',
                'documents.create',
                'documents.update',
                'documents.delete',
            ],

            'Kinerja' => [
                'performance.view',
                'performance.create',
                'performance.update',
            ],

            'Laporan' => [
                'reports.view',
                'reports.export',
            ],
        ];
    }

    /**
     * Validasi permission yang dikirim frontend.
     */
    private function permissionRules(): array
    {
        return [
            'permissions' => [
                'nullable',
                'array',
            ],

            'permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')
                    ->where('guard_name', 'web'),
            ],
        ];
    }

    /**
     * GET /api/roles
     * Menampilkan seluruh Role.
     */
    public function index()
    {
        $this->authorizeOwner();

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'Data role berhasil diambil.',
            'data' => $roles,
        ]);
    }

    /**
     * GET /api/roles/permissions
     * Menampilkan permission berdasarkan kelompok.
     */
    public function permissions()
    {
        $this->authorizeOwner();

        $groups = $this->permissionGroups();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->get()
            ->keyBy('name');

        $result = [];

        foreach ($groups as $group => $names) {
            $items = collect($names)
                ->map(function ($name) use ($permissions) {
                    $permission = $permissions->get($name);

                    if (!$permission) {
                        return null;
                    }

                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                    ];
                })
                ->filter()
                ->values();

            $result[] = [
                'group' => $group,
                'permissions' => $items,
            ];
        }

        return response()->json([
            'message' => 'Data permission berhasil diambil.',
            'data' => $result,
        ]);
    }

    /**
     * POST /api/roles
     * Membuat Role baru.
     */
    public function store(Request $request)
    {
        $this->authorizeOwner();

        $validated = $request->validate(array_merge([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web'),
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], $this->permissionRules()));

        return DB::transaction(function () use ($validated) {

            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
                'description' => $validated['description'] ?? null,
            ]);

            $role->syncPermissions(
                $validated['permissions'] ?? []
            );

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            return response()->json([
                'message' => 'Role berhasil dibuat.',
                'data' => $role->load('permissions'),
            ], 201);
        });
    }

    /**
     * GET /api/roles/{role}
     * Menampilkan detail Role.
     */
    public function show(Role $role)
    {
        $this->authorizeOwner();

        abort_if(
            $role->guard_name !== 'web',
            404,
            'Role tidak ditemukan.'
        );

        $role->load('permissions:id,name');

        return response()->json([
            'message' => 'Detail role berhasil diambil.',
            'data' => $role,
        ]);
    }

    /**
     * PUT /api/roles/{role}
     * Mengubah Role dan permission.
     */
    public function update(Request $request, Role $role)
    {
        $this->authorizeOwner();

        abort_if(
            $role->guard_name !== 'web',
            404,
            'Role tidak ditemukan.'
        );

        abort_if(
            $role->name === 'owner',
            422,
            'Role Owner tidak dapat diubah.'
        );

        $validated = $request->validate(array_merge([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role->id),
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
        ], $this->permissionRules()));

        return DB::transaction(function () use ($validated, $role) {

            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $role->syncPermissions(
                $validated['permissions'] ?? []
            );

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            return response()->json([
                'message' => 'Role berhasil diperbarui.',
                'data' => $role->load('permissions'),
            ]);
        });
    }

    /**
     * DELETE /api/roles/{role}
     * Menghapus Role.
     */
    public function destroy(Role $role)
    {
        $this->authorizeOwner();

        abort_if(
            $role->guard_name !== 'web',
            404,
            'Role tidak ditemukan.'
        );

        abort_if(
            $role->name === 'owner',
            422,
            'Role Owner tidak dapat dihapus.'
        );

        abort_if(
            $role->users()->exists(),
            422,
            'Role tidak dapat dihapus karena masih digunakan pengguna.'
        );

        $role->delete();

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        return response()->json([
            'message' => 'Role berhasil dihapus.',
        ]);
    }
}
