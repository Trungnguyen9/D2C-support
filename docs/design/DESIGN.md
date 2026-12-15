# UI/UX Design System & Information Architecture
## AI-Powered Customer Support Platform for D2C Businesses

**Framework:** Laravel Blade + Tailwind CSS + Alpine.js  
**Design Authority:** Impeccable (`Operate` mode for Workspace/Platform; `Operate + Commerce Clarity` for Customer Storefront)

---

## 1. Visual Direction & Design Tokens

To avoid generic AI-dashboard templates (neon purple gradients, heavy drop shadows, nested card clutter), the interface uses an **Editorial Operational** aesthetic: warm paper surfaces, crisp hairline borders, high-contrast typography, and restrained semantic color coding.

### 1.1. Color Palette
- **Canvas & Surfaces:**
  - `--bg-canvas`: `#F8F7F4` (Warm Alabaster — reduces eye strain for support staff)
  - `--bg-surface`: `#FFFFFF` (Pure White — primary cards, inbox panes, modals)
  - `--bg-subtle`: `#F1EFEA` (Muted Stone — table headers, secondary sidebars, AI message bubbles)
- **Ink & Borders:**
  - `--ink-primary`: `#18181B` (Zinc 900)
  - `--ink-secondary`: `#52525B` (Zinc 600)
  - `--ink-muted`: `#71717A` (Zinc 500)
  - `--border-hairline`: `#E4E4E7` (Zinc 200 — 1px structural dividers instead of heavy shadows)
- **Brand & Accent:**
  - `--accent-primary`: `#0F4C5C` (Deep Forest Teal — primary CTAs, active nav, customer message bubbles)
  - `--accent-primary-hover`: `#0B3B47`
  - `--accent-soft`: `#E6F0F2` (Soft Teal tint — selected inbox item, active filter pills)
- **Semantic Status:**
  - `ai_active` / `published` / `completed`: Emerald (`#059669` text on `#ECFDF5` bg)
  - `waiting_human` / `pending` / `high`: Amber (`#B45309` text on `#FFFBEB` bg)
  - `human_active` / `shipping` / `in_progress`: Sky/Blue (`#0369A1` text on `#F0F9FF` bg)
  - `suspended` / `cancelled` / `urgent` / `failed`: Rose (`#BE123C` text on `#FFF1F2` bg)
  - `closed` / `draft`: Zinc (`#52525B` text on `#F4F4F5` bg)

### 1.2. Typography
- **UI & Headings:** `'Plus Jakarta Sans', system-ui, -apple-system, sans-serif`
- **Monospace (SKUs, Order Numbers, Ticket IDs, Token Counts):** `'JetBrains Mono', ui-monospace, monospace`
- **Numeric Alignment:** `font-variant-numeric: tabular-nums` on all prices, KPI metrics, stock counts, and timestamps.

### 1.3. Spacing, Radius & Elevation
- **Border Radius:** `6px` (`rounded-md`) for inputs/buttons/badges, `10px` (`rounded-lg`) for panels/cards. No excessive `24px` pill-cards.
- **Elevation:** Flat hairline borders (`border border-zinc-200`) by default; subtle shadow (`shadow-sm`) reserved only for floating dropdowns, cart drawer, and toast notifications.

---

## 2. Information Architecture (4 Surfaces)

### Surface 1: Platform Super Admin (`/platform/*`)
- **Shell:** Left sidebar (240px) + top utility bar.
- **Pages:**
  - `/platform/dashboard`: Platform KPIs (Total Tenants, Active/Suspended, Total Conversations, AI Tokens) + recent tenant registrations.
  - `/platform/tenants`: Searchable table of D2C tenants with status badge, quick Activate/Suspend actions, and detail link.
  - `/platform/tenants/{tenant}`: Tenant overview, staff count, usage stats, and status controls.

### Surface 2: Tenant Admin (`/workspace/*`)
- **Shell:** Left sidebar (240px) grouped into *Overview*, *Commerce* (Categories, Products, Orders, Customers), *Support* (Inbox, Tickets), *AI & Knowledge* (Knowledge Base, AI Settings), *Team* (Staff).
- **Key Pages:**
  - `/workspace/dashboard`: 4-card KPI row (Conversations, AI Resolution Rate, Open Tickets, AI Tokens) + recent escalated conversations & pending orders.
  - `/workspace/products` & `/workspace/products/create|edit`: Product list with variant/stock summary; clean form for product details + dynamic variant rows (SKU, price, stock).
  - `/workspace/orders`: Status filter tabs (`All`, `Pending`, `Confirmed`, `Shipping`, `Completed`, `Cancelled`) + Order detail view with status transition controls.
  - `/workspace/knowledge`: KB category filter, document list with status (`published`, `draft`, `failed`), editor + file upload (`.txt`, `.md`, `.pdf`) + "Re-index" action.
  - `/workspace/ai-settings`: Assistant name, tone, system prompt, temperature slider, auto-handoff toggle, enable/disable switch.
  - `/workspace/staff`: Invite/create Support Staff or Tenant Admin, activate/deactivate membership.

### Surface 3: Customer Support Staff (`/workspace/inbox/*`, `/workspace/tickets/*`)
- **3-Pane Support Inbox (`/workspace/inbox`):**
  - **Left Pane (300px):** Filter tabs (`Waiting Human`, `My Active`, `AI Active`, `Closed`) + conversation list showing customer name, last message preview, status badge, and relative time.
  - **Center Pane (Fluid):** Message thread distinguishing `Customer` (left, white), `AI` (left, subtle stone with AI badge), `Staff` (right, deep teal), and `System` (centered pill, e.g., handoff reason). Sticky bottom reply box with "Take Over Conversation" CTA when status is `ai_active` or `waiting_human`, plus "Close Conversation" & "Create Ticket" actions.
  - **Right Pane (320px):** Customer Context Drawer — Customer profile (name, phone, address), recent orders in this tenant (order #, status, total), and linked tickets.
- **Tickets (`/workspace/tickets`):** Filterable table + Ticket detail view with public replies and **Internal Notes** (clearly styled in soft amber).

### Surface 4: Customer Storefront & AI Chat (`/t/{tenant_slug}/*`)
- **Shell:** Clean top navbar (Brand Logo/Name, Search bar, "My Orders", "Support Chat", Cart badge, Account menu).
- **Pages:**
  - `/t/{tenant_slug}`: Storefront hero (concise brand intro) + category pills + responsive product grid (3–4 cols desktop, 2 cols mobile) with clear price & stock indicator.
  - `/t/{tenant_slug}/products/{product:slug}`: Gallery, variant selector (updates price & stock live via Alpine.js), quantity, "Add to Cart", and "Ask AI about this product" shortcut.
  - `/t/{tenant_slug}/cart` & `/t/{tenant_slug}/checkout`: Line items, quantity controls, COD shipping form (pre-filled from `customer_profile`), order confirmation.
  - `/t/{tenant_slug}/orders`: Customer's order history for this tenant + order detail.
  - `/t/{tenant_slug}/chat`: Dedicated clean 2-column (or mobile single-column) Support Chat view: conversation list on left + active chat thread on right with AJAX polling (`2.5s`), "Request Human Staff" button, and clear status banner (`AI Assistant`, `Waiting for Staff`, `Connected with Staff`).

---

## 3. Reusable Blade Component Library (`resources/views/components/`)
- `<x-layouts.workspace>` / `<x-layouts.platform>` / `<x-layouts.storefront>`
- `<x-ui.badge :status="$status" />` (unified status pill mapping)
- `<x-ui.kpi-card :label="..." :value="..." :meta="..." />`
- `<x-ui.empty-state :title="..." :description="..." :action-url="..." />`
- `<x-ui.flash-alerts />` & `<x-ui.form-error :field="..." />`
- `<x-chat.message-bubble :message="$message" />`

---

## 4. Accessibility & State Checklist
- Every form input has an explicit `<label>` and inline validation error (`@error`).
- Loading states on AI chat ("AI is thinking..." indicator while waiting/polling) and form submit buttons (`disabled` during submit).
- Empty states for zero products, zero orders, empty inbox, and empty KB.
- Keyboard-accessible focus rings (`focus-visible:ring-2 focus-visible:ring-teal-700`).

