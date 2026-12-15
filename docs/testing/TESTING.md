# Testing Guide

## Automated tests

Run the complete PHPUnit suite:

```powershell
php artisan test
```

The test configuration uses SQLite in memory and does not modify the MySQL `d2c_support` database.

## Test categories

- Unit: isolated framework/example tests
- Feature/Tenancy: tenant scope and workspace context
- Feature/Auth: onboarding and RBAC
- Feature/Catalog: product management and isolation
- Feature/Order: cart, COD checkout, stock, and ownership
- Feature/Knowledge: tenant-scoped published retrieval
- Feature/AI: mocked tool security and OpenRouter failure handoff
- Feature/Chat: conversation polling and customer ownership
- Feature/Support: staff takeover, replies, tickets
- Feature/Platform: tenant status and audit logs

OpenRouter is not called by automated tests. `Http::fake()` and in-memory data provide deterministic AI behavior.

## Manual workflow checklist

1. Register a business and verify tenant/admin membership.
2. Log in as tenant admin, create or edit a product and Knowledge Base document.
3. Browse `/t/{tenant_slug}` as customer, add a variant to cart, and place a COD order.
4. View the order as the same customer and verify another customer cannot access it.
5. Start chat, send a message, request human handoff, and poll messages.
6. Take over from support staff inbox and reply; create or link a ticket.
7. Suspend/activate a tenant with super admin and verify storefront/workspace behavior.

## Tenant isolation checks

- Use URL IDs from Tenant B while authenticated as Tenant A.
- Test products, orders, conversations, tickets, customer profiles, and KB documents.
- Verify the workspace ignores `tenant_id` in client input.
- Verify AI tool arguments cannot override server tenant/customer context.

## Actual verification result

- PHPUnit: 18 passed, 0 failed, 0 skipped
- Assertions: 77
- Duration: 3.31 giây
- Frontend: `npm run build` passed; 63 modules transformed
- Public pages checked: `/`, `/login`, `/register`, `/register-business`, `/t/lumiere-skincare` returned HTTP 200
- MySQL: connection to `d2c_support` verified, MySQL 8.0.30
