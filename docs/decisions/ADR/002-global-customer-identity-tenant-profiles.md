# ADR-002: Global Customer Identity with Tenant-Scoped Profiles

- **Status:** Accepted
- **Context:** Customers may interact with multiple D2C brands hosted on the platform. Requiring separate accounts/passwords per store creates friction, while sharing raw customer records across tenants violates isolation.
- **Decision:** Store authentication credentials once in `users`. Store all business-specific customer data (phone, shipping address, notes, orders, conversations, tickets) in `customer_profiles` keyed by unique `(tenant_id, user_id)`.
- **Consequences:** Customers enjoy single-account convenience across `/t/{tenant_slug}` storefronts, while each tenant only sees and queries its own `customer_profiles` and never knows which other tenants a user interacts with.

