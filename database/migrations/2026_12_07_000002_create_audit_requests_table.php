<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('brand_name', 120);
            $table->enum('category', ['fnb', 'clinic', 'retail', 'b2b', 'other']);
            $table->string('input_url', 512);
            $table->string('normalized_host', 255);
            $table->string('resolved_url', 512)->nullable();
            $table->enum('locale', ['id', 'en'])->default('id');
            $table->enum('status', ['queued', 'running', 'completed', 'failed'])->default('queued');
            $table->unsignedTinyInteger('overall_score')->nullable();
            $table->unsignedTinyInteger('mobile_perf_score')->nullable();
            $table->unsignedTinyInteger('seo_score')->nullable();
            $table->unsignedTinyInteger('geo_ai_score')->nullable();
            $table->unsignedTinyInteger('conversion_score')->nullable();
            $table->json('teaser_json')->nullable();
            $table->json('full_report_json')->nullable();
            $table->boolean('is_unlocked')->default(false);
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->char('requester_ip_hash', 64);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['normalized_host', 'status', 'created_at'], 'idx_audit_host_status_created');
            $table->index(['status', 'created_at'], 'idx_audit_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_requests');
    }
};
