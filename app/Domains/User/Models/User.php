<?php

declare(strict_types=1);

namespace App\Domains\User\Models;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Booking\Models\Booking;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Developer\Models\DeveloperProfile;
use App\Domains\Developer\Models\UnitReservation;
use App\Domains\Dispute\Models\DamageClaim;
use App\Domains\Dispute\Models\SecurityDeposit;
use App\Domains\Document\Models\Document;
use App\Domains\Engagement\Models\Favorite;
use App\Domains\Engagement\Models\PriceAlert;
use App\Domains\Engagement\Models\SavedCollection;
use App\Domains\Engagement\Models\SavedSearch;
use App\Domains\Host\Models\Host;
use App\Domains\Identity\Enums\PhonePrivacyMode;
use App\Domains\Inquiry\Models\Inquiry;
use App\Domains\Lease\Models\Lease;
use App\Domains\Listing\Models\Listing;
use App\Domains\Notification\Models\NotificationPreference;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Property\Models\Property;
use App\Domains\Review\Models\StayReview;
use App\Domains\Staff\Models\StaffProfile;
use App\Domains\Support\Models\SupportTicket;
use App\Domains\Tenant\Models\RentalApplication;
use App\Domains\Tenant\Models\TenantProfile;
use App\Domains\Verification\Models\Verification;
use App\Support\Traits\Auditable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable implements MustVerifyEmail
{
    use Auditable, HasFactory, Notifiable, SoftDeletes;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')
            ->withPivot('assigned_at');
    }

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions', 'user_id', 'permission_id');
    }

    protected $fillable = [
        'uuid',
        'name',
        'phone',
        'email',
        'password',
        'profile_photo_path',
        'preferred_locale',
        'preferred_bar_locales',
        'phone_privacy',
        'verification_level',
        'status',
        'phone_verified_at',
        'email_verified_at',
        'national_id_number',
        'national_id_type',
        'id_front_document_id',
        'id_back_document_id',
        'identity_verified_at',
        'must_change_password',
        'temporary_password_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'national_id_number',
    ];

    protected function casts(): array
    {
        return [
            'preferred_bar_locales' => 'array',
            'phone_privacy' => PhonePrivacyMode::class,
            'verification_level' => 'integer',
            'phone_verified_at' => 'immutable_datetime',
            'email_verified_at' => 'immutable_datetime',
            'identity_verified_at' => 'immutable_datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'temporary_password_expires_at' => 'datetime',
        ];
    }

    public function mustChangePassword(): bool
    {
        return (bool) $this->must_change_password;
    }

    public function hasTemporaryPasswordExpired(): bool
    {
        if (! $this->temporary_password_expires_at) {
            return false;
        }

        return $this->temporary_password_expires_at->isPast();
    }

    public function hasRole(string $roleSlug): bool
    {
        return DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $this->id)
            ->where('roles.slug', $roleSlug)
            ->exists();
    }

    /**
     * @param  array<int, string>  $roleSlugs
     */
    public function hasAnyRole(array $roleSlugs): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $this->id)
            ->whereIn('roles.slug', $roleSlugs)
            ->exists();
    }

    public function assignRole(string $roleSlug): void
    {
        $role = DB::table('roles')->where('slug', $roleSlug)->first();
        if ($role) {
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $this->id, 'role_id' => $role->id],
                []
            );
        }
    }

    public function givePermission(string $permissionSlug): void
    {
        $permissionId = DB::table('permissions')->where('slug', $permissionSlug)->value('id');
        if ($permissionId) {
            DB::table('user_permissions')->insertOrIgnore([
                'user_id' => $this->id,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function revokePermission(string $permissionSlug): void
    {
        $permissionId = DB::table('permissions')->where('slug', $permissionSlug)->value('id');
        if ($permissionId) {
            DB::table('user_permissions')
                ->where('user_id', $this->id)
                ->where('permission_id', $permissionId)
                ->delete();
        }
    }

    public function hasPermission(string $permissionSlug): bool
    {
        // Suspended or inactive accounts are strictly denied all privileges
        if ($this->status !== 'active') {
            return false;
        }

        // Active super_admin possesses all permissions
        if ($this->hasRole('super_admin')) {
            return true;
        }

        $hasViaRole = DB::table('user_roles')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'user_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('user_roles.user_id', $this->id)
            ->where('permissions.slug', $permissionSlug)
            ->exists();

        if ($hasViaRole) {
            return true;
        }

        return DB::table('user_permissions')
            ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
            ->where('user_permissions.user_id', $this->id)
            ->where('permissions.slug', $permissionSlug)
            ->exists();
    }

    /**
     * @param  array<int, string>  $permissionSlugs
     */
    public function hasAnyPermission(array $permissionSlugs): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->hasRole('super_admin')) {
            return true;
        }

        foreach ($permissionSlugs as $permissionSlug) {
            if ($this->hasPermission($permissionSlug)) {
                return true;
            }
        }

        return false;
    }

    public function assignRoleBySlug(string $roleSlug): void
    {
        $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
        if ($roleId) {
            DB::table('user_roles')->insertOrIgnore([
                'user_id' => $this->id,
                'role_id' => $roleId,
                'assigned_at' => now(),
            ]);
        }
    }

    public function removeRoleBySlug(string $roleSlug): void
    {
        $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
        if ($roleId) {
            DB::table('user_roles')
                ->where('user_id', $this->id)
                ->where('role_id', $roleId)
                ->delete();
        }
    }

    public function verifications(): MorphMany
    {
        return $this->morphMany(Verification::class, 'verifiable');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'user_id');
    }

    public function savedCollections(): HasMany
    {
        return $this->hasMany(SavedCollection::class, 'user_id');
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class, 'user_id');
    }

    public function priceAlerts(): HasMany
    {
        return $this->hasMany(PriceAlert::class, 'user_id');
    }

    public function buyerInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'buyer_id')->orderByDesc('last_message_at');
    }

    public function sellerInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'seller_id')->orderByDesc('last_message_at');
    }

    public function notificationPreferences(): HasOne
    {
        return $this->hasOne(NotificationPreference::class, 'user_id');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'user_id')->orderByDesc('created_at');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'published_by_user_id');
    }

    public function hostProfile(): HasOne
    {
        return $this->hasOne(Host::class, 'user_id');
    }

    public function tenantProfile(): HasOne
    {
        return $this->hasOne(TenantProfile::class, 'user_id');
    }

    public function agentProfile(): HasOne
    {
        return $this->hasOne(AgentProfile::class, 'user_id');
    }

    public function developerProfile(): HasOne
    {
        return $this->hasOne(DeveloperProfile::class, 'user_id');
    }

    public function guestBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'guest_user_id')->orderByDesc('check_in_date');
    }

    public function leasesAsTenant(): HasMany
    {
        return $this->hasMany(Lease::class, 'tenant_id')->orderByDesc('start_date');
    }

    public function leasesAsLandlord(): HasMany
    {
        return $this->hasMany(Lease::class, 'landlord_id')->orderByDesc('start_date');
    }

    public function rentalApplicationsAsTenant(): HasMany
    {
        return $this->hasMany(RentalApplication::class, 'tenant_id')->orderByDesc('created_at');
    }

    public function rentalApplicationsAsLandlord(): HasMany
    {
        return $this->hasMany(RentalApplication::class, 'landlord_id')->orderByDesc('created_at');
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class, 'owner_user_id');
    }

    public function ownedCompanies(): HasMany
    {
        return $this->companies();
    }

    public function companyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class, 'user_id');
    }

    public function activeCompanyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class, 'user_id')->where('status', 'active');
    }

    public function memberCompanies(): BelongsToMany
    {
        return $this->belongsToMany(
            Company::class,
            'company_memberships',
            'user_id',
            'company_id'
        )->withPivot('uuid', 'role_id', 'branch_id', 'status', 'created_at');
    }

    public function getCompanyMembership(Company|int $company): ?CompanyMembership
    {
        $companyId = $company instanceof Company ? $company->id : (int) $company;

        return $this->companyMemberships()->where('company_id', $companyId)->first();
    }

    public function hasCompanyRole(Company|int $company, string|array $roles): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $membership = $this->getCompanyMembership($company);
        if (! $membership || ! $membership->isActive()) {
            return false;
        }

        return $membership->hasRole($roles);
    }

    public function hasCompanyPermission(
        Company|int $company,
        string $permissionSlug,
        ?int $branchId = null
    ): bool {
        if ($this->status !== 'active') {
            return false;
        }

        $membership = $this->getCompanyMembership($company);
        if (! $membership || ! $membership->isActive()) {
            return false;
        }

        if (! $membership->hasBranchAccess($branchId)) {
            return false;
        }

        return $membership->hasPermission($permissionSlug);
    }

    public function unitReservations(): HasMany
    {
        return $this->hasMany(UnitReservation::class, 'buyer_user_id')->orderByDesc('created_at');
    }

    public function offersAsBuyer(): HasMany
    {
        return $this->hasMany(PropertyOffer::class, 'buyer_user_id')->orderByDesc('created_at');
    }

    public function offersAsSeller(): HasMany
    {
        return $this->hasMany(PropertyOffer::class, 'seller_user_id')->orderByDesc('created_at');
    }

    public function isHost(): bool
    {
        return $this->hostProfile()->exists() || $this->hasRole('host');
    }

    public function isTenant(): bool
    {
        return $this->tenantProfile()->exists() || $this->leasesAsTenant()->exists() || $this->rentalApplicationsAsTenant()->exists() || $this->hasRole('tenant');
    }

    public function isLandlord(): bool
    {
        return $this->leasesAsLandlord()->exists() || $this->properties()->exists() || $this->hasRole('property_owner');
    }

    public function isAgent(): bool
    {
        return $this->agentProfile()->exists() || $this->hasRole('agent');
    }

    public function isDeveloper(): bool
    {
        return $this->developerProfile()->exists() || $this->hasRole('developer');
    }

    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class, 'user_id');
    }

    public function isStaff(): bool
    {
        $hasStaffRole = $this->hasAnyRole([
            'super_admin',
            'platform_admin',
            'property_admin',
            'verification_officer',
            'moderator',
            'finance_officer',
            'finance_manager',
            'customer_support',
        ]);

        if (! $hasStaffRole) {
            return false;
        }

        $profile = $this->staffProfile;
        if ($profile && ($profile->isSuspended() || $profile->isTerminated())) {
            return false;
        }

        return true;
    }

    public function idFrontDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'id_front_document_id');
    }

    public function idBackDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'id_back_document_id');
    }

    public function damageClaimsAsGuest(): HasMany
    {
        return $this->hasMany(DamageClaim::class, 'guest_user_id');
    }

    public function securityDepositsAsGuest(): HasMany
    {
        return $this->hasMany(SecurityDeposit::class, 'guest_user_id');
    }

    public function reviewsGiven(): HasMany
    {
        return $this->hasMany(StayReview::class, 'reviewer_user_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(StayReview::class, 'reviewee_user_id');
    }

    public function isIdentityVerified(): bool
    {
        return $this->verification_level >= 1
            && $this->phone_verified_at !== null
            && ! empty($this->national_id_number);
    }

    public function hasIdentitySubmitted(): bool
    {
        return ! empty($this->national_id_number)
            && $this->id_front_document_id !== null;
    }

    public function getMaskedNationalIdAttribute(): ?string
    {
        if (empty($this->national_id_number)) {
            return null;
        }

        $val = trim($this->national_id_number);
        $len = strlen($val);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        $last4 = substr($val, -4);

        return 'FAN-****-'.$last4;
    }
}
