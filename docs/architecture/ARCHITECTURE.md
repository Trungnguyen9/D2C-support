# Software Architecture Document
## AI-Powered Customer Support Platform for D2C Businesses

**Version:** 1.0  
**Architecture Style:** Laravel Modular Monolith (Server-Rendered Blade + MySQL + OpenRouter)

---

## 1. High-Level Architecture

The system is built as a **Modular Monolith** within a single Laravel application. All UI surfaces (Platform Admin, Tenant Admin, Support Staff Inbox, Customer Storefront & AI Chat) are rendered server-side via **Laravel Blade**, enhanced with lightweight **Alpine.js / Fetch API** for interactive workflows (cart updates, AJAX polling for chat messages, inbox status updates).

```text
+-----------------------------------------------------------------------+
|                         HTTP / Blade Layer                            |
|  /platform/* (Super Admin)  |  /workspace/* (Admin & Staff)           |
|  /t/{tenant_slug}/* (Customer Storefront, Orders, AI Chat)            |
+-----------------------------------------------------------------------+
|                    Middleware & Security Layer                        |
|  Auth | Role/Membership Check | ResolveTenantContext | RateLimiter    |
+-----------------------------------------------------------------------+
|                     Application Services (Modules)                    |
|  IAM & Tenant | Catalog & Orders | Customers | Conversations/Tickets  |
|  Knowledge Base (RAG) | AI Orchestration (OpenRouter + Tools)         |
+-----------------------------------------------------------------------+
|                     Data & Infrastructure Layer                       |
|  MySQL 8 (Shared DB + tenant_id + FULLTEXT) | Local/Tenant Storage    |
|  Laravel Queues (Database Driver) | OpenRouter HTTPS API              |
+-----------------------------------------------------------------------+
```

---

## 2. Logical Modules & Directory Organization

To stay idiomatic to Laravel while enforcing clean modular boundaries, code is organized by domain within standard Laravel directories:

1. **Identity & Tenant Management**
   - `TenantContext` (request-scoped singleton holding the active `Tenant` and `TenantMembership`).
   - `TenantOnboardingService`, `StaffManagementService`, `PlatformTenantService`.
2. **Customer & Commerce (Catalog, Cart, Orders)**
   - Tenant Admin creates Support Staff accounts for one shop; a unique membership per `user_id` prevents shared workspace identities. Platform Super Admin remains global.
   - `CustomerProfileService` (auto-creates/resolves `customer_profiles` per `(tenant_id, customer_account_id)`).
   - `ProductService`, `CartService` (session keys scoped by tenant and authenticated customer; guest cart is merged on login), `OrderService` (transactional stock check + status state machine).
3. **Support Operations (Conversations & Tickets)**
   - `ConversationService` (lifecycle: `ai_active`, `waiting_human`, `human_active`, `closed`).
   - `TicketService` (creation, assignment, status transitions, internal notes).
4. **Knowledge Base & Retrieval**
   - `KnowledgeDocumentService` (upload validation, text extraction for `.txt`, `.md`, `.pdf`).
   - `ChunkingService` & `KnowledgeRetrievalService` (MySQL `FULLTEXT` search strictly filtered by `tenant_id` and `is_published = true`).
5. **AI Orchestration**
   - `OpenRouterClient` (HTTP client wrapper, retries, timeouts, error normalization).
   - `AiOrchestrator` (coordinates context, retrieval, tool-calling loop, response validation, handoff).
   - `PromptManager`, `ContextBuilder`, `ToolRegistry`, `ToolExecutor`, `HumanHandoffService`, `AiUsageLogger`.
6. **Analytics & Reporting**
   - `TenantAnalyticsService`, `PlatformAnalyticsService` (aggregated queries strictly from real DB records).

---

## 3. Multi-Tenant Isolation Strategy

### 3.1. Shared Database with `tenant_id`
Every tenant-owned table includes a non-null `tenant_id` foreign key referencing `tenants.id` with composite indexes `(tenant_id, ...)` for fast scoped queries.

### 3.2. Tenant Context Resolution (Zero Trust on Client Input)
- **Workspace Routes (`/workspace/*`):** Tenant is resolved **exclusively** from the authenticated user's verified `tenant_user_memberships` record (stored in session as `active_tenant_id` and re-verified on every request). Client-supplied `tenant_id` parameters in forms or query strings are ignored/rejected.
- **Customer Routes (`/t/{tenant_slug}/*`):** Tenant is resolved via route model binding on `tenants.slug` where `status = 'active'`.
- **Platform Routes (`/platform/*`):** Accessible only to users with `is_super_admin = true`.

### 3.3. Defense in Depth
1. **Model Trait (`BelongsToTenant`):** Automatically applies a global scope when `TenantContext` is active and sets `tenant_id` on `creating`.
2. **Laravel Policies:** Every controller action authorizes the resource against both the user's role and `resource.tenant_id === currentTenant.id`.
3. **Customer Ownership:** Customers can only view orders, conversations, and tickets where `tenant_id = currentTenant.id` AND `customer_profile_id = currentCustomerProfile.id`.
4. **File Storage Isolation:** Uploads stored under `storage/app/tenants/{tenant_id}/...` (served via authorized controller/signed routes for private KB documents, public symlink only for product images).
5. **Cache & Queue Isolation:** Cache keys prefixed with `tenant:{id}:`; queued jobs serialize `tenantId` and re-bind `TenantContext` inside `handle()`.

---

## 4. AI Orchestration & RAG Architecture

### 4.1. Request Lifecycle (Customer Message → AI Response)
1. Customer posts message to `POST /t/{tenant_slug}/chat/{conversation}/messages`.
2. `auth.customer` verifies that the session account is active and belongs to the route tenant. Chat controllers authorize the resource with the request's authenticated account (`authorizeForUser($request->user(), ...)`) so policy checks use the customer identity rather than the default `web` guard. The policy checks tenant and customer-profile ownership before saving the `customer` message with `sender_customer_account_id` (never `sender_user_id`).
3. If conversation status is `human_active` or `waiting_human`, AI does **not** reply; the message remains available to staff inbox polling.
4. If `ai_active`, the controller invokes `ProcessAiReplyJob::dispatchSync()`; despite the job implementing `ShouldQueue`, the customer HTTP request waits for the `AiOrchestrator` and provider response:
   - Re-binds `TenantContext`.
   - Loads `ai_configurations` for the tenant + recent `messages` window (e.g., last 12 messages).
   - Runs `KnowledgeRetrievalService` (MySQL `FULLTEXT` + `LIKE` fallback) to fetch top-K published `knowledge_chunks` for that `tenant_id`.
   - Builds system prompt (business persona, strict anti-hallucination rules, KB context).
   - Sends request + authorized tool definitions to `OpenRouterClient`.
   - **Controlled Tool Loop (max 3 iterations):**
     - `ToolExecutor` validates arguments, verifies `tenant_id` and `customer_profile_id` from server context (never trusting LLM-invented IDs), calls Laravel Services (`ProductService`, `OrderService`, `TicketService`), logs `ai_tool_calls`.
   - Checks deterministic handoff rules (customer asks for human, complaint/refund dispute, empty evidence + low certainty, or OpenRouter error/timeout).
   - Stores `ai` message (and a customer-visible `system` handoff message if escalated), logs `ai_runs` & `ai_usage_logs`.
5. Customer chat UI polls `GET /t/{tenant_slug}/chat/{conversation}/messages?after_id={id}` every 2.5 seconds to render new AI or Staff messages.

### 4.2. OpenRouter Integration & Model Compatibility
- Configured via `config/ai.php` reading `OPENROUTER_API_KEY`, `OPENROUTER_BASE_URL`, `OPENROUTER_MODEL`, `OPENROUTER_TIMEOUT`.
- Tests replace the provider with `Http::fake()`; passing mocked tests do not verify real credentials or upstream availability. If the key is absent/invalid, the orchestrator records the failed run and gracefully escalates to human support. Credentials must be configured outside source control.
- `OpenRouterClient` uses `Illuminate\Support\Facades\Http` with `Authorization: Bearer`, `HTTP-Referer`, `X-Title`, retry on `429/5xx`, and strict timeout.
- Supports configurable `supports_tools` flag: if the configured model does not support OpenAI-style `tools`, `AiOrchestrator` falls back to injecting pre-fetched product/order summaries or deterministic intent routing without crashing.

---

## 5. Security Architecture
- **Prompt Injection Mitigation:** System prompt separates untrusted user messages from system instructions; tool execution is gated by server-side `TenantContext` and `CustomerProfile` ownership, so even a manipulated LLM output cannot access another customer's order or another tenant's data.
- **No Direct SQL by LLM:** LLM only invokes whitelisted PHP classes in `ToolRegistry`.
- **Rate Limiting:** Dedicated Laravel `RateLimiter` on login, registration, and AI chat endpoints per user/IP/tenant.
- **CSRF & XSS:** Blade `{{ }}` auto-escaping everywhere; `@csrf` on all state-changing forms; `X-CSRF-TOKEN` header on Fetch API calls.
- **Workspace Profiles:** Tenant Admin and Support Staff can update only their own name and password; email is displayed read-only, password changes require the current password, and role/tenant fields are never accepted.

---

## Customer Authentication Architecture (Option A)

- Staff/Admin users continue to use the `web` guard and `users` table.
- Customers use the dedicated `customer` guard and `App\Models\CustomerAccount` provider.
- `customer_accounts` is unique per `(tenant_id, email)`, allowing the same email independently in multiple shops.
- `TenantAwareSessionGuard::getName()` and `getRecallerName()` include `TenantContext::id()`.
- Session keys and remember-me cookies are therefore independent for `/t/{shop}` routes.
- `AuthenticateCustomer` verifies the account is active and `account.tenant_id === currentTenant.id`, then resolves `Request` user to the account.
- Registration creates the account and profile under the route-bound tenant.
- Password reset tokens are stored in `customer_password_reset_tokens` scoped by `(tenant_id, email)`.
- Customer logout only clears the tenant-scoped customer guard state; it does not invalidate the whole Laravel session or Staff/Admin guard.

### Customer Data Boundaries

A customer operation is authorized only when:

1. `resource.tenant_id` equals the active storefront tenant.
2. The resource profile belongs to the authenticated `CustomerAccount`.
3. The profile is a `CustomerProfile` associated with that account and tenant.

This boundary applies to profiles, orders, conversations, chat messages, and tickets. Route-model binding also uses the active tenant global scope, preventing URL parameter changes from crossing tenant boundaries.

