<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class FullPlatformE2eActorsSeeder extends Seeder
{
    public const string COMMON_PASSWORD = 'EreTestPass2026!#';

    public function run(): void
    {
        $passwordHash = Hash::make(self::COMMON_PASSWORD);

        $actors = [
            // 1. Buyer
            [
                'phone' => '+251911445566',
                'email' => 'buyer.e2e@ethioproperty.et',
                'name' => 'Dawit Kebede (Buyer)',
                'roles' => ['buyer'],
                'staff' => null,
            ],
            // 2. Seller / Property Owner
            [
                'phone' => '+251911778899',
                'email' => 'seller.e2e@ethioproperty.et',
                'name' => 'Almaz Ayele (Seller)',
                'roles' => ['property_owner'],
                'staff' => null,
            ],
            // 3. Tenant
            [
                'phone' => '+251912334455',
                'email' => 'tenant.e2e@ethioproperty.et',
                'name' => 'Hiwot Mengistu (Tenant)',
                'roles' => ['tenant'],
                'staff' => null,
            ],
            // 4. Real Estate Agent
            [
                'phone' => '+251911880011',
                'email' => 'agent.e2e@ethioproperty.et',
                'name' => 'Tewodros Kassahun (Agent)',
                'roles' => ['agent'],
                'staff' => null,
                'company_id' => 1,
                'branch_id' => 1,
            ],
            // 5. Agency / Company Manager
            [
                'phone' => '+251911880022',
                'email' => 'manager.e2e@ethioproperty.et',
                'name' => 'Bethlehem Haile (Agency Manager)',
                'roles' => ['agent', 'property_owner'],
                'staff' => null,
                'company_id' => 1,
                'branch_id' => 1,
            ],
            // 6. Short-Stay Host
            [
                'phone' => '+251911990011',
                'email' => 'host.e2e@ethioproperty.et',
                'name' => 'Alemayehu Tadesse (Host)',
                'roles' => ['host'],
                'staff' => null,
            ],
            // 7. Guest / Booker
            [
                'phone' => '+251944556677',
                'email' => 'guest.e2e@ethioproperty.et',
                'name' => 'Solomon Berhanu (Guest)',
                'roles' => ['buyer', 'tenant'],
                'staff' => null,
            ],
            // 8. Developer
            [
                'phone' => '+251911880033',
                'email' => 'developer.e2e@ethioproperty.et',
                'name' => 'Bole Horizon Developer',
                'roles' => ['developer'],
                'staff' => null,
                'company_id' => 3,
            ],
            // 9. Investor
            [
                'phone' => '+251911880044',
                'email' => 'investor.e2e@ethioproperty.et',
                'name' => 'Dawit Girma (Investor)',
                'roles' => ['investor'],
                'staff' => null,
            ],
            // 10. Property / Portfolio Manager
            [
                'phone' => '+251911880055',
                'email' => 'propmanager.e2e@ethioproperty.et',
                'name' => 'Meron Assefa (Property Manager)',
                'roles' => ['property_owner', 'property_admin'],
                'staff' => null,
                'company_id' => 2,
                'branch_id' => 2,
            ],
            // 11. Staff - Verification Officer
            [
                'phone' => '+251911880066',
                'email' => 'officer.e2e@ethioproperty.et',
                'name' => 'Henok Verification Officer',
                'roles' => ['verification_officer'],
                'staff' => [
                    'staff_id' => 'STF-ACTOR-0001',
                    'department' => 'Compliance & Verification',
                    'job_title' => 'Senior Verification Officer',
                    'role_slug' => 'verification_officer',
                ],
            ],
            // 12. Staff - Listing Moderator
            [
                'phone' => '+251911880077',
                'email' => 'moderator.e2e@ethioproperty.et',
                'name' => 'Sara Listing Moderator',
                'roles' => ['moderator'],
                'staff' => [
                    'staff_id' => 'STF-ACTOR-0002',
                    'department' => 'Content Operations',
                    'job_title' => 'Listing Moderator',
                    'role_slug' => 'moderator',
                ],
            ],
            // 13. Staff - Customer Support
            [
                'phone' => '+251911880088',
                'email' => 'support.e2e@ethioproperty.et',
                'name' => 'Kidus Customer Support',
                'roles' => ['customer_support'],
                'staff' => [
                    'staff_id' => 'STF-ACTOR-0003',
                    'department' => 'Customer Care',
                    'job_title' => 'Support Specialist',
                    'role_slug' => 'customer_support',
                ],
            ],
            // 14. Staff - Finance Officer
            [
                'phone' => '+251911880099',
                'email' => 'finance.e2e@ethioproperty.et',
                'name' => 'Tigist Finance Officer',
                'roles' => ['finance_officer'],
                'staff' => [
                    'staff_id' => 'STF-ACTOR-0004',
                    'department' => 'Finance & Ledger',
                    'job_title' => 'Finance Specialist',
                    'role_slug' => 'finance_officer',
                ],
            ],
            // 15. Super Admin
            [
                'phone' => '+251911234567',
                'email' => 'admin@ethioproperty.et',
                'name' => 'Abebe Bikila (Super Admin)',
                'roles' => ['super_admin', 'platform_admin', 'buyer', 'tenant', 'property_owner', 'host', 'investor'],
                'staff' => [
                    'staff_id' => 'STF-ACTOR-0000',
                    'department' => 'Executive',
                    'job_title' => 'Chief Platform Administrator',
                    'role_slug' => 'super_admin',
                ],
            ],
        ];

        foreach ($actors as $actorData) {
            $user = User::query()->where('phone', $actorData['phone'])->orWhere('email', $actorData['email'])->first();

            if (! $user) {
                $user = new User;
                $user->uuid = (string) Str::uuid();
            }

            $user->name = $actorData['name'];
            $user->phone = $actorData['phone'];
            $user->email = $actorData['email'];
            $user->password = $passwordHash;
            $user->status = 'active';
            $user->phone_verified_at = now();
            $user->email_verified_at = now();
            $user->must_change_password = false;
            $user->temporary_password_expires_at = null;
            $user->preferred_locale = 'en';
            $user->verification_level = 3;
            $user->save();

            // Assign roles
            foreach ($actorData['roles'] as $roleSlug) {
                $role = Role::query()->where('slug', $roleSlug)->first();
                if ($role) {
                    DB::table('user_roles')->updateOrInsert(
                        ['user_id' => $user->id, 'role_id' => $role->id],
                        ['assigned_at' => now()]
                    );
                }
            }

            // Assign staff profile if applicable
            if (! empty($actorData['staff'])) {
                $staffInfo = $actorData['staff'];
                $roleId = Role::query()->where('slug', $staffInfo['role_slug'])->value('id');

                $nameParts = explode(' ', $actorData['name']);
                $firstName = $nameParts[0];
                $lastName = end($nameParts);

                DB::table('staff_profiles')
                    ->where('user_id', $user->id)
                    ->orWhere('work_email', $actorData['email'])
                    ->orWhere('staff_id', $staffInfo['staff_id'])
                    ->delete();

                DB::table('staff_profiles')->insert([
                    'user_id' => $user->id,
                    'staff_id' => $staffInfo['staff_id'],
                    'first_name' => $firstName,
                    'middle_name' => '',
                    'last_name' => $lastName,
                    'work_email' => $actorData['email'],
                    'phone' => $actorData['phone'],
                    'department' => $staffInfo['department'],
                    'job_title' => $staffInfo['job_title'],
                    'role_id' => $roleId,
                    'company_id' => $actorData['company_id'] ?? null,
                    'branch_id' => $actorData['branch_id'] ?? null,
                    'status' => 'active',
                    'invited_at' => now()->subMonths(1),
                    'joined_at' => now()->subMonths(1),
                    'created_by_user_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Assign company membership if applicable
            if (! empty($actorData['company_id'])) {
                $membershipRole = Role::query()->where('slug', $actorData['roles'][0])->value('id') ?? 6;
                DB::table('company_memberships')->updateOrInsert(
                    [
                        'company_id' => $actorData['company_id'],
                        'user_id' => $user->id,
                    ],
                    [
                        'uuid' => (string) Str::uuid(),
                        'role_id' => $membershipRole,
                        'branch_id' => $actorData['branch_id'] ?? null,
                        'status' => 'active',
                        'created_by_user_id' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // Ensure Seller Almaz Ayele owns properties and active listings
        $seller = User::query()->where('email', 'seller.e2e@ethioproperty.et')->first();
        if ($seller) {
            DB::table('properties')->whereIn('id', [1, 2])->update(['owner_id' => $seller->id]);
            DB::table('listings')->whereIn('property_id', [1, 2])->update([
                'published_by_user_id' => $seller->id,
                'status' => 'active',
            ]);
        }

        // Ensure Host Alemayehu owns Property 5 with stay configuration
        $host = User::query()->where('email', 'host.e2e@ethioproperty.et')->first();
        if ($host) {
            DB::table('properties')->where('id', 5)->update(['owner_id' => $host->id]);
            DB::table('listings')->where('property_id', 5)->update([
                'published_by_user_id' => $host->id,
                'status' => 'active',
            ]);
        }

        // Ensure Tenant Hiwot Mengistu has active lease and rental application
        $tenant = User::query()->where('email', 'tenant.e2e@ethioproperty.et')->first();
        if ($tenant) {
            DB::table('leases')->where('id', 1)->update([
                'tenant_id' => $tenant->id,
                'landlord_id' => $seller ? $seller->id : 1,
                'status' => 'active',
            ]);
            DB::table('rental_applications')->where('id', 1)->update([
                'tenant_id' => $tenant->id,
                'status' => 'approved',
            ]);
        }

        // Ensure Guest Solomon has bookings
        $guest = User::query()->where('email', 'guest.e2e@ethioproperty.et')->first();
        if ($guest) {
            $stayProfile = DB::table('stay_listing_profiles')->first();
            $unit = DB::table('accommodation_units')->first();
            $listingId = $stayProfile ? $stayProfile->listing_id : 5;
            $propertyId = DB::table('listings')->where('id', $listingId)->value('property_id') ?? 5;
            $hostRecord = DB::table('hosts')->where('user_id', $host ? $host->id : 6)->first() ?? DB::table('hosts')->first();

            DB::table('bookings')->updateOrInsert(
                ['booking_code' => 'BK-E2E-2026-GUEST1'],
                [
                    'uuid' => (string) Str::uuid(),
                    'idempotency_key' => 'IDEMP-E2E-GUEST1-BOOKING',
                    'guest_user_id' => $guest->id,
                    'host_id' => $hostRecord ? $hostRecord->id : 1,
                    'listing_id' => $listingId,
                    'property_id' => $propertyId,
                    'stay_listing_profile_id' => $stayProfile ? $stayProfile->id : 1,
                    'accommodation_unit_id' => $unit ? $unit->id : 1,
                    'booking_mode' => 'instant',
                    'check_in_date' => now()->addDays(2)->toDateString(),
                    'check_out_date' => now()->addDays(6)->toDateString(),
                    'nights_count' => 4,
                    'adults_count' => 2,
                    'children_count' => 0,
                    'infants_count' => 0,
                    'pets_count' => 0,
                    'accommodation_raw_subtotal_etb' => 18000,
                    'discount_amount_etb' => 0,
                    'accommodation_net_subtotal_etb' => 18000,
                    'cleaning_fee_etb' => 500,
                    'platform_fee_etb' => 300,
                    'tax_amount_etb' => 700,
                    'security_deposit_etb' => 1000,
                    'total_amount_etb' => 20500,
                    'currency' => 'ETB',
                    'cancellation_policy' => 'flexible',
                    'status' => 'confirmed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
