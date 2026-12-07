<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_request_id')->constrained('audit_requests')->cascadeOnDelete();
            $table->enum('pillar', ['mobile_perf', 'seo', 'geo_ai', 'conversion']);
            $table->string('check_key', 64);
            $table->string('label', 160);
            $table->enum('severity', ['pass', 'warn', 'fail']);
            $table->unsignedTinyInteger('weight');
            $table->unsignedTinyInteger('earned_points');
            $table->string('evidence_snippet', 500)->nullable();
            $table->text('fix_recommendation');
            $table->timestamps();

            $table->unique(['audit_request_id', 'check_key'], 'uniq_audit_check_key');
            $table->index(['audit_request_id', 'pillar'], 'idx_audit_checks_pillar');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_checks');
    }
};
