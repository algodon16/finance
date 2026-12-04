<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('budget_plans', 'priority_level')) {
            Schema::table('budget_plans', function (Blueprint $table) {
                $table->string('priority_level', 20)->nullable()->after('request_type');
                $table->date('date_needed')->nullable()->after('priority_level');
                $table->string('project_name', 255)->nullable()->after('date_needed');
                $table->text('beneficiary_target_users')->nullable()->after('project_name');
                $table->text('expected_outcome')->nullable()->after('beneficiary_target_users');
                $table->json('supporting_documents')->nullable()->after('supporting_document');
            });
        }

        if (!Schema::hasColumn('budget_plan_items', 'item_code')) {
            Schema::table('budget_plan_items', function (Blueprint $table) {
                $table->string('item_code')->nullable()->after('item_name');
                $table->string('external_item_id')->nullable()->after('item_code');
                $table->string('unit_of_measurement')->nullable()->after('external_item_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('budget_plans', 'priority_level')) {
            Schema::table('budget_plans', function (Blueprint $table) {
                $table->dropColumn(['priority_level', 'date_needed', 'project_name', 'beneficiary_target_users', 'expected_outcome', 'supporting_documents']);
            });
        }
        if (Schema::hasColumn('budget_plan_items', 'item_code')) {
            Schema::table('budget_plan_items', function (Blueprint $table) {
                $table->dropColumn(['item_code', 'external_item_id', 'unit_of_measurement']);
            });
        }
    }
};
