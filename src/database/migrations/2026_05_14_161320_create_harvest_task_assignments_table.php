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
        Schema::create('harvest_project_task_assignments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_assignment_id')->unique();
            $table->bigInteger('harvest_project_id');
            $table->bigInteger('harvest_task_id');

            $table->boolean('billable')->default(true);
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('budget', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('harvest_project_id');
            $table->index('harvest_assignment_id');
        });

        // One Harvest task assingment per company (by harvest_assignment_id, harvest_project_id && harvest_task_id)
        Schema::table('harvest_project_task_assignments', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_assignment_id', 'harvest_project_id', 'harvest_task_id'],
                'harvest_project_task_assignments_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_project_task_assignments', function (Blueprint $table) {
            $table->dropUnique('harvest_project_task_assignments_unique_credential');
        });

        Schema::dropIfExists('harvest_project_task_assignments');
    }
};
