<?php

namespace App\Services\Tenant;

use App\Models\AiConfiguration;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantOnboardingService
{
    /**
     * Register a new D2C business workspace, its initial tenant_admin, and default AI config.
     */
    public function registerBusiness(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_super_admin' => false,
                'is_active' => true,
            ]);

            $slug = Str::slug($data['slug'] ?? $data['business_name']);

            $tenant = Tenant::create([
                'name' => $data['business_name'],
                'slug' => $slug,
                'contact_email' => $data['contact_email'] ?? $data['email'],
                'contact_phone' => $data['contact_phone'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => 'active',
            ]);

            $membership = TenantMembership::create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'role' => 'tenant_admin',
                'is_active' => true,
            ]);

            AiConfiguration::create([
                'tenant_id' => $tenant->id,
                'assistant_name' => $tenant->name . ' Assistant',
                'system_prompt' => 'You are a helpful, accurate customer support assistant for ' . $tenant->name . '. Always rely on Knowledge Base articles and verified order/product tools. Never invent prices, stock, or order statuses.',
                'tone' => 'friendly_professional',
                'temperature' => 0.30,
                'max_context_messages' => 12,
                'auto_handoff_enabled' => true,
                'is_enabled' => true,
            ]);

            return [
                'user' => $user,
                'tenant' => $tenant,
                'membership' => $membership,
            ];
        });
    }
}

