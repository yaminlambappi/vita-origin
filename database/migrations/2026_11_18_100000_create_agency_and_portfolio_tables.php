<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_settings', function (Blueprint $table) {
            $table->id();
            $table->string('hero_eyebrow')->default('Software studio');
            $table->string('hero_title');
            $table->text('hero_body');
            $table->text('intro');
            $table->json('why_items');
            $table->json('process_steps');
            $table->string('cta_title');
            $table->text('cta_body');
            $table->string('cta_label')->default('Start a project');
            $table->boolean('show_services')->default(true);
            $table->boolean('show_projects')->default(true);
            $table->boolean('show_skills')->default(true);
            $table->boolean('show_founder')->default(true);
            $table->boolean('show_insights')->default(true);
            $table->boolean('show_products')->default(true);
            $table->boolean('show_testimonials')->default(true);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
        });

        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('summary')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('summary');
            $table->text('body');
            $table->json('features');
            $table->text('pricing_note');
            $table->json('faqs');
            $table->string('image_path')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
        });

        Schema::create('portfolio_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title');
            $table->text('introduction');
            $table->string('photo_path')->nullable();
            $table->string('location')->nullable();
            $table->string('availability')->nullable();
            $table->string('email')->nullable();
            $table->string('resume_path')->nullable();
            $table->string('resume_name')->nullable();
            $table->json('social_links');
            $table->json('highlights');
            $table->text('philosophy')->nullable();
            $table->json('can_build');
            $table->json('process_steps');
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('portfolio_skills', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('name');
            $table->string('proficiency_label')->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('work_experiences', function (Blueprint $table) {
            $table->id();
            $table->string('company');
            $table->string('position');
            $table->string('employment_type')->default('full_time');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('responsibilities')->nullable();
            $table->json('technologies');
            $table->text('achievements')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('educations', function (Blueprint $table) {
            $table->id();
            $table->string('degree');
            $table->string('institution');
            $table->string('period')->nullable();
            $table->text('details')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('cover_path')->nullable();
            $table->json('gallery');
            $table->string('summary');
            $table->text('problem')->nullable();
            $table->text('solution')->nullable();
            $table->text('implementation')->nullable();
            $table->json('stack');
            $table->json('features');
            $table->string('live_url')->nullable();
            $table->string('github_url')->nullable();
            $table->boolean('is_private')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
        });

        Schema::create('project_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('company')->nullable();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name')->nullable();
            $table->text('description');
            $table->string('budget')->nullable();
            $table->string('timeline')->nullable();
            $table->string('status')->default('new');
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_leads');
        Schema::dropIfExists('portfolio_projects');
        Schema::dropIfExists('educations');
        Schema::dropIfExists('work_experiences');
        Schema::dropIfExists('portfolio_skills');
        Schema::dropIfExists('portfolio_profiles');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_categories');
        Schema::dropIfExists('studio_settings');
    }
};
