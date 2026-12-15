<?php

namespace Database\Seeders;

use App\Models\AiConfiguration;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\CustomerAccount;
use App\Models\CustomerProfile;
use App\Models\KnowledgeCategory;
use App\Models\KnowledgeChunk;
use App\Models\KnowledgeDocument;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSaaSSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Platform Super Admin
        User::firstOrCreate(
            ['email' => 'superadmin@d2csupport.test'],
            ['name' => 'Platform Super Admin', 'password' => 'Password123!', 'is_super_admin' => true, 'is_active' => true]
        );

        // 2. Shared Multi-Shop Staff Account
        $multiStaff = User::firstOrCreate(
            ['email' => 'staff@d2csupport.test'],
            ['name' => 'Multi-Shop Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        // 3. Shop A: Lumiere Skincare
        $shopA = Tenant::firstOrCreate(
            ['slug' => 'lumiere-skincare'],
            [
                'name' => 'Lumiere Skincare',
                'contact_email' => 'support@lumiere.test',
                'description' => 'Clean botanical skincare crafted directly for consumers.',
                'status' => 'active',
            ]
        );

        $adminA = User::firstOrCreate(
            ['email' => 'admin@lumiere.test'],
            ['name' => 'Lumiere Admin', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        TenantMembership::firstOrCreate(['tenant_id' => $shopA->id, 'user_id' => $adminA->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopA->id, 'user_id' => $multiStaff->id], ['role' => 'support_staff', 'is_active' => true]);

        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopA->id],
            ['assistant_name' => 'Lumiere AI', 'tone' => 'friendly_professional', 'is_enabled' => true]
        );

        // 4. Shop B: Aura Atelier
        $shopB = Tenant::firstOrCreate(
            ['slug' => 'aura-atelier'],
            [
                'name' => 'Aura Atelier',
                'contact_email' => 'hello@aura.test',
                'description' => 'Minimalist everyday leather goods and lifestyle accessories.',
                'status' => 'active',
            ]
        );

        $adminB = User::firstOrCreate(
            ['email' => 'admin@aura.test'],
            ['name' => 'Aura Admin', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        TenantMembership::firstOrCreate(['tenant_id' => $shopB->id, 'user_id' => $adminB->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopB->id, 'user_id' => $multiStaff->id], ['role' => 'support_staff', 'is_active' => true]);

        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopB->id],
            ['assistant_name' => 'Aura Concierge AI', 'tone' => 'warm_consultative', 'is_enabled' => true]
        );

        // 5. Same email customer@gmail.com registered independently in Shop A and Shop B with DIFFERENT passwords
        $custAccountA = CustomerAccount::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopA->id, 'email' => 'customer@gmail.com'],
            ['name' => 'Minh Anh (Lumiere)', 'password' => 'password_lumiere', 'is_active' => true, 'email_verified_at' => now()]
        );
        $profileA = CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopA->id, 'customer_account_id' => $custAccountA->id],
            ['full_name' => 'Minh Anh', 'phone' => '0901111111', 'default_address' => '12 Nguyen Hue, Q1, TP.HCM']
        );

        $custAccountB = CustomerAccount::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopB->id, 'email' => 'customer@gmail.com'],
            ['name' => 'Minh Anh (Aura)', 'password' => 'password_aura', 'is_active' => true, 'email_verified_at' => now()]
        );
        $profileB = CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopB->id, 'customer_account_id' => $custAccountB->id],
            ['full_name' => 'Minh Anh', 'phone' => '0902222222', 'default_address' => '88 Ly Thuong Kiet, Hoan Kiem, Ha Noi']
        );

        // 6. Seed Catalog, KB, Orders, Conversations, Messages & Tickets for Shop A
        $this->seedShopData($shopA, $profileA, $custAccountA, $multiStaff, [
            'cat_name' => 'Serums',
            'cat_slug' => 'serums',
            'prod_name' => 'Botanical Vitamin C Serum',
            'prod_slug' => 'botanical-vitamin-c-serum',
            'sku' => 'LUM-VITC-30',
            'var_name' => '30ml Dropper',
            'price' => 420000,
            'kb_title' => 'Lumiere Shipping & 14-Day Return Policy',
            'kb_content' => 'Lumiere Skincare ships nationwide in 2-3 business days. Free shipping for orders above 500,000 VND. Unopened products may be returned within 14 days.',
            'order_number' => 'ORD-LUM-1001',
            'ticket_number' => 'TKT-LUM-1001',
            'conv_subject' => 'Delivery time inquiry',
            'cust_msg' => 'Shop ơi đơn ORD-LUM-1001 khi nào giao ạ?',
            'ai_msg' => 'Đơn hàng ORD-LUM-1001 của bạn đang ở trạng thái đang giao và dự kiến tới trong 2-3 ngày làm việc.',
        ]);

        // 7. Seed Catalog, KB, Orders, Conversations, Messages & Tickets for Shop B
        $this->seedShopData($shopB, $profileB, $custAccountB, $multiStaff, [
            'cat_name' => 'Leather Bags',
            'cat_slug' => 'leather-bags',
            'prod_name' => 'Everyday Crossbody Bag',
            'prod_slug' => 'everyday-crossbody-bag',
            'sku' => 'AUR-BAG-BLK',
            'var_name' => 'Matte Black',
            'price' => 1250000,
            'kb_title' => 'Aura Warranty & Care Guide',
            'kb_content' => 'Aura Atelier provides a 12-month stitching and hardware warranty on all leather goods. Avoid direct moisture and store in the included dust bag.',
            'order_number' => 'ORD-AUR-2001',
            'ticket_number' => 'TKT-AUR-2001',
            'conv_subject' => 'Leather warranty question',
            'cust_msg' => 'Túi đeo chéo Aura bảo hành bao lâu vậy shop?',
            'ai_msg' => 'Aura Atelier bảo hành đường chỉ và phụ kiện kim loại trong 12 tháng cho tất cả sản phẩm da.',
        ]);
    }

    private function seedShopData(
        Tenant $shop,
        CustomerProfile $profile,
        CustomerAccount $account,
        User $staff,
        array $data
    ): void {
        $cat = Category::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'slug' => $data['cat_slug']],
            ['name' => $data['cat_name'], 'is_active' => true]
        );

        $product = Product::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'slug' => $data['prod_slug']],
            [
                'category_id' => $cat->id,
                'name' => $data['prod_name'],
                'short_description' => $data['prod_name'] . ' — D2C flagship item.',
                'description' => $data['kb_content'],
                'is_active' => true,
            ]
        );

        $variant = ProductVariant::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'sku' => $data['sku']],
            ['product_id' => $product->id, 'name' => $data['var_name'], 'price' => $data['price'], 'stock_qty' => 25, 'is_active' => true]
        );

        $kbCat = KnowledgeCategory::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'slug' => 'policies'],
            ['name' => 'Policies']
        );

        $doc = KnowledgeDocument::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'title' => $data['kb_title']],
            [
                'knowledge_category_id' => $kbCat->id,
                'source_type' => 'manual',
                'raw_content' => $data['kb_content'],
                'status' => 'published',
                'is_published' => true,
                'last_indexed_at' => now(),
            ]
        );

        KnowledgeChunk::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'knowledge_document_id' => $doc->id, 'chunk_index' => 0],
            ['title' => $doc->title, 'content' => $doc->raw_content, 'is_published' => true]
        );

        $order = Order::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'order_number' => $data['order_number']],
            [
                'customer_profile_id' => $profile->id,
                'status' => 'shipping',
                'payment_method' => 'cod',
                'total_amount' => $data['price'],
                'shipping_name' => $profile->full_name,
                'shipping_phone' => $profile->phone ?? '0900000000',
                'shipping_address' => $profile->default_address ?? 'Vietnam',
                'placed_at' => now(),
            ]
        );

        if ($order->items()->count() === 0) {
            OrderItem::withoutGlobalScope('tenant')->create([
                'tenant_id' => $shop->id,
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'variant_name' => $variant->name,
                'sku' => $variant->sku,
                'unit_price' => $variant->price,
                'quantity' => 1,
                'subtotal' => $variant->price,
                'created_at' => now(),
            ]);
        }

        $conv = Conversation::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'customer_profile_id' => $profile->id, 'subject' => $data['conv_subject']],
            ['status' => 'ai_active', 'last_message_at' => now()]
        );

        if ($conv->messages()->count() === 0) {
            Message::withoutGlobalScope('tenant')->create([
                'tenant_id' => $shop->id,
                'conversation_id' => $conv->id,
                'sender_type' => 'customer',
                'sender_customer_account_id' => $account->id,
                'body' => $data['cust_msg'],
                'created_at' => now(),
            ]);
            Message::withoutGlobalScope('tenant')->create([
                'tenant_id' => $shop->id,
                'conversation_id' => $conv->id,
                'sender_type' => 'ai',
                'body' => $data['ai_msg'],
                'created_at' => now(),
            ]);
        }

        Ticket::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shop->id, 'ticket_number' => $data['ticket_number']],
            [
                'customer_profile_id' => $profile->id,
                'conversation_id' => $conv->id,
                'order_id' => $order->id,
                'assigned_staff_id' => $staff->id,
                'subject' => 'Sample support ticket for ' . $shop->name,
                'category' => 'order_support',
                'priority' => 'medium',
                'status' => 'open',
                'description' => 'Sample ticket seeded for multi-tenant isolation testing.',
            ]
        );
    }
}
