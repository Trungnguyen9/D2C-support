# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack
Laravel (PHP 8.2, Modular Monolith), Laravel Blade + Alpine.js + Tailwind CSS (via Vite), MySQL 8 (Laragon), OpenRouter API.

## Users
1. **Platform Super Admin:** Manages registered D2C businesses, tenant status (active/suspended), and platform-wide usage.
2. **Tenant Admin:** D2C brand owner/manager configuring store profile, products, orders, staff, Knowledge Base, and AI assistant behavior.
3. **Customer Support Staff:** Handles escalated conversations in the Support Inbox, views customer/order context, and resolves Support Tickets.
4. **Customer:** End consumer using a single global account across `/t/{tenant_slug}` storefronts to browse products, place sample COD orders, and chat with AI/Staff.

## Product Purpose
Provide D2C businesses with an isolated, AI-powered customer support workspace grounded in real product catalog, order status, and Knowledge Base data, with deterministic handoff to human support staff.

## Positioning
Multi-tenant SaaS specifically built for D2C workflows—combining storefront, order lookup, Knowledge Base RAG, and human-handoff inbox in one unified, tenant-isolated Laravel application.

## Operating Context
- Local development on Windows + Laragon (MySQL + PHP 8.2 + Vite).
- Desktop-first operational dashboards & 3-pane Staff Inbox; responsive mobile-friendly Customer Storefront & AI Chat widget/page.
- AJAX/Fetch polling (2.5s interval) for live chat and inbox updates without WebSocket server overhead.

## Capabilities and Constraints
- Strict multi-tenant isolation via `tenant_id` on all business tables.
- Path-slug tenant routing (`/t/{tenant_slug}/...`) for customers; authenticated workspace routing (`/workspace/*`) for Admin/Staff; `/platform/*` for Super Admin.
- AI integrates via OpenRouter API with server-enforced tool calling and deterministic human handoff.
- No React/Vue/SPA; server-rendered Blade templates only.

## Product Principles
1. **Evidence over assumption:** AI responses must cite real KB or backend tool data and never invent prices, stock, or order statuses.
2. **Operational clarity:** Staff and Admin interfaces prioritize scanability, keyboard/mouse efficiency, and clear status hierarchy over decorative UI.
3. **Zero-leakage isolation:** Every UI surface, API response, and file path strictly respects tenant boundaries.
4. **Graceful degradation:** When AI or network fails, customers always have a clear fallback path to human support.

