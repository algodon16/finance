<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumni_revenues', function (Blueprint $table) {
            $table->string('course_batch_name')->nullable()->after('alumni_name');
            $table->string('campaign_name')->nullable()->after('batch_year');
            $table->enum('donation_type', ['cash', 'non_cash'])->default('cash')->after('campaign_name');
            $table->string('proof_of_donation')->nullable()->after('donation_type');

            $table->dropColumn('payment_method');
            $table->dropColumn('currency');
        });
    }

    public function down(): void
    {
        Schema::table('alumni_revenues', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'bank_transfer', 'gcash', 'maya', 'other'])->default('other')->after('amount');
            $table->string('currency', 3)->default('PHP')->after('source_system');

            $table->dropColumn('course_batch_name');
            $table->dropColumn('campaign_name');
            $table->dropColumn('donation_type');
            $table->dropColumn('proof_of_donation');
        });
    }
};
