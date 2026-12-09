<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('receiving_payment_accounts')) {
            $this->createCanonicalTable();
            $this->seedDefaultEscrowAccounts();

            return;
        }

        // Replace stale orphan columns from pre-reset draft tables so INSERTs never hit NOT NULL constraint errors.
        if (
            Schema::hasColumn('receiving_payment_accounts', 'account_identifier')
            || Schema::hasColumn('receiving_payment_accounts', 'user_id')
            || Schema::hasColumn('receiving_payment_accounts', 'institution_name')
        ) {
            Schema::dropIfExists('receiving_payment_accounts');
            $this->createCanonicalTable();
            $this->seedDefaultEscrowAccounts();

            return;
        }

        Schema::table('receiving_payment_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('receiving_payment_accounts', 'uuid')) {
                $table->uuid('uuid')->nullable()->after('id');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'account_scope')) {
                $table->string('account_scope', 32)->default('platform_escrow')->after('uuid');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'method')) {
                $table->string('method', 40)->default('bank_transfer')->after('account_scope');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'bank_name')) {
                $table->string('bank_name', 140)->default('')->after('method');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'account_name')) {
                $table->string('account_name', 160)->default('')->after('bank_name');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'account_number')) {
                $table->string('account_number', 80)->default('')->after('account_name');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'branch_name')) {
                $table->string('branch_name', 140)->nullable()->after('account_number');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'swift_code')) {
                $table->string('swift_code', 32)->nullable()->after('branch_name');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'instructions')) {
                $table->text('instructions')->nullable()->after('swift_code');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('instructions');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'is_primary')) {
                $table->boolean('is_primary')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_primary');
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'created_by_user_id')) {
                $table->foreignId('created_by_user_id')->nullable()->after('sort_order')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('receiving_payment_accounts', 'updated_by_user_id')) {
                $table->foreignId('updated_by_user_id')->nullable()->after('created_by_user_id')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('receiving_payment_accounts', function (Blueprint $table): void {
            if (! Schema::hasIndex('receiving_payment_accounts', 'receiving_payment_accounts_uuid_unique')) {
                $table->unique('uuid', 'receiving_payment_accounts_uuid_unique');
            }
            if (! Schema::hasIndex('receiving_payment_accounts', 'rpa_method_active_order_idx')) {
                $table->index(['method', 'is_active', 'is_primary', 'sort_order'], 'rpa_method_active_order_idx');
            }
        });

        DB::table('receiving_payment_accounts')
            ->whereNull('uuid')
            ->orderBy('id')
            ->get(['id'])
            ->each(static function (object $row): void {
                DB::table('receiving_payment_accounts')
                    ->where('id', $row->id)
                    ->update(['uuid' => (string) Str::uuid()]);
            });

        DB::table('receiving_payment_accounts')
            ->where('bank_name', '')
            ->where('account_number', '')
            ->delete();

        $this->seedDefaultEscrowAccounts();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('receiving_payment_accounts')) {
            return;
        }

        $hasLegacyColumns = Schema::hasColumn('receiving_payment_accounts', 'user_id')
            || Schema::hasColumn('receiving_payment_accounts', 'account_identifier');

        Schema::table('receiving_payment_accounts', function (Blueprint $table) use ($hasLegacyColumns): void {
            if (Schema::hasIndex('receiving_payment_accounts', 'receiving_payment_accounts_uuid_unique')) {
                $table->dropUnique('receiving_payment_accounts_uuid_unique');
            }
            if (Schema::hasIndex('receiving_payment_accounts', 'rpa_method_active_order_idx')) {
                $table->dropIndex('rpa_method_active_order_idx');
            }
            if (! $hasLegacyColumns && Schema::hasIndex('receiving_payment_accounts', 'receiving_payment_accounts_is_active_index')) {
                $table->dropIndex('receiving_payment_accounts_is_active_index');
            }
        });

        Schema::table('receiving_payment_accounts', function (Blueprint $table) use ($hasLegacyColumns): void {
            foreach (['created_by_user_id', 'updated_by_user_id'] as $fkColumn) {
                if (Schema::hasColumn('receiving_payment_accounts', $fkColumn)) {
                    $table->dropConstrainedForeignId($fkColumn);
                }
            }

            $candidates = [
                'uuid',
                'account_scope',
                'method',
                'bank_name',
                'account_name',
                'account_number',
                'branch_name',
                'swift_code',
                'instructions',
                'is_primary',
                'sort_order',
            ];

            if (! $hasLegacyColumns) {
                $candidates[] = 'is_active';
            }

            $columns = array_values(array_filter(
                $candidates,
                static fn (string $column): bool => Schema::hasColumn('receiving_payment_accounts', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function createCanonicalTable(): void
    {
        Schema::create('receiving_payment_accounts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique('receiving_payment_accounts_uuid_unique');
            $table->string('account_scope', 32)->default('platform_escrow');
            $table->string('method', 40)->default('bank_transfer');
            $table->string('bank_name', 140)->default('');
            $table->string('account_name', 160)->default('');
            $table->string('account_number', 80)->default('');
            $table->string('branch_name', 140)->nullable();
            $table->string('swift_code', 32)->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['method', 'is_active', 'is_primary', 'sort_order'], 'rpa_method_active_order_idx');
        });
    }

    private function seedDefaultEscrowAccounts(): void
    {
        if (DB::table('receiving_payment_accounts')->count() > 0) {
            return;
        }

        $now = now();

        DB::table('receiving_payment_accounts')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'account_scope' => 'platform_escrow',
                'method' => 'bank_transfer',
                'bank_name' => 'Commercial Bank of Ethiopia (CBE)',
                'account_name' => 'ERE Escrow Trust',
                'account_number' => '1000293847561',
                'branch_name' => 'Bole Branch',
                'swift_code' => 'CBETETAA',
                'instructions' => 'Include your Payment Reference (e.g., PAY-2026-...) as the transfer narration and upload your stamped deposit slip after transfer.',
                'is_active' => true,
                'is_primary' => true,
                'sort_order' => 1,
                'created_by_user_id' => null,
                'updated_by_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'account_scope' => 'platform_escrow',
                'method' => 'bank_transfer',
                'bank_name' => 'Awash International Bank',
                'account_name' => 'ERE Real Estate Escrow',
                'account_number' => '01425896321400',
                'branch_name' => 'Kazanchis Branch',
                'swift_code' => 'AWINETAA',
                'instructions' => 'Use your ERE Payment Reference in the deposit remark and upload the stamped bank slip for finance verification.',
                'is_active' => true,
                'is_primary' => false,
                'sort_order' => 2,
                'created_by_user_id' => null,
                'updated_by_user_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
};
