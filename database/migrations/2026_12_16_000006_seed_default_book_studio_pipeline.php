<?php

use App\Services\BookStudio\BookStudioPipelineService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(BookStudioPipelineService::class)->ensureDefaultPipeline();
    }

    public function down(): void
    {
        // Pipeline tables are dropped by 2026_12_16_000005_create_bs_pipeline_tables.
    }
};
