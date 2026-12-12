<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni_revenues', function (Blueprint $table) {
            $table->id();
            $table->string('external_reference')->unique();
            $table->string('alumni_id')->nullable();
            $table->string('alumni_name');
            $table->string('alumni_email')->nullable();
            $table->string('batch_year', 20)->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'gcash', 'maya', 'other'])->default('other');
            $table->date('payment_date');
            $table->string('source_system', 100)->default('alumni_portal');
            $table->string('currency', 3)->default('PHP');
            $table->string('status', 20)->default('received');
            $table->json('payload')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mapped_payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'payment_date']);
            $table->index('source_system');
            $table->index('alumni_email');
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_revenues');
    }
};
