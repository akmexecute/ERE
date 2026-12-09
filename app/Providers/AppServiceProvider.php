<?php

namespace App\Providers;

use App\Domains\AI\Services\AiProviderManager;
use App\Domains\CMA\Services\CmaThemeManager;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Maintenance\Models\MaintenanceRequest;
use App\Domains\Property\Models\Property;
use App\Policies\CompanyBranchPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CrmLeadPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\MaintenanceRequestPolicy;
use App\Policies\PropertyPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AiProviderManager::class);
        $this->app->scoped(CmaThemeManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Model Policies for Resource-Level Authorization (Major Stage 3)
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(CompanyBranch::class, CompanyBranchPolicy::class);
        Gate::policy(Property::class, PropertyPolicy::class);
        Gate::policy(CrmLead::class, CrmLeadPolicy::class);
        Gate::policy(MaintenanceRequest::class, MaintenanceRequestPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
    }
}
