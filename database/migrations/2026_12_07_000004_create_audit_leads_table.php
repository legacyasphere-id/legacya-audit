<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('audit_request_id')->constrained('audit_requests')->cascadeOnDelete();
            $table->string('contact_name', 120);
            $table->string('company_name', 120)->nullable();
            $table->string('whatsapp_e164', 24)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('consent_marketing')->default(true);
            $table->string('sprint_interest', 64)->nullable();
            $table->char('unlocked_token_hash', 64)->unique();
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->index('email', 'idx_audit_leads_email');
            $table->index('whatsapp_e164', 'idx_audit_leads_whatsapp');
            $table->index(['created_at', 'id'], 'idx_audit_leads_cursor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_leads');
    }
};
