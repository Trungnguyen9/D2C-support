<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug'], 'uq_tenant_kb_cat_slug');
        });

        Schema::create('knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('knowledge_category_id')->nullable()->constrained('knowledge_categories')->nullOnDelete();
            $table->string('title', 200);
            $table->enum('source_type', ['manual', 'txt', 'md', 'pdf'])->default('manual');
            $table->string('file_path', 255)->nullable();
            $table->longText('raw_content');
            $table->enum('status', ['draft', 'processing', 'published', 'failed'])->default('draft');
            $table->boolean('is_published')->default(false);
            $table->text('error_message')->nullable();
            $table->timestamp('last_indexed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'is_published', 'status'], 'idx_kbd_tenant_pub');
        });

        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('knowledge_document_id')->constrained('knowledge_documents')->cascadeOnDelete();
            $table->unsignedInteger('chunk_index')->default(0);
            $table->string('title', 200);
            $table->text('content');
            $table->boolean('is_published')->default(false);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'is_published'], 'idx_kbc_tenant_pub');
            $table->index('knowledge_document_id', 'idx_kbc_doc');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `knowledge_chunks` ADD FULLTEXT `ft_knowledge_chunks_content` (`title`, `content`)');
        }

        Schema::create('ai_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('assistant_name', 80)->default('AI Support Assistant');
            $table->text('system_prompt')->nullable();
            $table->string('tone', 60)->default('friendly_professional');
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->unsignedTinyInteger('max_context_messages')->default(12);
            $table->boolean('auto_handoff_enabled')->default(true);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique('tenant_id', 'uq_tenant_ai_config');
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('trigger_message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->string('model', 120);
            $table->enum('status', ['completed', 'handoff', 'failed']);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'created_at'], 'idx_airuns_tenant_created');
            $table->index('conversation_id', 'idx_airuns_conv');
        });

        Schema::create('ai_tool_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->string('tool_name', 100);
            $table->json('arguments_json')->nullable();
            $table->enum('result_status', ['success', 'denied', 'error']);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'ai_run_id'], 'idx_aitc_tenant_run');
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ai_run_id')->constrained('ai_runs')->cascadeOnDelete();
            $table->string('model', 120);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'created_at'], 'idx_aiul_tenant_created');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 120);
            $table->string('target_type', 120)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('context_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'created_at'], 'idx_audit_tenant_created');
            $table->index('user_id', 'idx_audit_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_tool_calls');
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_configurations');
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_documents');
        Schema::dropIfExists('knowledge_categories');
    }
};

