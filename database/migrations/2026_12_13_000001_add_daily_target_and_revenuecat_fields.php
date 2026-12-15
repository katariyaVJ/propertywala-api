<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'daily_target')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('daily_target')->default(10)->after('admin_permissions');
            });
        }

        if (Schema::hasTable('pro_memberships')) {
            Schema::table('pro_memberships', function (Blueprint $table) {
                if (!Schema::hasColumn('pro_memberships', 'store')) {
                    $table->string('store', 50)->nullable()->after('price_paid');
                }
                if (!Schema::hasColumn('pro_memberships', 'transaction_id')) {
                    $table->string('transaction_id', 150)->nullable()->index()->after('store');
                }
                if (!Schema::hasColumn('pro_memberships', 'currency')) {
                    $table->string('currency', 10)->default('INR')->after('price_paid');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'daily_target')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('daily_target');
            });
        }

        if (Schema::hasTable('pro_memberships')) {
            Schema::table('pro_memberships', function (Blueprint $table) {
                foreach (['store', 'transaction_id', 'currency'] as $col) {
                    if (Schema::hasColumn('pro_memberships', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
