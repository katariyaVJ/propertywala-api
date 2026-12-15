<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('properties')) {
            Schema::table('properties', function (Blueprint $table) {
                $table->index(['created_by_user_id', 'is_deleted', 'created_at'], 'idx_prop_staff_date');
                $table->index(['asset_type', 'is_bank_auction', 'is_deleted'], 'idx_prop_type_auction');
                $table->index(['status', 'is_deleted'], 'idx_prop_status');
            });
        }

        if (Schema::hasTable('pro_memberships')) {
            Schema::table('pro_memberships', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_pro_status_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('properties')) {
            Schema::table('properties', function (Blueprint $table) {
                $table->dropIndex('idx_prop_staff_date');
                $table->dropIndex('idx_prop_type_auction');
                $table->dropIndex('idx_prop_status');
            });
        }

        if (Schema::hasTable('pro_memberships')) {
            Schema::table('pro_memberships', function (Blueprint $table) {
                $table->dropIndex('idx_pro_status_date');
            });
        }
    }
};
