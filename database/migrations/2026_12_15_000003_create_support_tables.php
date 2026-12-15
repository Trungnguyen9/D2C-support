<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_profile_id')->constrained('customer_profiles')->cascadeOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 200)->nullable();
            $table->enum('status', ['ai_active', 'waiting_human', 'human_active', 'closed'])->default('ai_active');
            $table->string('handoff_reason', 255)->nullable();
            $table->timestamp('handoff_at')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'last_message_at'], 'idx_conv_tenant_status');
            $table->index(['tenant_id', 'customer_profile_id'], 'idx_conv_tenant_customer');
            $table->index(['tenant_id', 'assigned_staff_id'], 'idx_conv_tenant_staff');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->enum('sender_type', ['customer', 'ai', 'staff', 'system']);
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sender_customer_account_id')->nullable()->constrained('customer_accounts')->nullOnDelete();
            $table->longText('body');
            $table->json('metadata_json')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'conversation_id', 'id'], 'idx_msg_tenant_conv_id');
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('ticket_number', 50);
            $table->foreignId('customer_profile_id')->constrained('customer_profiles')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 200);
            $table->string('category', 80)->default('general');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->longText('description');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'ticket_number'], 'uq_tenant_ticket_number');
            $table->index(['tenant_id', 'status', 'priority'], 'idx_tickets_tenant_status');
            $table->index(['tenant_id', 'customer_profile_id'], 'idx_tickets_tenant_customer');
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_internal_note')->default(false);
            $table->longText('body');
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['tenant_id', 'ticket_id'], 'idx_tm_tenant_ticket');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};

