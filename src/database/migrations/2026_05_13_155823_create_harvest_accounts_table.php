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
        Schema::create('harvest_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');

            // Tokens
            $table->text('access_token');
            $table->text('refresh_token')->nullable();

            // Harvest Metadata
            $table->string('harvest_user_id')->nullable();      // User's ID
            $table->string('harvest_email')->nullable();
            $table->string('harvest_account_id')->nullable();   // Account ID for API

            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('company_uuid');
            $table->index('harvest_user_id');
            $table->index('harvest_email');
        });

        // One Harvest account per company (by harvest_user_id)
        Schema::table('harvest_accounts', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_user_id'],
                'harvest_accounts_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_accounts', function (Blueprint $table) {
            $table->dropUnique('harvest_accounts_unique_credential');
        });

        Schema::dropIfExists('harvest_accounts');
    }
};
