# Product Requirements Document (PRD)
## AI-Powered Customer Support Platform for D2C Businesses

**Version:** 1.0  
**Status:** Confirmed Discovery & MVP Scope  
**Methodology:** End-to-End SaaS (Laravel Modular Monolith + Blade + MySQL + OpenRouter)

---

## 1. Product Vision & Background

### 1.1. Problem Statement
Direct-to-Consumer (D2C) businesses sell directly to end consumers without relying on retail intermediaries. While this gives businesses direct access to customer data and brand control, it also places full responsibility for customer experience, order transparency, and multi-channel support on the business itself. Small and mid-sized D2C brands struggle to provide fast, consistent, 24/7 support grounded in real product, policy, and order data.

### 1.2. Solution
A multi-tenant SaaS platform where multiple independent D2C businesses register their own isolated workspaces, manage products, orders, customers, and Knowledge Base content, and deploy an AI-powered support assistant (via OpenRouter) with seamless escalation to human Customer Support Staff.

---

## 2. Requirements Traceability (Original vs. SaaS Expansion)

| Area | Original Research Requirement (`.docx`) | SaaS Platform Expansion (Proposed & Confirmed) |
|---|---|---|
| **Business Model** | D2C brand selling directly to consumers with unified customer experience & data. | Multi-tenant SaaS hosting multiple independent D2C workspaces on shared infrastructure. |
| **Roles** | 3 roles: Customer, Customer Support Staff, Admin. | 4 roles: **Platform Super Admin**, **Tenant Admin**, **Support Staff**, **Customer**. |
| **Tenant Routing** | N/A (single business concept). | Path-slug routing (`/t/{tenant_slug}/...`) for customer storefronts & AI chat. |
| **Customer Identity** | Customer registers/logs in to browse, buy, view orders, chat with AI. | Global customer account (`users`) usable across multiple D2C stores, paired with strict tenant-isolated `customer_profiles`. |
| **Commerce** | View/search products, purchase, view orders. | Product catalog + variants + basic inventory + Cart & sample COD/Pending order placement so AI has real order data to query. |
| **AI Support** | Customer chats with AI; Staff takes over unresolved conversations. | OpenRouter-powered AI Orchestration with Knowledge Base retrieval (MySQL `FULLTEXT`), authorized backend tool calling, deterministic human handoff, and AJAX/Fetch polling chat UI. |
| **Tickets** | Staff handles tickets/complaints and views history. | `Conversation` separated from `Ticket`; tickets can be linked to conversations for structured escalation & resolution. |

---

## 3. User Roles & Permissions

### 3.1. Platform Super Admin
- Views all registered D2C businesses (tenants).
- Activates, suspends, or deactivates tenant workspaces.
- Monitors platform-wide operational metrics (total tenants, active conversations, AI usage).

### 3.2. Tenant Admin (Business Owner / Manager)
- Configures business workspace profile, settings, and AI behavior (system instructions, tone, handoff rules).
- Manages Support Staff accounts/memberships within their tenant.
- Manages Categories, Products, Product Variants, Inventory, Customers, and Orders.
- Manages Knowledge Base categories, articles/FAQs, and uploaded documents.
- Views conversations, tickets, and tenant-specific analytics dashboards.

### 3.3. Customer Support Staff
- Accesses the tenant Support Inbox.
- Views AI-handled and escalated (human-handoff) conversations.
- Takes over conversations, replies to customers, and closes/reopens conversations.
- Views customer profile and order history within the current tenant.
- Creates, assigns, updates, and resolves Support Tickets (including internal notes).

### 3.4. Customer
- Registers/logs in once with a global account.
- Browses and searches products on a tenant's storefront (`/t/{tenant_slug}`).
- Adds products to cart and places sample COD/Pending orders.
- Views their own order history for that tenant.
- Chats with the tenant's AI assistant and seamlessly continues with Support Staff upon handoff.
- Views their own conversation history for that tenant.

---

## 4. MVP Functional Requirements

### FR-1: Multi-Tenant Workspace & Onboarding
- Businesses can register a new account and create a tenant workspace (name, unique slug, contact email).
- Newly created tenants have default AI configuration and onboarding checklist.
- Suspended tenants cannot accept new customer orders or AI chat requests.

### FR-2: Authentication & Authorization
- Session-based authentication (login, register, logout, password reset).
- Role-based access control enforced via Laravel Middleware and Policies.
- Strict tenant context resolution: staff/admin routes resolve tenant from authenticated membership or validated workspace context; customer storefront/chat routes resolve tenant from `{tenant_slug}` and verify record ownership.

### FR-3: Catalog, Cart & Order Management
- Tenant Admin manages Categories, Products, Product Variants (SKU, price, stock), and product images.
- Customer can browse/search active products, add variants to a tenant-scoped cart, and place a sample COD order (initial status: `pending`).
- Tenant Admin / Staff can view orders and transition order statuses (`pending` → `confirmed` → `shipping` → `completed` / `cancelled`).

### FR-4: Customer Management
- When a Customer interacts with a tenant (places an order or starts a conversation), a tenant-scoped `customer_profile` is created/linked.
- Tenant Admin & Staff can search customers, view contact details, order history, conversation history, and tickets—strictly scoped to their tenant.

### FR-5: Knowledge Base (KB)
- Tenant Admin creates KB categories and entries (FAQs, shipping/return/warranty policies, product guides) and optionally uploads `.txt`/`.md`/`.pdf` documents.
- Text is extracted, cleaned, chunked into `knowledge_chunks`, and indexed with MySQL `FULLTEXT` for tenant-scoped retrieval.
- Entries can be published/unpublished and re-indexed on update.

### FR-6: AI Customer Support & Human Handoff
- Customer sends a message in a conversation; UI polls via AJAX/Fetch (`2-3s` interval when active).
- AI Orchestrator loads conversation context, retrieves relevant tenant KB chunks, and provides authorized tools to OpenRouter:
  - `search_products` (tenant-scoped)
  - `get_product_details` (tenant-scoped)
  - `get_my_orders` / `get_order_status` (verified customer + tenant-scoped)
  - `create_support_ticket` / `request_human_handoff`
- AI never queries the database directly and never fabricates prices, stock, or order status.
- Deterministic handoff triggers when: customer asks for a human, complaint/sensitive intent is detected, KB/tools lack reliable data, or OpenRouter fails/times out.

### FR-7: Conversation Inbox & Support Tickets
- Staff Inbox lists conversations filtered by status (`ai_active`, `waiting_human`, `human_active`, `closed`).
- Staff can claim/take over a conversation, reply as Staff, add internal notes, and create or link a Support Ticket.
- Tickets track title, category, priority (`low`, `medium`, `high`, `urgent`), status (`open`, `in_progress`, `resolved`, `closed`), assignee, and messages/notes.

### FR-8: Dashboards & Analytics
- **Tenant Dashboard**: Total conversations, AI-resolved vs. human-handoff count, open tickets, average response time, AI token usage & run logs.
- **Platform Dashboard**: Total tenants, active/suspended counts, total conversations, platform-wide AI token usage.

---

## 5. Non-Functional Requirements

- **Tenant Isolation (Critical):** Zero cross-tenant data leakage across DB queries, AI retrieval, tool calls, file uploads, cache, and queues.
- **Security:** CSRF protection, server-side Form Request validation, XSS escaping in Blade, rate limiting on AI chat endpoints, no secrets in repo or logs.
- **Reliability:** Graceful degradation when OpenRouter is slow/unavailable (friendly fallback message + automatic handoff option).
- **Maintainability:** Modular Monolith in Laravel; thin Controllers, dedicated Services, Policies, and Form Requests.
- **Testability:** Automated Unit, Feature (Tenant Isolation & AI mocked contract tests), and E2E tests.

---

## 6. Out of Scope for MVP (Future Phases)
- Automated subscription billing & payment gateways (Stripe/VNPay/MoMo).
- External omnichannel integrations (Facebook Messenger, Zalo OA, Shopee).
- External Vector Database (Qdrant/Pinecone) & embedding model pipelines.
- Real-time WebSocket server (Laravel Reverb/Pusher).

