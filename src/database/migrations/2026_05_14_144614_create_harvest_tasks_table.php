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
        Schema::create('harvest_tasks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_task_id')->unique();
            $table->string('name');
            $table->boolean('billable_by_default')->default(true);
            $table->decimal('default_hourly_rate', 10, 2)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index(['company_uuid', 'harvest_task_id']);
        });

        // One Harvest task per company (by harvest_task_id)
        Schema::table('harvest_tasks', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_task_id'],
                'harvest_tasks_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_tasks', function (Blueprint $table) {
            $table->dropUnique('harvest_tasks_unique_credential');
        });

        Schema::dropIfExists('harvest_tasks');
    }
};
