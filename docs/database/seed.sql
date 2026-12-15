-- D2C Support demo seed data
-- Target database: d2c_support
-- Import manually with MySQL after migrations/schema already exist.
-- Demo password for all accounts below: Password123!

USE `d2c_support`;

INSERT IGNORE INTO `users` (`name`, `email`, `password`, `is_super_admin`, `is_active`, `created_at`, `updated_at`) VALUES
('Platform Super Admin', 'superadmin@d2csupport.test', '$2y$12$biyCYwkoNhqKhqSubSwub.FXHr2iYaQsw4.y4Lh2AB8qhqn8fKtlW', 1, 1, NOW(), NOW()),
('Lumiere Admin', 'admin@lumiere.test', '$2y$12$biyCYwkoNhqKhqSubSwub.FXHr2iYaQsw4.y4Lh2AB8qhqn8fKtlW', 0, 1, NOW(), NOW()),
('Lumiere Support Staff', 'staff@lumiere.test', '$2y$12$biyCYwkoNhqKhqSubSwub.FXHr2iYaQsw4.y4Lh2AB8qhqn8fKtlW', 0, 1, NOW(), NOW()),
('Minh Anh', 'customer@example.test', '$2y$12$biyCYwkoNhqKhqSubSwub.FXHr2iYaQsw4.y4Lh2AB8qhqn8fKtlW', 0, 1, NOW(), NOW());

INSERT IGNORE INTO `tenants` (`name`, `slug`, `contact_email`, `description`, `status`, `created_at`, `updated_at`) VALUES
('Lumiere Skincare', 'lumiere-skincare', 'support@lumiere.test', 'Clean botanical skincare crafted directly for consumers.', 'active', NOW(), NOW());

INSERT IGNORE INTO `tenant_user_memberships` (`tenant_id`, `user_id`, `role`, `is_active`, `joined_at`, `created_at`, `updated_at`)
SELECT t.id, u.id, 'tenant_admin', 1, NOW(), NOW(), NOW()
FROM `tenants` t JOIN `users` u ON u.email = 'admin@lumiere.test'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `tenant_user_memberships` (`tenant_id`, `user_id`, `role`, `is_active`, `joined_at`, `created_at`, `updated_at`)
SELECT t.id, u.id, 'support_staff', 1, NOW(), NOW(), NOW()
FROM `tenants` t JOIN `users` u ON u.email = 'staff@lumiere.test'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `customer_profiles` (`tenant_id`, `user_id`, `full_name`, `phone`, `default_address`, `created_at`, `updated_at`)
SELECT t.id, u.id, 'Minh Anh', '0901234567', '12 Nguyen Hue, Q1, TP.HCM', NOW(), NOW()
FROM `tenants` t JOIN `users` u ON u.email = 'customer@example.test'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `ai_configurations` (`tenant_id`, `assistant_name`, `tone`, `temperature`, `max_context_messages`, `auto_handoff_enabled`, `is_enabled`, `created_at`, `updated_at`)
SELECT id, 'Lumiere AI', 'friendly_professional', 0.30, 12, 1, 1, NOW(), NOW()
FROM `tenants` WHERE slug = 'lumiere-skincare';

INSERT IGNORE INTO `categories` (`tenant_id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT id, 'Serums', 'serums', NULL, 1, NOW(), NOW()
FROM `tenants` WHERE slug = 'lumiere-skincare';

INSERT IGNORE INTO `products` (`tenant_id`, `category_id`, `name`, `slug`, `short_description`, `description`, `is_active`, `created_at`, `updated_at`)
SELECT t.id, c.id, 'Botanical Vitamin C Serum', 'botanical-vitamin-c-serum',
       '15% L-Ascorbic Acid brightening serum for daily glow.',
       'Formulated without parabens or synthetic fragrance.', 1, NOW(), NOW()
FROM `tenants` t
JOIN `categories` c ON c.tenant_id = t.id AND c.slug = 'serums'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `product_variants` (`tenant_id`, `product_id`, `sku`, `name`, `price`, `stock_qty`, `is_active`, `created_at`, `updated_at`)
SELECT t.id, p.id, 'LUM-VITC-30', '30ml Dropper', 420000.00, 25, 1, NOW(), NOW()
FROM `tenants` t
JOIN `products` p ON p.tenant_id = t.id AND p.slug = 'botanical-vitamin-c-serum'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `knowledge_categories` (`tenant_id`, `name`, `slug`, `created_at`, `updated_at`)
SELECT id, 'Shipping & Returns', 'shipping-returns', NOW(), NOW()
FROM `tenants` WHERE slug = 'lumiere-skincare';

INSERT IGNORE INTO `knowledge_documents` (`tenant_id`, `knowledge_category_id`, `title`, `source_type`, `raw_content`, `status`, `is_published`, `last_indexed_at`, `created_at`, `updated_at`)
SELECT t.id, k.id, 'Shipping & 14-Day Return Policy', 'manual',
       'Lumiere Skincare ships nationwide in 2-3 business days. Free shipping for orders above 500,000 VND. Customers can return unopened products within 14 days.',
       'published', 1, NOW(), NOW(), NOW()
FROM `tenants` t
JOIN `knowledge_categories` k ON k.tenant_id = t.id AND k.slug = 'shipping-returns'
WHERE t.slug = 'lumiere-skincare';

INSERT IGNORE INTO `knowledge_chunks` (`tenant_id`, `knowledge_document_id`, `chunk_index`, `title`, `content`, `is_published`, `created_at`)
SELECT d.tenant_id, d.id, 0, d.title, d.raw_content, 1, NOW()
FROM `knowledge_documents` d
WHERE d.title = 'Shipping & 14-Day Return Policy' AND d.tenant_id = (SELECT id FROM `tenants` WHERE slug = 'lumiere-skincare');
