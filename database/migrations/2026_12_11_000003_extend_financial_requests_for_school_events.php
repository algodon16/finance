<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('financial_requests', 'event_id')) {
                $table->string('event_id')->nullable()->after('source_request_id');
            }
            if (!Schema::hasColumn('financial_requests', 'external_budget_reference')) {
                $table->string('external_budget_reference')->nullable()->after('event_id');
            }
            if (!Schema::hasColumn('financial_requests', 'event_name')) {
                $table->string('event_name')->nullable()->after('external_budget_reference');
            }
            if (!Schema::hasColumn('financial_requests', 'organizer_name')) {
                $table->string('organizer_name')->nullable()->after('event_name');
            }
            if (!Schema::hasColumn('financial_requests', 'event_date')) {
                $table->date('event_date')->nullable()->after('organizer_name');
            }
            if (!Schema::hasColumn('financial_requests', 'item_breakdown_status')) {
                $table->string('item_breakdown_status', 30)->nullable()->after('event_date');
            }
            if (!Schema::hasColumn('financial_requests', 'decision_payload')) {
                $table->json('decision_payload')->nullable()->after('metadata');
            }
        });

        if (!Schema::hasTable('integration_webhook_deliveries')) {
            Schema::create('integration_webhook_deliveries', function (Blueprint $table) {
                $table->id();
                $table->string('target_system', 50);
                $table->string('event_type', 100);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('external_reference')->nullable();
                $table->string('endpoint')->nullable();
                $table->json('payload')->nullable();
                $table->string('status', 30)->default('pending');
                $table->unsignedSmallInteger('http_status')->nullable();
                $table->text('response_body')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('last_attempt_at')->nullable();
                $table->timestamp('next_retry_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();

                $table->index(['target_system', 'status']);
                $table->index(['reference_type', 'reference_id']);
                $table->index('next_retry_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_webhook_deliveries');
    }
};
