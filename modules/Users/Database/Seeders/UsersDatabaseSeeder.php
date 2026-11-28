<?php

declare(strict_types=1);

namespace Modules\Users\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Modules\Core\Services\TenantContext;
use Modules\Users\Models\Department;
use Modules\Users\Models\Permission;
use Modules\Users\Models\Role;
use Modules\Users\Models\Team;

class UsersDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = app(TenantContext::class)->requireId();

        $permissionDefinitions = [
            // Core
            ['core', 'features', 'view', 'View Feature Flags'],
            ['core', 'features', 'manage', 'Manage Feature Flags'],
            // Users
            ['users', 'roles', 'view', 'View Roles'],
            ['users', 'roles', 'create', 'Create Roles'],
            ['users', 'roles', 'assign', 'Assign Roles'],
            ['users', 'permissions', 'view', 'View Permissions'],
            ['users', 'permissions', 'assign', 'Assign Custom Permissions'],
            ['users', 'departments', 'view', 'View Departments'],
            ['users', 'departments', 'create', 'Create Departments'],
            ['users', 'teams', 'view', 'View Teams'],
            ['users', 'teams', 'create', 'Create Teams'],
            ['users', 'teams', 'assign', 'Assign Team Members'],
            ['users', 'audit-logs', 'view', 'View Audit Logs'],
            // Accounting
            ['accounting', 'accounts', 'view', 'View Accounts'],
            ['accounting', 'accounts', 'create', 'Create Accounts'],
            ['accounting', 'transactions', 'view', 'View Accounting Transactions'],
            ['accounting', 'transactions', 'create', 'Create Accounting Transactions'],
            ['accounting', 'transactions', 'post', 'Post Accounting Transactions'],
            // Inventory
            ['inventory', 'categories', 'view', 'View Categories'],
            ['inventory', 'categories', 'create', 'Create Categories'],
            ['inventory', 'warehouses', 'view', 'View Warehouses'],
            ['inventory', 'warehouses', 'create', 'Create Warehouses'],
            ['inventory', 'products', 'view', 'View Products'],
            ['inventory', 'products', 'create', 'Create Products'],
            ['inventory', 'stock-movements', 'view', 'View Stock Movements'],
            ['inventory', 'stock-movements', 'create', 'Record Stock Movements'],
            // Sales
            ['sales', 'customers', 'view', 'View Customers'],
            ['sales', 'customers', 'create', 'Create Customers'],
            ['sales', 'orders', 'view', 'View Sales Orders'],
            ['sales', 'orders', 'create', 'Create Sales Orders'],
            ['sales', 'orders', 'confirm', 'Confirm Sales Orders'],
            ['sales', 'invoices', 'view', 'View Invoices'],
            ['sales', 'invoices', 'create', 'Create Invoices'],
            ['sales', 'invoices', 'issue', 'Issue Invoices'],
            // Payments
            ['payments', 'methods', 'view', 'View Payment Methods'],
            ['payments', 'methods', 'create', 'Create Payment Methods'],
            ['payments', 'transactions', 'view', 'View Payments'],
            ['payments', 'transactions', 'create', 'Record Payments'],
            ['payments', 'transactions', 'complete', 'Complete Payments'],
            ['payments', 'refunds', 'view', 'View Refunds'],
            ['payments', 'refunds', 'create', 'Process Refunds'],
            // Procurement
            ['procurement', 'suppliers', 'view', 'View Suppliers'],
            ['procurement', 'suppliers', 'create', 'Manage Suppliers'],
            ['procurement', 'orders', 'view', 'View Purchase Orders'],
            ['procurement', 'orders', 'create', 'Create Purchase Orders'],
            ['procurement', 'orders', 'receive', 'Receive Purchase Orders'],
            ['procurement', 'bills', 'view', 'View Vendor Bills'],
            ['procurement', 'bills', 'create', 'Create Vendor Bills'],
            ['procurement', 'bills', 'approve', 'Approve Vendor Bills'],
            // HRM
            ['hrm', 'employees', 'view', 'View Employees'],
            ['hrm', 'employees', 'create', 'Manage Employees'],
            ['hrm', 'attendance', 'view', 'View Attendance'],
            ['hrm', 'attendance', 'create', 'Record Attendance'],
            ['hrm', 'leaves', 'view', 'View Leave Requests'],
            ['hrm', 'leaves', 'create', 'Submit Leave Requests'],
            ['hrm', 'leaves', 'approve', 'Approve/Reject Leaves'],
            ['hrm', 'payroll', 'view', 'View Payroll'],
            ['hrm', 'payroll', 'create', 'Generate Payroll'],
            ['hrm', 'payroll', 'pay', 'Pay Payroll'],
            // POS
            ['pos', 'terminal', 'view', 'Access POS Terminal'],
            ['pos', 'sales', 'create', 'Complete POS Sales'],
            ['pos', 'shifts', 'view', 'View POS Shifts'],
            ['pos', 'shifts', 'manage', 'Open/Close POS Shifts'],
            // CRM
            ['crm', 'leads', 'view', 'View CRM Leads'],
            ['crm', 'leads', 'manage', 'Manage & Convert CRM Leads'],
            ['crm', 'deals', 'view', 'View CRM Deals Pipeline'],
            ['crm', 'deals', 'manage', 'Manage CRM Deals & Stages'],
            ['crm', 'activities', 'view', 'View CRM Activities'],
            ['crm', 'activities', 'manage', 'Manage CRM Activities'],
            // Finance
            ['finance', 'expenses', 'view', 'View Expenses & Categories'],
            ['finance', 'expenses', 'manage', 'Manage & Pay Expenses'],
            ['finance', 'budgets', 'view', 'View Budgets & Tax Rates'],
            ['finance', 'budgets', 'manage', 'Manage Budgets & Tax Rates'],
            ['finance', 'reports', 'view', 'View Cashflow & Financial Reports'],
        ];

        $allPermissions = [];
        foreach ($permissionDefinitions as [$module, $resource, $action, $name]) {
            $slug = "{$module}.{$resource}.{$action}";
            $allPermissions[$slug] = Permission::firstOrCreate(
                ['slug' => $slug],
                ['module' => $module, 'resource' => $resource, 'action' => $action, 'name' => $name]
            );
        }

        $superAdminRole = Role::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'super-admin'],
            ['name' => 'Super Admin', 'description' => 'Full tenant administrator', 'is_system' => true]
        );
        $superAdminRole->permissions()->sync(collect($allPermissions)->pluck('id')->all());

        $accountantRole = Role::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'accountant'],
            ['name' => 'Accountant', 'description' => 'Accounting & Finance access', 'is_system' => false]
        );
        $accountantRole->permissions()->sync(
            collect($allPermissions)
                ->filter(fn ($p, $slug) => str_starts_with($slug, 'accounting.') || str_starts_with($slug, 'finance.'))
                ->pluck('id')
                ->all()
        );

        $salesRole = Role::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'sales-manager'],
            ['name' => 'Sales Manager', 'description' => 'Sales, CRM & POS access', 'is_system' => false]
        );
        $salesRole->permissions()->sync(
            collect($allPermissions)
                ->filter(fn ($p, $slug) => str_starts_with($slug, 'sales.') || str_starts_with($slug, 'crm.') || str_starts_with($slug, 'pos.'))
                ->pluck('id')
                ->all()
        );

        $password = Hash::make('Password123!');

        $adminUser = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'admin@acme.test'],
            ['tenant_id' => $tenantId, 'name' => 'Andrew Reynolds', 'password' => $password, 'is_active' => true]
        );
        $adminUser->roles()->syncWithoutDetaching([$superAdminRole->id]);

        $accountantUser = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'accountant@acme.test'],
            ['tenant_id' => $tenantId, 'name' => 'Sarah Jenkins', 'password' => $password, 'is_active' => true]
        );
        $accountantUser->roles()->syncWithoutDetaching([$accountantRole->id]);

        $salesUser = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'sales@acme.test'],
            ['tenant_id' => $tenantId, 'name' => 'Ethan Walker', 'password' => $password, 'is_active' => true]
        );
        $salesUser->roles()->syncWithoutDetaching([$salesRole->id]);

        $extraUsers = [
            ['madison@acme.test', 'Madison Clark', $salesRole->id],
            ['james@acme.test', 'James Harris', $salesRole->id],
            ['avery@acme.test', 'Avery Thompson', $accountantRole->id],
            ['benjamin@acme.test', 'Benjamin Wright', $salesRole->id],
        ];
        foreach ($extraUsers as [$email, $name, $roleId]) {
            $u = User::withoutGlobalScopes()->firstOrCreate(
                ['email' => $email],
                ['tenant_id' => $tenantId, 'name' => $name, 'password' => $password, 'is_active' => true]
            );
            $u->roles()->syncWithoutDetaching([$roleId]);
        }

        // 6 Full Departments for rich HR & Organization analytics
        $deptDefs = [
            ['ENG', 'Engineering', 'Software & Infrastructure Engineering'],
            ['MKT', 'Marketing', 'Brand, Growth & Digital Campaigns'],
            ['FIN', 'Finance', 'Finance, Treasury & General Ledger'],
            ['SLS', 'Sales', 'Enterprise B2B & Retail Sales'],
            ['OPS', 'Operations', 'Supply Chain & Warehouse Logistics'],
            ['HRM', 'Human Resources', 'People, Culture & Payroll'],
        ];

        $depts = [];
        foreach ($deptDefs as [$code, $name, $desc]) {
            $depts[$code] = Department::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'description' => $desc]
            );
        }

        $glTeam = Team::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'general-ledger-team'],
            ['name' => 'General Ledger Team', 'department_id' => $depts['FIN']->id, 'description' => 'Core accounting & treasury team']
        );
        $glTeam->members()->syncWithoutDetaching([$accountantUser->id => ['is_leader' => true]]);

        $salesTeam = Team::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'enterprise-sales-team'],
            ['name' => 'Enterprise Sales Team', 'department_id' => $depts['SLS']->id, 'description' => 'B2B Account Executives']
        );
        $salesTeam->members()->syncWithoutDetaching([$salesUser->id => ['is_leader' => true]]);

        Team::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'platform-engineering'],
            ['name' => 'Platform Engineering', 'department_id' => $depts['ENG']->id, 'description' => 'Core ERP & Cloud team']
        );

        Team::firstOrCreate(
            ['tenant_id' => $tenantId, 'slug' => 'supply-chain-ops'],
            ['name' => 'Supply Chain Ops', 'department_id' => $depts['OPS']->id, 'description' => 'Fulfillment & Procurement']
        );
    }
}
