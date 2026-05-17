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
        Schema::create('harvest_projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_project_id');
            $table->bigInteger('harvest_client_id');

            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_billable')->default(true);
            $table->string('bill_by')->nullable();           // Project, Tasks, People, None
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('budget', 12, 2)->nullable();
            $table->string('budget_by')->nullable();
            $table->boolean('notify_when_over_budget')->default(false);
            $table->text('notes')->nullable();

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('harvest_client_id');
            $table->index(['company_uuid', 'harvest_project_id']);
        });

        // One Harvest project per company (by harvest_project_id && harvest_client_id)
        Schema::table('harvest_projects', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_project_id', 'harvest_client_id'],
                'harvest_projects_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_projects', function (Blueprint $table) {
            $table->dropUnique('harvest_projects_unique_credential');
        });

        Schema::dropIfExists('harvest_projects');
    }
};
