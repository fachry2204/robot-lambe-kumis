<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url', 2048)->nullable();
            $table->string('type', 40)->default('website');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('url');
            $table->string('canonical_hash', 64)->unique();
            $table->string('category', 80)->nullable();
            $table->text('excerpt')->nullable();
            $table->text('content')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('editorial_status', 30)->default('inbox');
            $table->unsignedTinyInteger('importance_score')->default(0);
            $table->json('source_metadata')->nullable();
            $table->timestamps();
            $table->index(['editorial_status', 'published_at']);
        });

        Schema::create('carousel_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('design_template', 30)->default('headline-dominan');
            $table->string('status', 30)->default('draft');
            $table->text('caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('article_project', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carousel_project_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'carousel_project_id']);
        });

        Schema::create('carousel_slides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carousel_project_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('headline')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->json('design_data')->nullable();
            $table->timestamps();
            $table->unique(['carousel_project_id', 'position']);
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carousel_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64)->index();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('approval_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carousel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'decided_at']);
        });

        Schema::create('publication_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carousel_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_record_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30)->default('buffer');
            $table->string('provider_post_id')->nullable()->index();
            $table->string('status', 30)->default('queued');
            $table->text('permalink')->nullable();
            $table->json('provider_response')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('publication_records');
        Schema::dropIfExists('approval_records');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('carousel_slides');
        Schema::dropIfExists('article_project');
        Schema::dropIfExists('carousel_projects');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('news_sources');
    }
};
