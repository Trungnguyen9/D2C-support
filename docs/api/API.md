# Web and AJAX Interface Reference

The project does not expose a public REST API. Its browser-facing routes use Laravel session authentication and CSRF protection. The endpoints below are used by Blade/AJAX workflows and are not external API contracts.

## Authentication

- `POST /login`
- `POST /register`
- `POST /register-business`
- `POST /logout`

## Customer storefront and chat

Tenant context is resolved from `/t/{tenant_slug}`.

- `GET /t/{tenant_slug}` — active products and catalog
- `GET /t/{tenant_slug}/products/{product}` — product detail
- `GET /t/{tenant_slug}/cart` — cart
- `POST /t/{tenant_slug}/cart/add` — add variant
- `POST /t/{tenant_slug}/cart/update` — update/remove cart quantity
- `GET /t/{tenant_slug}/profile` — authenticated customer profile
- `PUT /t/{tenant_slug}/profile` — update authenticated customer profile
- `GET /t/{tenant_slug}/checkout` — checkout form
- `POST /t/{tenant_slug}/checkout` — place COD order
- `GET /t/{tenant_slug}/orders` — authenticated customer order history
- `GET /t/{tenant_slug}/orders/{order}` — authenticated order detail
- `GET /t/{tenant_slug}/chat` — customer conversation list
- `POST /t/{tenant_slug}/chat` — start conversation
- `POST /t/{tenant_slug}/chat/{conversation}/messages` — send customer message
- `GET /t/{tenant_slug}/chat/{conversation}/messages?after_id={id}` — polling response
- `POST /t/{tenant_slug}/chat/{conversation}/handoff` — request human handoff

All customer chat routes require the tenant-scoped `customer` guard, active storefront tenant, and conversation ownership authorization. The policy is evaluated against the authenticated request account; customer messages use `sender_customer_account_id`. Customer accounts and carts remain isolated by tenant.

## Support workspace

Workspace tenant context comes from verified membership and the session `active_tenant_id`, never a client-supplied tenant parameter.

- `GET /workspace/dashboard`
- `GET /workspace/products`
- `GET /workspace/orders`
- `PATCH /workspace/orders/{order}/status`
- `GET /workspace/customers`
- `GET /workspace/inbox`
- `POST /workspace/inbox/{conversation}/takeover`
- `GET /workspace/inbox/{conversation}/messages`
- `POST /workspace/inbox/{conversation}/messages`
- `POST /workspace/inbox/{conversation}/close`
- `GET /workspace/tickets`
- `POST /workspace/tickets`
- `PATCH /workspace/tickets/{ticket}/status`
- `POST /workspace/tickets/{ticket}/messages`
- `GET /workspace/profile`
- `PUT /workspace/profile`
- `GET /workspace/staff` — Tenant Admin only
- `POST /workspace/staff` — create Support Staff for the current shop only
- `PATCH /workspace/staff/{membership}/toggle` — activate/deactivate current-shop staff only

Tenant Admin and Support Staff can update only their own name and password via Profile; account email is read-only and password changes require the current password. Category, product, knowledge, AI settings, and staff routes are restricted to tenant admins. Each workspace User has at most one tenant membership; Staff cannot switch into another shop. Categories and products use standard Blade form requests; chat polling is the only dedicated JSON-like endpoint group.

## Platform

- `GET /platform/dashboard`
- `GET /platform/tenants`
- `GET /platform/tenants/{tenant}`
- `PATCH /platform/tenants/{tenant}/status`

These routes require `is_super_admin=true`.

## Security

- CSRF required for state-changing requests
- Session authentication
- Tenant membership and route-policy authorization
- Tenant IDs in server context, not trusted from request parameters
- AI tools execute tenant/customer-scoped PHP services rather than direct SQL
