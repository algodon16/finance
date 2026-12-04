<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('budget_plans', 'subcategory')) {
            Schema::table('budget_plans', function (Blueprint $table) {
                $table->string('subcategory')->nullable()->after('budget_category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('budget_plans', 'subcategory')) {
            Schema::table('budget_plans', function (Blueprint $table) {
                $table->dropColumn('subcategory');
            });
        }
    }
};