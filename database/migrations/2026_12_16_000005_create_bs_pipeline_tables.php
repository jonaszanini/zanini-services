<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bs_pipelines', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name');
            $table->string('scope_type', 16)->default('bundle');
            $table->foreignId('book_id')->nullable()->constrained('bs_books')->cascadeOnDelete();
            $table->json('book_codes_json')->nullable();
            $table->date('launch_target_date')->nullable();
            $table->decimal('annual_cad_revenue', 10, 2)->default(0);
            $table->json('pricing_config_json')->nullable();
            $table->json('ads_config_json')->nullable();
            $table->unsignedTinyInteger('active_stage')->default(1);
            $table->timestamps();
        });

        Schema::create('bs_pipeline_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('bs_pipelines')->cascadeOnDelete();
            $table->unsignedTinyInteger('stage_number');
            $table->string('phase_key', 32)->nullable();
            $table->string('item_key', 64);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->text('title');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['pipeline_id', 'item_key']);
            $table->index(['pipeline_id', 'stage_number']);
        });

        Schema::create('bs_arc_reviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('bs_pipelines')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('location', 120)->nullable();
            $table->boolean('pdf_sent')->default(false);
            $table->boolean('reviewed_on_amazon')->default(false);
            $table->boolean('verified_purchase')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bs_outreach_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('bs_pipelines')->cascadeOnDelete();
            $table->string('partner_type', 32)->default('influencer');
            $table->string('name');
            $table->string('channel_or_city')->nullable();
            $table->string('audience_size', 64)->nullable();
            $table->string('contact_status', 32)->default('prospect');
            $table->boolean('kit_sent')->default(false);
            $table->boolean('posted_or_closed')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bs_outreach_partners');
        Schema::dropIfExists('bs_arc_reviewers');
        Schema::dropIfExists('bs_pipeline_checklist_items');
        Schema::dropIfExists('bs_pipelines');
    }
};
