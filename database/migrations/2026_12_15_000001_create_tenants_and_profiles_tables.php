<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 100)->unique('uq_tenants_slug');
            $table->string('contact_email', 191);
            $table->string('contact_phone', 30)->nullable();
            $table->text('description')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->enum('status', ['active', 'suspended', 'inactive'])->default('active')->index('idx_tenants_status');
            $table->json('settings_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_user_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['tenant_admin', 'support_staff'])->default('support_staff');
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable()->useCurrent();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id'], 'uq_tenant_user');
            $table->index(['user_id', 'is_active'], 'idx_tum_user_active');
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name', 120);
            $table->string('phone', 30)->nullable();
            $table->text('default_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id'], 'uq_tenant_customer_user');
            $table->index(['tenant_id', 'phone'], 'idx_cp_tenant_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('tenant_user_memberships');
        Schema::dropIfExists('tenants');
    }
};

