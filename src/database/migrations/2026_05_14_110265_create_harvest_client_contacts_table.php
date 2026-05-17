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
        Schema::create('harvest_client_contacts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');
            $table->uuid('client_uuid');

            $table->bigInteger('harvest_contact_id')->unique();
            $table->bigInteger('harvest_client_id')->unique();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_office')->nullable();
            $table->string('phone_mobile')->nullable();
            $table->string('title')->nullable();
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index(['company_uuid', 'harvest_contact_id']);
        });

        // One Harvest client contact per company (by harvest_contact_id && harvest_client_id)
        Schema::table('harvest_client_contacts', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_contact_id', 'harvest_client_id'],
                'harvest_client_contacts_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_client_contacts', function (Blueprint $table) {
            $table->dropUnique('harvest_client_contacts_unique_credential');
        });

        Schema::dropIfExists('harvest_client_contacts');
    }
};
