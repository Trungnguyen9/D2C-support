# Database Design Document
## AI-Powered Customer Support Platform for D2C Businesses

**Engine:** MySQL 8.0+ (`InnoDB`, `utf8mb4_unicode_ci`)  
**SQL Script:** [schema.sql](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/architecture/schema.sql)

---

## 1. Design Principles

1. **Tenant Isolation at Schema Level:** Every tenant-owned table includes `tenant_id BIGINT UNSIGNED NOT NULL` with a foreign key to `tenants(id)` and composite indexes `(tenant_id, ...)` for query performance and isolation.
2. **Composite Uniqueness:** Business identifiers (`slug`, `sku`, `order_number`, `ticket_number`) are unique per `tenant_id`, allowing different tenants to use the same SKUs or slugs independently.
3. **Separate Staff and Customer Identity:** `users` stores global web-guard credentials, with no more than one `tenant_user_memberships` row per user. `customer_accounts` and `customer_profiles` are separately scoped to a shop.
4. **No Polymorphic Ambiguity:** Explicit nullable foreign keys (e.g., `tickets.conversation_id`, `tickets.order_id`) preserve strict referential integrity.

---

## 2. Entity Groups

### 2.1. Platform & Identity
- `users`: Global accounts (`is_super_admin` flag for Platform Super Admin).
- `tenants`: D2C business workspaces (`slug`, `name`, `status`: `active | suspended | inactive`).
- `tenant_user_memberships`: One shop membership per workspace user (`role`: `tenant_admin | support_staff`, `is_active`, unique `user_id`). Tenant Admins create Support Staff for their own shop; shared cross-shop staff accounts are unsupported. Platform Super Admin remains global through `users.is_super_admin` and does not depend on a tenant membership.
- `customer_profiles`: Tenant-scoped customer details (`tenant_id`, `customer_account_id`, `full_name`, `phone`, `default_address`, `notes`).

### 2.2. Commerce (Catalog & Orders)
- `categories`: Tenant-scoped product categories.
- `products`: Tenant-scoped products (`is_active`, `description`, `thumbnail_path`).
- `product_variants`: Variant SKU, name, price (`DECIMAL(12,2)`), `stock_qty`, `is_active`.
- `product_images`: Multiple images per product, scoped by `tenant_id`.
- `orders`: Customer orders (`order_number`, `status`: `pending | confirmed | shipping | completed | cancelled`, `payment_method`: `cod`, `total_amount`, shipping snapshot).
- `order_items`: Snapshot of variant name, SKU, unit price, quantity, subtotal.

### 2.3. Support Operations (Conversations & Tickets)
- `conversations`: Chat sessions (`customer_profile_id`, `assigned_staff_id`, `status`: `ai_active | waiting_human | human_active | closed`, `handoff_reason`, `last_message_at`).
- `messages`: Individual messages (`sender_type`: `customer | ai | staff | system`); customer messages identify `sender_customer_account_id`, staff messages use `sender_user_id`, and AI/system messages do not impersonate either account.
- `tickets`: Support tickets (`ticket_number`, `customer_profile_id`, `conversation_id`, `order_id`, `assigned_staff_id`, `category`, `priority`, `status`, `subject`, `description`).
- `ticket_messages`: Replies and internal notes (`is_internal_note` boolean) on a ticket.

### 2.4. Knowledge Base & AI Orchestration
- `knowledge_categories`: Tenant-scoped KB categories.
- `knowledge_documents`: KB articles & uploaded documents (`source_type`: `manual | txt | md | pdf`, `file_path`, `raw_content`, `status`: `draft | processing | published | failed`, `is_published`).
- `knowledge_chunks`: Chunked text with `FULLTEXT INDEX (title, content)` for fast tenant-scoped RAG retrieval.
- `ai_configurations`: One-to-one per tenant (`assistant_name`, `system_prompt`, `tone`, `temperature`, `max_context_messages`, `auto_handoff_enabled`, `is_enabled`).
- `ai_runs`: Execution trace per AI reply (`conversation_id`, `trigger_message_id`, `model`, `status`, `latency_ms`, `handoff_triggered`).
- `ai_tool_calls`: Audit log of every backend tool invoked by the AI (`tool_name`, `arguments_json`, `result_status`, `duration_ms`).
- `ai_usage_logs`: Token consumption (`prompt_tokens`, `completion_tokens`, `total_tokens`) per tenant & run.

### 2.5. Platform Infrastructure (Laravel Standard)
- `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `audit_logs`.

---

## Customer Account Architecture (Option A)

- `customer_accounts`: one independent account per `(tenant_id, email)`.
- `customer_password_reset_tokens`: composite reset scope `(tenant_id, email)` with a hashed token.
- `customer_profiles`: one profile per `(tenant_id, customer_account_id)`; no shared global customer identity.
- `messages.sender_customer_account_id`: identifies a customer sender by account, never by `sender_user_id`.
- All ownership and route lookups use `tenant_id` plus the resolved profile/account; URL IDs cannot cross a tenant boundary.

---

## Authentication Storage and Isolation

The `customer` guard uses `App\Models\CustomerAccount` through the `customers` Eloquent provider. The `TenantAwareSessionGuard` derives session and remember-me names from `TenantContext::id()`, so each shop has independent keys/cookies. Logout calls only `auth('customer')->logout()` and does not invalidate the Staff/Admin `web` session or another shop's customer session.

## Cart Storage and Ownership

- Cart data is session-backed; this MVP has no `carts` or `cart_items` tables.
- Authenticated cart keys are scoped to both `tenant_id` and `customer_account_id`. Guest cart keys are scoped to the current tenant and merge into the matching account cart during successful customer login or registration.
- Cart reads validate variants against the current tenant and active product/variant state. Existing checkout consumes the same `CartService` data and remains tenant-scoped.

