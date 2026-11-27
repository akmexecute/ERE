<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('investor_portfolios')) {
            Schema::create('investor_portfolios', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('portfolio_code', 32)->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('name', 150);
                $table->decimal('target_annual_yield_pct', 5, 2)->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index('portfolio_code');
            });
        }

        if (! Schema::hasTable('portfolio_assets')) {
            Schema::create('portfolio_assets', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('portfolio_id')->constrained('investor_portfolios')->cascadeOnDelete();
                $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
                $table->date('acquisition_date')->nullable();
                $table->decimal('acquisition_price_etb', 16, 2);
                $table->decimal('down_payment_etb', 16, 2)->default(0);
                $table->decimal('annual_debt_service_etb', 16, 2)->default(0);
                $table->decimal('current_estimated_value_etb', 16, 2);
                $table->decimal('monthly_gross_rent_etb', 16, 2)->default(0);
                $table->decimal('annual_operating_expenses_etb', 16, 2)->default(0);
                $table->timestamps();

                $table->unique(['portfolio_id', 'property_id'], 'portfolio_property_unique');
                $table->index(['portfolio_id', 'created_at']);
                $table->index('property_id');
            });
        }

        // Add investor role and relevant Phase 6 permissions if permissions table exists
        if (Schema::hasTable('roles')) {
            DB::table('roles')->updateOrInsert(
                ['slug' => 'investor'],
                [
                    'name_en' => 'Real Estate Investor',
                    'name_am' => 'የሪል እስቴት ባለሀብት',
                    'name_om' => 'Abbaa Qabeenyaa / Invastara',
                    'is_staff_role' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        if (Schema::hasTable('permissions')) {
            $permissions = [
                ['slug' => 'portfolio.investor.view', 'module' => 'portfolio'],
                ['slug' => 'portfolio.investor.manage', 'module' => 'portfolio'],
                ['slug' => 'valuation.estimate', 'module' => 'valuation'],
                ['slug' => 'ai.copy.generate', 'module' => 'ai'],
            ];

            foreach ($permissions as $permission) {
                DB::table('permissions')->updateOrInsert(
                    ['slug' => $permission['slug']],
                    array_merge($permission, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_assets');
        Schema::dropIfExists('investor_portfolios');
    }
};
