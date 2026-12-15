# ADR-004: OpenRouter AI Gateway & Controlled Tool Calling

- **Status:** Accepted
- **Context:** The platform uses OpenRouter as the LLM gateway, where configured models may vary in tool-calling support and availability.
- **Decision:** Encapsulate all LLM HTTP calls in `OpenRouterClient`, execute tool calls through a strict `ToolRegistry` + `ToolExecutor` that injects `tenant_id` and `customer_profile_id` from server `TenantContext` (never from LLM arguments), and implement deterministic human handoff on errors, timeouts, or missing evidence.
- **Consequences:** Prevents SQL injection, IDOR via LLM, and vendor lock-in; ensures graceful degradation when OpenRouter is unavailable.

