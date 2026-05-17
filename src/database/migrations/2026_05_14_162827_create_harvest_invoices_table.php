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
        Schema::create('harvest_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_invoice_id')->unique();
            $table->bigInteger('harvest_client_id');

            $table->string('invoice_number')->nullable();
            $table->string('subject')->nullable();
            $table->string('status')->default('draft');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 3);

            $table->text('notes')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('harvest_client_id');
            $table->index('status');
            $table->index('issue_date');
            $table->index('harvest_invoice_id');
        });

        // One Harvest invoice per company (by harvest_invoice_id && harvest_client_id)
        Schema::table('harvest_invoices', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_invoice_id', 'harvest_client_id'],
                'harvest_invoices_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_invoices', function (Blueprint $table) {
            $table->dropUnique('harvest_invoices_unique_credential');
        });

        Schema::dropIfExists('harvest_invoices');
    }
};
