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
        Schema::create('harvest_time_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid');

            $table->bigInteger('harvest_time_entry_id')->unique();
            $table->bigInteger('harvest_project_id');
            $table->bigInteger('harvest_task_id');
            $table->bigInteger('harvest_user_id');
            $table->bigInteger('harvest_client_id')->nullable();

            $table->date('spent_date');
            $table->decimal('hours', 8, 2);
            $table->text('notes')->nullable();
            $table->boolean('billable')->default(true);
            $table->boolean('is_billed')->default(false);
            $table->boolean('is_closed')->default(false);

            $table->json('raw_data')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('spent_date');
            $table->index(['company_uuid', 'harvest_time_entry_id']);
        });

        // One Harvest time entry per company (by harvest_time_entry_id && harvest_task_id)
        Schema::table('harvest_time_entries', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'harvest_time_entry_id', 'harvest_task_id'],
                'harvest_time_entries_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvest_time_entries', function (Blueprint $table) {
            $table->dropUnique('harvest_time_entries_unique_credential');
        });

        Schema::dropIfExists('harvest_time_entries');
    }
};
