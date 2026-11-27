<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RbacCompanyRoleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Define official Company Membership Roles
        $companyRoles = [
            [
                'slug' => 'company_admin',
                'name_en' => 'Company Administrator',
                'name_am' => 'የድርጅት አስተዳዳሪ',
                'name_om' => 'Bulchaa Dhaabbataa',
                'is_staff_role' => false,
                'is_company_role' => true,
            ],
            [
                'slug' => 'branch_manager',
                'name_en' => 'Branch Manager',
                'name_am' => 'የቅርንጫፍ ሥራ አስኪያጅ',
                'name_om' => 'Hogganaa Damee',
                'is_staff_role' => false,
                'is_company_role' => true,
            ],
            [
                'slug' => 'company_agent',
                'name_en' => 'Company Agent',
                'name_am' => 'የድርጅት ወኪል',
                'name_om' => 'Bakka Buʼaa Dhaabbataa',
                'is_staff_role' => false,
                'is_company_role' => true,
            ],
            [
                'slug' => 'company_accountant',
                'name_en' => 'Company Accountant',
                'name_am' => 'የድርጅት የሂሳብ ባለሙያ',
                'name_om' => 'Ogeessa Herregaa Dhaabbataa',
                'is_staff_role' => false,
                'is_company_role' => true,
            ],
            [
                'slug' => 'maintenance_staff',
                'name_en' => 'Maintenance Staff',
                'name_am' => 'የጥገና ሠራተኛ',
                'name_om' => 'Hojjataa Suphaa',
                'is_staff_role' => false,
                'is_company_role' => true,
            ],
        ];

        foreach ($companyRoles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        // 2. Map existing catalog permissions to Company Roles
        $rolePermissionsMap = [
            'company_admin' => [
                'property.view', 'property.create', 'property.update', 'property.delete',
                'portfolio.view', 'mandate.create', 'mandate.view', 'mandate.manage',
                'maintenance.create', 'maintenance.view', 'maintenance.assign',
                'maintenance.update_status', 'maintenance.manage_costs', 'maintenance.close',
                'invoice.create', 'invoice.view', 'invoice.void',
                'virtual_tour.create', 'virtual_tour.manage',
                'tax.manage',
            ],
            'branch_manager' => [
                'property.view', 'property.create', 'property.update',
                'portfolio.view', 'mandate.view',
                'maintenance.create', 'maintenance.view', 'maintenance.assign',
                'maintenance.update_status',
                'invoice.create', 'invoice.view',
                'virtual_tour.create', 'virtual_tour.manage',
            ],
            'company_agent' => [
                'property.view', 'property.create', 'property.update',
                'mandate.view',
                'maintenance.view', 'maintenance.create',
                'virtual_tour.create', 'virtual_tour.manage',
            ],
            'company_accountant' => [
                'invoice.create', 'invoice.view', 'invoice.void',
                'tax.manage', 'payment.view', 'portfolio.view',
            ],
            'maintenance_staff' => [
                'maintenance.view', 'maintenance.create', 'maintenance.update_status',
            ],
        ];

        foreach ($rolePermissionsMap as $roleSlug => $perms) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if (! $roleId) {
                continue;
            }

            foreach ($perms as $permSlug) {
                $permId = DB::table('permissions')->where('slug', $permSlug)->value('id');
                if ($permId) {
                    DB::table('role_permissions')->updateOrInsert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }

        // 3. Safe, idempotent backfill for existing company owners, branch managers, and agents
        $adminRoleId = DB::table('roles')->where('slug', 'company_admin')->value('id');
        $branchMgrRoleId = DB::table('roles')->where('slug', 'branch_manager')->value('id');
        $agentRoleId = DB::table('roles')->where('slug', 'company_agent')->value('id');

        // Backfill company owners as company_admin (company-wide, branch_id = null)
        if ($adminRoleId) {
            $companies = DB::table('companies')->whereNotNull('owner_user_id')->get(['id', 'owner_user_id']);
            foreach ($companies as $comp) {
                $exists = DB::table('company_memberships')
                    ->where('company_id', $comp->id)
                    ->where('user_id', $comp->owner_user_id)
                    ->exists();

                if (! $exists) {
                    DB::table('company_memberships')->insert([
                        'uuid' => (string) Str::uuid(),
                        'company_id' => $comp->id,
                        'user_id' => $comp->owner_user_id,
                        'role_id' => $adminRoleId,
                        'branch_id' => null,
                        'status' => 'active',
                        'created_by_user_id' => $comp->owner_user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Backfill branch managers
        if ($branchMgrRoleId) {
            $branches = DB::table('company_branches')->whereNotNull('manager_user_id')->get(['id', 'company_id', 'manager_user_id']);
            foreach ($branches as $br) {
                $exists = DB::table('company_memberships')
                    ->where('company_id', $br->company_id)
                    ->where('user_id', $br->manager_user_id)
                    ->exists();

                if (! $exists) {
                    $membershipId = DB::table('company_memberships')->insertGetId([
                        'uuid' => (string) Str::uuid(),
                        'company_id' => $br->company_id,
                        'user_id' => $br->manager_user_id,
                        'role_id' => $branchMgrRoleId,
                        'branch_id' => $br->id,
                        'status' => 'active',
                        'created_by_user_id' => $br->manager_user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('company_membership_branches')->insertOrIgnore([
                        'membership_id' => $membershipId,
                        'branch_id' => $br->id,
                        'assigned_at' => now(),
                    ]);
                }
            }
        }

        // Backfill agents assigned to companies
        if ($agentRoleId) {
            $agents = DB::table('agent_profiles')->whereNotNull('company_id')->whereNotNull('user_id')->get(['id', 'company_id', 'branch_id', 'user_id']);
            foreach ($agents as $ag) {
                $exists = DB::table('company_memberships')
                    ->where('company_id', $ag->company_id)
                    ->where('user_id', $ag->user_id)
                    ->exists();

                if (! $exists) {
                    $membershipId = DB::table('company_memberships')->insertGetId([
                        'uuid' => (string) Str::uuid(),
                        'company_id' => $ag->company_id,
                        'user_id' => $ag->user_id,
                        'role_id' => $agentRoleId,
                        'branch_id' => $ag->branch_id,
                        'status' => 'active',
                        'created_by_user_id' => $ag->user_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($ag->branch_id) {
                        DB::table('company_membership_branches')->insertOrIgnore([
                            'membership_id' => $membershipId,
                            'branch_id' => $ag->branch_id,
                            'assigned_at' => now(),
                        ]);
                    }
                }
            }
        }
    }
}
