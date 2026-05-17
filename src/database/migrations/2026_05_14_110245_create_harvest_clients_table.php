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
        Schema::create('harvest_clients', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_client_id')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->string('currency')->nullable();
            $table->text('details')->nullable();
            $table->text('address')->nullable();           // or text
            $table->string('phone')->nullable();
            $table->string('fax')->nullable();
            $table->string('website')->nullable();

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index(['company_uuid', 'harvest_client_id']);
        });

        // One Harvest client per company (by harvest_client_id)
        Schema::table('harvest_clients', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_client_id'],
                'harvest_clients_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_clients', function (Blueprint $table) {
            $table->dropUnique('harvest_clients_unique_credential');
        });

        Schema::dropIfExists('harvest_clients');
    }
};
