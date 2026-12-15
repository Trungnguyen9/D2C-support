# ADR-001: Shared Database with `tenant_id` for Multi-Tenant Isolation

- **Status:** Accepted
- **Context:** The SaaS platform serves multiple D2C businesses on shared Laragon/MySQL infrastructure.
- **Decision:** Use a single shared MySQL database where all tenant-owned tables carry a mandatory `tenant_id` foreign key, reinforced by composite indexes, a `BelongsToTenant` global scope, `TenantContext` middleware, and Laravel Policies.
- **Alternatives Considered:** Database-per-tenant (increases migration complexity, connection pooling overhead, and local Laragon setup friction for MVP).
- **Consequences:** Simpler migrations, fast cross-table joins within a tenant, and straightforward Platform Super Admin analytics. Requires strict discipline and automated tenant-isolation tests on every endpoint and AI retrieval path.

