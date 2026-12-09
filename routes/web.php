<?php

declare(strict_types=1);

use App\Domains\Document\Actions\GenerateDocumentSignedUrlAction;
use App\Domains\Document\Models\Document;
use App\Domains\User\Models\User;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdClickController;
use App\Http\Controllers\Admin\AdvertisingAdminController;
use App\Http\Controllers\Admin\AiProviderAdminController;
use App\Http\Controllers\Admin\AuthenticationSettingsAdminController;
use App\Http\Controllers\Admin\CMA\CmaDashboardController;
use App\Http\Controllers\Admin\CMA\CmaMediaController;
use App\Http\Controllers\Admin\CMA\CmaNavigationController;
use App\Http\Controllers\Admin\CMA\CmaPageController;
use App\Http\Controllers\Admin\CMA\CmaPublishController;
use App\Http\Controllers\Admin\CMA\CmaThemeController;
use App\Http\Controllers\Admin\FinancialSecurityAdminController;
use App\Http\Controllers\Admin\GisHeatmapAdminController;
use App\Http\Controllers\Admin\GovernmentGatewayAdminController;
use App\Http\Controllers\Admin\InventoryHoldController;
use App\Http\Controllers\Admin\LanguageAdminController;
use App\Http\Controllers\Admin\ListingModerationController;
use App\Http\Controllers\Admin\LocationAdminController;
use App\Http\Controllers\Admin\OperationsDashboardController;
use App\Http\Controllers\Admin\PaymentGatewayAdminController;
use App\Http\Controllers\Admin\PromotionPackageAdminController;
use App\Http\Controllers\Admin\PropertyTaxonomyAdminController;
use App\Http\Controllers\Admin\RbacAdminController;
use App\Http\Controllers\Admin\SecurityAdminController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Admin\SubscriptionFeatureAdminController;
use App\Http\Controllers\Admin\SubscriptionPlanAdminController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Admin\WhiteLabelAdminController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AgentProfileController;
use App\Http\Controllers\AiListingCopyController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpAuthController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BankTransferReviewController;
use App\Http\Controllers\BrandFaviconController;
use App\Http\Controllers\BuyerContractController;
use App\Http\Controllers\BuyerEngagementController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\CompanyBranchController;
use App\Http\Controllers\CompanyBrandingController;
use App\Http\Controllers\CompanyMembershipController;
use App\Http\Controllers\CompanyPublicController;
use App\Http\Controllers\CrmDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExperienceMarketplaceController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\HostDashboardController;
use App\Http\Controllers\HostExperienceController;
use App\Http\Controllers\HostPayoutController;
use App\Http\Controllers\HostProfileController;
use App\Http\Controllers\IdentityVerificationController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InspectionReportController;
use App\Http\Controllers\InvestorPortfolioController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingReportController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProfessionalMarketplaceController;
use App\Http\Controllers\ProfessionalServiceBookingController;
use App\Http\Controllers\ProfileCredentialsController;
use App\Http\Controllers\ProfileTrustVerificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PropertyComparisonController;
use App\Http\Controllers\PropertyValuationController;
use App\Http\Controllers\ReceivingPaymentAccountController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RentalApplicationController;
use App\Http\Controllers\RentalFinancialController;
use App\Http\Controllers\SellerDashboardController;
use App\Http\Controllers\StaffInvitationController;
use App\Http\Controllers\StaffPasswordChangeController;
use App\Http\Controllers\StayController;
use App\Http\Controllers\StayTripController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\ViewingStatusController;
use App\Http\Controllers\VirtualTourController;
use App\Http\Controllers\WhiteLabelPortalController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [MarketplaceController::class, 'index'])->name('home');
Route::get('/about', [AboutController::class, 'show'])->name('about');
Route::post('/about/contact', [AboutController::class, 'submitContact'])->name('about.contact.store');
Route::get('/contact', static fn (): RedirectResponse => redirect()->to(route('about').'#contact-us'))->name('contact');
Route::get('/faq', static fn (): RedirectResponse => redirect()->to(route('about').'#faq'))->name('faq');
Route::get('/favicon.ico', BrandFaviconController::class)->name('brand.favicon');

Route::get('/search', [MarketplaceController::class, 'search'])->name('marketplace.search');
Route::get('/compare', PropertyComparisonController::class)->name('marketplace.compare');

// Phase 5 Milestone 2: Public Subscriptions & Monetization (Module 33)
Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');

// Phase 5 Milestone 2: Public 360° Virtual Tours & Ad Tracking (Module 34)
Route::get('/virtual-tours/{uuid}', [VirtualTourController::class, 'showPublic'])->name('virtual-tours.show');
Route::get('/ads/{uuid}/click', AdClickController::class)->name('ads.click');

// Phase 6 Milestone 1: Public Calculators & AI Recommendations (Modules 35 & 36)
Route::get('/calculators/mortgage', [CalculatorController::class, 'mortgage'])->name('calculators.mortgage');
Route::post('/calculators/mortgage/calculate', [CalculatorController::class, 'calculateMortgage'])->name('calculators.mortgage.calculate');
Route::get('/calculators/investment-yield', [CalculatorController::class, 'investmentYield'])->name('calculators.investment-yield');
Route::post('/calculators/investment-yield/calculate', [CalculatorController::class, 'calculateInvestmentYield'])->name('calculators.investment-yield.calculate');

Route::get('/valuation/calculate', [PropertyValuationController::class, 'calculator'])->name('valuation.calculator');
Route::post('/valuation/calculate', [PropertyValuationController::class, 'calculateEstimate'])->name('valuation.calculate');
Route::get('/properties/{property}/valuation', [PropertyValuationController::class, 'showPropertyValuation'])->name('properties.valuation.show');

Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
Route::post('/recommendations/signal', [RecommendationController::class, 'recordSignal'])->name('recommendations.signal');

Route::post('/ai/listing-copy/generate', [AiListingCopyController::class, 'generateStandalone'])->name('ai.copy.generate');

Route::get('/login', [OtpAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');
Route::get('/register', [RegistrationController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegistrationController::class, 'register'])->name('register.store');
Route::get('/register/claim', [RegistrationController::class, 'showClaimVerifyForm'])->name('register.claim.show');
Route::post('/register/claim', [RegistrationController::class, 'verifyClaim'])->name('register.claim.verify');
Route::post('/register/claim/resend', [RegistrationController::class, 'resendClaimOtp'])->name('register.claim.resend');
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
Route::post('/auth/otp/send', [OtpAuthController::class, 'sendOtp']);
Route::post('/auth/otp/verify', [OtpAuthController::class, 'verifyOtp']);
Route::post('/logout', [OtpAuthController::class, 'logout'])->name('logout');

// Public Staff Invitation Acceptance & Account Activation
Route::get('/staff/invitations/{token}', [StaffInvitationController::class, 'show'])->name('staff.invitations.accept');
Route::post('/staff/invitations/{token}', [StaffInvitationController::class, 'accept'])->name('staff.invitations.accept.store');

Route::middleware('auth')->group(function (): void {
    // Staff Mandatory First-Login Password Change
    Route::get('/staff/password-change', [StaffPasswordChangeController::class, 'showChangeForm'])->name('staff.password.change');
    Route::post('/staff/password-change', [StaffPasswordChangeController::class, 'updatePassword'])->name('staff.password.update');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/dashboard/profile/credentials', [ProfileCredentialsController::class, 'update'])->name('profile.credentials.update');
    Route::post('/dashboard/profile/languages', [ProfileCredentialsController::class, 'updateLanguages'])->name('profile.languages.update');
    Route::post('/dashboard/profile/verification-stage/{level}', [ProfileTrustVerificationController::class, 'submit'])
        ->whereNumber('level')
        ->name('profile.verification.submit');

    // Signed Email Verification Routes (SRS Anti-Spoofing & Identity Integrity)
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');

    Route::post('/host/profile', [HostProfileController::class, 'store'])->name('host.profile.store');

    // National ID/Fayda & Identity Document Verification (SRS Sections 22-24, 27-29)
    Route::get('/identity/verify', [IdentityVerificationController::class, 'show'])->name('identity.verify');
    Route::post('/identity/verify', [IdentityVerificationController::class, 'store'])->name('identity.verify.store');
    Route::get('/identity/status', [IdentityVerificationController::class, 'status'])->name('identity.verify.status');
    Route::post('/identity/phone/send-otp', [IdentityVerificationController::class, 'sendPhoneOtp'])->middleware('throttle:10,1')->name('identity.phone.send');
    Route::post('/identity/phone/verify-otp', [IdentityVerificationController::class, 'verifyPhoneOtp'])->middleware('throttle:15,1')->name('identity.phone.verify');

    // Buyer Protected Contracts, Seller Identity & Transaction Accountability
    Route::get('/buyer/contracts/{contract}', [BuyerContractController::class, 'show'])->name('buyer.contracts.show');
    Route::post('/buyer/contracts/{contract}/complaints', [BuyerContractController::class, 'fileComplaint'])->name('buyer.contracts.complaint');

    // Offers, Multi-Round Negotiation & Viewing Status Management
    Route::post('/listings/{listing}/offers', [OfferController::class, 'store'])->middleware('identity.verified:make_offer')->name('listings.offers.store');
    Route::post('/offers/{offer}/respond', [OfferController::class, 'respond'])->name('offers.respond');
    Route::post('/viewings/{id}/status', ViewingStatusController::class)->name('viewings.status.update');

    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::get('/listings/wizard', [ListingController::class, 'create'])->name('listings.wizard');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');

    // Milestone 4: Contextual Messaging Inbox & Phone Privacy (Module 11)
    Route::get('/inbox/{uuid?}', [InquiryController::class, 'inbox'])->name('messages.inbox');
    Route::post('/inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
    Route::post('/inquiries/{uuid}/messages', [InquiryController::class, 'sendMessage'])->name('inquiries.messages.store');
    Route::post('/inquiries/{uuid}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status.update');
    Route::get('/inquiries/{uuid}/attachments/{attachmentId}', [InquiryController::class, 'downloadAttachment'])->name('inquiries.attachments.download');
    Route::post('/listings/{listing}/reveal-phone', [InquiryController::class, 'revealPhone'])->name('listings.reveal-phone');

    // Milestone 4: Buyer Engagement — Favorites, Collections, Saved Searches & Price Alerts (Module 10)
    Route::get('/favorites', [BuyerEngagementController::class, 'listFavorites'])->name('favorites.index');
    Route::post('/favorites', [BuyerEngagementController::class, 'addFavorite'])->name('favorites.store');
    Route::delete('/favorites/{listing}', [BuyerEngagementController::class, 'removeFavorite'])->name('favorites.destroy');

    Route::get('/collections', [BuyerEngagementController::class, 'listCollections'])->name('collections.index');
    Route::post('/collections', [BuyerEngagementController::class, 'storeCollection'])->name('collections.store');
    Route::get('/collections/{uuid}', [BuyerEngagementController::class, 'showCollection'])->name('collections.show');
    Route::put('/collections/{uuid}', [BuyerEngagementController::class, 'updateCollection'])->name('collections.update');
    Route::delete('/collections/{uuid}', [BuyerEngagementController::class, 'destroyCollection'])->name('collections.destroy');
    Route::post('/collections/{uuid}/items', [BuyerEngagementController::class, 'addCollectionItem'])->name('collections.items.store');
    Route::delete('/collections/{uuid}/items/{itemId}', [BuyerEngagementController::class, 'removeCollectionItem'])->name('collections.items.destroy');

    Route::get('/saved-searches', [BuyerEngagementController::class, 'listSavedSearches'])->name('saved-searches.index');
    Route::post('/saved-searches', [BuyerEngagementController::class, 'storeSavedSearch'])->name('saved-searches.store');
    Route::delete('/saved-searches/{uuid}', [BuyerEngagementController::class, 'destroySavedSearch'])->name('saved-searches.destroy');

    Route::post('/price-alerts', [BuyerEngagementController::class, 'storePriceAlert'])->name('price-alerts.store');
    Route::delete('/price-alerts/{id}', [BuyerEngagementController::class, 'destroyPriceAlert'])->name('price-alerts.destroy');

    // Milestone 4: Seller Dashboard (Module 12)
    Route::get('/seller/dashboard', SellerDashboardController::class)->name('seller.dashboard');

    // Milestone 4: Notification Preferences (Module 12)
    Route::get('/notifications/preferences', [NotificationPreferenceController::class, 'show'])->name('notifications.preferences');
    Route::post('/notifications/preferences', [NotificationPreferenceController::class, 'update'])->name('notifications.preferences.update');

    // Milestone 4: Customer Support Tickets (Module 12)
    Route::get('/support/tickets', [SupportTicketController::class, 'index'])->name('support.tickets.index');
    Route::get('/support/tickets/create', [SupportTicketController::class, 'create'])->name('support.tickets.create');
    Route::post('/support/tickets', [SupportTicketController::class, 'store'])->name('support.tickets.store');
    Route::get('/support/tickets/{uuid}', [SupportTicketController::class, 'show'])->name('support.tickets.show');
    Route::post('/support/tickets/{uuid}/status', [SupportTicketController::class, 'updateStatus'])->name('support.tickets.status.update');

    Route::get('/documents/download/{uuid}/v/{version}', function (
        string $uuid,
        int $version,
        Request $request,
        GenerateDocumentSignedUrlAction $urlAction
    ) {
        $document = Document::query()->where('uuid', $uuid)->firstOrFail();
        $targetVersion = $document->versions()->where('version_number', $version)->firstOrFail();

        // 1. Authorize user access against document privacy rules and ownership
        $urlAction->authorizeAccess($request->user(), $document);

        // 2. Record immutable download event in access logs (SRS Sections 28-29 & 144)
        DB::table('document_access_logs')->insert([
            'document_id' => $document->id,
            'document_version_id' => $targetVersion->id,
            'user_id' => $request->user()->id,
            'action' => 'downloaded',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 500) : null,
            'created_at' => now(),
        ]);

        // 3. Verify file presence on disk before initiating download
        $disk = Storage::disk($targetVersion->storage_disk);
        if (! $disk->exists($targetVersion->storage_path)) {
            abort(404, 'Document file not found.');
        }

        if ($request->boolean('inline')) {
            return $disk->response($targetVersion->storage_path, $targetVersion->original_filename);
        }

        return $disk->download($targetVersion->storage_path, $targetVersion->original_filename);
    })->middleware(['signed'])->name('documents.download');

    Route::get('/admin/dashboard', AdminDashboardController::class)->name('admin.dashboard');

    // Identity & Compliance Verification Officer Queue
    Route::middleware(['permission:verification.review,verification.approve,verification.reject'])->prefix('admin/verifications')->name('admin.verifications.')->group(function (): void {
        Route::get('/', [AdminVerificationController::class, 'index'])->name('index');
        Route::get('/{uuid}', [AdminVerificationController::class, 'show'])->name('show');
        Route::post('/{uuid}/review', [AdminVerificationController::class, 'review'])->name('review');
    });

    Route::get('/admin/languages', [LanguageAdminController::class, 'index'])->middleware('permission:language.view')->name('admin.languages');
    Route::post('/admin/languages/locales', [LanguageAdminController::class, 'storeLanguage'])->middleware('permission:language.manage')->name('admin.languages.locales.store');
    Route::patch('/admin/languages/locales/{code}', [LanguageAdminController::class, 'updateLanguage'])->middleware('permission:language.manage')->name('admin.languages.locales.update');
    Route::post('/admin/languages/locales/{code}/toggle', [LanguageAdminController::class, 'toggleLanguage'])->middleware('permission:language.manage')->name('admin.languages.locales.toggle');
    Route::delete('/admin/languages/locales/{code}', [LanguageAdminController::class, 'deleteLanguage'])->middleware('permission:language.manage')->name('admin.languages.locales.destroy');
    Route::get('/admin/languages/export', [LanguageAdminController::class, 'exportExcel'])->middleware('permission:language.export')->name('admin.languages.export');
    Route::post('/admin/languages/import-preview', [LanguageAdminController::class, 'importPreview'])->middleware('permission:language.import')->name('admin.languages.import_preview');
    Route::post('/admin/languages/import-confirm', [LanguageAdminController::class, 'importConfirm'])->middleware('permission:language.import')->name('admin.languages.import_confirm');
    Route::post('/admin/languages/update', [LanguageAdminController::class, 'update'])->middleware('permission:language.manage')->name('admin.languages.update');
    Route::post('/admin/languages/add', [LanguageAdminController::class, 'addPhrase'])->middleware('permission:language.manage')->name('admin.languages.add');

    Route::get('/admin/security', [SecurityAdminController::class, 'index'])->middleware('permission:security.view')->name('admin.security');
    Route::post('/admin/security/users/{id}/status', [SecurityAdminController::class, 'toggleUserStatus'])->middleware('permission:security.manage')->name('admin.security.user_status');

    Route::get('/admin/locations', [LocationAdminController::class, 'index'])->name('admin.locations');
    Route::post('/admin/locations', [LocationAdminController::class, 'store'])->name('admin.locations.store');
    Route::post('/admin/locations/{id}/deactivate', [LocationAdminController::class, 'deactivate'])->name('admin.locations.deactivate');

    Route::get('/admin/settings', [SettingController::class, 'index'])->middleware('permission:language.view,security.view')->name('admin.settings');
    Route::post('/admin/settings/translations', [SettingController::class, 'updateTranslations'])->middleware('permission:language.manage')->name('admin.settings.translations');
    Route::post('/admin/settings/translations/add', [SettingController::class, 'addPhrase'])->middleware('permission:language.manage')->name('admin.settings.translations.add');
    Route::get('/admin/settings/financial-security', [FinancialSecurityAdminController::class, 'index'])->name('admin.settings.financial_security');
    Route::post('/admin/settings/financial-security', [FinancialSecurityAdminController::class, 'updatePolicy'])->name('admin.settings.financial_security.update');

    // Centralized AI Provider Management
    Route::prefix('admin/settings/ai-providers')->name('admin.settings.ai_providers')->group(function (): void {
        Route::get('/', [AiProviderAdminController::class, 'index'])
            ->middleware('permission:ai_providers.view');
        Route::post('/toggle', [AiProviderAdminController::class, 'toggle'])
            ->middleware('permission:ai_providers.toggle')
            ->name('.toggle');
        Route::post('/switch', [AiProviderAdminController::class, 'switchActive'])
            ->middleware('permission:ai_providers.manage')
            ->name('.switch');
        Route::post('/test-generation', [AiProviderAdminController::class, 'testGeneration'])
            ->middleware(['permission:ai_providers.test_connection', 'throttle:10,1'])
            ->name('.test_generation');
        Route::post('/{provider}', [AiProviderAdminController::class, 'updateProvider'])
            ->middleware('permission:ai_providers.manage')
            ->name('.update');
        Route::post('/{provider}/test', [AiProviderAdminController::class, 'testConnection'])
            ->middleware(['permission:ai_providers.test_connection', 'throttle:10,1'])
            ->name('.test');
        Route::post('/{provider}/refresh-models', [AiProviderAdminController::class, 'refreshModels'])
            ->middleware('permission:ai_providers.manage')
            ->name('.refresh_models');
        Route::delete('/{provider}/credentials', [AiProviderAdminController::class, 'deleteCredentials'])
            ->middleware('permission:ai_providers.delete_credentials')
            ->name('.delete');
    });

    // Super Admin Role & Permission Management Workbench (RBAC Stage 2.4)
    Route::middleware(['role:super_admin'])->prefix('admin/rbac')->name('admin.rbac.')->group(function (): void {
        Route::get('/', [RbacAdminController::class, 'index'])->name('index');
        Route::get('/roles', [RbacAdminController::class, 'roles'])->name('roles');
        Route::get('/roles/{role}', [RbacAdminController::class, 'roleShow'])->name('roles.show');
        Route::get('/permissions', [RbacAdminController::class, 'permissions'])->name('permissions');
        Route::get('/permissions/{permission}', [RbacAdminController::class, 'permissionShow'])->name('permissions.show');
        Route::get('/staff', [RbacAdminController::class, 'staff'])->name('staff');
        Route::get('/staff/{user}', [RbacAdminController::class, 'staffShow'])->name('staff.show');
        Route::post('/staff/{user}/roles', [RbacAdminController::class, 'assignRole'])->name('staff.roles.assign');
        Route::post('/staff/{user}/roles/{role}/remove', [RbacAdminController::class, 'removeRole'])->name('staff.roles.remove');
        Route::post('/staff/{user}/permissions', [RbacAdminController::class, 'grantPermission'])->name('staff.permissions.grant');
        Route::post('/staff/{user}/permissions/{permission}/revoke', [RbacAdminController::class, 'revokePermission'])->name('staff.permissions.revoke');
        Route::get('/audit', [RbacAdminController::class, 'audit'])->name('audit');
    });

    // Staff Management & Secure Employee Invitation System
    Route::middleware(['role:super_admin,platform_admin'])->prefix('admin/staff')->name('admin.staff.')->group(function (): void {
        Route::get('/', [StaffManagementController::class, 'index'])->name('index');
        Route::get('/create', [StaffManagementController::class, 'create'])->name('create');
        Route::post('/', [StaffManagementController::class, 'store'])->name('store');
        Route::get('/{staff}', [StaffManagementController::class, 'show'])->name('show');
        Route::post('/{staff}/resend', [StaffManagementController::class, 'resendInvitation'])->name('resend');
        Route::post('/{staff}/revoke', [StaffManagementController::class, 'revokeInvitation'])->name('revoke');
        Route::post('/{staff}/suspend', [StaffManagementController::class, 'suspend'])->name('suspend');
        Route::post('/{staff}/reinstate', [StaffManagementController::class, 'reinstate'])->name('reinstate');
        Route::post('/{staff}/terminate', [StaffManagementController::class, 'terminate'])->name('terminate');
        Route::post('/{staff}/reassign-work', [StaffManagementController::class, 'reassignWork'])->name('reassign_work');
        Route::post('/{staff}/password-reset', [StaffManagementController::class, 'initiatePasswordReset'])->name('password_reset');
        Route::post('/{staff}/replacement-password', [StaffManagementController::class, 'generateReplacementPassword'])->name('replacement_password');
        Route::post('/{staff}/revoke-sessions', [StaffManagementController::class, 'revokeSessions'])->name('revoke_sessions');
    });

    // Listing Moderation Workbench Routes (SRS Section 134)
    Route::middleware(['role:super_admin,platform_admin,property_admin,moderator'])->group(function (): void {
        Route::get('/admin/moderation', [ListingModerationController::class, 'index'])->name('admin.moderation.index');
        Route::get('/admin/moderation/{listing}', [ListingModerationController::class, 'show'])->name('admin.moderation.show');
        Route::post('/admin/listings/{listing}/approve', [ListingModerationController::class, 'approve'])->name('admin.listings.approve');
        Route::post('/admin/listings/{listing}/reject', [ListingModerationController::class, 'reject'])->name('admin.listings.reject');
        Route::post('/admin/listings/{listing}/suspend', [ListingModerationController::class, 'suspend'])->name('admin.listings.suspend');
        Route::post('/admin/listings/{listing}/request-correction', [ListingModerationController::class, 'requestCorrection'])->name('admin.listings.request_correction');
        Route::post('/admin/fraud-signals/{fraudSignal}/resolve', [ListingModerationController::class, 'resolveSignal'])->name('admin.fraud_signals.resolve');
        Route::post('/admin/reports/{report}/review', [ListingModerationController::class, 'reviewReport'])->name('admin.reports.review');
    });

    // Classifications & Taxonomy Admin Routes (SRS Section 8)
    Route::get('/admin/taxonomy', [PropertyTaxonomyAdminController::class, 'index'])->name('admin.taxonomy.index');
    Route::get('/admin/classifications', [PropertyTaxonomyAdminController::class, 'index'])->name('admin.classifications.index');
    Route::post('/admin/taxonomy/categories', [PropertyTaxonomyAdminController::class, 'storeCategory'])->name('admin.taxonomy.categories.store');
    Route::put('/admin/taxonomy/categories/{category}', [PropertyTaxonomyAdminController::class, 'updateCategory'])->name('admin.taxonomy.categories.update');
    Route::post('/admin/taxonomy/categories/{category}/toggle', [PropertyTaxonomyAdminController::class, 'toggleCategory'])->name('admin.taxonomy.categories.toggle');
    Route::delete('/admin/taxonomy/categories/{category}', [PropertyTaxonomyAdminController::class, 'destroyCategory'])->name('admin.taxonomy.categories.destroy');

    Route::post('/admin/taxonomy/property-types', [PropertyTaxonomyAdminController::class, 'storePropertyType'])->name('admin.taxonomy.property_types.store');
    Route::put('/admin/taxonomy/property-types/{propertyType}', [PropertyTaxonomyAdminController::class, 'updatePropertyType'])->name('admin.taxonomy.property_types.update');
    Route::post('/admin/taxonomy/property-types/{propertyType}/toggle', [PropertyTaxonomyAdminController::class, 'togglePropertyType'])->name('admin.taxonomy.property_types.toggle');
    Route::delete('/admin/taxonomy/property-types/{propertyType}', [PropertyTaxonomyAdminController::class, 'destroyPropertyType'])->name('admin.taxonomy.property_types.destroy');

    Route::post('/admin/taxonomy/listing-types', [PropertyTaxonomyAdminController::class, 'storeListingType'])->name('admin.taxonomy.listing_types.store');
    Route::put('/admin/taxonomy/listing-types/{listingType}', [PropertyTaxonomyAdminController::class, 'updateListingType'])->name('admin.taxonomy.listing_types.update');
    Route::post('/admin/taxonomy/listing-types/{listingType}/toggle', [PropertyTaxonomyAdminController::class, 'toggleListingType'])->name('admin.taxonomy.listing_types.toggle');
    Route::delete('/admin/taxonomy/listing-types/{listingType}', [PropertyTaxonomyAdminController::class, 'destroyListingType'])->name('admin.taxonomy.listing_types.destroy');

    Route::post('/admin/taxonomy/amenities', [PropertyTaxonomyAdminController::class, 'storeAmenity'])->name('admin.taxonomy.amenities.store');
    Route::put('/admin/taxonomy/amenities/{amenity}', [PropertyTaxonomyAdminController::class, 'updateAmenity'])->name('admin.taxonomy.amenities.update');
    Route::post('/admin/taxonomy/amenities/{amenity}/toggle', [PropertyTaxonomyAdminController::class, 'toggleAmenity'])->name('admin.taxonomy.amenities.toggle');
    Route::delete('/admin/taxonomy/amenities/{amenity}', [PropertyTaxonomyAdminController::class, 'destroyAmenity'])->name('admin.taxonomy.amenities.destroy');

    Route::post('/admin/taxonomy/features', [PropertyTaxonomyAdminController::class, 'storeFeature'])->name('admin.taxonomy.features.store');
    Route::put('/admin/taxonomy/features/{feature}', [PropertyTaxonomyAdminController::class, 'updateFeature'])->name('admin.taxonomy.features.update');
    Route::post('/admin/taxonomy/features/{feature}/toggle', [PropertyTaxonomyAdminController::class, 'toggleFeature'])->name('admin.taxonomy.features.toggle');
    Route::delete('/admin/taxonomy/features/{feature}', [PropertyTaxonomyAdminController::class, 'destroyFeature'])->name('admin.taxonomy.features.destroy');

    // Phase 4: Tenant Management & Profiles (Module 25)
    Route::get('/tenant/profile', [TenantController::class, 'show'])->name('tenant.profile');
    Route::post('/tenant/profile', [TenantController::class, 'update'])->name('tenant.profile.update');

    // Phase 4: Rental Applications (Module 25)
    Route::get('/rental-applications', [RentalApplicationController::class, 'index'])->name('rental-applications.index');
    Route::get('/rental-applications/create', [RentalApplicationController::class, 'create'])->name('rental-applications.create');
    Route::post('/rental-applications', [RentalApplicationController::class, 'store'])->middleware('identity.verified:rental_application')->name('rental-applications.store');
    Route::get('/rental-applications/{uuid}', [RentalApplicationController::class, 'show'])->name('rental-applications.show');
    Route::post('/rental-applications/{uuid}/review', [RentalApplicationController::class, 'review'])->name('rental-applications.review');
    Route::post('/rental-applications/{uuid}/convert-to-lease', [RentalApplicationController::class, 'convertToLease'])->name('rental-applications.convert');

    // Phase 4: Lease Contracts & Inspections (Module 26)
    Route::get('/leases', [LeaseController::class, 'index'])->name('leases.index');
    Route::get('/leases/{uuid}', [LeaseController::class, 'show'])->name('leases.show');
    Route::get('/leases/{uuid}/sign', fn (string $uuid): RedirectResponse => redirect()->route('leases.show', $uuid));
    Route::post('/leases/{uuid}/sign', [LeaseController::class, 'sign'])->middleware('identity.verified:sign_lease')->name('leases.sign');
    Route::post('/leases/{uuid}/terminate', [LeaseController::class, 'terminate'])->name('leases.terminate');
    Route::post('/leases/{uuid}/inspections', [LeaseController::class, 'storeInspection'])->name('leases.inspections.store');
    Route::post('/inspections/{uuid}/acknowledge', [LeaseController::class, 'acknowledgeInspection'])->name('inspections.acknowledge');

    // Phase 4: Rent Schedules, Payments, Receipts & Append-Only Adjustments (Module 27)
    Route::get('/leases/{uuid}/rent-schedule', [RentalFinancialController::class, 'schedule'])->name('rent.schedule');
    Route::post('/rent-schedules/{uuid}/payments', [RentalFinancialController::class, 'recordPayment'])->name('rent.payments.store');
    Route::post('/rental-payments/{uuid}/confirm', [RentalFinancialController::class, 'confirmPayment'])->name('rent.payments.confirm');
    Route::get('/rental-receipts/{uuid}', [RentalFinancialController::class, 'receipt'])->name('rent.receipt');
    Route::post('/rental-payments/{uuid}/adjust', [RentalFinancialController::class, 'adjustPayment'])->name('rent.payments.adjust');

    // Phase 4 Milestone 2: Maintenance Requests & Work Orders (Module 28)
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{uuid}', [MaintenanceController::class, 'show'])->name('maintenance.show');
    Route::post('/maintenance/{uuid}/transition', [MaintenanceController::class, 'transition'])->name('maintenance.transition');

    // Phase 4 Milestone 2: Enterprise Portfolio & Mandates (Module 29)
    Route::get('/portfolio/dashboard', [PortfolioController::class, 'dashboard'])->name('portfolio.dashboard');
    Route::get('/portfolio/matrix', [PortfolioController::class, 'matrix'])->name('portfolio.matrix');
    Route::get('/portfolio/mandates', [PortfolioController::class, 'mandates'])->name('portfolio.mandates');
    Route::post('/portfolio/mandates', [PortfolioController::class, 'storeMandate'])->name('portfolio.mandates.store');

    // Phase 6 Milestone 1: Multi-Property Investor Portfolio (Module 36)
    Route::get('/portfolio/investor', [InvestorPortfolioController::class, 'index'])->name('portfolio.investor.index');
    Route::get('/portfolio/investor/portfolios/create', [InvestorPortfolioController::class, 'create'])->name('portfolio.investor.portfolios.create');
    Route::post('/portfolio/investor/portfolios', [InvestorPortfolioController::class, 'store'])->name('portfolio.investor.portfolios.store');
    Route::get('/portfolio/investor/portfolios/{portfolio}', [InvestorPortfolioController::class, 'show'])->name('portfolio.investor.portfolios.show');
    Route::get('/portfolio/investor/portfolios/{portfolio}/edit', [InvestorPortfolioController::class, 'edit'])->name('portfolio.investor.portfolios.edit');
    Route::put('/portfolio/investor/portfolios/{portfolio}', [InvestorPortfolioController::class, 'update'])->name('portfolio.investor.portfolios.update');
    Route::delete('/portfolio/investor/portfolios/{portfolio}', [InvestorPortfolioController::class, 'destroy'])->name('portfolio.investor.portfolios.destroy');
    Route::post('/portfolio/investor/portfolios/{portfolio}/assets', [InvestorPortfolioController::class, 'storeAsset'])->name('portfolio.investor.assets.store');
    Route::put('/portfolio/investor/portfolios/{portfolio}/assets/{asset}', [InvestorPortfolioController::class, 'updateAsset'])->name('portfolio.investor.assets.update');
    Route::delete('/portfolio/investor/portfolios/{portfolio}/assets/{asset}', [InvestorPortfolioController::class, 'destroyAsset'])->name('portfolio.investor.assets.destroy');

    // Phase 6 Milestone 1: AI Listing Copy & Valuation Persistence
    Route::post('/listings/{listing}/ai-copy', [AiListingCopyController::class, 'generateForListing'])->name('listings.ai-copy');
    Route::post('/properties/{property}/valuation', [PropertyValuationController::class, 'storePropertyValuation'])->name('properties.valuation.store');

    // Phase 4 Milestone 2: Database-Driven Tax & Sequential ETB Invoicing (Module 30)
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/invoices/sync-payments', [InvoiceController::class, 'syncPayments'])->name('invoices.sync_payments');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{uuid}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{uuid}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::get('/invoices/{uuid}/print', [InvoiceController::class, 'print'])->name('invoices.print');

    // Major Stage 3: Company Membership & Access Scopes Management
    Route::get('/company/{company}/members', [CompanyMembershipController::class, 'index'])->name('company.members.index');
    Route::post('/company/{company}/members', [CompanyMembershipController::class, 'store'])->name('company.members.store');
    Route::get('/company/{company}/members/{member}', [CompanyMembershipController::class, 'show'])->name('company.members.show');
    Route::put('/company/{company}/members/{member}/role', [CompanyMembershipController::class, 'updateRole'])->name('company.members.role.update');
    Route::put('/company/{company}/members/{member}/branches', [CompanyMembershipController::class, 'updateBranches'])->name('company.members.branches.update');
    Route::post('/company/{company}/members/{member}/suspend', [CompanyMembershipController::class, 'suspend'])->name('company.members.suspend');
    Route::post('/company/{company}/members/{member}/reinstate', [CompanyMembershipController::class, 'reinstate'])->name('company.members.reinstate');
    Route::delete('/company/{company}/members/{member}', [CompanyMembershipController::class, 'destroy'])->name('company.members.destroy');

    // Major Stage 3.2: Company Branch Management
    Route::get('/company/{company}/branches', [CompanyBranchController::class, 'index'])->name('company.branches.index');
    Route::post('/company/{company}/branches', [CompanyBranchController::class, 'store'])->name('company.branches.store');
    Route::get('/company/{company}/branches/{branch}', [CompanyBranchController::class, 'show'])->name('company.branches.show');
    Route::put('/company/{company}/branches/{branch}', [CompanyBranchController::class, 'update'])->name('company.branches.update');
    Route::delete('/company/{company}/branches/{branch}', [CompanyBranchController::class, 'destroy'])->name('company.branches.destroy');

    // Phase 5 Milestone 1: Unified Payments, Checkout, & Bank Slips (Module 31)
    Route::get('/payments/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
    Route::post('/payments/checkout/cancel', [PaymentController::class, 'cancelCheckout'])->name('payments.checkout.cancel');
    Route::post('/payments/initiate', [PaymentController::class, 'initiate'])->name('payments.initiate');
    Route::post('/payments/{uuid}/cancel', [PaymentController::class, 'cancelPayment'])->name('payments.cancel');
    Route::post('/payments/{uuid}/slip', [PaymentController::class, 'submitBankSlip'])->name('payments.slip.submit');
    Route::post('/payments/{uuid}/sandbox-complete', [PaymentController::class, 'completeSandbox'])->name('payments.sandbox_complete');
    Route::get('/payments/{uuid}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('/admin/payments/reconciliation', [PaymentController::class, 'reconciliationIndex'])->name('payments.reconciliation');
    Route::post('/admin/payments/{uuid}/refund-unapplied', [PaymentController::class, 'refundUnapplied'])->name('payments.refund_unapplied');
    Route::post('/admin/payments/{uuid}/confirm-disbursement', [PaymentController::class, 'confirmRefundDisbursement'])->name('payments.confirm_disbursement');

    // Bank Deposit Slip Verification Workbench (Finance Staff & Admins)
    Route::get('/admin/payments/slips', [BankTransferReviewController::class, 'index'])->name('admin.payments.slips.index');
    Route::get('/admin/payments/slips/{uuid}/file', [BankTransferReviewController::class, 'file'])->name('admin.payments.slips.file');
    Route::post('/admin/payments/slips/{uuid}/review', [BankTransferReviewController::class, 'review'])->name('admin.payments.slips.review');

    // Official Escrow / Receiving Bank Accounts CRUD (Finance Staff & Admins)
    Route::get('/admin/payments/accounts', [ReceivingPaymentAccountController::class, 'index'])->name('admin.payments.accounts.index');
    Route::post('/admin/payments/accounts', [ReceivingPaymentAccountController::class, 'store'])->name('admin.payments.accounts.store');
    Route::put('/admin/payments/accounts/{uuid}', [ReceivingPaymentAccountController::class, 'update'])->name('admin.payments.accounts.update');
    Route::post('/admin/payments/accounts/{uuid}/toggle', [ReceivingPaymentAccountController::class, 'toggle'])->name('admin.payments.accounts.toggle');
    Route::delete('/admin/payments/accounts/{uuid}', [ReceivingPaymentAccountController::class, 'destroy'])->name('admin.payments.accounts.destroy');

    // Digital Payment Gateway API Settings & Webhook Logs (Admins & Finance)
    Route::get('/admin/payments/gateways', [PaymentGatewayAdminController::class, 'index'])->name('admin.payments.gateways.index');
    Route::put('/admin/payments/gateways/{provider}', [PaymentGatewayAdminController::class, 'update'])->name('admin.payments.gateways.update');
    Route::post('/admin/payments/gateways/{provider}/toggle', [PaymentGatewayAdminController::class, 'toggle'])->name('admin.payments.gateways.toggle');
    Route::post('/admin/payments/gateways/{provider}/test', [PaymentGatewayAdminController::class, 'testConnection'])->name('admin.payments.gateways.test');

    // Phase 5 Milestone 1: Host & Landlord Payout Console (Module 32) & Two-Person Approval
    Route::get('/payments/payouts', [HostPayoutController::class, 'index']);
    Route::get('/payouts', [HostPayoutController::class, 'index'])->name('payments.payouts');
    Route::post('/payouts/destinations', [HostPayoutController::class, 'storeDestination'])->name('payments.payouts.destinations.store');
    Route::post('/payouts/destinations/{uuid}/verify', [HostPayoutController::class, 'verifyDestination'])->name('payments.payouts.destinations.verify');
    Route::post('/payouts/destinations/{uuid}/reject', [HostPayoutController::class, 'rejectDestination'])->name('payments.payouts.destinations.reject');
    Route::post('/payouts/destinations/{uuid}/reveal', [HostPayoutController::class, 'revealDestination'])->name('payments.payouts.destinations.reveal');
    Route::post('/payouts/{uuid}/prepare', [HostPayoutController::class, 'prepare'])->name('payments.payouts.prepare');
    Route::post('/payouts/{uuid}/submit', [HostPayoutController::class, 'submitForApproval'])->name('payments.payouts.submit');
    Route::post('/payouts/{uuid}/approve', [HostPayoutController::class, 'approve'])->name('payments.payouts.approve');
    Route::post('/payouts/{uuid}/reject', [HostPayoutController::class, 'reject'])->name('payments.payouts.reject');
    Route::post('/payouts/{uuid}/hold', [HostPayoutController::class, 'hold'])->name('payments.payouts.hold');
    Route::post('/payouts/{uuid}/release', [HostPayoutController::class, 'release'])->name('payments.payouts.release');
    Route::post('/payouts/{uuid}/process', [HostPayoutController::class, 'process'])->name('payments.payouts.process');

    // CRM Dashboard (Authorized Agents, Managers, & Admins only)
    Route::get('/crm/dashboard', [CrmDashboardController::class, 'index'])->name('crm.dashboard');
    Route::post('/crm/calculate-commission', [CrmDashboardController::class, 'calculateCommission'])->name('crm.commission.calculate');

    // Host Dashboard (Authorized Hosts & Admins only)
    Route::get('/host/dashboard', [HostDashboardController::class, 'index'])->name('host.dashboard');
    Route::post('/host/dashboard/settle-deposit', [HostDashboardController::class, 'settleDeposit'])->name('host.dashboard.settle_deposit');
    Route::post('/host/dashboard/deposits/{uuid}/release', [HostDashboardController::class, 'releaseDeposit'])->name('host.dashboard.release_deposit');
    Route::post('/host/dashboard/evaluate-review', [HostDashboardController::class, 'evaluateReview'])->name('host.dashboard.evaluate_review');
    Route::post('/host/dashboard/advance-cleaning', [HostDashboardController::class, 'advanceCleaning'])->name('host.dashboard.advance_cleaning');

    // Phase 2 Milestone 2: Stay Operations, Check-in/out, Housekeeping, Damage Claims & Reviews (Modules 16-18)
    Route::post('/host/dashboard/preferences', [HostDashboardController::class, 'updatePreferences'])->name('host.dashboard.preferences');
    Route::get('/stays/bookings/{uuid}', [StayTripController::class, 'show'])->name('stays.trip');
    Route::post('/stays/bookings/{uuid}/check-in', [StayTripController::class, 'checkIn'])->name('stays.check-in');
    Route::post('/stays/bookings/{uuid}/check-out', [StayTripController::class, 'checkOut'])->name('stays.check-out');
    Route::post('/stays/bookings/{uuid}/claims', [StayTripController::class, 'submitClaim'])->name('stays.claims.store');
    Route::post('/stays/bookings/{uuid}/reviews', [StayTripController::class, 'submitReview'])->name('stays.reviews.store');
    Route::post('/cleaning-tasks/{uuid}/transition', [StayTripController::class, 'transitionCleaning'])->name('cleaning.transition');

    // Phase 3 Milestone 1: Agent Profile Verification & Management (Module 19)
    Route::post('/admin/agents/{code}/verify', [AgentProfileController::class, 'verify'])->name('admin.agents.verify');

    // Phase 5 Milestone 2: Subscription Checkout & Tour Management (Modules 33 & 34)
    Route::post('/subscriptions/checkout', [SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');

    Route::get('/properties/{property}/virtual-tour', [VirtualTourController::class, 'manage'])->name('virtual-tours.manage');
    Route::post('/properties/{property}/virtual-tour', [VirtualTourController::class, 'storeTour'])->name('virtual-tours.store');
    Route::post('/virtual-tours/{tour}/scenes', [VirtualTourController::class, 'storeScene'])->name('virtual-tours.scenes.store');
    Route::post('/virtual-tour-scenes/{scene}/hotspots', [VirtualTourController::class, 'storeHotspot'])->name('virtual-tours.hotspots.store');
    Route::delete('/virtual-tour-scenes/{scene}', [VirtualTourController::class, 'destroyScene'])->name('virtual-tours.scenes.destroy');

    // Phase 5 Milestone 2: Admin Subscription, Monetization & GIS Controls
    Route::get('/admin/subscriptions/features', [SubscriptionFeatureAdminController::class, 'index'])->name('admin.subscriptions.features.index');
    Route::post('/admin/subscriptions/features', [SubscriptionFeatureAdminController::class, 'store'])->name('admin.subscriptions.features.store');
    Route::put('/admin/subscriptions/features/{feature}', [SubscriptionFeatureAdminController::class, 'update'])->name('admin.subscriptions.features.update');
    Route::post('/admin/subscriptions/features/{feature}/toggle', [SubscriptionFeatureAdminController::class, 'toggleStatus'])->name('admin.subscriptions.features.toggle');
    Route::delete('/admin/subscriptions/features/{feature}', [SubscriptionFeatureAdminController::class, 'destroy'])->name('admin.subscriptions.features.destroy');

    Route::get('/admin/subscriptions/plans', [SubscriptionPlanAdminController::class, 'index'])->name('admin.subscriptions.plans.index');
    Route::post('/admin/subscriptions/plans', [SubscriptionPlanAdminController::class, 'store'])->name('admin.subscriptions.plans.store');
    Route::put('/admin/subscriptions/plans/{plan}', [SubscriptionPlanAdminController::class, 'update'])->name('admin.subscriptions.plans.update');
    Route::post('/admin/subscriptions/plans/{plan}/toggle', [SubscriptionPlanAdminController::class, 'toggleStatus'])->name('admin.subscriptions.plans.toggle');
    Route::delete('/admin/subscriptions/plans/{plan}', [SubscriptionPlanAdminController::class, 'destroy'])->name('admin.subscriptions.plans.destroy');

    Route::get('/admin/promotions', [PromotionPackageAdminController::class, 'index'])->name('admin.promotions.index');
    Route::post('/admin/promotions', [PromotionPackageAdminController::class, 'store'])->name('admin.promotions.store');
    Route::put('/admin/promotions/{package}', [PromotionPackageAdminController::class, 'update'])->name('admin.promotions.update');
    Route::post('/admin/promotions/{package}/toggle', [PromotionPackageAdminController::class, 'toggleStatus'])->name('admin.promotions.toggle');

    Route::get('/admin/advertising', [AdvertisingAdminController::class, 'index'])->name('admin.advertising.index');
    Route::put('/admin/advertising/placements/{placement}', [AdvertisingAdminController::class, 'updatePlacement'])->name('admin.advertising.placements.update');
    Route::post('/admin/advertising/campaigns/{campaign}/approve', [AdvertisingAdminController::class, 'approveCampaign'])->name('admin.advertising.campaigns.approve');
    Route::post('/admin/advertising/campaigns/{campaign}/reject', [AdvertisingAdminController::class, 'rejectCampaign'])->name('admin.advertising.campaigns.reject');

    Route::get('/admin/gis/heatmaps', [GisHeatmapAdminController::class, 'index'])->name('admin.gis.heatmaps.index');
    Route::post('/admin/gis/heatmaps/recalculate', [GisHeatmapAdminController::class, 'recalculate'])->name('admin.gis.heatmaps.recalculate');

    // Milestone 5: Centralized Content Management Application (CMA) & Theme Manager
    Route::prefix('admin/cma')->middleware('permission:cma.view')->group(function (): void {
        Route::get('/', [CmaDashboardController::class, 'index'])->name('admin.cma.index');

        // Page & Section Manager
        Route::get('/pages', [CmaPageController::class, 'index'])->name('admin.cma.pages.index');
        Route::get('/pages/{slug}', [CmaPageController::class, 'show'])->name('admin.cma.pages.show');
        Route::put('/pages/{slug}', [CmaPageController::class, 'updatePageMeta'])->name('admin.cma.pages.update');
        Route::post('/sections/{section}/toggle', [CmaPageController::class, 'toggleSection'])->name('admin.cma.sections.toggle');
        Route::post('/sections/reorder', [CmaPageController::class, 'reorderSections'])->name('admin.cma.sections.reorder');
        Route::put('/sections/{section}', [CmaPageController::class, 'updateSectionContent'])->name('admin.cma.sections.update');

        // Theme Manager
        Route::get('/theme', [CmaThemeController::class, 'index'])->name('admin.cma.theme.index');
        Route::post('/theme', [CmaThemeController::class, 'update'])->name('admin.cma.theme.update');
        Route::post('/theme/preset', [CmaThemeController::class, 'applyPreset'])->name('admin.cma.theme.preset');
        Route::get('/theme/preview', [CmaThemeController::class, 'preview'])->name('admin.cma.theme.preview');

        // Media Library
        Route::get('/media', [CmaMediaController::class, 'index'])->name('admin.cma.media.index');
        Route::post('/media', [CmaMediaController::class, 'store'])->name('admin.cma.media.store');
        Route::delete('/media/{uuid}', [CmaMediaController::class, 'destroy'])->name('admin.cma.media.destroy');

        // Navigation Manager
        Route::get('/navigation', [CmaNavigationController::class, 'index'])->name('admin.cma.navigation.index');
        Route::post('/navigation/footer-layout', [CmaNavigationController::class, 'updateFooterLayout'])->name('admin.cma.navigation.footer_layout');
        Route::post('/navigation/footer-rows/swap', [CmaNavigationController::class, 'swapFooterRows'])->name('admin.cma.navigation.footer_rows_swap');
        Route::post('/navigation/footer-column/{location}/move', [CmaNavigationController::class, 'moveFooterColumn'])->name('admin.cma.navigation.footer_column_move');
        Route::put('/navigation/footer-column/{location}', [CmaNavigationController::class, 'updateFooterColumn'])->name('admin.cma.navigation.footer_column');
        Route::post('/navigation/seed-defaults', [CmaNavigationController::class, 'seedDefaults'])->name('admin.cma.navigation.seed_defaults');
        Route::post('/navigation', [CmaNavigationController::class, 'store'])->name('admin.cma.navigation.store');
        Route::put('/navigation/{uuid}', [CmaNavigationController::class, 'update'])->name('admin.cma.navigation.update');
        Route::post('/navigation/{uuid}/toggle', [CmaNavigationController::class, 'toggle'])->name('admin.cma.navigation.toggle');
        Route::post('/navigation/{uuid}/move', [CmaNavigationController::class, 'move'])->name('admin.cma.navigation.move');
        Route::delete('/navigation/{uuid}', [CmaNavigationController::class, 'destroy'])->name('admin.cma.navigation.destroy');

        // Publishing & Approvals
        Route::get('/publishing', [CmaPublishController::class, 'index'])->name('admin.cma.publishing.index');
        Route::post('/publishing/{uuid}/approve', [CmaPublishController::class, 'approve'])->name('admin.cma.publishing.approve');
        Route::post('/publishing/{uuid}/reject', [CmaPublishController::class, 'reject'])->name('admin.cma.publishing.reject');
        Route::post('/publishing/{uuid}/publish', [CmaPublishController::class, 'publish'])->name('admin.cma.publishing.publish');
        Route::post('/publishing/rollback', [CmaPublishController::class, 'rollback'])->name('admin.cma.publishing.rollback');
    });

    // Company Branding Management
    Route::get('/company/{company}/branding', [CompanyBrandingController::class, 'edit'])->name('company.branding.edit');
    Route::put('/company/{company}/branding', [CompanyBrandingController::class, 'update'])->name('company.branding.update');

    // Phase 6 Milestone 2 (Module 37): Host Experience Management
    Route::get('/host/experiences', [HostExperienceController::class, 'index'])->name('host.experiences.index');
    Route::get('/host/experiences/create', [HostExperienceController::class, 'create'])->name('host.experiences.create');
    Route::post('/host/experiences', [HostExperienceController::class, 'store'])->name('host.experiences.store');
    Route::get('/host/experiences/{experience}/edit', [HostExperienceController::class, 'edit'])->name('host.experiences.edit');
    Route::put('/host/experiences/{experience}', [HostExperienceController::class, 'update'])->name('host.experiences.update');
    Route::post('/host/experiences/{experience}/slots', [HostExperienceController::class, 'storeSlot'])->name('host.experiences.slots.store');

    // Phase 6 Milestone 2 (Module 37): Professional Service Bookings & Inspection Reports
    Route::get('/services/bookings/{code}', [ProfessionalServiceBookingController::class, 'show'])->name('services.bookings.show');
    Route::post('/services/bookings/{booking:booking_code}/status', [ProfessionalServiceBookingController::class, 'transitionStatus'])->name('services.bookings.status');
    Route::get('/services/bookings/{booking:booking_code}/inspection/create', [InspectionReportController::class, 'create'])->name('services.inspections.create');
    Route::post('/services/bookings/{booking:booking_code}/inspection', [InspectionReportController::class, 'store'])->name('services.inspections.store');
    Route::get('/services/inspections/{code}', [InspectionReportController::class, 'show'])->name('services.inspections.show');

    // Phase 6 Milestone 2 (Module 38): Admin Government Gateway, White-Label & Operations
    Route::prefix('admin/settings')->middleware('role:super_admin|platform_admin')->group(function (): void {
        // Authentication Mode Settings
        Route::get('/authentication', [AuthenticationSettingsAdminController::class, 'index'])->name('admin.settings.authentication.index');
        Route::post('/authentication', [AuthenticationSettingsAdminController::class, 'update'])->name('admin.settings.authentication.update');

        // Government Gateway
        Route::get('/government-gateway', [GovernmentGatewayAdminController::class, 'index'])->name('admin.settings.government_gateway.index');
        Route::post('/government-gateway/{connector}/toggle', [GovernmentGatewayAdminController::class, 'toggle'])->name('admin.settings.government_gateway.toggle');
        Route::post('/government-gateway/{connector}/authorization', [GovernmentGatewayAdminController::class, 'updateAuthorization'])->name('admin.settings.government_gateway.authorization');
        Route::post('/government-gateway/verify', [GovernmentGatewayAdminController::class, 'verify'])->name('admin.settings.government_gateway.verify');

        // White-Label Administration
        Route::get('/white-label', [WhiteLabelAdminController::class, 'index'])->name('admin.settings.white_label.index');
        Route::post('/white-label', [WhiteLabelAdminController::class, 'store'])->name('admin.settings.white_label.store');
        Route::put('/white-label/{tenant}', [WhiteLabelAdminController::class, 'update'])->name('admin.settings.white_label.update');
        Route::post('/white-label/{tenant}/domain', [WhiteLabelAdminController::class, 'verifyDomain'])->name('admin.settings.white_label.domain');

        // Data Retention, DR & Operations
        Route::get('/operations', [OperationsDashboardController::class, 'index'])->name('admin.settings.operations.index');
        Route::get('/operations/retention/dry-run', [OperationsDashboardController::class, 'retentionDryRun'])->name('admin.settings.operations.retention.dry_run');
        Route::post('/operations/retention/execute', [OperationsDashboardController::class, 'retentionExecute'])->name('admin.settings.operations.retention.execute');
        Route::post('/operations/dr/verify-restore', [OperationsDashboardController::class, 'verifyRestore'])->name('admin.settings.operations.dr.verify_restore');
    });

    Route::get('/admin/health', [HealthCheckController::class, 'diagnostics'])->name('admin.health.diagnostics');

    // Centralized Inventory Holds Workbench (Admin & Compliance Operations)
    Route::get('/admin/inventory-holds', [InventoryHoldController::class, 'index'])->name('admin.inventory-holds.index');
    Route::post('/admin/inventory-holds/sweep', [InventoryHoldController::class, 'sweepExpired'])->name('admin.inventory-holds.sweep');
    Route::post('/admin/inventory-holds/{hold}/force-release', [InventoryHoldController::class, 'forceRelease'])->name('admin.inventory-holds.force-release');
});

// Phase 6 Milestone 2 (Module 37): Public Experience Marketplace
Route::get('/experiences', [ExperienceMarketplaceController::class, 'index'])->name('experiences.index');
Route::get('/experiences/{slug}', [ExperienceMarketplaceController::class, 'show'])->name('experiences.show');
Route::post('/experiences/{experience}/book', [ExperienceMarketplaceController::class, 'book'])->name('experiences.book');
Route::get('/experiences/booking/{code}', [ExperienceMarketplaceController::class, 'showBooking'])->name('experiences.booking.show');

// Phase 6 Milestone 2 (Module 37): Public Professional Services Marketplace
Route::get('/professionals', [ProfessionalMarketplaceController::class, 'index'])->name('professionals.index');
Route::get('/professionals/register', [ProfessionalMarketplaceController::class, 'register'])->name('professionals.register')->middleware('auth');
Route::post('/professionals/register', [ProfessionalMarketplaceController::class, 'storeRegister'])->name('professionals.register.store')->middleware('auth');
Route::get('/professionals/{code}', [ProfessionalMarketplaceController::class, 'show'])->name('professionals.show');
Route::post('/professionals/{profile}/book', [ProfessionalMarketplaceController::class, 'book'])->name('professionals.book');

// Phase 6 Milestone 2 (Module 38): Branded White-Label Company Portal
Route::get('/portal/{tenant_slug}', [WhiteLabelPortalController::class, 'index'])->name('portal.show');

// Phase 6 Milestone 2 (Module 38): Safe Public Health Check
Route::get('/api/health', [HealthCheckController::class, 'summary'])->name('api.health');

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
Route::post('/projects/{slug}/units', [ProjectController::class, 'storeUnit'])->name('projects.units.store');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/projects/{slug}/manage', [ProjectController::class, 'manage'])->name('projects.manage');

Route::get('/host/profile', [HostProfileController::class, 'show'])->name('host.profile');
Route::get('/listings', [MarketplaceController::class, 'listings'])->name('listings.index');
Route::get('/agents', [AgentProfileController::class, 'index'])->name('agents.index');
Route::get('/agents/{code}', [AgentProfileController::class, 'show'])->name('agents.show');
Route::get('/companies', [CompanyPublicController::class, 'index'])->name('companies.index');
Route::get('/companies/{company}', [CompanyPublicController::class, 'show'])->name('companies.show');
Route::get('/stays', [StayController::class, 'index'])->name('stays.index');
Route::get('/stays/{slug}', [StayController::class, 'show'])->name('stays.show');
Route::get('/stays/{slug}/calendar.ics', [StayController::class, 'exportIcal'])->name('stays.ical');

Route::get('/listings/{slug}', [MarketplaceController::class, 'show'])->name('listings.show');
Route::post('/listings/{listing}/report', [ListingReportController::class, 'store'])->name('listings.report.store');

if (app()->environment('local', 'testing')) {
    Route::get('/api/e2e/db-check', function () {
        $db = (string) config('database.connections.sqlite.database');
        $normalized = str_replace('\\', '/', $db);

        return response()->json([
            'database' => $db,
            'is_e2e_isolated' => str_contains($normalized, 'ere-e2e.sqlite'),
        ]);
    });

    Route::get('/dev-login/{id}', function ($id) {
        if (app()->isProduction()) {
            abort(404);
        }
        $user = is_numeric($id) ? User::find($id) : null;
        if (! $user) {
            $user = User::where('phone', '+251911234567')->first()
                ?? User::whereHas('roles', fn ($q) => $q->where('slug', 'super_admin'))->first()
                ?? User::firstOrFail();
        }
        auth()->login($user);

        return redirect(request()->query('redirect', '/admin/cma'));
    });
}
