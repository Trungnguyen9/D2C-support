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

        Schema::create('customer_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email', 191);
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['tenant_id', 'email'], 'uq_ca_tenant_email');
            $table->index(['tenant_id', 'is_active'], 'idx_ca_tenant_active');
        });

        Schema::create('customer_password_reset_tokens', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('email', 191);
            $table->string('token');
            $table->timestamp('created_at')->nullable();

            $table->primary(['tenant_id', 'email'], 'pk_cprt_tenant_email');
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('customer_account_id')->constrained('customer_accounts')->cascadeOnDelete();
            $table->string('full_name', 120);
            $table->string('phone', 30)->nullable();
            $table->text('default_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'customer_account_id'], 'uq_cp_tenant_account');
            $table->index(['tenant_id', 'phone'], 'idx_cp_tenant_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('customer_password_reset_tokens');
        Schema::dropIfExists('customer_accounts');
        Schema::dropIfExists('tenant_user_memberships');
        Schema::dropIfExists('tenants');
    }
};
