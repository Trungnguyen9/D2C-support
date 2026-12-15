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

        // 2. Shop A: Lumiere Skincare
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

        $staffA = User::firstOrCreate(
            ['email' => 'staff@lumiere.test'],
            ['name' => 'Lumiere Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffA2 = User::firstOrCreate(
            ['email' => 'staff2@lumiere.test'],
            ['name' => 'Lumiere Support Staff 2', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        TenantMembership::firstOrCreate(['tenant_id' => $shopA->id, 'user_id' => $adminA->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopA->id, 'user_id' => $staffA->id], ['role' => 'support_staff', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopA->id, 'user_id' => $staffA2->id], ['role' => 'support_staff', 'is_active' => true]);

        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopA->id],
            ['assistant_name' => 'Lumiere AI', 'tone' => 'friendly_professional', 'is_enabled' => true]
        );

        // 3. Shop B: Aura Atelier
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

        $staffB = User::firstOrCreate(
            ['email' => 'staff@aura.test'],
            ['name' => 'Aura Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffB2 = User::firstOrCreate(
            ['email' => 'staff2@aura.test'],
            ['name' => 'Aura Support Staff 2', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );

        TenantMembership::firstOrCreate(['tenant_id' => $shopB->id, 'user_id' => $adminB->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopB->id, 'user_id' => $staffB->id], ['role' => 'support_staff', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopB->id, 'user_id' => $staffB2->id], ['role' => 'support_staff', 'is_active' => true]);

        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopB->id],
            ['assistant_name' => 'Aura Concierge AI', 'tone' => 'warm_consultative', 'is_enabled' => true]
        );

        // 4. Shop C: Terra Botanics
        $shopC = Tenant::firstOrCreate(
            ['slug' => 'terra-botanics'],
            [
                'name' => 'Terra Botanics',
                'contact_email' => 'hello@terra.test',
                'description' => 'Plant-based body care made with thoughtfully sourced ingredients.',
                'status' => 'active',
            ]
        );
        $adminC = User::firstOrCreate(
            ['email' => 'admin@terra.test'],
            ['name' => 'Terra Botanics Admin', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffC = User::firstOrCreate(
            ['email' => 'staff@terra.test'],
            ['name' => 'Terra Botanics Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffC2 = User::firstOrCreate(
            ['email' => 'staff2@terra.test'],
            ['name' => 'Terra Botanics Support Staff 2', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        TenantMembership::firstOrCreate(['tenant_id' => $shopC->id, 'user_id' => $adminC->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopC->id, 'user_id' => $staffC->id], ['role' => 'support_staff', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopC->id, 'user_id' => $staffC2->id], ['role' => 'support_staff', 'is_active' => true]);
        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopC->id],
            ['assistant_name' => 'Terra Care Assistant', 'tone' => 'warm_educational', 'is_enabled' => true]
        );

        // 5. Shop D: Urban Nest
        $shopD = Tenant::firstOrCreate(
            ['slug' => 'urban-nest'],
            [
                'name' => 'Urban Nest',
                'contact_email' => 'hello@urbannest.test',
                'description' => 'Functional home essentials designed for modern urban living.',
                'status' => 'active',
            ]
        );
        $adminD = User::firstOrCreate(
            ['email' => 'admin@urbannest.test'],
            ['name' => 'Urban Nest Admin', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffD = User::firstOrCreate(
            ['email' => 'staff@urbannest.test'],
            ['name' => 'Urban Nest Support Staff', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        $staffD2 = User::firstOrCreate(
            ['email' => 'staff2@urbannest.test'],
            ['name' => 'Urban Nest Support Staff 2', 'password' => 'Password123!', 'is_super_admin' => false, 'is_active' => true]
        );
        TenantMembership::firstOrCreate(['tenant_id' => $shopD->id, 'user_id' => $adminD->id], ['role' => 'tenant_admin', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopD->id, 'user_id' => $staffD->id], ['role' => 'support_staff', 'is_active' => true]);
        TenantMembership::firstOrCreate(['tenant_id' => $shopD->id, 'user_id' => $staffD2->id], ['role' => 'support_staff', 'is_active' => true]);
        AiConfiguration::firstOrCreate(
            ['tenant_id' => $shopD->id],
            ['assistant_name' => 'Urban Nest Helper', 'tone' => 'friendly_practical', 'is_enabled' => true]
        );

        // 6. Seed one isolated demo customer account for each shop.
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

        $custAccountC = CustomerAccount::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopC->id, 'email' => 'customer@terra.test'],
            ['name' => 'Mai Phuong (Terra)', 'password' => 'Password123!', 'is_active' => true, 'email_verified_at' => now()]
        );
        $profileC = CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopC->id, 'customer_account_id' => $custAccountC->id],
            ['full_name' => 'Mai Phuong', 'phone' => '0903333333', 'default_address' => '25 Le Van Sy, Phu Nhuan, TP.HCM']
        );

        $custAccountD = CustomerAccount::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopD->id, 'email' => 'customer@urbannest.test'],
            ['name' => 'Hoang Nam (Urban Nest)', 'password' => 'Password123!', 'is_active' => true, 'email_verified_at' => now()]
        );
        $profileD = CustomerProfile::withoutGlobalScope('tenant')->firstOrCreate(
            ['tenant_id' => $shopD->id, 'customer_account_id' => $custAccountD->id],
            ['full_name' => 'Hoang Nam', 'phone' => '0904444444', 'default_address' => '18 Nguyen Van Cu, Long Bien, Ha Noi']
        );

        // 7. Seed Catalog, KB, Orders, Conversations, Messages & Tickets for all shops.
        $this->seedShopData($shopA, $profileA, $custAccountA, $staffA, [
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
            'additional_products' => [
                ['name' => 'Rose Hydrating Serum', 'slug' => 'rose-hydrating-serum', 'sku' => 'LUM-ROSE-30', 'variant_name' => '30ml Dropper', 'price' => 390000],
                ['name' => 'Gentle Daily Cleanser', 'slug' => 'gentle-daily-cleanser', 'sku' => 'LUM-CLEAN-150', 'variant_name' => '150ml Bottle', 'price' => 280000],
                ['name' => 'Barrier Repair Moisturizer', 'slug' => 'barrier-repair-moisturizer', 'sku' => 'LUM-BARRIER-50', 'variant_name' => '50ml Jar', 'price' => 460000],
                ['name' => 'Mineral Sunscreen SPF 50', 'slug' => 'mineral-sunscreen-spf-50', 'sku' => 'LUM-SUN-50', 'variant_name' => '50ml Tube', 'price' => 350000],
            ],
        ]);

        $this->seedShopData($shopB, $profileB, $custAccountB, $staffB, [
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
            'additional_products' => [
                ['name' => 'Classic Leather Tote', 'slug' => 'classic-leather-tote', 'sku' => 'AUR-TOTE-TAN', 'variant_name' => 'Warm Tan', 'price' => 1890000],
                ['name' => 'Compact Card Holder', 'slug' => 'compact-card-holder', 'sku' => 'AUR-CARD-BRN', 'variant_name' => 'Chestnut Brown', 'price' => 490000],
                ['name' => 'Everyday Leather Wallet', 'slug' => 'everyday-leather-wallet', 'sku' => 'AUR-WALLET-BLK', 'variant_name' => 'Matte Black', 'price' => 790000],
                ['name' => 'Canvas Weekend Duffle', 'slug' => 'canvas-weekend-duffle', 'sku' => 'AUR-DUFFLE-OLV', 'variant_name' => 'Olive', 'price' => 1590000],
            ],
        ]);

        $this->seedShopData($shopC, $profileC, $custAccountC, $staffC, [
            'cat_name' => 'Body Care',
            'cat_slug' => 'body-care',
            'prod_name' => 'Citrus Botanical Body Wash',
            'prod_slug' => 'citrus-botanical-body-wash',
            'sku' => 'TER-BODYWASH-300',
            'var_name' => '300ml Bottle',
            'price' => 320000,
            'kb_title' => 'Terra Botanics Ingredients & Shipping Guide',
            'kb_content' => 'Terra Botanics uses plant-derived ingredients and ships nationwide in 2-4 business days. Store products away from direct sunlight and discontinue use if irritation occurs.',
            'order_number' => 'ORD-TER-3001',
            'ticket_number' => 'TKT-TER-3001',
            'conv_subject' => 'Ingredient and delivery inquiry',
            'cust_msg' => 'Sản phẩm Terra có giao hàng toàn quốc không shop?',
            'ai_msg' => 'Terra Botanics giao hàng toàn quốc trong khoảng 2-4 ngày làm việc ạ.',
            'additional_products' => [
                ['name' => 'Lavender Body Lotion', 'slug' => 'lavender-body-lotion', 'sku' => 'TER-LOTION-250', 'variant_name' => '250ml Bottle', 'price' => 360000],
                ['name' => 'Coconut Sugar Body Scrub', 'slug' => 'coconut-sugar-body-scrub', 'sku' => 'TER-SCRUB-200', 'variant_name' => '200g Jar', 'price' => 290000],
                ['name' => 'Herbal Hand Cream', 'slug' => 'herbal-hand-cream', 'sku' => 'TER-HAND-50', 'variant_name' => '50ml Tube', 'price' => 180000],
                ['name' => 'Oat Milk Bath Soak', 'slug' => 'oat-milk-bath-soak', 'sku' => 'TER-BATH-400', 'variant_name' => '400g Pouch', 'price' => 250000],
            ],
        ]);

        $this->seedShopData($shopD, $profileD, $custAccountD, $staffD, [
            'cat_name' => 'Home Essentials',
            'cat_slug' => 'home-essentials',
            'prod_name' => 'Woven Storage Basket',
            'prod_slug' => 'woven-storage-basket',
            'sku' => 'URN-BASKET-NAT',
            'var_name' => 'Natural Medium',
            'price' => 450000,
            'kb_title' => 'Urban Nest Delivery & Product Care',
            'kb_content' => 'Urban Nest ships home essentials nationwide in 2-5 business days. Clean woven items with a dry cloth and keep wooden products away from prolonged moisture.',
            'order_number' => 'ORD-URN-4001',
            'ticket_number' => 'TKT-URN-4001',
            'conv_subject' => 'Basket size and delivery inquiry',
            'cust_msg' => 'Giỏ đựng đồ có kích thước lớn hơn không ạ?',
            'ai_msg' => 'Shop có nhiều kích thước. Bạn có thể xem thêm các lựa chọn trên trang sản phẩm nhé.',
            'additional_products' => [
                ['name' => 'Oak Desk Organizer', 'slug' => 'oak-desk-organizer', 'sku' => 'URN-DESK-OAK', 'variant_name' => 'Natural Oak', 'price' => 520000],
                ['name' => 'Linen Cushion Cover', 'slug' => 'linen-cushion-cover', 'sku' => 'URN-CUSHION-SND', 'variant_name' => 'Sand 45x45cm', 'price' => 240000],
                ['name' => 'Ceramic Table Lamp', 'slug' => 'ceramic-table-lamp', 'sku' => 'URN-LAMP-CRM', 'variant_name' => 'Cream', 'price' => 890000],
                ['name' => 'Cotton Throw Blanket', 'slug' => 'cotton-throw-blanket', 'sku' => 'URN-THROW-GRY', 'variant_name' => 'Grey 130x170cm', 'price' => 680000],
            ],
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

        foreach ($data['additional_products'] as $additionalProduct) {
            $catalogProduct = Product::withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $shop->id, 'slug' => $additionalProduct['slug']],
                [
                    'category_id' => $cat->id,
                    'name' => $additionalProduct['name'],
                    'short_description' => $additionalProduct['name'] . ' — Demo catalog item.',
                    'description' => $additionalProduct['name'] . ' from ' . $shop->name . '.',
                    'is_active' => true,
                ]
            );

            ProductVariant::withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $shop->id, 'sku' => $additionalProduct['sku']],
                [
                    'product_id' => $catalogProduct->id,
                    'name' => $additionalProduct['variant_name'],
                    'price' => $additionalProduct['price'],
                    'stock_qty' => 20,
                    'is_active' => true,
                ]
            );
        }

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
