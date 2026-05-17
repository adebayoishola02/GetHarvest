<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('harvest_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_payment_id')->unique();
            $table->bigInteger('harvest_invoice_id');
            $table->bigInteger('harvest_client_id');

            $table->decimal('amount', 12, 2);
            $table->timestamp('paid_at');
            $table->string('payment_gateway')->nullable();
            $table->text('notes')->nullable();

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('harvest_invoice_id');
            $table->index('paid_at');
            $table->index('harvest_payment_id');
        });

        // One invoice payement per company (by harvest_payment_id && harvest_invoice_id)
        Schema::table('harvest_invoice_payments', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_payment_id', 'harvest_invoice_id'],
                'harvest_invoice_payments_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_invoice_payments', function (Blueprint $table) {
            $table->dropUnique('harvest_invoice_payments_unique_credential');
        });

        Schema::dropIfExists('harvest_invoice_payments');
    }
};
