# D2C AI Customer Support SaaS — MVP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a production-ready, multi-tenant AI Customer Support SaaS platform for D2C businesses using Laravel Modular Monolith, Blade + Alpine.js + Tailwind CSS, MySQL, and OpenRouter.

**Architecture:** Shared-database multi-tenancy (`tenant_id` on all business tables) enforced by `TenantContext`, `BelongsToTenant` global scope, and Laravel Policies. Customers use a single global `users` account across `/t/{tenant_slug}` storefronts with isolated `customer_profiles`. AI runs through a dedicated `AiOrchestrator` module with MySQL `FULLTEXT` RAG and server-authorized tool calling.

**Tech Stack:** PHP 8.2.29, Laravel 11/12, MySQL 8 (Laragon), Laravel Blade, Tailwind CSS, Alpine.js, OpenRouter API, PHPUnit/Pest, Playwright (E2E).

**Specs:**
- [PRD.md](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/product/PRD.md)
- [ARCHITECTURE.md](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/architecture/ARCHITECTURE.md)
- [DATABASE.md](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/database/DATABASE.md)
- [DESIGN.md](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/design/DESIGN.md)
- [schema.sql](file:///E:/Tai_lieu/HK1_2026-2027/Ai_product/D2C_support/docs/architecture/schema.sql)

## Global Constraints
- PHP 8.2.29 / Composer 2.8.4 / Windows Laragon / MySQL 8.
- Server-rendered Laravel Blade only (no React, Vue, Angular, or separate SPA).
- OpenRouter credentials only in `.env` (`OPENROUTER_API_KEY`, `OPENROUTER_BASE_URL`, `OPENROUTER_MODEL`, `OPENROUTER_TIMEOUT`); never hardcoded or in `.env.example`.
- Never trust client-supplied `tenant_id`; never allow LLM to execute raw SQL or bypass backend ownership checks.
- Follow TDD (RED → GREEN → REFACTOR) for every task.

## Review Focus (Critical Failure Modes to Pin with Tests)
1. **Cross-Tenant IDOR:** Staff or Customer of Tenant A attempts to view/edit/delete orders, products, KB docs, conversations, or tickets of Tenant B (via URL ID tampering or forged `tenant_id` input) → must return `403` or `404`.
2. **LLM Tool-Call Argument Tampering / Prompt Injection:** LLM passes another customer's `order_number` or `customer_profile_id` to `get_order_status` → `ToolExecutor` must ignore/override with server `TenantContext` + `CustomerProfile` and deny access.
3. **OpenRouter Outage / Rate Limit / Unsupported Tools:** OpenRouter returns `500`, `429`, or times out → `OpenRouterClient` catches cleanly, logs `ai_runs` as `failed`, and `HumanHandoffService` transitions conversation to `waiting_human` with a polite fallback message.
4. **Suspended Tenant Access:** Tenant is suspended by Platform Super Admin → customer storefront `/t/{slug}` and workspace `/workspace/*` block new orders and AI chat requests gracefully.
5. **Concurrent Stock Decrement on COD Checkout:** Two customers order the last item in stock simultaneously → `DB::transaction` + `lockForUpdate()` prevents negative `stock_qty` and returns a clean validation error.

---

### Task 1: Laravel Scaffolding, Config & Database Alignment

**Files:**
- Create: Laravel project files via `composer create-project laravel/laravel` (preserving `docs/`, `README.md`, `PRODUCT.md`, `.git`)
- Create: `config/ai.php`, `database/migrations/*` (matching `docs/architecture/schema.sql` for test runner `RefreshDatabase` / MySQL parity)
- Modify: `.env.example`, `phpunit.xml`
- Test: `tests/Feature/HealthCheckTest.php`

**Interfaces:**
- Produces: Working Laravel app, `config('ai.*')`, `d2c_support` DB connection, passing PHPUnit baseline.

- [ ] **Step 1:** Scaffold Laravel in a temp subfolder or directly while preserving `docs/`, `PRODUCT.md`, `README.md`, `.git`.
- [ ] **Step 2:** Create `config/ai.php` reading `OPENROUTER_API_KEY`, `OPENROUTER_BASE_URL`, `OPENROUTER_MODEL`, `OPENROUTER_TIMEOUT`, `OPENROUTER_SUPPORTS_TOOLS`. Update `.env.example` (no real keys).
- [ ] **Step 3:** Create Laravel migrations mirroring `docs/architecture/schema.sql` so automated tests (`phpunit`) and Laragon MySQL stay 100% synchronized.
- [ ] **Step 4:** Write `tests/Feature/HealthCheckTest.php` verifying `/` returns `200` and DB connection works. Run `php artisan test` → PASS.

---

### Task 2: Tenant Context, `BelongsToTenant` Scope & Isolation Middleware

**Files:**
- Create: `app/Support/Tenancy/TenantContext.php`
- Create: `app/Models/Concerns/BelongsToTenant.php`
- Create: `app/Models/Tenant.php`, `app/Models/TenantMembership.php`
- Create: `app/Http/Middleware/ResolveWorkspaceTenant.php`, `app/Http/Middleware/ResolveStorefrontTenant.php`
- Test: `tests/Unit/TenantContextTest.php`, `tests/Feature/Tenancy/TenantIsolationTest.php`

**Interfaces:**
- Consumes: `tenants`, `tenant_user_memberships`
- Produces: `TenantContext::getTenant()`, `TenantContext::setTenant(?Tenant)`, `BelongsToTenant` trait.

- [ ] **Step 1 (RED):** Write `TenantIsolationTest` asserting that setting `TenantContext` to Tenant A hides Tenant B records on `BelongsToTenant` models, and that suspended tenants return `403` on `/t/{slug}`.
- [ ] **Step 2:** Run `php artisan test --filter=TenantIsolationTest` → FAIL.
- [ ] **Step 3 (GREEN):** Implement `TenantContext`, `BelongsToTenant`, and both middlewares (`ResolveWorkspaceTenant` reads `active_tenant_id` from session + verifies `tenant_user_memberships`; `ResolveStorefrontTenant` binds `{tenant:slug}` and checks `status === 'active'`).
- [ ] **Step 4:** Run `php artisan test --filter=TenantIsolationTest` → PASS.

---

### Task 3: Authentication, Business Onboarding & RBAC

**Files:**
- Create: `app/Http/Controllers/Auth/LoginController.php`, `RegisterController.php`, `BusinessOnboardingController.php`
- Create: `app/Services/Tenant/TenantOnboardingService.php`, `StaffManagementService.php`
- Create: `app/Http/Middleware/EnsureSuperAdmin.php`, `EnsureTenantRole.php`
- Create: `resources/views/auth/*`, `resources/views/components/layouts/*`
- Test: `tests/Feature/Auth/OnboardingAndRbacTest.php`

**Interfaces:**
- Produces: `POST /register-business` (creates `User` + `Tenant` + `TenantMembership(tenant_admin)` + default `AiConfiguration` in `DB::transaction`).

- [ ] **Step 1 (RED):** Write `OnboardingAndRbacTest` covering: business registration creates workspace + default AI config; `support_staff` cannot access `/workspace/staff` or `/workspace/ai-settings`; non-super-admin cannot access `/platform/*`.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement auth controllers, `TenantOnboardingService`, role middlewares, and Blade auth views using `DESIGN.md` tokens.
- [ ] **Step 4:** Run test → PASS.

---

### Task 4: Platform Super Admin Module

**Files:**
- Create: `app/Http/Controllers/Platform/DashboardController.php`, `TenantController.php`
- Create: `app/Services/Analytics/PlatformAnalyticsService.php`
- Create: `resources/views/platform/dashboard.blade.php`, `resources/views/platform/tenants/index.blade.php`, `show.blade.php`
- Test: `tests/Feature/Platform/PlatformTenantManagementTest.php`

- [ ] **Step 1 (RED):** Write tests for Super Admin listing tenants, suspending/activating a tenant (with `audit_logs` entry), and denying access to regular users.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement controllers, `PlatformAnalyticsService`, and Blade views.
- [ ] **Step 4:** Run test → PASS.

---

### Task 5: Commerce — Categories, Products, Variants & Storefront Catalog

**Files:**
- Create: `app/Models/Category.php`, `Product.php`, `ProductVariant.php`, `ProductImage.php`
- Create: `app/Policies/ProductPolicy.php`, `CategoryPolicy.php`
- Create: `app/Services/Catalog/ProductService.php`
- Create: `app/Http/Controllers/Workspace/CategoryController.php`, `ProductController.php`
- Create: `app/Http/Controllers/Storefront/CatalogController.php`
- Create: `resources/views/workspace/products/*`, `resources/views/storefront/catalog/*`
- Test: `tests/Feature/Catalog/ProductManagementAndIsolationTest.php`

- [ ] **Step 1 (RED):** Write tests for Tenant Admin CRUD of products/variants, image upload validation, cross-tenant product edit returning `403`/`404`, and storefront search returning only active products of `{tenant_slug}`.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement models, policies, `ProductService`, controllers, and Blade views (with Alpine.js variant selector on storefront).
- [ ] **Step 4:** Run test → PASS.

---

### Task 6: Customer Profiles, Session Cart & COD Order Workflow

**Files:**
- Create: `app/Models/CustomerProfile.php`, `Order.php`, `OrderItem.php`
- Create: `app/Policies/OrderPolicy.php`
- Create: `app/Services/Customer/CustomerProfileService.php`
- Create: `app/Services/Order/CartService.php`, `OrderService.php`
- Create: `app/Http/Controllers/Storefront/CartController.php`, `CheckoutController.php`, `OrderController.php`
- Create: `app/Http/Controllers/Workspace/OrderController.php`, `CustomerController.php`
- Test: `tests/Feature/Order/CheckoutAndIsolationTest.php`

- [ ] **Step 1 (RED):** Write tests for: adding variant to tenant-scoped cart, placing COD order decrements `stock_qty` inside transaction, prevents negative stock, auto-creates `CustomerProfile` for `(tenant_id, user_id)`, and Customer A cannot view Customer B's order or orders from another tenant.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement `CustomerProfileService`, `CartService`, `OrderService` (`lockForUpdate()`), policies, controllers, and Blade views.
- [ ] **Step 4:** Run test → PASS.

---

### Task 7: Knowledge Base & MySQL FULLTEXT Retrieval

**Files:**
- Create: `app/Models/KnowledgeCategory.php`, `KnowledgeDocument.php`, `KnowledgeChunk.php`
- Create: `app/Services/Knowledge/TextExtractionService.php`, `ChunkingService.php`, `KnowledgeRetrievalService.php`
- Create: `app/Http/Controllers/Workspace/KnowledgeDocumentController.php`
- Create: `resources/views/workspace/knowledge/*`
- Test: `tests/Unit/Knowledge/ChunkingServiceTest.php`, `tests/Feature/Knowledge/KnowledgeRetrievalIsolationTest.php`

- [ ] **Step 1 (RED):** Write tests for chunking, publishing/re-indexing a KB document, `.txt`/`.md` upload extraction, and `KnowledgeRetrievalService::search(tenantId, query)` never returning unpublished docs or another tenant's chunks.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement extraction (including `smalot/pdfparser` if needed for `.pdf`, or clean fallback), chunking, MySQL `FULLTEXT` + `LIKE` fallback retrieval, and workspace KB Blade UI.
- [ ] **Step 4:** Run test → PASS.

---

### Task 8: OpenRouter Client, Tool Registry & AI Orchestrator

**Files:**
- Create: `app/Models/AiConfiguration.php`, `AiRun.php`, `AiToolCall.php`, `AiUsageLog.php`
- Create: `app/Services/AI/OpenRouterClient.php`, `PromptManager.php`, `ContextBuilder.php`, `ToolRegistry.php`, `ToolExecutor.php`, `HumanHandoffService.php`, `AiUsageLogger.php`, `AiOrchestrator.php`
- Test: `tests/Unit/AI/ToolExecutorSecurityTest.php`, `tests/Feature/AI/AiOrchestratorTest.php`

**Interfaces:**
- Consumes: `KnowledgeRetrievalService`, `ProductService`, `OrderService`, `TicketService`
- Produces: `AiOrchestrator::handleCustomerMessage(Conversation $conversation, Message $customerMessage): void`

- [ ] **Step 1 (RED):** Write tests using `Http::fake()`:
  - Normal KB-grounded reply logs `ai_runs` + `ai_usage_logs`.
  - Tool call `get_order_status` executes strictly with server `tenant_id` & `customer_profile_id` (ignores spoofed IDs).
  - OpenRouter 500/timeout triggers `HumanHandoffService` (`status = waiting_human`) and saves fallback message.
  - Explicit "gặp nhân viên" / "human" request triggers deterministic handoff.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement all AI services cleanly without putting any AI logic in controllers.
- [ ] **Step 4:** Run test → PASS.

---

### Task 9: Customer AI Chat & AJAX Polling

**Files:**
- Create: `app/Models/Conversation.php`, `Message.php`
- Create: `app/Policies/ConversationPolicy.php`
- Create: `app/Services/Support/ConversationService.php`
- Create: `app/Jobs/ProcessAiReplyJob.php`
- Create: `app/Http/Controllers/Storefront/ChatController.php`
- Create: `resources/views/storefront/chat/index.blade.php`
- Test: `tests/Feature/Chat/CustomerChatPollingTest.php`

- [ ] **Step 1 (RED):** Write tests for starting a conversation under `/t/{slug}/chat`, posting a message (`POST`), polling `GET .../messages?after_id=X`, requesting human handoff, and verifying Customer B cannot read Customer A's conversation.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement `ConversationService`, `ProcessAiReplyJob` (re-binding `TenantContext`), `ChatController`, and Blade + Fetch polling UI.
- [ ] **Step 4:** Run test → PASS.

---

### Task 10: Staff Support Inbox, Tickets & Tenant Dashboard

**Files:**
- Create: `app/Models/Ticket.php`, `TicketMessage.php`
- Create: `app/Policies/TicketPolicy.php`
- Create: `app/Services/Support/TicketService.php`, `app/Services/Analytics/TenantAnalyticsService.php`
- Create: `app/Http/Controllers/Workspace/InboxController.php`, `TicketController.php`, `DashboardController.php`, `AiSettingsController.php`, `StaffController.php`
- Create: `resources/views/workspace/inbox/index.blade.php`, `resources/views/workspace/tickets/*`, `resources/views/workspace/dashboard.blade.php`
- Test: `tests/Feature/Support/StaffInboxAndTicketTest.php`

- [ ] **Step 1 (RED):** Write tests for staff taking over a `waiting_human` conversation, replying (`sender_type = staff`), creating a linked ticket, adding an internal note (hidden from customer), and Tenant Dashboard returning real aggregated counts.
- [ ] **Step 2:** Run test → FAIL.
- [ ] **Step 3 (GREEN):** Implement 3-pane Inbox UI (with 2.5s Fetch polling), Ticket CRUD, `TenantAnalyticsService`, and AI Settings/Staff pages.
- [ ] **Step 4:** Run test → PASS.

---

### Task 11: Seeders, E2E Workflow Verification & Impeccable Audit/Polish

**Files:**
- Create: `database/seeders/DemoSaaSSeeder.php` (2 demo tenants, products, KB docs, sample customer & orders)
- Create: `tests/e2e/d2c-support-flow.spec.js` (Playwright E2E covering full user journey)
- Modify: Blade views based on Impeccable `/critique`, `/audit`, `/polish`

- [ ] **Step 1:** Run full PHPUnit suite (`php artisan test`) and confirm 100% pass.
- [ ] **Step 2:** Run Playwright E2E test against Laragon / local server covering: Business register → Create product & KB → Customer order & AI chat → Handoff → Staff reply & ticket → Cross-tenant denial.
- [ ] **Step 3:** Run Impeccable `critique`, `audit`, and `polish` on rendered Blade pages, fix any accessibility/layout/contrast findings, and re-verify.

