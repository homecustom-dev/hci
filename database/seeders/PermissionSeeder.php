<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /*
        |--------------------------------------------------------------------------
        | MASTER PERMISSIONS
        |--------------------------------------------------------------------------
        */

        $permissions = [

            // Dashboard
            'dashboard.view',

            // Organisasi
            'organization.view',
            'organization.create',
            'organization.update',
            'organization.delete',

            // Area
            'areas.view',
            'areas.create',
            'areas.update',
            'areas.delete',

            // Cabang
            'branches.view',
            'branches.create',
            'branches.update',
            'branches.delete',

            // User Management
            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            // Role & Permission
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'permissions.manage',

            // HR Management
            'employees.view',
            'employees.create',
            'employees.update',
            'employees.delete',

            'shifts.view',
            'shifts.create',
            'shifts.update',
            'shifts.delete',

            'schedules.view',
            'schedules.create',
            'schedules.update',
            'schedules.delete',

            // Attendance Request
            'attendance_requests.view',
            'attendance_requests.create',
            'attendance_requests.update',
            'attendance_requests.delete',
            'attendance_requests.approve',
            'attendance_requests.reject',

            // Attendance Correction
            'attendance_corrections.view',
            'attendance_corrections.create',
            'attendance_corrections.update',
            'attendance_corrections.delete',
            'attendance_corrections.approve',
            'attendance_corrections.reject',

            // Positions
            'positions.view',
            'positions.create',
            'positions.update',
            'positions.delete',

            // Recruitment
            'recruitment.view',
            'recruitment.create',
            'recruitment.update',

            // Attendance
            'attendance.view',
            'attendance.create',
            'attendance.update',

            // Payroll
            'payroll.view',
            'payroll.create',
            'payroll.update',
            'payroll.approve',

            // Payroll Period
            'payroll_periods.view',
            'payroll_periods.create',
            'payroll_periods.update',
            'payroll_periods.delete',

            // Payroll Deductions
            'payroll_deductions.view',
            'payroll_deductions.create',
            'payroll_deductions.update',
            'payroll_deductions.delete',
            'payroll_deductions.approve',
            'payroll_deductions.reject',

            // Finance
            'finance.view',
            'finance.create',
            'finance.update',
            'finance.delete',
            'finance.approve',
            'finance.view_all',
            'finance.create_for_all',
            'finance.request',
            'finance.disburse',
            'finance.pay',
            'finance.account.manage',

            // Inventory
            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.delete',
            'inventory.transfer',
            'inventory.approve',

            // Sales
            'sales.view',
            'sales.create',
            'sales.update',
            'sales.delete',

            // Design
'design.view',
'design.create',
'design.update',

// Production / Printing
'production.view',
'production.create',
'production.update',

            // Procurement
            'procurement.view',
            'procurement.create',
            'procurement.update',
            'procurement.approve',

            // Documents
            'documents.view',
            'documents.create',
            'documents.update',
            'documents.delete',

            // Performance
            'performance.view',
            'performance.create',
            'performance.update',

            // Reports
            'reports.view',
            'reports.export',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | MASTER ROLES
        |--------------------------------------------------------------------------
        */

        $roleNames = [
            'owner',
            'hrd_pusat',
            'hrd_area',
            'finance_pusat',
            'admin_pusat',
            'admin_assistant_area',
            'finance_area',
            'admin_cabang',
            'admin_editing',
            'admin_printing',
            'support',
        ];

        foreach ($roleNames as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | ROLE PERMISSION MAPPING
        |--------------------------------------------------------------------------
        */

        $allPermissions = Permission::where('guard_name', 'web')->get();


        /*
        |--------------------------------------------------------------------------
        | OWNER
        |--------------------------------------------------------------------------
        */

        Role::findByName('owner', 'web')
            ->syncPermissions($allPermissions);


        /*
        |--------------------------------------------------------------------------
        | HRD PUSAT
        |--------------------------------------------------------------------------
        */

        Role::findByName('hrd_pusat', 'web')->syncPermissions([

            'dashboard.view',

            'users.view',
            'users.create',
            'users.update',
            'users.delete',

            'employees.view',
            'employees.create',
            'employees.update',
            'employees.delete',

            'positions.view',
            'positions.create',
            'positions.update',
            'positions.delete',

            'shifts.view',
            'shifts.create',
            'shifts.update',
            'shifts.delete',

            'schedules.view',
            'schedules.create',
            'schedules.update',
            'schedules.delete',

            // Attendance Request
            'attendance_requests.view',
            'attendance_requests.create',
            'attendance_requests.update',
            'attendance_requests.delete',
            'attendance_requests.approve',
            'attendance_requests.reject',

            // Attendance Correction
            'attendance_corrections.view',
            'attendance_corrections.create',
            'attendance_corrections.update',
            'attendance_corrections.delete',
            'attendance_corrections.approve',
            'attendance_corrections.reject',

            // Recruitment
            'recruitment.view',
            'recruitment.create',
            'recruitment.update',

            // Attendance
            'attendance.view',
            'attendance.create',
            'attendance.update',

            // Payroll
            'payroll.view',
            'payroll.create',
            'payroll.update',

            // Payroll Period
            'payroll_periods.view',
            'payroll_periods.create',
            'payroll_periods.update',
            'payroll_periods.delete',

            // Documents
            'documents.view',
            'documents.create',
            'documents.update',

            // Performance
            'performance.view',
            'performance.create',
            'performance.update',

            // Reports
            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | HRD AREA
        |--------------------------------------------------------------------------
        */

        Role::findByName('hrd_area', 'web')->syncPermissions([

            'dashboard.view',

            // Data Cabang
            'branches.view',

            // Data Karyawan
            'employees.view',
            'employees.create',
            'employees.update',

            // Posisi
            'positions.view',

            // Recruitment
            'recruitment.view',
            'recruitment.create',
            'recruitment.update',

            // Attendance
            'attendance.view',
            'attendance.create',
            'attendance.update',

            // Attendance Request
            'attendance_requests.view',
            'attendance_requests.create',
            'attendance_requests.update',
            'attendance_requests.delete',
            'attendance_requests.approve',
            'attendance_requests.reject',

            // Shift
            'shifts.view',
            'shifts.create',
            'shifts.update',
            'shifts.delete',

            // Jadwal
            'schedules.view',
            'schedules.create',
            'schedules.update',
            'schedules.delete',

            // Attendance Correction
            'attendance_corrections.view',
            'attendance_corrections.create',
            'attendance_corrections.update',
            'attendance_corrections.delete',
            'attendance_corrections.approve',
            'attendance_corrections.reject',

            // Payroll
            'payroll.view',
            'payroll.create',
            'payroll.update',

            // Payroll Period
            'payroll_periods.view',
            'payroll_periods.create',
            'payroll_periods.update',
            'payroll_periods.delete',

            // Dokumen
            'documents.view',
            'documents.create',
            'documents.update',

            // Performance
            'performance.view',
            'performance.create',
            'performance.update',

            // Laporan
            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | FINANCE PUSAT
        |--------------------------------------------------------------------------
        */

        Role::findByName('finance_pusat', 'web')->syncPermissions([

            'dashboard.view',

            'finance.view',
            'finance.create',
            'finance.update',
            'finance.delete',
            'finance.approve',
            'finance.view_all',
            'finance.create_for_all',
            'finance.request',
            'finance.account.manage',

            'payroll.view',
            'payroll.approve',

            'payroll_periods.view',
            'payroll_periods.create',
            'payroll_periods.update',
            'payroll_periods.delete',

            'payroll_deductions.view',
            'payroll_deductions.create',
            'payroll_deductions.update',
            'payroll_deductions.delete',
            'payroll_deductions.approve',
            'payroll_deductions.reject',

            'inventory.view',

            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | ADMIN PUSAT
        |--------------------------------------------------------------------------
        */

        Role::findByName('admin_pusat', 'web')->syncPermissions([

            'dashboard.view',

            'organization.view',
            'areas.view',
            'branches.view',
            'users.view',

            'documents.view',
            'documents.create',
            'documents.update',

            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | ADMIN ASSISTANT AREA
        |--------------------------------------------------------------------------
        */

        Role::findByName('admin_assistant_area', 'web')->syncPermissions([

            'dashboard.view',

            'branches.view',
            'employees.view',
            'attendance.view',

            'recruitment.view',
            'recruitment.create',
            'recruitment.update',

            'sales.view',
            'sales.create',
            'sales.update',
            
                // Production / Printing
    'production.view',
    'production.update',
    

            'finance.view',
            'finance.request',

            'inventory.view',

            'procurement.view',
            'procurement.create',

            'performance.view',
            'performance.create',
            'performance.update',

            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | FINANCE AREA
        |--------------------------------------------------------------------------
        */

        Role::findByName('finance_area', 'web')->syncPermissions([

            'dashboard.view',

            'branches.view',

            'finance.view',
            'finance.create',
            'finance.update',
            'finance.request',
            'finance.disburse',
            'finance.pay',

            'inventory.view',
            'inventory.create',
            'inventory.update',
            'inventory.transfer',
            'inventory.approve',

            'procurement.view',
            'procurement.update',
            'procurement.approve',

            'documents.view',
            'documents.create',

            'reports.view',
            'reports.export',
        ]);


        /*
        |--------------------------------------------------------------------------
        | ADMIN CABANG
        |--------------------------------------------------------------------------
        */

        Role::findByName('admin_cabang', 'web')->syncPermissions([

            'dashboard.view',

            'employees.view',

            'attendance.view',
            'attendance.create',
            'attendance.update',

            'inventory.view',

            'procurement.view',
            'procurement.create',

            'finance.request',

            'sales.view',
            'sales.create',
            'sales.update',

            'documents.view',
            'documents.create',

            'reports.view',
        ]);


        /*
        |--------------------------------------------------------------------------
        | ADMIN EDITING
        |--------------------------------------------------------------------------
        */

        Role::findByName('admin_editing', 'web')->syncPermissions([

            'dashboard.view',

            // Order
            'sales.view',
            'sales.create',
            'sales.update',

                // Design
    'design.view',
    'design.create',
    'design.update',

            // Design / Dokumen
            'documents.view',
            'documents.create',
        ]);


        /*
        |--------------------------------------------------------------------------
        | ADMIN PRINTING
        |--------------------------------------------------------------------------
        */

        Role::findByName('admin_printing', 'web')->syncPermissions([

            'dashboard.view',

            // Master Produk
            'inventory.view',

                // Production / Printing
    'production.view',
    'production.update',
    
            // Dokumen
            'documents.view',

            // Laporan
            'reports.view',
        ]);


        /*
        |--------------------------------------------------------------------------
        | SUPPORT
        |--------------------------------------------------------------------------
        */

        Role::findByName('support', 'web')->syncPermissions([

            'dashboard.view',

            'inventory.view',
            'inventory.update',

            'documents.view',
        ]);


        /*
        |--------------------------------------------------------------------------
        | CLEAR PERMISSION CACHE
        |--------------------------------------------------------------------------
        */

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}