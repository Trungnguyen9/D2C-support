<?php

namespace Database\Seeders;

use App\Models\AiConfiguration;
use App\Models\Category;
use App\Models\CustomerProfile;
use App\Models\KnowledgeCategory;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSaaSSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'superadmin@d2csupport.test'],
            ['name' => 'Platform Super Admin', 'password' => 'Password123!', 'is_super_admin' => true, 'is_active' => true]
        );

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'lumiere-skincare'],
            [
                'name' => 'Lumiere Skincare',
                'contact_email' => 'support@lumiere.test',
                'description' => 'Clean botanical skincare crafted directly for consumers.',
                'status' => 'active',
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@lumiere.test'],
            ['name' => 'Lumiere Admin', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        $staff = User::firstOrCreate(
            ['email' => 'staff@lumiere.test'],
            ['name' => 'Lumiere Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        $customer = User::firstOrCreate(
            ['email' => 'customer@example.test'],
            ['name' => 'Minh Anh', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $admin->id],
            ['role' => 'tenant_admin', 'is_active' => true]
        );
        TenantMembership::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $staff->id],
            ['role' => 'support_staff', 'is_active' => true]
        );
        CustomerProfile::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $customer->id],
            ['full_name' => 'Minh Anh', 'phone' => '0901234567', 'default_address' => '12 Nguyen Hue, Q1, TP.HCM']
        );

        AiConfiguration::firstOrCreate(
            ['tenant_id' => $tenant->id],
            ['assistant_name' => 'Lumiere AI', 'tone' => 'friendly_professional', 'is_enabled' => true]
        );

        $cat = Category::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'serums'],
            ['name' => 'Serums', 'is_active' => true]
        );

        $product = Product::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'botanical-vitamin-c-serum'],
            [
                'category_id' => $cat->id,
                'name' => 'Botanical Vitamin C Serum',
                'short_description' => '15% L-Ascorbic Acid brightening serum for daily glow.',
                'description' => 'Formulated without parabens or synthetic fragrance.',
                'is_active' => true,
            ]
        );

        ProductVariant::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'sku' => 'LUM-VITC-30'],
            ['product_id' => $product->id, 'name' => '30ml Dropper', 'price' => 420000, 'stock_qty' => 25, 'is_active' => true]
        );

        $kbCat = KnowledgeCategory::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'shipping-returns'],
            ['name' => 'Shipping & Returns']
        );

        $doc = KnowledgeDocument::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'title' => 'Shipping & 14-Day Return Policy'],
            [
                'knowledge_category_id' => $kbCat->id,
                'source_type' => 'manual',
                'raw_content' => 'Lumiere Skincare ships nationwide in 2-3 business days. Free shipping for orders above 500,000 VND. Customers can return unopened products within 14 days.',
                'status' => 'published',
                'is_published' => true,
                'last_indexed_at' => now(),
            ]
        );

        KnowledgeChunk::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $tenant->id, 'knowledge_document_id' => $doc->id, 'chunk_index' => 0],
            ['title' => $doc->title, 'content' => $doc->raw_content, 'is_published' => true]
        );
    }
}

